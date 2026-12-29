<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';

requireRole(['admin', 'gudang']);

$role = (string) ($_SESSION['role'] ?? '');

$stmtPermintaan = $pdo->query("
    SELECT
        p.id_permintaan,
        p.no_permintaan,
        p.jumlah_minta,
        g.kode_gudang,
        g.nama_gudang,
        b.kode_barang,
        b.nama_barang,
        b.satuan
    FROM permintaan p
    INNER JOIN gudang g ON g.id_gudang = p.id_gudang_tujuan
    INNER JOIN barang b ON b.id_barang = p.id_barang
    LEFT JOIN pengiriman k ON k.id_permintaan = p.id_permintaan
    WHERE p.status = 'disetujui'
      AND k.id_pengiriman IS NULL
    ORDER BY p.created_at ASC, p.id_permintaan ASC
");
$permintaanList = $stmtPermintaan->fetchAll();
$validPermintaanMap = [];
foreach ($permintaanList as $item) {
    $validPermintaanMap[(int) $item['id_permintaan']] = $item;
}

$errors = [];
$formData = [
    'id_permintaan' => 0,
    'tanggal_kirim' => date('Y-m-d'),
    'jumlah_kirim' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekCsrfToken();

    $formData['id_permintaan'] = (int) ($_POST['id_permintaan'] ?? 0);
    $formData['tanggal_kirim'] = trim((string) ($_POST['tanggal_kirim'] ?? ''));
    $formData['jumlah_kirim'] = trim((string) ($_POST['jumlah_kirim'] ?? ''));

    if (!isset($validPermintaanMap[$formData['id_permintaan']])) {
        $errors[] = 'Permintaan tidak valid, belum disetujui, atau sudah memiliki pengiriman.';
    }

    $dt = DateTime::createFromFormat('Y-m-d', $formData['tanggal_kirim']);
    if ($dt === false || $dt->format('Y-m-d') !== $formData['tanggal_kirim']) {
        $errors[] = 'Format tanggal kirim tidak valid (gunakan YYYY-MM-DD).';
    }

    $jumlahKirim = filter_var($formData['jumlah_kirim'], FILTER_VALIDATE_INT);
    if ($jumlahKirim === false || $jumlahKirim <= 0) {
        $errors[] = 'Jumlah kirim harus berupa angka bulat lebih dari 0.';
    }

    $namaBaru = null;
    $uploadDir = __DIR__ . '/../../../uploads/bukti_pengiriman';
    $fileUpload = $_FILES['bukti_foto'] ?? null;

    if (!is_array($fileUpload) || (int) ($fileUpload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Bukti foto pengiriman wajib diunggah.';
    } else {
        $errCode = (int) $fileUpload['error'];
        $maxBytes = 2 * 1024 * 1024;
        $allowedMime = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if ($errCode !== UPLOAD_ERR_OK) {
            $errors[] = 'Proses unggah bukti foto gagal (kode error ' . $errCode . ').';
        } elseif ((int) ($fileUpload['size'] ?? 0) <= 0 || (int) $fileUpload['size'] > $maxBytes) {
            $errors[] = 'Ukuran bukti foto maksimal 2 MB.';
        } else {
            $tmpName = (string) ($fileUpload['tmp_name'] ?? '');
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $tmpName !== '' && is_file($tmpName) ? (string) $finfo->file($tmpName) : '';

            if (!isset($allowedMime[$mime])) {
                $errors[] = 'Format bukti foto harus JPG, PNG, atau WEBP.';
            } else {
                $ext = $allowedMime[$mime];
                $namaBaru = 'bkt_' . bin2hex(random_bytes(8)) . '.' . $ext;
            }
        }
    }

    if ($errors === [] && $namaBaru !== null) {
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            $errors[] = 'Folder penyimpanan bukti pengiriman tidak tersedia.';
        } else {
            $targetPath = $uploadDir . '/' . $namaBaru;
            if (!move_uploaded_file((string) $fileUpload['tmp_name'], $targetPath)) {
                $errors[] = 'Gagal menyimpan file bukti pengiriman ke server.';
            } else {
                try {
                    $pdo->beginTransaction();

                    $stmtLock = $pdo->prepare("
                        SELECT p.id_permintaan
                        FROM permintaan p
                        LEFT JOIN pengiriman k ON k.id_permintaan = p.id_permintaan
                        WHERE p.id_permintaan = :id_permintaan
                          AND p.status = 'disetujui'
                          AND k.id_pengiriman IS NULL
                        FOR UPDATE
                    ");
                    $stmtLock->execute([':id_permintaan' => $formData['id_permintaan']]);
                    if (!$stmtLock->fetch()) {
                        $pdo->rollBack();
                        @unlink($targetPath);
                        $errors[] = 'Permintaan sudah tercatat pengirimannya atau tidak lagi berstatus disetujui.';
                    } else {
                        $stmtInsert = $pdo->prepare("
                            INSERT INTO pengiriman (
                                id_permintaan,
                                tanggal_kirim,
                                jumlah_kirim,
                                bukti_foto,
                                status
                            ) VALUES (
                                :id_permintaan,
                                :tanggal_kirim,
                                :jumlah_kirim,
                                :bukti_foto,
                                'dikirim'
                            )
                        ");
                        $stmtInsert->execute([
                            ':id_permintaan' => $formData['id_permintaan'],
                            ':tanggal_kirim' => $formData['tanggal_kirim'],
                            ':jumlah_kirim' => $jumlahKirim,
                            ':bukti_foto' => $namaBaru,
                        ]);

                        $pdo->commit();
                        $_SESSION['flash_success'] = 'Pengiriman barang berhasil dicatat dengan status dikirim.';
                        header('Location: ' . BASE_URL . '/modules/transaksi/pengiriman/index.php');
                        exit;
                    }
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    @unlink($targetPath);
                    throw $e;
                }
            }
        }
    }
}

$pageTitle = 'Catat Pengiriman Barang';

require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="page-head">
    <div>
        <h1 class="page-title">Catat Pengiriman Barang</h1>
        <p class="page-subtitle">Pilih permintaan berstatus <strong>disetujui</strong> yang belum dikirim dan unggah bukti foto.</p>
    </div>
    <div>
        <a href="<?= e(BASE_URL) ?>/modules/transaksi/pengiriman/index.php" class="btn btn-outline">Kembali</a>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error">
        <ul style="margin:0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <strong>Form Pengiriman Barang</strong>
        <span class="badge badge-soft">Role: <?= e($role) ?></span>
    </div>
    <div class="card-pad">
        <?php if ($permintaanList === []): ?>
            <div class="alert alert-error">
                Tidak ada permintaan berstatus <strong>disetujui</strong> yang siap dikirim saat ini.
            </div>
        <?php else: ?>
            <form method="POST" action="<?= e(BASE_URL) ?>/modules/transaksi/pengiriman/tambah.php" enctype="multipart/form-data">
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="id_permintaan" class="form-label">Permintaan Disetujui</label>
                    <select id="id_permintaan" name="id_permintaan" class="form-input" required>
                        <option value="">-- Pilih No. Permintaan --</option>
                        <?php foreach ($permintaanList as $item): ?>
                            <?php $pid = (int) $item['id_permintaan']; ?>
                            <option value="<?= $pid ?>" <?= $formData['id_permintaan'] === $pid ? 'selected' : '' ?>>
                                <?= e((string) $item['no_permintaan']) ?> |
                                <?= e((string) $item['kode_gudang']) ?> - <?= e((string) $item['nama_gudang']) ?> |
                                <?= e((string) $item['kode_barang']) ?> - <?= e((string) $item['nama_barang']) ?>
                                (Minta: <?= (int) $item['jumlah_minta'] ?> <?= e((string) $item['satuan']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tanggal_kirim" class="form-label">Tanggal Kirim</label>
                    <input
                        type="date"
                        id="tanggal_kirim"
                        name="tanggal_kirim"
                        class="form-input"
                        value="<?= e($formData['tanggal_kirim']) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="jumlah_kirim" class="form-label">Jumlah Kirim</label>
                    <input
                        type="number"
                        id="jumlah_kirim"
                        name="jumlah_kirim"
                        class="form-input"
                        min="1"
                        step="1"
                        value="<?= e((string) $formData['jumlah_kirim']) ?>"
                        required>
                </div>

                <div class="form-group upload-box">
                    <label for="bukti_foto" class="form-label">Bukti Foto Pengiriman (JPG, PNG, WEBP, maks. 2 MB)</label>
                    <input
                        type="file"
                        id="bukti_foto"
                        name="bukti_foto"
                        class="form-input"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        required>
                </div>

                <div style="display:flex;gap:10px;">
                    <button type="submit" class="btn btn-primary">Simpan Pengiriman</button>
                    <a href="<?= e(BASE_URL) ?>/modules/transaksi/pengiriman/index.php" class="btn btn-outline">Batal</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
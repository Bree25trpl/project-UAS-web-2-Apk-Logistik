<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';

requireRole(['admin', 'cabang']);

$role = (string) ($_SESSION['role'] ?? '');
$userId = (int) ($_SESSION['user_id'] ?? 0);

$gudangList = $pdo->query('SELECT id_gudang, kode_gudang, nama_gudang, lokasi FROM gudang ORDER BY nama_gudang ASC')->fetchAll();
$barangList = $pdo->query('SELECT id_barang, kode_barang, nama_barang, satuan, stok FROM barang ORDER BY nama_barang ASC')->fetchAll();

$validGudangIds = array_map(static fn(array $g): int => (int) $g['id_gudang'], $gudangList);
$validBarangIds = array_map(static fn(array $b): int => (int) $b['id_barang'], $barangList);

$errors = [];
$formData = [
    'id_gudang_tujuan' => 0,
    'id_barang' => 0,
    'jumlah_minta' => '',
    'catatan' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekCsrfToken();

    $formData['id_gudang_tujuan'] = (int) ($_POST['id_gudang_tujuan'] ?? 0);
    $formData['id_barang'] = (int) ($_POST['id_barang'] ?? 0);
    $formData['jumlah_minta'] = trim((string) ($_POST['jumlah_minta'] ?? ''));
    $formData['catatan'] = trim((string) ($_POST['catatan'] ?? ''));

    if (!in_array($formData['id_gudang_tujuan'], $validGudangIds, true)) {
        $errors[] = 'Gudang tujuan tidak valid.';
    }

    if (!in_array($formData['id_barang'], $validBarangIds, true)) {
        $errors[] = 'Barang yang dipilih tidak valid.';
    }

    $jumlahMinta = filter_var($formData['jumlah_minta'], FILTER_VALIDATE_INT);
    if ($jumlahMinta === false || $jumlahMinta <= 0) {
        $errors[] = 'Jumlah permintaan harus berupa angka bulat lebih dari 0.';
    }

    if (mb_strlen($formData['catatan']) > 255) {
        $errors[] = 'Catatan maksimal 255 karakter.';
    }

    if ($errors === []) {
        $statusTerkunci = 'menunggu';
        $catatanDb = $formData['catatan'] !== '' ? $formData['catatan'] : null;

        $inserted = false;
        $noPermintaan = '';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $suffix = strtoupper(bin2hex(random_bytes(2)));
            $candidateNo = 'PRM-' . date('Ymd') . '-' . $suffix;

            try {
                $stmtInsert = $pdo->prepare('
                    INSERT INTO permintaan (
                        no_permintaan,
                        id_gudang_tujuan,
                        id_barang,
                        jumlah_minta,
                        status,
                        catatan,
                        diminta_oleh
                    ) VALUES (
                        :no_permintaan,
                        :id_gudang_tujuan,
                        :id_barang,
                        :jumlah_minta,
                        :status,
                        :catatan,
                        :diminta_oleh
                    )
                ');
                $stmtInsert->execute([
                    ':no_permintaan' => $candidateNo,
                    ':id_gudang_tujuan' => $formData['id_gudang_tujuan'],
                    ':id_barang' => $formData['id_barang'],
                    ':jumlah_minta' => $jumlahMinta,
                    ':status' => $statusTerkunci,
                    ':catatan' => $catatanDb,
                    ':diminta_oleh' => $userId > 0 ? $userId : null,
                ]);
                $noPermintaan = $candidateNo;
                $inserted = true;
                break;
            } catch (PDOException $e) {
                if ((string) $e->getCode() === '23000' && $attempt < 4) {
                    continue;
                }
                throw $e;
            }
        }

        if ($inserted && $noPermintaan !== '') {
            $_SESSION['flash_success'] = 'Permintaan barang berhasil diajukan dengan nomor ' . $noPermintaan . '.';
            header('Location: ' . BASE_URL . '/modules/transaksi/permintaan/index.php');
            exit;
        }

        $errors[] = 'Gagal membuat nomor permintaan unik. Silakan coba lagi.';
    }
}

$pageTitle = 'Ajukan Permintaan Barang';

require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="page-head">
    <div>
        <h1 class="page-title">Ajukan Permintaan Barang</h1>
        <p class="page-subtitle">Status permintaan otomatis tersimpan sebagai <strong>menunggu</strong> untuk persetujuan admin.</p>
    </div>
    <div>
        <a href="<?= e(BASE_URL) ?>/modules/transaksi/permintaan/index.php" class="btn btn-outline">Kembali</a>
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
        <strong>Form Permintaan Barang</strong>
        <span class="badge badge-soft">Role: <?= e($role) ?></span>
    </div>
    <div class="card-pad">
        <form method="POST" action="<?= e(BASE_URL) ?>/modules/transaksi/permintaan/tambah.php">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="id_gudang_tujuan" class="form-label">Gudang Tujuan</label>
                <select id="id_gudang_tujuan" name="id_gudang_tujuan" class="form-input" required>
                    <option value="">-- Pilih Gudang Tujuan --</option>
                    <?php foreach ($gudangList as $g): ?>
                        <?php $gid = (int) $g['id_gudang']; ?>
                        <option value="<?= $gid ?>" <?= $formData['id_gudang_tujuan'] === $gid ? 'selected' : '' ?>>
                            <?= e((string) $g['kode_gudang']) ?> - <?= e((string) $g['nama_gudang']) ?>
                            <?= !empty($g['lokasi']) ? ' (' . e((string) $g['lokasi']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="id_barang" class="form-label">Barang</label>
                <select id="id_barang" name="id_barang" class="form-input" required>
                    <option value="">-- Pilih Barang --</option>
                    <?php foreach ($barangList as $b): ?>
                        <?php $bid = (int) $b['id_barang']; ?>
                        <option value="<?= $bid ?>" <?= $formData['id_barang'] === $bid ? 'selected' : '' ?>>
                            <?= e((string) $b['kode_barang']) ?> - <?= e((string) $b['nama_barang']) ?>
                            (Stok: <?= (int) $b['stok'] ?> <?= e((string) $b['satuan']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="jumlah_minta" class="form-label">Jumlah Permintaan</label>
                <input
                    type="number"
                    id="jumlah_minta"
                    name="jumlah_minta"
                    class="form-input"
                    min="1"
                    step="1"
                    value="<?= e((string) $formData['jumlah_minta']) ?>"
                    required>
            </div>

            <div class="form-group">
                <label for="catatan" class="form-label">Catatan (Opsional)</label>
                <input
                    type="text"
                    id="catatan"
                    name="catatan"
                    class="form-input"
                    maxlength="255"
                    value="<?= e((string) $formData['catatan']) ?>"
                    placeholder="Contoh: Kebutuhan stok akhir bulan">
            </div>

            <div style="display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">Kirim Permintaan</button>
                <a href="<?= e(BASE_URL) ?>/modules/transaksi/permintaan/index.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
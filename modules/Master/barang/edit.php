<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
requireRole(['admin', 'gudang']);

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT id_gudang, id_pemasok, kode_barang, nama_barang, satuan, stok, foto_barang FROM barang WHERE id_barang = :id');
$stmt->execute([':id' => $id]);
$data = $stmt->fetch();

if (!$data) {
    $_SESSION['flash_error'] = 'Data barang tidak ditemukan.';
    header('Location: ' . BASE_URL . '/modules/master/barang/index.php');
    exit;
}
$error = '';

$folder      = __DIR__ . '/../../../uploads/barang/';
$gudangList  = $pdo->query('SELECT id_gudang, nama_gudang FROM gudang ORDER BY nama_gudang')->fetchAll();
$pemasokList = $pdo->query('SELECT id_pemasok, nama_pemasok FROM pemasok ORDER BY nama_pemasok')->fetchAll();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    cekCsrfToken();

    foreach (['id_gudang', 'id_pemasok', 'kode_barang', 'nama_barang', 'satuan', 'stok'] as $field) {
        $data[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }

    $idGudang  = (int) $data['id_gudang'];
    $idPemasok = (int) $data['id_pemasok'];
    $stok      = filter_var($data['stok'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);

    $file      = $_FILES['foto_barang'] ?? null;
    $adaFile   = $file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE;
    $ext       = '';

    if ($data['kode_barang'] === '' || $data['nama_barang'] === '' || $data['satuan'] === '') {
        $error = 'Kode, nama, dan satuan wajib diisi.';
    } elseif (mb_strlen($data['kode_barang']) > 30) {
        $error = 'Kode barang maksimal 30 karakter.';
    } elseif (mb_strlen($data['nama_barang']) > 120) {
        $error = 'Nama barang maksimal 120 karakter.';
    } elseif (mb_strlen($data['satuan']) > 25) {
        $error = 'Satuan maksimal 25 karakter.';
    } elseif ($stok === false) {
        $error = 'Stok harus berupa angka bulat 0 atau lebih.';
    } elseif (!in_array($idGudang, array_map('intval', array_column($gudangList, 'id_gudang')), true)) {
        $error = 'Pilih gudang yang valid.';
    } elseif ($idPemasok !== 0 && !in_array($idPemasok, array_map('intval', array_column($pemasokList, 'id_pemasok')), true)) {
        $error = 'Pemasok tidak valid.';
    } elseif ($adaFile && in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        $error = 'Ukuran foto maksimal 2 MB.';
    } elseif ($adaFile && $file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload foto gagal, coba lagi.';
    } elseif ($adaFile && $file['size'] > 2 * 1024 * 1024) {
        $error = 'Ukuran foto maksimal 2 MB.';
    } elseif ($adaFile) {
        // Cek isi file yang sebenarnya, bukan hanya ekstensinya
        $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $ext     = $allowed[$mime] ?? '';
        if ($ext === '') {
            $error = 'Foto harus berformat JPG, PNG, atau WEBP.';
        }
    }

    if ($error === '') {
        $fotoLama = (string) ($data['foto_barang'] ?? '');
        $namaBaru = null;

        if ($adaFile) {
            $namaBaru = 'brg_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $folder . $namaBaru)) {
                $namaBaru = null;
                $error    = 'Foto gagal disimpan. Pastikan folder uploads/barang ada.';
            }
        }
    }

    if ($error === '') {
        $params = [
            ':gudang'  => $idGudang,
            ':pemasok' => $idPemasok !== 0 ? $idPemasok : null,
            ':kode'    => $data['kode_barang'],
            ':nama'    => $data['nama_barang'],
            ':satuan'  => $data['satuan'],
            ':stok'    => $stok,
            ':foto'    => $namaBaru ?? ($fotoLama !== '' ? $fotoLama : null),
        ];
        try {
            $params[':id'] = $id;
            $stmt = $pdo->prepare(
                'UPDATE barang
                 SET id_gudang = :gudang, id_pemasok = :pemasok, kode_barang = :kode,
                     nama_barang = :nama, satuan = :satuan, stok = :stok, foto_barang = :foto
                 WHERE id_barang = :id'
            );
            $stmt->execute($params);

            // Foto lama dihapus setelah data baru berhasil disimpan
            if ($namaBaru !== null && $fotoLama !== '' && is_file($folder . basename($fotoLama))) {
                unlink($folder . basename($fotoLama));
            }
            $_SESSION['flash_success'] = 'Barang berhasil diperbarui.';
            header('Location: ' . BASE_URL . '/modules/master/barang/index.php');
            exit;
        } catch (PDOException $ex) {
            // Data gagal disimpan, jadi foto yang baru diupload dibuang
            if ($namaBaru !== null && is_file($folder . $namaBaru)) {
                unlink($folder . $namaBaru);
            }
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $error = 'Kode barang sudah dipakai, gunakan kode lain.';
        }
    }
}

$pageTitle = 'Edit Barang - Sistem Informasi Logistik';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="page-head">
    <h1 class="page-title">Edit Barang</h1>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 560px;">
    <div class="card-pad">
        <form method="POST" action="<?= BASE_URL ?>/modules/master/barang/edit.php?id=<?= $id ?>" enctype="multipart/form-data">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="kode_barang" class="form-label">Kode Barang</label>
                <input id="kode_barang" name="kode_barang" class="form-input" type="text" maxlength="30" required value="<?= e((string) $data['kode_barang']) ?>">
            </div>
            <div class="form-group">
                <label for="nama_barang" class="form-label">Nama Barang</label>
                <input id="nama_barang" name="nama_barang" class="form-input" type="text" maxlength="120" required value="<?= e((string) $data['nama_barang']) ?>">
            </div>
            <div class="form-group">
                <label for="id_gudang" class="form-label">Gudang</label>
                <select id="id_gudang" name="id_gudang" class="form-input" required>
                    <option value="">Pilih gudang</option>
                    <?php foreach ($gudangList as $item): ?>
                        <option value="<?= (int) $item['id_gudang'] ?>" <?= (int) $data['id_gudang'] === (int) $item['id_gudang'] ? 'selected' : '' ?>><?= e($item['nama_gudang']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="id_pemasok" class="form-label">Pemasok (opsional)</label>
                <select id="id_pemasok" name="id_pemasok" class="form-input">
                    <option value="">Tanpa pemasok</option>
                    <?php foreach ($pemasokList as $item): ?>
                        <option value="<?= (int) $item['id_pemasok'] ?>" <?= (int) $data['id_pemasok'] === (int) $item['id_pemasok'] ? 'selected' : '' ?>><?= e($item['nama_pemasok']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="satuan" class="form-label">Satuan</label>
                <input id="satuan" name="satuan" class="form-input" type="text" maxlength="25" required value="<?= e((string) $data['satuan']) ?>">
            </div>
            <div class="form-group">
                <label for="stok" class="form-label">Stok</label>
                <input id="stok" name="stok" class="form-input" type="number" min="0" step="1" required value="<?= e((string) $data['stok']) ?>">
            </div>
            <div class="form-group upload-box">
                <label for="foto_barang" class="form-label">Foto Barang (opsional, JPG/PNG/WEBP, maks. 2 MB)</label>
                <?php if (!empty($data['foto_barang'])): ?>
                    <img src="<?= BASE_URL ?>/uploads/barang/<?= e($data['foto_barang']) ?>" alt="Foto saat ini" style="max-width: 120px; display: block; margin-bottom: 0.5rem;">
                <?php endif; ?>
                <input type="file" id="foto_barang" name="foto_barang" accept="image/jpeg,image/png,image/webp">
            </div>

            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/modules/master/barang/index.php">Batal</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
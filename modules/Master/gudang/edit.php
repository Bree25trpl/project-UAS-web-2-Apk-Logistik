<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
requireRole(['admin', 'gudang']);

// ID diambil dari URL, lalu dipastikan datanya ada
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT kode_gudang, nama_gudang, lokasi FROM gudang WHERE id_gudang = :id');
$stmt->execute([':id' => $id]);
$data = $stmt->fetch();

if (!$data) {
    $_SESSION['flash_error'] = 'Data gudang tidak ditemukan.';
    header('Location: ' . BASE_URL . '/modules/master/gudang/index.php');
    exit;
}

$data['lokasi'] = $data['lokasi'] ?? '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    cekCsrfToken();

    foreach (['kode_gudang', 'nama_gudang', 'lokasi'] as $field) {
        $data[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }

    if ($data['kode_gudang'] === '' || $data['nama_gudang'] === '') {
        $error = 'Kode dan nama gudang wajib diisi.';
    } elseif (mb_strlen($data['kode_gudang']) > 20) {
        $error = 'Kode gudang maksimal 20 karakter.';
    } elseif (mb_strlen($data['nama_gudang']) > 120) {
        $error = 'Nama gudang maksimal 120 karakter.';
    } elseif (mb_strlen($data['lokasi']) > 150) {
        $error = 'Lokasi maksimal 150 karakter.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'UPDATE gudang
                 SET kode_gudang = :kode, nama_gudang = :nama, lokasi = :lokasi
                 WHERE id_gudang = :id'
            );
            $stmt->execute([
                ':kode'   => $data['kode_gudang'],
                ':nama'   => $data['nama_gudang'],
                ':lokasi' => $data['lokasi'] !== '' ? $data['lokasi'] : null,
                ':id'     => $id,
            ]);
            $_SESSION['flash_success'] = 'Gudang berhasil diperbarui.';
            header('Location: ' . BASE_URL . '/modules/master/gudang/index.php');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $error = 'Kode gudang sudah dipakai, gunakan kode lain.';
        }
    }
}

$pageTitle = 'Edit Gudang - Sistem Informasi Logistik';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="page-head">
    <h1 class="page-title">Edit Gudang</h1>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 560px;">
    <div class="card-pad">
        <form method="POST" action="<?= BASE_URL ?>/modules/master/gudang/edit.php?id=<?= $id ?>">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="kode_gudang" class="form-label">Kode Gudang</label>
                <input type="text" id="kode_gudang" name="kode_gudang" class="form-input" maxlength="20" value="<?= e($data['kode_gudang']) ?>" required>
            </div>
            <div class="form-group">
                <label for="nama_gudang" class="form-label">Nama Gudang</label>
                <input type="text" id="nama_gudang" name="nama_gudang" class="form-input" maxlength="120" value="<?= e($data['nama_gudang']) ?>" required>
            </div>
            <div class="form-group">
                <label for="lokasi" class="form-label">Lokasi (opsional)</label>
                <input type="text" id="lokasi" name="lokasi" class="form-input" maxlength="150" value="<?= e($data['lokasi']) ?>">
            </div>

            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/modules/master/gudang/index.php">Batal</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>

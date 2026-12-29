<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
requireRole(['admin', 'gudang']);

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT nama_pemasok, kontak, alamat FROM pemasok WHERE id_pemasok = :id');
$stmt->execute([':id' => $id]);
$data = $stmt->fetch();

if (!$data) {
    $_SESSION['flash_error'] = 'Data pemasok tidak ditemukan.';
    header('Location: ' . BASE_URL . '/modules/master/pemasok/index.php');
    exit;
}
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    cekCsrfToken();

    foreach (['nama_pemasok', 'kontak', 'alamat'] as $field) {
        $data[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }

    if ($data['nama_pemasok'] === '') {
        $error = 'Nama pemasok wajib diisi.';
    } elseif (mb_strlen($data['nama_pemasok']) > 120) {
        $error = 'Nama pemasok maksimal 120 karakter.';
    } elseif (mb_strlen($data['kontak']) > 100) {
        $error = 'Kontak maksimal 100 karakter.';
    } elseif (strlen($data['alamat']) > 65535) {
        $error = 'Alamat terlalu panjang.';
    } else {
        $params = [
            ':nama'   => $data['nama_pemasok'],
            ':kontak' => $data['kontak'] !== '' ? $data['kontak'] : null,
            ':alamat' => $data['alamat'] !== '' ? $data['alamat'] : null,
        ];
        $params[':id'] = $id;
        $stmt = $pdo->prepare('UPDATE pemasok SET nama_pemasok = :nama, kontak = :kontak, alamat = :alamat WHERE id_pemasok = :id');
        $stmt->execute($params);
        $_SESSION['flash_success'] = 'Pemasok berhasil diperbarui.';
        header('Location: ' . BASE_URL . '/modules/master/pemasok/index.php');
        exit;
    }
}

$pageTitle = 'Edit Pemasok - Sistem Informasi Logistik';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="page-head">
    <h1 class="page-title">Edit Pemasok</h1>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 560px;">
    <div class="card-pad">
        <form method="POST" action="<?= BASE_URL ?>/modules/master/pemasok/edit.php?id=<?= $id ?>">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="nama_pemasok" class="form-label">Nama Pemasok</label>
                <input id="nama_pemasok" name="nama_pemasok" class="form-input" type="text" maxlength="120" required value="<?= e((string) $data['nama_pemasok']) ?>">
            </div>
            <div class="form-group">
                <label for="kontak" class="form-label">Kontak (opsional)</label>
                <input id="kontak" name="kontak" class="form-input" type="text" maxlength="100" value="<?= e((string) $data['kontak']) ?>">
            </div>
            <div class="form-group">
                <label for="alamat" class="form-label">Alamat (opsional)</label>
                <textarea id="alamat" name="alamat" class="form-input" rows="3"><?= e($data['alamat']) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/modules/master/pemasok/index.php">Batal</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>

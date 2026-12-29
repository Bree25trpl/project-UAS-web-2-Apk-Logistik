<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';

$indexUrl = BASE_URL . '/modules/master/barang/index.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ' . $indexUrl);
    exit;
}

requireRole(['admin', 'gudang']);
cekCsrfToken();

$id = (int) ($_POST['id_barang'] ?? 0);

try {
    // Nama foto dicatat dulu sebelum datanya dihapus
    $stmt = $pdo->prepare('SELECT foto_barang FROM barang WHERE id_barang = :id');
    $stmt->execute([':id' => $id]);
    $foto = (string) $stmt->fetchColumn();

    $stmt = $pdo->prepare('DELETE FROM barang WHERE id_barang = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        $path = __DIR__ . '/../../../uploads/barang/' . basename($foto);
        if ($foto !== '' && is_file($path)) {
            unlink($path);
        }
        $_SESSION['flash_success'] = 'Barang berhasil dihapus.';
    } else {
        $_SESSION['flash_error'] = 'Data barang tidak ditemukan.';
    }
} catch (PDOException $ex) {
    if ($ex->getCode() !== '23000') {
        throw $ex;
    }
    $_SESSION['flash_error'] = 'Barang tidak bisa dihapus karena masih dipakai di data permintaan.';
}

header('Location: ' . $indexUrl);
exit;

<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';

$indexUrl = BASE_URL . '/modules/master/pemasok/index.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ' . $indexUrl);
    exit;
}

requireRole(['admin', 'gudang']);
cekCsrfToken();

$id = (int) ($_POST['id_pemasok'] ?? 0);

try {
    $stmt = $pdo->prepare('DELETE FROM pemasok WHERE id_pemasok = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['flash_success'] = 'Pemasok berhasil dihapus.';
    } else {
        $_SESSION['flash_error'] = 'Data pemasok tidak ditemukan.';
    }
} catch (PDOException $ex) {
    if ($ex->getCode() !== '23000') {
        throw $ex;
    }
    $_SESSION['flash_error'] = 'Pemasok tidak bisa dihapus karena masih dipakai data lain.';
}

header('Location: ' . $indexUrl);
exit;

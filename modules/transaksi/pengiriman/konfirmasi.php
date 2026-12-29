<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';

requireRole(['admin', 'cabang']);

$redirectUrl = BASE_URL . '/modules/transaksi/pengiriman/index.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectUrl);
    exit;
}

cekCsrfToken();

$role = (string) ($_SESSION['role'] ?? '');
$userId = (int) ($_SESSION['user_id'] ?? 0);
$idPengiriman = filter_var($_POST['id_pengiriman'] ?? 0, FILTER_VALIDATE_INT);

if ($idPengiriman === false || $idPengiriman <= 0) {
    $_SESSION['flash_error'] = 'ID pengiriman tidak valid.';
    header('Location: ' . $redirectUrl);
    exit;
}

$sql = "
    UPDATE pengiriman k
    INNER JOIN permintaan p ON p.id_permintaan = k.id_permintaan
    SET k.status = 'diterima'
    WHERE k.id_pengiriman = :id_pengiriman
      AND k.status = 'dikirim'
";
$params = [':id_pengiriman' => $idPengiriman];

if ($role === 'cabang') {
    $sql .= ' AND p.diminta_oleh = :uid';
    $params[':uid'] = $userId;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

if ($stmt->rowCount() === 0) {
    $_SESSION['flash_error'] = 'Pengiriman tidak ditemukan, bukan milik cabang Anda, atau sudah dikonfirmasi.';
    header('Location: ' . $redirectUrl);
    exit;
}

$_SESSION['flash_success'] = 'Penerimaan barang berhasil dikonfirmasi (status: diterima).';
header('Location: ' . $redirectUrl);
exit;

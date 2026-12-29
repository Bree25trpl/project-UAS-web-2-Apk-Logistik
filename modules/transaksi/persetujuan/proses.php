<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';

requireRole(['admin']);

$redirectUrl = BASE_URL . '/modules/transaksi/persetujuan/index.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectUrl);
    exit;
}

cekCsrfToken();

$idPermintaan = filter_var($_POST['id_permintaan'] ?? 0, FILTER_VALIDATE_INT);
$aksi = (string) ($_POST['aksi'] ?? '');

if ($idPermintaan === false || $idPermintaan <= 0) {
    $_SESSION['flash_error'] = 'ID permintaan tidak valid.';
    header('Location: ' . $redirectUrl);
    exit;
}

if (!in_array($aksi, ['disetujui', 'ditolak'], true)) {
    $_SESSION['flash_error'] = 'Aksi persetujuan tidak valid.';
    header('Location: ' . $redirectUrl);
    exit;
}

$stmt = $pdo->prepare("
    UPDATE permintaan
    SET status = :status_baru
    WHERE id_permintaan = :id_permintaan
      AND status = 'menunggu'
");
$stmt->execute([
    ':status_baru' => $aksi,
    ':id_permintaan' => $idPermintaan,
]);

if ($stmt->rowCount() === 0) {
    $_SESSION['flash_error'] = 'Permintaan tidak ditemukan atau sudah diproses sebelumnya.';
    header('Location: ' . $redirectUrl);
    exit;
}

$_SESSION['flash_success'] = $aksi === 'disetujui'
    ? 'Permintaan barang berhasil disetujui.'
    : 'Permintaan barang berhasil ditolak.';

header('Location: ' . $redirectUrl);
exit;

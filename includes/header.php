<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/session.php';

if (empty($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$pageTitle = $pageTitle ?? 'Sistem Informasi Logistik';
$namaUser  = (string) ($_SESSION['user']['nama_lengkap'] ?? '');
$roleUser  = (string) ($_SESSION['user']['role'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark px-3">
        <a class="navbar-brand fw-semibold" href="<?= BASE_URL ?>/modules/dashboard/index.php">
            Apk Logistik
        </a>
        <div class="ms-auto d-flex align-items-center gap-3 text-white small">
            <span>
                <?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?>
                <span class="badge bg-secondary text-uppercase ms-1">
                    <?= htmlspecialchars($roleUser, ENT_QUOTES, 'UTF-8') ?>
                </span>
            </span>
            <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline-light btn-sm">
                Logout
            </a>
        </div>
    </nav>
    <div class="d-flex min-vh-100">

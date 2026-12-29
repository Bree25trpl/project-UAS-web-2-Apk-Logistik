<?php

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/csrf.php';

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
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=3">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="<?= BASE_URL ?>/modules/dashboard/index.php">
            <span class="icon-circle icon-sm">LG</span>
            <span>Apk Logistik</span>
        </a>
        <div class="topbar-user">
            <span><?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="badge badge-soft"><?= htmlspecialchars($roleUser, ENT_QUOTES, 'UTF-8') ?></span>
            <form method="POST" action="<?= BASE_URL ?>/auth/logout.php" style="margin: 0;">
                <?= csrfField() ?>
                <button type="submit" class="btn btn-outline">Logout</button>
            </form>
        </div>
    </header>
    <div class="app-shell">

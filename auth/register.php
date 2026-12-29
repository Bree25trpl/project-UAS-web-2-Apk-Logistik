<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';

if (!empty($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
}

$error       = '';
$success     = '';
$namaLengkap = '';
$username    = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    cekCsrfToken();

    $namaLengkap = trim((string) ($_POST['nama_lengkap'] ?? ''));
    $username    = trim((string) ($_POST['username'] ?? ''));
    $password    = (string) ($_POST['password'] ?? '');
    $konfirmasi  = (string) ($_POST['konfirmasi_password'] ?? '');

    if ($namaLengkap === '' || $username === '' || $password === '' || $konfirmasi === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{4,60}$/', $username)) {
        $error = 'Username harus 4-60 karakter (huruf, angka, atau garis bawah).';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $cek = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $cek->execute([':username' => $username]);

        if ($cek->fetch()) {
            $error = 'Username sudah digunakan, silakan pilih yang lain.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO users (nama_lengkap, username, password, role)
                 VALUES (:nama_lengkap, :username, :password, :role)'
            );
            $stmt->execute([
                ':nama_lengkap' => $namaLengkap,
                ':username'     => $username,
                ':password'     => password_hash($password, PASSWORD_DEFAULT),
                ':role'         => 'cabang',
            ]);

            $success     = 'Akun berhasil dibuat. Silakan login.';
            $namaLengkap = '';
            $username    = '';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrasi - Sistem Informasi Logistik</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=3">
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <span class="icon-circle">LG</span>
            <h1 class="auth-title">Daftar Akun Logistik</h1>
            <p class="auth-subtitle">
                <span class="badge badge-soft">Role otomatis: cabang</span>
            </p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                <input
                    type="text"
                    id="nama_lengkap"
                    name="nama_lengkap"
                    class="form-input"
                    maxlength="120"
                    value="<?= htmlspecialchars($namaLengkap, ENT_QUOTES, 'UTF-8') ?>"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="username" class="form-label">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-input"
                    minlength="4"
                    maxlength="60"
                    value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-input"
                    minlength="6"
                    required
                >
            </div>

            <div class="form-group">
                <label for="konfirmasi_password" class="form-label">Konfirmasi Password</label>
                <input
                    type="password"
                    id="konfirmasi_password"
                    name="konfirmasi_password"
                    class="form-input"
                    minlength="6"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-block">Daftar</button>
        </form>

        <p class="auth-footer">
            Sudah punya akun?
            <a class="auth-link" href="<?= BASE_URL ?>/auth/login.php">Masuk di sini</a>
        </p>
    </div>
</body>
</html>

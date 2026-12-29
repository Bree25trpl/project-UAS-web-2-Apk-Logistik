<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
}

$error    = '';
$username = '';
$info     = isset($_GET['timeout']) ? 'Sesi berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.' : '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    cekCsrfToken();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, nama_lengkap, username, password, role
             FROM users
             WHERE username = :username
             LIMIT 1'
        );
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id']       = (int) $user['id'];
            $_SESSION['role']          = $user['role'];
            $_SESSION['last_activity'] = time();
            $_SESSION['user']          = [
                'id'           => (int) $user['id'],
                'nama_lengkap' => $user['nama_lengkap'],
                'username'     => $user['username'],
                'role'         => $user['role'],
            ];

            session_write_close();
            header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
            exit;
        }

        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Sistem Informasi Logistik</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=3">
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <span class="icon-circle">LG</span>
            <h1 class="auth-title">Sistem Informasi Logistik</h1>
            <p class="auth-subtitle">Masuk untuk mengelola data logistik</p>
        </div>

        <?php if ($info !== ''): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($info, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="username" class="form-label">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-input"
                    maxlength="60"
                    value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-input"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-block">Masuk</button>
        </form>

        <p class="auth-footer">
            Belum punya akun?
            <a class="auth-link" href="<?= BASE_URL ?>/auth/register.php">Daftar di sini</a>
        </p>
    </div>
</body>
</html>

<?php

declare(strict_types=1);

$rootDir = dirname(__DIR__);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';

$appConfigPath = $rootDir . '/config/app.php';
if (is_file($appConfigPath)) {
    require_once $appConfigPath;
}

$baseUrl  = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '/project-UAS-web-2-Apk-Logistik';
$loginUrl = $baseUrl . '/auth/login.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ' . $loginUrl);
    exit;
}

// 2. Fitur Inactivity Timeout (30 menit = 1800 detik)
$timeoutDuration = 1800;
if (isset($_SESSION['last_activity'])) {
    $elapsedTime = time() - (int) $_SESSION['last_activity'];
    if ($elapsedTime >= $timeoutDuration) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }
        session_destroy();
        header('Location: ' . $loginUrl . '?timeout=1');
        exit;
    }
}

// 3. Perbarui waktu aktivitas terakhir
$_SESSION['last_activity'] = time();

/**
 * Validasi hak akses role (admin, gudang, cabang).
 */
function requireRole(array $allowedRoles): void
{
    $role = $_SESSION['role'] ?? ($_SESSION['user']['role'] ?? '');
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        exit('403 - Akses ditolak untuk peran Anda.');
    }
}

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

<?php
// includes/sidebar.php
require_once __DIR__ . '/session.php';

$appConfig = dirname(__DIR__) . '/config/app.php';
if (is_file($appConfig)) {
    require_once $appConfig;
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

$baseUrl    = defined('BASE_URL') ? BASE_URL : '/project-UAS-web-2-Apk-Logistik';
$role       = $_SESSION['user']['role'] ?? '';
$currentUri = $_SERVER['REQUEST_URI'] ?? '';

function nav_active(string $needle, string $uri): string
{
    return str_contains($uri, $needle) ? 'active fw-semibold' : 'link-dark';
}
?>
<aside class="col-md-3 col-lg-2 bg-white border-end min-vh-100 p-3">
    <div class="small text-uppercase text-muted fw-bold mb-2 px-2">Menu Navigasi</div>
    <ul class="nav nav-pills flex-column gap-1">
        <li class="nav-item">
            <a class="nav-link <?= nav_active('/modules/dashboard/', $currentUri) ?>"
                href="<?= e($baseUrl) ?>/modules/dashboard/index.php">
                Dashboard
            </a>
        </li>

        <?php if ($role === 'admin'): ?>
            <li class="nav-item mt-3 small text-uppercase text-muted fw-bold px-2">Master Data</li>
            <li class="nav-item">
                <a class="nav-link <?= nav_active('/modules/master/gudang/', $currentUri) ?>"
                    href="<?= e($baseUrl) ?>/modules/master/gudang/index.php">
                    Manajemen Gudang
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= nav_active('/modules/master/pemasok/', $currentUri) ?>"
                    href="<?= e($baseUrl) ?>/modules/master/pemasok/index.php">
                    Manajemen Pemasok
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= nav_active('/modules/master/barang/', $currentUri) ?>"
                    href="<?= e($baseUrl) ?>/modules/master/barang/index.php">
                    Manajemen Barang
                </a>
            </li>
        <?php endif; ?>

        <li class="nav-item mt-3 small text-uppercase text-muted fw-bold px-2">Transaksi</li>
        <?php if (in_array($role, ['admin', 'cabang'], true)): ?>
            <li class="nav-item">
                <a class="nav-link <?= nav_active('/modules/transaksi/permintaan/', $currentUri) ?>"
                    href="<?= e($baseUrl) ?>/modules/transaksi/permintaan/index.php">
                    Permintaan Barang
                </a>
            </li>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link <?= nav_active('/modules/transaksi/persetujuan/', $currentUri) ?>"
                    href="<?= e($baseUrl) ?>/modules/transaksi/persetujuan/index.php">
                    Persetujuan
                </a>
            </li>
        <?php endif; ?>

        <?php if (in_array($role, ['admin', 'gudang', 'cabang'], true)): ?>
            <li class="nav-item">
                <a class="nav-link <?= nav_active('/modules/transaksi/pengiriman/', $currentUri) ?>"
                    href="<?= e($baseUrl) ?>/modules/transaksi/pengiriman/index.php">
                    Pengiriman &amp; Bukti
                </a>
            </li>
        <?php endif; ?>
    </ul>
</aside>
<main class="col-md-9 col-lg-10 p-4">
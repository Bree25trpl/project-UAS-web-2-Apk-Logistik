<?php

declare(strict_types=1);

$role       = (string) ($_SESSION['user']['role'] ?? '');
$currentUri = (string) ($_SERVER['REQUEST_URI'] ?? '');

$isActive = static function (string $needle) use ($currentUri): string {
    return strpos($currentUri, $needle) !== false ? 'active' : '';
};
?>
<aside class="sidebar">
    <ul class="sidebar-nav">
        <li>
            <a class="sidebar-link <?= $isActive('/modules/dashboard') ?>" href="<?= BASE_URL ?>/modules/dashboard/index.php">
                Dashboard
            </a>
        </li>

        <?php if (in_array($role, ['admin', 'gudang'], true)): ?>
            <li class="sidebar-label">Data Master</li>
            <li>
                <a class="sidebar-link <?= $isActive('/modules/master/gudang') ?>" href="<?= BASE_URL ?>/modules/master/gudang/index.php">
                    Gudang
                </a>
            </li>
            <li>
                <a class="sidebar-link <?= $isActive('/modules/master/pemasok') ?>" href="<?= BASE_URL ?>/modules/master/pemasok/index.php">
                    Pemasok
                </a>
            </li>
            <li>
                <a class="sidebar-link <?= $isActive('/modules/master/barang') ?>" href="<?= BASE_URL ?>/modules/master/barang/index.php">
                    Barang
                </a>
            </li>
        <?php endif; ?>

        <li class="sidebar-label">Transaksi</li>
        <?php if (in_array($role, ['admin', 'cabang'], true)): ?>
            <li>
                <a class="sidebar-link <?= $isActive('/modules/transaksi/permintaan') ?>" href="<?= BASE_URL ?>/modules/transaksi/permintaan/index.php">
                    Permintaan Barang
                </a>
            </li>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
            <li>
                <a class="sidebar-link <?= $isActive('/modules/transaksi/persetujuan') ?>" href="<?= BASE_URL ?>/modules/transaksi/persetujuan/index.php">
                    Persetujuan
                </a>
            </li>
        <?php endif; ?>

        <li>
            <a class="sidebar-link <?= $isActive('/modules/transaksi/pengiriman') ?>" href="<?= BASE_URL ?>/modules/transaksi/pengiriman/index.php">
                Pengiriman
            </a>
        </li>
    </ul>
</aside>
<main class="main-content">

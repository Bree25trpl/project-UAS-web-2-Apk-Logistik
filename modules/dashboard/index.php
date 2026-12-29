<?php

declare(strict_types=1);

$pageTitle = 'Dashboard - Sistem Informasi Logistik';

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';

$jumlahGudang     = (int) $pdo->query('SELECT COUNT(*) FROM gudang')->fetchColumn();
$jumlahBarang     = (int) $pdo->query('SELECT COUNT(*) FROM barang')->fetchColumn();
$jumlahPermintaan = (int) $pdo->query('SELECT COUNT(*) FROM permintaan')->fetchColumn();
$jumlahPengiriman = (int) $pdo->query('SELECT COUNT(*) FROM pengiriman')->fetchColumn();

$statusCounts = [
    'menunggu'  => 0,
    'disetujui' => 0,
    'ditolak'   => 0,
];
$stmtStatus = $pdo->query('SELECT status, COUNT(*) AS total FROM permintaan GROUP BY status');
foreach ($stmtStatus->fetchAll() as $item) {
    if (isset($statusCounts[$item['status']])) {
        $statusCounts[$item['status']] = (int) $item['total'];
    }
}
$maxStatus = max(1, max($statusCounts));

$stmtTerbaru = $pdo->query(
    'SELECT p.no_permintaan, g.nama_gudang, b.nama_barang, p.jumlah_minta, p.status
     FROM permintaan p
     JOIN gudang g ON g.id_gudang = p.id_gudang_tujuan
     JOIN barang b ON b.id_barang = p.id_barang
     ORDER BY p.created_at DESC
     LIMIT 5'
);
$permintaanTerbaru = $stmtTerbaru->fetchAll();

$badgeStatus = [
    'menunggu'  => 'badge-menunggu',
    'disetujui' => 'badge-disetujui',
    'ditolak'   => 'badge-ditolak',
];

$namaUser = (string) ($_SESSION['user']['nama_lengkap'] ?? '');
$roleUser = (string) ($_SESSION['user']['role'] ?? '');
?>

<div class="page-head">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">
            Selamat datang, <?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?>
            (<?= htmlspecialchars($roleUser, ENT_QUOTES, 'UTF-8') ?>)
        </p>
    </div>
</div>

<div class="kpi-grid">
    <div class="card kpi-card">
        <span class="icon-circle">GD</span>
        <div>
            <div class="kpi-label">Total Gudang</div>
            <div class="kpi-value"><?= $jumlahGudang ?></div>
        </div>
    </div>

    <div class="card kpi-card">
        <span class="icon-circle">BR</span>
        <div>
            <div class="kpi-label">Total Barang</div>
            <div class="kpi-value"><?= $jumlahBarang ?></div>
        </div>
    </div>

    <div class="card kpi-card">
        <span class="icon-circle">PM</span>
        <div>
            <div class="kpi-label">Total Permintaan</div>
            <div class="kpi-value"><?= $jumlahPermintaan ?></div>
        </div>
    </div>

    <div class="card kpi-card">
        <span class="icon-circle">PG</span>
        <div>
            <div class="kpi-label">Total Pengiriman</div>
            <div class="kpi-value"><?= $jumlahPengiriman ?></div>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="card">
        <div class="card-head">Permintaan Barang Terbaru</div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. Permintaan</th>
                        <th>Gudang Tujuan</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($permintaanTerbaru)): ?>
                        <tr>
                            <td colspan="5" class="empty-cell">
                                Belum ada data permintaan barang.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($permintaanTerbaru as $row): ?>
                            <?php $badge = $badgeStatus[$row['status']] ?? 'badge-soft'; ?>
                            <tr>
                                <td><?= htmlspecialchars($row['no_permintaan'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['nama_gudang'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $row['jumlah_minta'] ?></td>
                                <td>
                                    <span class="badge <?= $badge ?>">
                                        <?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">Ringkasan Status Permintaan</div>
        <div class="card-pad">
            <?php foreach ($statusCounts as $label => $total): ?>
                <?php $persen = (int) round(($total / $maxStatus) * 100); ?>
                <div class="bar-item">
                    <div class="bar-meta">
                        <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                        <strong><?= $total ?></strong>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill" style="width: <?= $persen ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

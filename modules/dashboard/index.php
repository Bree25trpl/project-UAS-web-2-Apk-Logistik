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

$stmtTerbaru = $pdo->query(
    'SELECT p.no_permintaan, g.nama_gudang, b.nama_barang, p.jumlah_minta, p.status, p.created_at
     FROM permintaan p
     JOIN gudang g ON g.id_gudang = p.id_gudang_tujuan
     JOIN barang b ON b.id_barang = p.id_barang
     ORDER BY p.created_at DESC
     LIMIT 5'
);
$permintaanTerbaru = $stmtTerbaru->fetchAll();

$badgeStatus = [
    'menunggu'  => 'warning text-dark',
    'disetujui' => 'success',
    'ditolak'   => 'danger',
];

$namaUser = (string) ($_SESSION['user']['nama_lengkap'] ?? '');
$roleUser = (string) ($_SESSION['user']['role'] ?? '');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">Dashboard</h1>
        <p class="text-muted small mb-0">
            Selamat datang, <?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?>
            (<?= htmlspecialchars($roleUser, ENT_QUOTES, 'UTF-8') ?>)
        </p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Gudang</div>
                <div class="fs-3 fw-semibold mt-1"><?= $jumlahGudang ?></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Barang</div>
                <div class="fs-3 fw-semibold mt-1"><?= $jumlahBarang ?></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Permintaan</div>
                <div class="fs-3 fw-semibold mt-1"><?= $jumlahPermintaan ?></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Pengiriman</div>
                <div class="fs-3 fw-semibold mt-1"><?= $jumlahPengiriman ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">
        Permintaan Barang Terbaru
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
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
                        <td colspan="5" class="text-center text-muted py-4">
                            Belum ada data permintaan barang.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($permintaanTerbaru as $row): ?>
                        <?php $badge = $badgeStatus[$row['status']] ?? 'secondary'; ?>
                        <tr>
                            <td><?= htmlspecialchars($row['no_permintaan'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($row['nama_gudang'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $row['jumlah_minta'] ?></td>
                            <td>
                                <span class="badge bg-<?= $badge ?>">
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

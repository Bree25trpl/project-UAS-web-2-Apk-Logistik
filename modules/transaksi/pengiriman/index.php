<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';

requireRole(['admin', 'gudang', 'cabang']);

$role = (string) ($_SESSION['role'] ?? '');
$userId = (int) ($_SESSION['user_id'] ?? 0);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$whereParts = [];
$params = [];

if ($role === 'cabang') {
    $whereParts[] = 'p.diminta_oleh = :uid';
    $params[':uid'] = $userId;
}

if ($q !== '') {
    $whereParts[] = '(p.no_permintaan LIKE :q_no OR g.nama_gudang LIKE :q_gudang OR b.nama_barang LIKE :q_barang OR b.kode_barang LIKE :q_kode)';
    $like = '%' . $q . '%';
    $params[':q_no'] = $like;
    $params[':q_gudang'] = $like;
    $params[':q_barang'] = $like;
    $params[':q_kode'] = $like;
}

$whereSql = $whereParts !== [] ? 'WHERE ' . implode(' AND ', $whereParts) : '';

$countSql = "
    SELECT COUNT(*)
    FROM pengiriman k
    INNER JOIN permintaan p ON p.id_permintaan = k.id_permintaan
    INNER JOIN gudang g ON g.id_gudang = p.id_gudang_tujuan
    INNER JOIN barang b ON b.id_barang = p.id_barang
    {$whereSql}
";
$stmtCount = $pdo->prepare($countSql);
$stmtCount->execute($params);
$totalRows = (int) $stmtCount->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$dataSql = "
    SELECT
        k.id_pengiriman,
        k.id_permintaan,
        k.tanggal_kirim,
        k.jumlah_kirim,
        k.bukti_foto,
        k.status,
        p.no_permintaan,
        p.jumlah_minta,
        p.diminta_oleh,
        g.kode_gudang,
        g.nama_gudang,
        b.kode_barang,
        b.nama_barang,
        b.satuan
    FROM pengiriman k
    INNER JOIN permintaan p ON p.id_permintaan = k.id_permintaan
    INNER JOIN gudang g ON g.id_gudang = p.id_gudang_tujuan
    INNER JOIN barang b ON b.id_barang = p.id_barang
    {$whereSql}
    ORDER BY k.tanggal_kirim DESC, k.id_pengiriman DESC
    LIMIT :limit OFFSET :offset
";
$stmtData = $pdo->prepare($dataSql);
foreach ($params as $key => $val) {
    $stmtData->bindValue($key, $val, $key === ':uid' ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmtData->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtData->execute();
$rows = $stmtData->fetchAll();

$pageTitle = 'Pengiriman Barang';

require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="page-head">
    <div>
        <h1 class="page-title">Pengiriman Barang</h1>
        <p class="page-subtitle">
            <?= $role === 'cabang'
                ? 'Pantau pengiriman barang dan konfirmasi penerimaan untuk permintaan cabang Anda.'
                : 'Daftar pengiriman barang beserta bukti foto dan status penerimaan.' ?>
        </p>
    </div>
    <?php if (in_array($role, ['admin', 'gudang'], true)): ?>
        <div>
            <a href="<?= e(BASE_URL) ?>/modules/transaksi/pengiriman/tambah.php" class="btn btn-primary">
                + Catat Pengiriman
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if ($flashSuccess !== null): ?>
    <div class="alert alert-success"><?= e((string) $flashSuccess) ?></div>
<?php endif; ?>

<?php if ($flashError !== null): ?>
    <div class="alert alert-error"><?= e((string) $flashError) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <form method="GET" action="<?= e(BASE_URL) ?>/modules/transaksi/pengiriman/index.php" class="form-group" style="display:flex;gap:8px;align-items:center;margin:0;">
            <input
                type="text"
                name="q"
                class="form-input"
                value="<?= e($q) ?>"
                placeholder="Cari no. permintaan, gudang, kode/nama barang..."
                aria-label="Cari pengiriman">
            <button type="submit" class="btn btn-outline">Cari</button>
            <?php if ($q !== ''): ?>
                <a href="<?= e(BASE_URL) ?>/modules/transaksi/pengiriman/index.php" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </form>
        <span class="badge badge-soft">Total: <?= $totalRows ?> data</span>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. Permintaan</th>
                    <th>Gudang Tujuan</th>
                    <th>Barang</th>
                    <th>Tanggal Kirim</th>
                    <th>Jumlah Kirim</th>
                    <th>Bukti Foto</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="9" class="empty-cell">Belum ada data pengiriman barang.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $idx => $row): ?>
                        <?php
                        $status = (string) $row['status'];
                        $badgeClass = $status === 'diterima' ? 'badge-disetujui' : 'badge-menunggu';
                        $buktiFoto = trim((string) ($row['bukti_foto'] ?? ''));
                        $bolehKonfirmasi = $status === 'dikirim'
                            && ($role === 'admin' || ($role === 'cabang' && (int) $row['diminta_oleh'] === $userId));
                        ?>
                        <tr>
                            <td><?= $offset + $idx + 1 ?></td>
                            <td><strong><?= e((string) $row['no_permintaan']) ?></strong></td>
                            <td><?= e((string) $row['kode_gudang']) ?> - <?= e((string) $row['nama_gudang']) ?></td>
                            <td><?= e((string) $row['kode_barang']) ?> - <?= e((string) $row['nama_barang']) ?></td>
                            <td><?= e((string) $row['tanggal_kirim']) ?></td>
                            <td><?= (int) $row['jumlah_kirim'] ?> <?= e((string) $row['satuan']) ?></td>
                            <td>
                                <?php if ($buktiFoto !== ''): ?>
                                    <a href="<?= e(BASE_URL) ?>/uploads/bukti_pengiriman/<?= e($buktiFoto) ?>" target="_blank" rel="noopener noreferrer">
                                        <img
                                            src="<?= e(BASE_URL) ?>/uploads/bukti_pengiriman/<?= e($buktiFoto) ?>"
                                            alt="Bukti pengiriman <?= e((string) $row['no_permintaan']) ?>"
                                            style="width:64px;height:48px;object-fit:cover;border-radius:6px;">
                                    </a>
                                <?php else: ?>
                                    <span class="badge badge-soft">Tidak ada</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= e($badgeClass) ?>"><?= e($status) ?></span></td>
                            <td>
                                <?php if ($bolehKonfirmasi): ?>
                                    <form method="POST" action="<?= e(BASE_URL) ?>/modules/transaksi/pengiriman/konfirmasi.php" style="margin:0;">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id_pengiriman" value="<?= (int) $row['id_pengiriman'] ?>">
                                        <button type="submit" class="btn btn-primary">Konfirmasi Terima</button>
                                    </form>
                                <?php elseif ($status === 'diterima'): ?>
                                    <span class="badge badge-soft">Diterima</span>
                                <?php else: ?>
                                    <span class="badge badge-soft">Menunggu Cabang</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="card-pad" style="display:flex;gap:8px;align-items:center;justify-content:flex-end;">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php
                $queryParams = ['page' => $p];
                if ($q !== '') {
                    $queryParams['q'] = $q;
                }
                $url = BASE_URL . '/modules/transaksi/pengiriman/index.php?' . http_build_query($queryParams);
                $btnClass = $p === $page ? 'btn-primary' : 'btn-outline';
                ?>
                <a href="<?= e($url) ?>" class="btn <?= e($btnClass) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
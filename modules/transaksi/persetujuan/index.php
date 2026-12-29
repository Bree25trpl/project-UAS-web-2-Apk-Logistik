<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';

requireRole(['admin']);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$whereParts = [];
$params = [];

if ($q !== '') {
    $whereParts[] = '(p.no_permintaan LIKE :q_no OR g.nama_gudang LIKE :q_gudang OR b.nama_barang LIKE :q_barang OR b.kode_barang LIKE :q_kode OR u.nama_lengkap LIKE :q_pemohon)';
    $like = '%' . $q . '%';
    $params[':q_no'] = $like;
    $params[':q_gudang'] = $like;
    $params[':q_barang'] = $like;
    $params[':q_kode'] = $like;
    $params[':q_pemohon'] = $like;
}

$whereSql = $whereParts !== [] ? 'WHERE ' . implode(' AND ', $whereParts) : '';

$countSql = "
    SELECT COUNT(*)
    FROM permintaan p
    INNER JOIN gudang g ON g.id_gudang = p.id_gudang_tujuan
    INNER JOIN barang b ON b.id_barang = p.id_barang
    LEFT JOIN users u ON u.id = p.diminta_oleh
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
        p.id_permintaan,
        p.no_permintaan,
        p.jumlah_minta,
        p.status,
        p.catatan,
        p.created_at,
        g.kode_gudang,
        g.nama_gudang,
        b.kode_barang,
        b.nama_barang,
        b.satuan,
        b.stok,
        u.nama_lengkap AS pemohon
    FROM permintaan p
    INNER JOIN gudang g ON g.id_gudang = p.id_gudang_tujuan
    INNER JOIN barang b ON b.id_barang = p.id_barang
    LEFT JOIN users u ON u.id = p.diminta_oleh
    {$whereSql}
    ORDER BY FIELD(p.status, 'menunggu', 'disetujui', 'ditolak'), p.created_at DESC, p.id_permintaan DESC
    LIMIT :limit OFFSET :offset
";
$stmtData = $pdo->prepare($dataSql);
foreach ($params as $key => $val) {
    $stmtData->bindValue($key, $val, PDO::PARAM_STR);
}
$stmtData->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtData->execute();
$rows = $stmtData->fetchAll();

$pageTitle = 'Persetujuan Permintaan';

require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="page-head">
    <div>
        <h1 class="page-title">Persetujuan Permintaan</h1>
        <p class="page-subtitle">Tinjau dan setujui atau tolak permintaan barang (status <strong>menunggu</strong> diprioritaskan).</p>
    </div>
</div>

<?php if ($flashSuccess !== null): ?>
    <div class="alert alert-success"><?= e((string) $flashSuccess) ?></div>
<?php endif; ?>

<?php if ($flashError !== null): ?>
    <div class="alert alert-error"><?= e((string) $flashError) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <form method="GET" action="<?= e(BASE_URL) ?>/modules/transaksi/persetujuan/index.php" class="form-group" style="display:flex;gap:8px;align-items:center;margin:0;">
            <input
                type="text"
                name="q"
                class="form-input"
                value="<?= e($q) ?>"
                placeholder="Cari no. permintaan, gudang, barang, pemohon..."
                aria-label="Cari permintaan">
            <button type="submit" class="btn btn-outline">Cari</button>
            <?php if ($q !== ''): ?>
                <a href="<?= e(BASE_URL) ?>/modules/transaksi/persetujuan/index.php" class="btn btn-outline">Reset</a>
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
                    <th>Barang &amp; Stok</th>
                    <th>Jumlah Minta</th>
                    <th>Pemohon</th>
                    <th>Status</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="9" class="empty-cell">Belum ada data permintaan untuk diproses.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $idx => $row): ?>
                        <?php
                        $status = (string) $row['status'];
                        $badgeClass = match ($status) {
                            'disetujui' => 'badge-disetujui',
                            'ditolak' => 'badge-ditolak',
                            default => 'badge-menunggu',
                        };
                        ?>
                        <tr>
                            <td><?= $offset + $idx + 1 ?></td>
                            <td><strong><?= e((string) $row['no_permintaan']) ?></strong></td>
                            <td><?= e((string) $row['kode_gudang']) ?> - <?= e((string) $row['nama_gudang']) ?></td>
                            <td>
                                <?= e((string) $row['kode_barang']) ?> - <?= e((string) $row['nama_barang']) ?><br>
                                <small>Stok: <?= (int) $row['stok'] ?> <?= e((string) $row['satuan']) ?></small>
                            </td>
                            <td><?= (int) $row['jumlah_minta'] ?> <?= e((string) $row['satuan']) ?></td>
                            <td><?= e((string) ($row['pemohon'] ?? '-')) ?></td>
                            <td><span class="badge <?= e($badgeClass) ?>"><?= e($status) ?></span></td>
                            <td><?= e((string) ($row['catatan'] ?? '-')) ?></td>
                            <td>
                                <?php if ($status === 'menunggu'): ?>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                        <form method="POST" action="<?= e(BASE_URL) ?>/modules/transaksi/persetujuan/proses.php" style="margin:0;">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="id_permintaan" value="<?= (int) $row['id_permintaan'] ?>">
                                            <input type="hidden" name="aksi" value="disetujui">
                                            <button type="submit" class="btn btn-primary">Setujui</button>
                                        </form>
                                        <form method="POST" action="<?= e(BASE_URL) ?>/modules/transaksi/persetujuan/proses.php" style="margin:0;">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="id_permintaan" value="<?= (int) $row['id_permintaan'] ?>">
                                            <input type="hidden" name="aksi" value="ditolak">
                                            <button type="submit" class="btn btn-outline">Tolak</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="badge badge-soft">Selesai</span>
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
                $url = BASE_URL . '/modules/transaksi/persetujuan/index.php?' . http_build_query($queryParams);
                $btnClass = $p === $page ? 'btn-primary' : 'btn-outline';
                ?>
                <a href="<?= e($url) ?>" class="btn <?= e($btnClass) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
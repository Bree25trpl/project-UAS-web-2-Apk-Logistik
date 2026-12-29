<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../config/app.php';
require_once __DIR__ . '/../../../config/koneksi.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
requireRole(['admin', 'gudang']);

// Ambil kata kunci dan nomor halaman dari URL
$q    = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where  = '';
$params = [];
if ($q !== '') {
    // Karakter % dan _ di-escape agar dicari sebagai teks biasa
    $like   = '%' . addcslashes($q, '%_\\') . '%';
    $where  = 'WHERE b.kode_barang LIKE :q1 OR b.nama_barang LIKE :q2 OR g.nama_gudang LIKE :q3 OR p.nama_pemasok LIKE :q4';
    $params = [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
}

// Hitung total data untuk paginasi
$stmt = $pdo->prepare("SELECT COUNT(*) FROM barang b
     JOIN gudang g ON g.id_gudang = b.id_gudang
     LEFT JOIN pemasok p ON p.id_pemasok = b.id_pemasok $where");
$stmt->execute($params);
$total      = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT b.id_barang, b.kode_barang, b.nama_barang, b.satuan, b.stok, b.foto_barang,
            g.nama_gudang, p.nama_pemasok
     FROM barang b
     JOIN gudang g ON g.id_gudang = b.id_gudang
     LEFT JOIN pemasok p ON p.id_pemasok = b.id_pemasok
     $where
     ORDER BY b.id_barang DESC
     LIMIT :limit OFFSET :offset"
);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

// Flash message: ditampilkan sekali lalu dihapus
$success = $_SESSION['flash_success'] ?? '';
$error   = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$pageUrl = static function (int $p) use ($q): string {
    return 'index.php?' . http_build_query(['q' => $q, 'page' => $p]);
};

$pageTitle = 'Data Barang - Sistem Informasi Logistik';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="page-head">
    <div>
        <h1 class="page-title">Data Barang</h1>
        <p class="page-subtitle"><?= $total ?> barang ditemukan</p>
    </div>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/modules/master/barang/tambah.php">Tambah barang</a>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-pad">
        <form method="GET" action="<?= BASE_URL ?>/modules/master/barang/index.php" style="display: flex; gap: 0.5rem;">
            <input type="search" name="q" class="form-input" value="<?= e($q) ?>" placeholder="Cari kode, nama, gudang, atau pemasok" aria-label="Cari barang">
            <button type="submit" class="btn btn-primary">Cari</button>
            <?php if ($q !== ''): ?>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/modules/master/barang/index.php">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Foto</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Gudang</th>
                    <th>Pemasok</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="8" class="empty-cell">
                            <?= $q !== '' ? 'Tidak ada barang yang cocok.' : 'Belum ada data barang.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($rows as $i => $row): ?>
                    <tr>
                        <td><?= $offset + $i + 1 ?></td>
                        <td>
                            <?php if (!empty($row['foto_barang'])): ?>
                                <img src="<?= BASE_URL ?>/uploads/barang/<?= e($row['foto_barang']) ?>" alt="Foto <?= e($row['nama_barang']) ?>" style="width: 48px; height: 48px; object-fit: cover; border-radius: 8px;">
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?= e($row['kode_barang']) ?></td>
                        <td><?= e($row['nama_barang']) ?></td>
                        <td><?= e($row['nama_gudang']) ?></td>
                        <td><?= e($row['nama_pemasok'] ?? '-') ?></td>
                        <td><?= (int) $row['stok'] ?> <?= e($row['satuan']) ?></td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                <a class="btn btn-outline" href="<?= BASE_URL ?>/modules/master/barang/edit.php?id=<?= (int) $row['id_barang'] ?>">Edit</a>
                                <form method="POST" action="<?= BASE_URL ?>/modules/master/barang/hapus.php" style="margin: 0;" onsubmit="return confirm('Hapus barang ini?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id_barang" value="<?= (int) $row['id_barang'] ?>">
                                    <button type="submit" class="btn btn-outline">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="card-pad" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <a class="btn <?= $p === $page ? 'btn-primary' : 'btn-outline' ?>" href="<?= e($pageUrl($p)) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>

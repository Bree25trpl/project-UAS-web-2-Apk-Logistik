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
    $where  = 'WHERE nama_pemasok LIKE :q1 OR kontak LIKE :q2 OR alamat LIKE :q3';
    $params = [':q1' => $like, ':q2' => $like, ':q3' => $like];
}

// Hitung total data untuk paginasi
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pemasok $where");
$stmt->execute($params);
$total      = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT id_pemasok, nama_pemasok, kontak, alamat
     FROM pemasok $where
     ORDER BY id_pemasok DESC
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

$pageTitle = 'Data Pemasok - Sistem Informasi Logistik';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="page-head">
    <div>
        <h1 class="page-title">Data Pemasok</h1>
        <p class="page-subtitle"><?= $total ?> pemasok ditemukan</p>
    </div>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/modules/master/pemasok/tambah.php">Tambah pemasok</a>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-pad">
        <form method="GET" action="<?= BASE_URL ?>/modules/master/pemasok/index.php" style="display: flex; gap: 0.5rem;">
            <input type="search" name="q" class="form-input" value="<?= e($q) ?>" placeholder="Cari nama, kontak, atau alamat" aria-label="Cari pemasok">
            <button type="submit" class="btn btn-primary">Cari</button>
            <?php if ($q !== ''): ?>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/modules/master/pemasok/index.php">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Pemasok</th>
                    <th>Kontak</th>
                    <th>Alamat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="5" class="empty-cell">
                            <?= $q !== '' ? 'Tidak ada pemasok yang cocok.' : 'Belum ada data pemasok.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($rows as $i => $row): ?>
                    <tr>
                        <td><?= $offset + $i + 1 ?></td>
                        <td><?= e($row['nama_pemasok']) ?></td>
                        <td><?= e($row['kontak'] ?? '-') ?></td>
                        <td><?= e($row['alamat'] ?? '-') ?></td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                <a class="btn btn-outline" href="<?= BASE_URL ?>/modules/master/pemasok/edit.php?id=<?= (int) $row['id_pemasok'] ?>">Edit</a>
                                <form method="POST" action="<?= BASE_URL ?>/modules/master/pemasok/hapus.php" style="margin: 0;" onsubmit="return confirm('Hapus pemasok ini?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id_pemasok" value="<?= (int) $row['id_pemasok'] ?>">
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

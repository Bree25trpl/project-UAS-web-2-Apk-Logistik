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
    $where  = 'WHERE kode_gudang LIKE :q1 OR nama_gudang LIKE :q2 OR lokasi LIKE :q3';
    $params = [':q1' => $like, ':q2' => $like, ':q3' => $like];
}

// Hitung total data untuk paginasi
$stmt = $pdo->prepare("SELECT COUNT(*) FROM gudang $where");
$stmt->execute($params);
$total      = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT id_gudang, kode_gudang, nama_gudang, lokasi
     FROM gudang $where
     ORDER BY id_gudang DESC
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

$pageTitle = 'Data Gudang - Sistem Informasi Logistik';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="page-head">
    <div>
        <h1 class="page-title">Data Gudang</h1>
        <p class="page-subtitle"><?= $total ?> gudang ditemukan</p>
    </div>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/modules/master/gudang/tambah.php">Tambah gudang</a>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-pad">
        <form method="GET" action="<?= BASE_URL ?>/modules/master/gudang/index.php" style="display: flex; gap: 0.5rem;">
            <input type="search" name="q" class="form-input" value="<?= e($q) ?>" placeholder="Cari kode, nama, atau lokasi" aria-label="Cari gudang">
            <button type="submit" class="btn btn-primary">Cari</button>
            <?php if ($q !== ''): ?>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/modules/master/gudang/index.php">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Gudang</th>
                    <th>Lokasi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="5" class="empty-cell">
                            <?= $q !== '' ? 'Tidak ada gudang yang cocok.' : 'Belum ada data gudang.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($rows as $i => $row): ?>
                    <tr>
                        <td><?= $offset + $i + 1 ?></td>
                        <td><?= e($row['kode_gudang']) ?></td>
                        <td><?= e($row['nama_gudang']) ?></td>
                        <td><?= e($row['lokasi'] ?? '-') ?></td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                <a class="btn btn-outline" href="<?= BASE_URL ?>/modules/master/gudang/edit.php?id=<?= (int) $row['id_gudang'] ?>">Edit</a>
                                <form method="POST" action="<?= BASE_URL ?>/modules/master/gudang/hapus.php" style="margin: 0;" onsubmit="return confirm('Hapus gudang ini?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id_gudang" value="<?= (int) $row['id_gudang'] ?>">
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

<?php
// ============================================================
// LOGIKA: Persiapan Data
// ============================================================

require_once 'config.php';
$pageTitle = 'Daftar Produk';

$search  = trim($_GET['search'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 5;

// ============================================================
// LOGIKA: Query Database
// ============================================================

try {
    $pdo = getPDO();

    $where  = '';
    $params = [];

    if ($search !== '') {
        $where          = 'WHERE name LIKE :search OR code LIKE :search';
        $params[':search'] = "%$search%";
    }

    $count = $pdo->prepare("SELECT COUNT(*) FROM products $where");
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));

    if ($page > $pages) $page = $pages;

    $offset = ($page - 1) * $perPage;

    $sql = "SELECT * FROM products $where ORDER BY id ASC LIMIT :lim OFFSET :off";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    setFlash('danger', 'Database error: ' . $e->getMessage());
    $products = [];
    $pages = 0;
}

$flash = getFlash();
?>

<?php include 'header.php'; ?>

<!-- ========================================================== -->
<!-- TAMPILAN: Flash Message -->
<!-- ========================================================== -->

<?php if ($flash): ?>
    <div class="alert alert-<?= esc($flash['type']) ?> alert-dismissible fade show">
        <?= esc($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- ========================================================== -->
<!-- TAMPILAN: Header & Pencarian -->
<!-- ========================================================== -->

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <h1 class="h4 mb-0"><i class="bi bi-box"></i> Daftar Produk</h1>
    <a href="tambah.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Tambah Produk</a>
</div>

<form method="GET" class="row g-2 mb-4">
    <div class="col-md-5 col-lg-4">
        <div class="input-group">
            <input
                type="text"
                class="form-control"
                name="search"
                placeholder="Cari nama / kode..."
                value="<?= esc($search) ?>"
            >
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            <?php if ($search !== ''): ?>
                <a href="index.php" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i></a>
            <?php endif; ?>
        </div>
    </div>
</form>

<!-- ========================================================== -->
<!-- TAMPILAN: Tabel Produk -->
<!-- ========================================================== -->

<?php if (empty($products)): ?>

    <div class="alert alert-info text-center">
        <i class="bi bi-inbox"></i>
        <?php if ($search !== ''): ?>
            Tidak ditemukan produk untuk "<?= esc($search) ?>".
        <?php else: ?>
            Belum ada produk. <a href="tambah.php" class="alert-link">Tambah produk pertama</a>.
        <?php endif; ?>
    </div>

<?php else: ?>

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark text-center">
                <tr>
                    <th style="width:50px;">No</th>
                    <th style="width:110px;">Kode</th>
                    <th class="text-start">Nama Produk</th>
                    <th style="width:130px;">Harga</th>
                    <th style="width:80px;">Stok</th>
                    <th style="width:270px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $i => $p): ?>
                <tr>
                    <td class="text-center text-muted"><?= $offset + $i + 1 ?></td>
                    <td><span class="badge bg-secondary"><?= esc($p['code']) ?></span></td>
                    <td><?= esc($p['name']) ?></td>
                    <td class="text-end">Rp <?= number_format((float) $p['price'], 0, ',', '.') ?></td>
                    <td class="text-center fw-bold <?= (int) $p['stock'] <= 0 ? 'text-danger' : 'text-success' ?>">
                        <?= (int) $p['stock'] ?>
                    </td>
                    <td class="text-center">
                        <a href="edit.php?id=<?= (int) $p['id'] ?>"
                           class="btn btn-sm btn-warning" title="Edit">
                            <i class="bi bi-pencil-square"></i> Edit
                        </a>
                        <a href="hapus.php?id=<?= (int) $p['id'] ?>"
                           class="btn btn-sm btn-danger" title="Hapus"
                           onclick="return confirm('Hapus produk &quot;<?= esc($p['name']) ?>&quot;?')">
                            <i class="bi bi-trash"></i> Hapus
                        </a>
                        <a href="update_stok.php?id=<?= (int) $p['id'] ?>&action=tambah"
                           class="btn btn-sm btn-success" title="Tambah Stok">
                            <i class="bi bi-plus-lg"></i> Stok
                        </a>
                        <a href="update_stok.php?id=<?= (int) $p['id'] ?>&action=kurang"
                           class="btn btn-sm btn-info text-white" title="Kurangi Stok">
                            <i class="bi bi-dash-lg"></i> Stok
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- ===== Pagination ===== -->
    <?php if ($pages > 1): ?>
    <nav>
        <ul class="pagination justify-content-center">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">&laquo;</a>
            </li>
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search) ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">&raquo;</a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>

    <div class="text-muted small">
        Menampilkan <?= count($products) ?> dari <?= $total ?> produk
    </div>

<?php endif; ?>

<?php include 'footer.php'; ?>

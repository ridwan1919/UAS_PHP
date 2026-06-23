<?php
// ============================================================
// LOGIKA: Persiapan
// ============================================================

require_once 'config.php';
$pageTitle = 'Edit Produk';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    setFlash('danger', 'ID produk tidak valid.');
    redirect('index.php');
}

// ============================================================
// LOGIKA: Proses Edit Produk
// ============================================================

try {
    $pdo  = getPDO();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name  = trim($_POST['name'] ?? '');
        $price = trim($_POST['price'] ?? '');

        $errors = [];

        // -- Validasi --
        if ($name === '') $errors[] = 'Nama produk wajib diisi.';
        elseif (strlen($name) > 100) $errors[] = 'Nama produk maksimal 100 karakter.';

        if ($price === '') $errors[] = 'Harga produk wajib diisi.';
        elseif (!is_numeric($price) || (float) $price < 0) $errors[] = 'Harga harus angka positif.';

        // -- Update --
        if (empty($errors)) {
            $stmt = $pdo->prepare("UPDATE products SET name = :name, price = :price WHERE id = :id");
            $stmt->execute([':name' => $name, ':price' => $price, ':id' => $id]);

            setFlash('success', "Produk \"$name\" berhasil diperbarui.");
            redirect('index.php');
        } else {
            setFlash('danger', implode('<br>', $errors));
        }
    }

    // ============================================================
    // LOGIKA: Ambil data produk untuk ditampilkan di form
    // ============================================================

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();

    if (!$product) {
        setFlash('danger', 'Produk tidak ditemukan.');
        redirect('index.php');
    }

} catch (PDOException $e) {
    setFlash('danger', 'Database error: ' . $e->getMessage());
    redirect('index.php');
}

$flash = getFlash();
?>

<?php include 'header.php'; ?>

<!-- ========================================================== -->
<!-- TAMPILAN: Flash Message -->
<!-- ========================================================== -->

<?php if ($flash): ?>
    <div class="alert alert-<?= esc($flash['type']) ?> alert-dismissible fade show">
        <?= $flash['message'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- ========================================================== -->
<!-- TAMPILAN: Form Edit Produk -->
<!-- ========================================================== -->

<div class="card shadow-sm">
    <div class="card-header bg-warning text-dark">
        <h5 class="card-title mb-0"><i class="bi bi-pencil-square"></i> Edit Produk</h5>
    </div>
    <div class="card-body">

        <form method="POST" action="" novalidate>
            <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">

            <div class="mb-3">
                <label class="form-label">Kode Produk</label>
                <input type="text" class="form-control" value="<?= esc($product['code']) ?>" disabled>
                <div class="form-text">Kode produk tidak dapat diubah.</div>
            </div>

            <div class="mb-3">
                <label for="name" class="form-label">Nama Produk <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="name" name="name"
                       required maxlength="100"
                       value="<?= esc($_POST['name'] ?? $product['name']) ?>">
            </div>

            <div class="mb-3">
                <label for="price" class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="number" class="form-control" id="price" name="price"
                           required min="0" step="0.01"
                           value="<?= esc($_POST['price'] ?? $product['price']) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Stok Saat Ini</label>
                <input type="text" class="form-control" value="<?= (int) $product['stock'] ?>" disabled>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-warning">
                    <i class="bi bi-save"></i> Update
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Batal
                </a>
            </div>

        </form>

    </div>
</div>

<?php include 'footer.php'; ?>

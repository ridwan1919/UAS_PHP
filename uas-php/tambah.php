<?php
// ============================================================
// LOGIKA: Proses Tambah Produk
// ============================================================

require_once 'config.php';
$pageTitle = 'Tambah Produk';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code  = trim($_POST['code'] ?? '');
    $name  = trim($_POST['name'] ?? '');
    $price = trim($_POST['price'] ?? '');

    $errors = [];

    // -- Validasi --
    if ($code === '') $errors[] = 'Kode produk wajib diisi.';
    elseif (strlen($code) > 20) $errors[] = 'Kode produk maksimal 20 karakter.';

    if ($name === '') $errors[] = 'Nama produk wajib diisi.';
    elseif (strlen($name) > 100) $errors[] = 'Nama produk maksimal 100 karakter.';

    if ($price === '') $errors[] = 'Harga produk wajib diisi.';
    elseif (!is_numeric($price) || (float) $price < 0) $errors[] = 'Harga harus angka positif.';

    // -- Simpan --
    if (empty($errors)) {
        try {
            $pdo  = getPDO();
            $stmt = $pdo->prepare("INSERT INTO products (code, name, price) VALUES (:code, :name, :price)");
            $stmt->execute([':code' => $code, ':name' => $name, ':price' => $price]);

            setFlash('success', "Produk \"$name\" berhasil ditambahkan.");
            redirect('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errors[] = "Kode produk \"$code\" sudah digunakan.";
            } else {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }

    if (!empty($errors)) {
        setFlash('danger', implode('<br>', $errors));
    }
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
<!-- TAMPILAN: Form Tambah Produk -->
<!-- ========================================================== -->

<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0"><i class="bi bi-plus-circle"></i> Tambah Produk Baru</h5>
    </div>
    <div class="card-body">

        <form method="POST" action="" novalidate>

            <div class="mb-3">
                <label for="code" class="form-label">Kode Produk <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="code" name="code"
                       placeholder="Contoh: BRG006" required maxlength="20"
                       value="<?= esc($_POST['code'] ?? '') ?>">
                <div class="form-text">Kode unik produk, maksimal 20 karakter.</div>
            </div>

            <div class="mb-3">
                <label for="name" class="form-label">Nama Produk <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="name" name="name"
                       placeholder="Masukkan nama produk" required maxlength="100"
                       value="<?= esc($_POST['name'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label for="price" class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="number" class="form-control" id="price" name="price"
                           placeholder="Contoh: 500000" required min="0" step="0.01"
                           value="<?= esc($_POST['price'] ?? '') ?>">
                </div>
                <div class="form-text">Harga dalam Rupiah.</div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Simpan
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Batal
                </a>
            </div>

        </form>

    </div>
</div>

<?php include 'footer.php'; ?>

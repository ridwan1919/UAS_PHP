<?php
// ============================================================
// LOGIKA: Persiapan Parameter
// ============================================================

require_once 'config.php';
$pageTitle = 'Update Stok';

$id     = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($id <= 0 || !in_array($action, ['tambah', 'kurang'], true)) {
    setFlash('danger', 'Parameter tidak valid.');
    redirect('index.php');
}

// ============================================================
// LOGIKA: Validasi & Proses
// ============================================================

try {
    $pdo  = getPDO();

    // -- Ambil data produk --
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();

    if (!$product) {
        setFlash('danger', 'Produk tidak ditemukan.');
        redirect('index.php');
    }

    // -- Proses form --
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $qty = trim($_POST['qty'] ?? '');

        $errors = [];

        // -- Validasi jumlah --
        if ($qty === '' || !is_numeric($qty) || (int) $qty <= 0) {
            $errors[] = 'Jumlah stok harus angka positif.';
        }

        // -- Cegah stok negatif --
        if ($action === 'kurang' && (int) $qty > (int) $product['stock']) {
            $errors[] = 'Stok tidak mencukupi. Stok saat ini: ' . $product['stock'];
        }

        // -- Eksekusi --
        if (empty($errors)) {
            $label = $action === 'tambah' ? 'Stok masuk' : 'Stok keluar';
            $sql   = $action === 'tambah'
                     ? "UPDATE products SET stock = stock + :qty WHERE id = :id"
                     : "UPDATE products SET stock = stock - :qty WHERE id = :id";

            $upd = $pdo->prepare($sql);
            $upd->execute([':qty' => (int) $qty, ':id' => $id]);

            setFlash('success', "$label: $qty unit untuk produk \"{$product['name']}\" berhasil diproses.");
            redirect('index.php');
        } else {
            setFlash('danger', implode('<br>', $errors));
        }
    }

} catch (PDOException $e) {
    setFlash('danger', 'Database error: ' . $e->getMessage());
    redirect('index.php');
}

// ============================================================
// LOGIKA: Tentukan Tampilan
// ============================================================

$flash = getFlash();
$label = $action === 'tambah' ? 'Tambah Stok' : 'Kurangi Stok';
$icon  = $action === 'tambah' ? 'bi-plus-lg' : 'bi-dash-lg';
$color = $action === 'tambah' ? 'success' : 'info';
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
<!-- TAMPILAN: Form Update Stok -->
<!-- ========================================================== -->

<div class="card shadow-sm">
    <div class="card-header bg-<?= $color ?> text-white">
        <h5 class="card-title mb-0"><i class="bi <?= $icon ?>"></i> <?= $label ?></h5>
    </div>
    <div class="card-body">

        <!-- Info Produk -->
        <div class="mb-4 p-3 bg-light rounded">
            <table class="table table-sm table-borderless mb-0">
                <tr>
                    <td style="width:120px;"><strong>Kode</strong></td>
                    <td><span class="badge bg-secondary"><?= esc($product['code']) ?></span></td>
                </tr>
                <tr>
                    <td><strong>Nama</strong></td>
                    <td><?= esc($product['name']) ?></td>
                </tr>
                <tr>
                    <td><strong>Stok Saat Ini</strong></td>
                    <td class="fw-bold <?= (int) $product['stock'] <= 0 ? 'text-danger' : 'text-success' ?>">
                        <?= (int) $product['stock'] ?> unit
                    </td>
                </tr>
            </table>
        </div>

        <!-- Form -->
        <form method="POST" action="">
            <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
            <input type="hidden" name="action" value="<?= esc($action) ?>">

            <div class="mb-3">
                <label for="qty" class="form-label">
                    Jumlah <?= $action === 'tambah' ? 'Stok Masuk' : 'Stok Keluar' ?>
                    <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <input type="number" class="form-control" id="qty" name="qty"
                           placeholder="Masukkan jumlah" required min="1" step="1"
                           value="<?= esc($_POST['qty'] ?? '') ?>">
                    <span class="input-group-text">unit</span>
                </div>
                <?php if ($action === 'kurang'): ?>
                    <div class="form-text text-danger">
                        Maksimal: <?= (int) $product['stock'] ?> unit (stok saat ini).
                    </div>
                <?php endif; ?>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-<?= $color === 'info' ? 'info text-white' : $color ?>">
                    <i class="bi <?= $icon ?>"></i> Proses
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>
        </form>

    </div>
</div>

<?php include 'footer.php'; ?>

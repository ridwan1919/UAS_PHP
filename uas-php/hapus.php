<?php
// ============================================================
// LOGIKA: Hapus Produk
// ============================================================

require_once 'config.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlash('danger', 'ID produk tidak valid.');
    redirect('index.php');
}

// ============================================================
// EKSEKUSI
// ============================================================

try {
    $pdo  = getPDO();

    // -- Cek apakah produk ada --
    $stmt = $pdo->prepare("SELECT name FROM products WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();

    if (!$product) {
        setFlash('danger', 'Produk tidak ditemukan.');
        redirect('index.php');
    }

    // -- Hapus --
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
    $stmt->execute([':id' => $id]);

    setFlash('success', "Produk \"{$product['name']}\" berhasil dihapus.");

} catch (PDOException $e) {
    setFlash('danger', 'Database error: ' . $e->getMessage());
}

redirect('index.php');

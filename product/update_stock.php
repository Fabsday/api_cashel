<?php
include '../config/db.php';

$sku = $_POST['sku'] ?? '';
$jumlah = $_POST['jumlah'] ?? 0; // Bisa positif (tambah) atau negatif (kurang)
$admin_id = $_POST['admin_id'] ?? '';

if (empty($sku)) {
    echo json_encode(["status" => "error", "message" => "SKU tidak boleh kosong"]);
    exit;
}

// 1. Update stok di tabel product_variants
$query = "UPDATE product_variants SET stok = stok + $jumlah WHERE sku = '$sku'";
$execute = mysqli_query($conn, $query);

if ($execute && mysqli_affected_rows($conn) > 0) {
    
    // 2. Catat Riwayat (Audit Log)
    // Kita ambil variant_id dulu lewat SKU untuk dicatat di log
    $get_id = mysqli_query($conn, "SELECT id FROM product_variants WHERE sku = '$sku'");
    $row = mysqli_fetch_assoc($get_id);
    $variant_id = $row['id'];

    $log = "INSERT INTO stock_logs (variant_id, account_id, jumlah, keterangan) 
            VALUES ('$variant_id', '$admin_id', '$jumlah', 'Update manual oleh admin')";
    mysqli_query($conn, $log);

    echo json_encode(["status" => "success", "message" => "Stok berhasil diperbarui"]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal update stok. SKU mungkin salah."]);
}
?>
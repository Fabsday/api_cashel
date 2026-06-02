<?php
// Izinkan akses dari Flutter (CORS)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-cache, no-store, must-revalidate"); // Paksa data selalu baru

include_once '../config/db.php'; 

// Cek apakah kategori dikirim dari Flutter
$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';

// Jika kategori diisi, filter. Jika tidak, ambil SEMUA produk.
if (!empty($kategori)) {
    // Gunakan real_escape_string agar aman dari karakter aneh
    $kategori_safe = mysqli_real_escape_string($conn, $kategori);
    $query = "SELECT * FROM produk WHERE kategori = '$kategori_safe'";
} else {
    $query = "SELECT * FROM produk";
}

$result = mysqli_query($conn, $query); 

$produk = array();

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        // Memastikan tipe data angka tetap angka (opsional)
        $row['stok'] = (int)$row['stok'];
        $produk[] = $row;
    }
}

echo json_encode($produk);
?>
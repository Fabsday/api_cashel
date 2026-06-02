<?php
include 'cors.php';
include 'koneksi.php';

$gambar = "default.png";

// 🔥 Proses upload gambar
if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
    $target_dir = "uploads/";
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $ekstensi = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
    $nama_file = time() . '_' . rand(1000, 9999) . '.' . $ekstensi;
    $target_file = $target_dir . $nama_file;
    
    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
        $gambar = $nama_file;
    }
}

$nama_produk = $_POST['nama_produk'] ?? '';
$deskripsi   = $_POST['deskripsi'] ?? '';
$harga       = $_POST['harga'] ?? 0;
$stok        = $_POST['stok'] ?? 0;
$kategori    = $_POST['kategori'] ?? 'Alat Tulis';

$query = mysqli_query($koneksi,
    "INSERT INTO produk(nama_produk, deskripsi, harga, stok, gambar, kategori) 
    VALUES('$nama_produk', '$deskripsi', '$harga', '$stok', '$gambar', '$kategori')");

if($query){
    echo json_encode([
        'success' => true,
        'message' => 'Berhasil tambah produk',
        'gambar' => $gambar
    ]);
}else{
    echo json_encode([
        'success' => false,
        'message' => 'Gagal tambah produk: ' . mysqli_error($koneksi)
    ]);
}
?>
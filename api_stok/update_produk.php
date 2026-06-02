<?php
include 'cors.php';
include 'koneksi.php';

$id_produk = $_POST['id_produk'] ?? '';

// Ambil gambar lama
$queryGambar = mysqli_query($koneksi, "SELECT gambar FROM produk WHERE id_produk = '$id_produk'");
$gambarLama = 'default.png';
if ($queryGambar && mysqli_num_rows($queryGambar) > 0) {
    $row = mysqli_fetch_assoc($queryGambar);
    $gambarLama = $row['gambar'];
}

$gambar = $gambarLama;

// 🔥 Proses upload gambar baru
if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
    $target_dir = "uploads/";
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $ekstensi = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
    $nama_file = time() . '_' . rand(1000, 9999) . '.' . $ekstensi;
    $target_file = $target_dir . $nama_file;
    
    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
        // Hapus gambar lama
        if ($gambarLama != 'default.png' && file_exists($target_dir . $gambarLama)) {
            unlink($target_dir . $gambarLama);
        }
        $gambar = $nama_file;
    }
}

$nama_produk = $_POST['nama_produk'] ?? '';
$deskripsi   = $_POST['deskripsi'] ?? '';
$harga       = $_POST['harga'] ?? 0;
$stok        = $_POST['stok'] ?? 0;

$query = mysqli_query($koneksi, "UPDATE produk SET
    nama_produk = '$nama_produk',
    deskripsi = '$deskripsi',
    harga = '$harga',
    stok = '$stok',
    gambar = '$gambar'
    WHERE id_produk = '$id_produk'");

if ($query) {
    echo json_encode([
        'success' => true,
        'message' => 'Berhasil update produk'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal update produk: ' . mysqli_error($koneksi)
    ]);
}
?>
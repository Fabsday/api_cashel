<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");

// ... sisa kodingan include db.php dan logic login kamu
include '../config/db.php   ';

$id_akun = $_POST['id_akun'];
$total_harga = $_POST['total_harga'];
$items = json_decode($_POST['items'], true); // Data berupa List dari Flutter

// 1. Buat Header Pesanan
$sql_order = "INSERT INTO pesanan (tgl_pesanan, total_harga, status, id_akun) 
              VALUES (NOW(), '$total_harga', 'tertunda', '$id_akun')";

if (mysqli_query($db, $sql_order)) {
    $id_pesanan = mysqli_insert_id($db);

    // 2. Masukkan Detail Item yang dibeli
    foreach ($items as $item) {
        $id_produk = $item['id_produk'];
        $jumlah = $item['jumlah'];
        $sub_total = $item['sub_total'];

        mysqli_query($db, "INSERT INTO detail_pesanan (id_pesanan, jumlah, sub_total, id_produk) 
                           VALUES ('$id_pesanan', '$jumlah', '$sub_total', '$id_produk')");
        
        // 3. Potong stok produk otomatis
        mysqli_query($db, "UPDATE produk SET stok = stok - $jumlah WHERE id_produk = '$id_produk'");
    }
    
    echo json_encode(["status" => "success", "id_pesanan" => $id_pesanan]);
} else {
    echo json_encode(["status" => "error"]);
}
?>
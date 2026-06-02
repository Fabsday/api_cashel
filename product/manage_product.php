<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

include '../config/db.php';

$action = $_GET['action'];

if ($action == 'add') {
    $nama = $_POST['nama_produk'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    $gambar = $_POST['gambar'];
    $sql = "INSERT INTO produk (nama_produk, harga, stok, gambar) VALUES ('$nama', '$harga', '$stok', '$gambar')";
} 

if ($action == 'update_stok') {
    $id = $_POST['id_produk'];
    $stok_baru = $_POST['stok'];
    $sql = "UPDATE produk SET stok = '$stok_baru' WHERE id_produk = '$id'";
}

if ($action == 'delete') {
    $id = $_POST['id_produk'];
    $sql = "DELETE FROM produk WHERE id_produk = '$id'";
}

if (mysqli_query($conn, $sql)) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
}
?>
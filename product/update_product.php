<?php
header('Content-Type: application/json');
include '../config/db.php';

$id_produk   = $_POST['id_produk'];
$nama_produk = $_POST['nama_produk'];
$deskripsi   = $_POST['deskripsi'];
$harga       = $_POST['harga'];
$stok        = $_POST['stok'];

$query = "UPDATE produk SET nama_produk='$nama_produk', deskripsi='$deskripsi', harga='$harga', stok='$stok' WHERE id_produk='$id_produk'";

if (mysqli_query($db, $query)) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => mysqli_error($db)]);
}
?>
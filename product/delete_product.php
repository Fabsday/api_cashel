<?php
header('Content-Type: application/json');
include '../config/db.php';

$id_produk = $_POST['id_produk'];
$query = "DELETE FROM produk WHERE id_produk = '$id_produk'";

if (mysqli_query($db, $query)) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error"]);
}
?>
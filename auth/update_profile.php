<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");


header('Content-Type: application/json');
include '../config/db.php';

$id_akun = $_POST['id_akun'];
$nama = $_POST['nama'];
$no_hp = $_POST['no_hp'];
$alamat = $_POST['alamat'];

$query = "UPDATE akun SET nama = '$nama', no_hp = '$no_hp', alamat = '$alamat' WHERE id_akun = '$id_akun'";

if (mysqli_query($db, $query)) {
    echo json_encode(["status" => "success", "message" => "Profil diperbarui"]);
} else {
    echo json_encode(["status" => "error"]);
}
?>
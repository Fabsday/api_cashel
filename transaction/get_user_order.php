<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");

// ... sisa kodingan include db.php dan logic login kamu
header('Content-Type: application/json');
include '../config/db.php';

$id_akun = $_GET['id_akun'];
$query = "SELECT * FROM pesanan WHERE id_akun = '$id_akun' ORDER BY tgl_pesanan DESC";
$result = mysqli_query($db, $query);
$data = [];

while($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}
echo json_encode($data);
?>
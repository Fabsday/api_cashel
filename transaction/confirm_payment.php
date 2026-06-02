<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");
header('Content-Type: application/json');
// ... sisa kodingan include db.php dan logic login kamu
include '../config/db.php';

$id_pesanan = $_POST['id_pesanan'];
$metode = $_POST['metode_pembayaran'];
$tgl = date('Y-m-d');

// Proses upload gambar
$target_dir = "uploads/bukti/";
$file_name = time() . "_" . basename($_FILES["bukti_pembayaran"]["name"]);
$target_file = $target_dir . $file_name;

if (move_uploaded_file($_FILES["bukti_pembayaran"]["tmp_name"], $target_file)) {
    $sql = "INSERT INTO pembayaran (id_pesanan, metode_pembayaran, bukti_pembayaran, status_pembayaran, tanggal_pembayaran) 
            VALUES ('$id_pesanan', '$metode', '$file_name', 'lunas', '$tgl')";
    
    if (mysqli_query($db, $sql)) {
        // Update status pesanan menjadi dalam proses
        mysqli_query($db, "UPDATE pesanan SET status = 'dalam_proses' WHERE id_pesanan = '$id_pesanan'");
        echo json_encode(["status" => "success"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Gagal upload gambar"]);
}
?>
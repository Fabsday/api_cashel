<?php
error_reporting(0);
ini_set('display_errors', 0);
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");
header('Content-Type: application/json');
include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_akun = isset($_POST['id_akun']) ? mysqli_real_escape_string($db, $_POST['id_akun']) : '';
    $no_hp   = isset($_POST['no_hp'])   ? mysqli_real_escape_string($db, $_POST['no_hp'])   : '';

    if (empty($id_akun)) {
        echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]);
        exit;
    }

    $query = "UPDATE akun SET no_hp='$no_hp' WHERE id_akun='$id_akun'";
    if (mysqli_query($db, $query)) {
        echo json_encode(["status" => "success", "message" => "No. Handphone berhasil diperbarui"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal memperbarui no. handphone"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
}
?>
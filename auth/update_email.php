<?php
error_reporting(0);
ini_set('display_errors', 0);
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");
header('Content-Type: application/json');
include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_akun  = isset($_POST['id_akun'])   ? mysqli_real_escape_string($db, $_POST['id_akun'])  : '';
    $email    = isset($_POST['email'])     ? mysqli_real_escape_string($db, $_POST['email'])     : '';

    if (empty($id_akun) || empty($email)) {
        echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]);
        exit;
    }

    // cek email apakh sudah dipakai akun lain
    $cek = mysqli_query($db, "SELECT id_akun FROM akun WHERE email='$email' AND id_akun != '$id_akun'");
    if (mysqli_num_rows($cek) > 0) {
        echo json_encode(["status" => "error", "message" => "Email sudah digunakan akun lain"]);
        exit;
    }

    $query = "UPDATE akun SET email='$email' WHERE id_akun='$id_akun'";
    if (mysqli_query($db, $query)) {
        echo json_encode(["status" => "success", "message" => "Email berhasil diperbarui"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal memperbarui email"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
}
?>
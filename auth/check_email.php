<?php
error_reporting(0);
ini_set('display_errors', 0);
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");
header('Content-Type: application/json');
include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? mysqli_real_escape_string($db, trim($_POST['email'])) : '';

    if (empty($email)) {
        echo json_encode(["status" => "error", "message" => "Email tidak boleh kosong"]);
        exit;
    }

    $result = mysqli_query($db, "SELECT id_akun FROM akun WHERE email='$email' LIMIT 1");

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        echo json_encode([
            "status"   => "success",
            "message"  => "Email ditemukan",
            "id_akun"  => $row['id_akun'], // dikirim balik ke flutter
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Email tidak terdaftar"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
}
?>
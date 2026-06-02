<?php
error_reporting(0);
ini_set('display_errors', 0);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");
header('Content-Type: application/json');

include '../config/db.php';

if (!$db) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = isset($_POST['email'])    ? mysqli_real_escape_string($db, $_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (!empty($email) && !empty($password)) {
        $query = mysqli_query($db, "SELECT * FROM akun WHERE email = '$email'");

        if ($query && mysqli_num_rows($query) > 0) {
            $user = mysqli_fetch_assoc($query);

            if (password_verify($password, $user['password'])) {
                echo json_encode([
                    "status"  => "success",
                    "message" => "Login berhasil",
                    "data"    => [
                        "id_akun" => $user['id_akun'],
                        "nama"    => $user['nama'],
                        "email"   => $user['email'],
                        "no_hp"   => $user['no_hp']   ?? '',
                        "role"    => $user['role'],
                        "alamat"  => $user['alamat']  ?? '',
                        "password" => '',
                        "foto"     => $user['foto']     ?? '',
                    ]
                ]);
            } else {
                echo json_encode(["status" => "error", "message" => "Password salah"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Email tidak ditemukan"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Lengkapi email dan password"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid Request Method"]);
}
?>
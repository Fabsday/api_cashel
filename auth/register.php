<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");
header('Content-Type: application/json');

include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = isset($_POST['nama']) ? $_POST['nama'] : '';
    $email = isset($_POST['email']) ? $_POST['email'] : '';
    $no_hp = isset($_POST['no_hp']) ? $_POST['no_hp'] : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $alamat = isset($_POST['alamat']) ? $_POST['alamat'] : '-';
    $role = 'customer'; // default role

    if (empty($nama) || empty($email) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]);
        exit;
    }

    // enkripsi password 
    $password_hashed = password_hash($password, PASSWORD_BCRYPT);

    // cek email
    $check_email = mysqli_query($db, "SELECT email FROM akun WHERE email = '$email'");

    if (mysqli_num_rows($check_email) > 0) {
        echo json_encode(["status" => "error", "message" => "Email sudah digunakan"]);
    } else {

        $query = "INSERT INTO akun (nama, email, no_hp, password, role, alamat)
        VALUES ('$nama', '$email', '$no_hp', '$password_hashed', '$role', '$alamat')";

        if (mysqli_query($db, $query)) {
            echo json_encode(["status" => "success", "message" => "Registrasi berhasil"]);
        } else {

            echo json_encode(["status" => "error", "message" => "SQL Error: " . mysqli_error($db)]);
        }
    }
}
?>
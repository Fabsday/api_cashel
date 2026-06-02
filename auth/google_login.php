<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "cashel");

if (!$conn) {
    echo json_encode(["status" => "error", "message" => "Koneksi database gagal"]);
    exit;
}

$nama  = $_POST['nama']  ?? '';
$email = $_POST['email'] ?? '';
$uid   = $_POST['uid']   ?? '';

if ($email == '') {
    echo json_encode(["status" => "error", "message" => "Email kosong"]);
    exit;
}

$email_esc = mysqli_real_escape_string($conn, $email);
$cek = mysqli_query($conn, "SELECT * FROM akun WHERE email='$email_esc'");

if (mysqli_num_rows($cek) > 0) {
    $data = mysqli_fetch_assoc($cek);
} else {
    $nama_esc = mysqli_real_escape_string($conn, $nama);
    mysqli_query($conn,
        "INSERT INTO akun (nama, email, no_hp, password, role, alamat)
         VALUES('$nama_esc', '$email_esc', '', '', 'customer', '')"
    );
    $ambil = mysqli_query($conn, "SELECT * FROM akun WHERE email='$email_esc'");
    $data  = mysqli_fetch_assoc($ambil);
}

// return semua field yang dibutuhkan halaman akun
echo json_encode([
    "status"  => "success",
    "message" => "Login Google berhasil",
    "data"    => [
        "id_akun"  => $data['id_akun'],
        "nama"     => $data['nama'],
        "email"    => $data['email'],
        "no_hp"    => $data['no_hp']    ?? '',
        "role"     => $data['role'],
        "alamat"   => $data['alamat']   ?? '',
        "password" => '',
        "foto"     => $data['foto']     ?? '',
    ]
]);
?>
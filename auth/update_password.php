<?php
error_reporting(0);
ini_set('display_errors', 0);
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");
header('Content-Type: application/json');
include '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_akun       = isset($_POST['id_akun'])       ? mysqli_real_escape_string($db, $_POST['id_akun']) : '';
    $password_baru = isset($_POST['password_baru']) ? $_POST['password_baru'] : '';
    $password_lama = isset($_POST['password_lama']) ? $_POST['password_lama'] : '';
    $mode          = isset($_POST['mode'])           ? $_POST['mode']          : 'update'; // 'update' atau 'set'

    if (empty($id_akun) || empty($password_baru)) {
        echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]);
        exit;
    }

    if (strlen($password_baru) < 6) {
        echo json_encode(["status" => "error", "message" => "Password minimal 6 karakter"]);
        exit;
    }

    // ambil data akun
    $result = mysqli_query($db, "SELECT password FROM akun WHERE id_akun='$id_akun'");
    if (!$result || mysqli_num_rows($result) == 0) {
        echo json_encode(["status" => "error", "message" => "Akun tidak ditemukan"]);
        exit;
    }

    $user = mysqli_fetch_assoc($result);

    if ($mode === 'update') {
        // akun biasa: wajib verifikasi password lama
        if (empty($password_lama)) {
            echo json_encode(["status" => "error", "message" => "Password lama wajib diisi"]);
            exit;
        }
        if (!password_verify($password_lama, $user['password'])) {
            echo json_encode(["status" => "error", "message" => "Password lama salah"]);
            exit;
        }
    }
    // mode 'set': akun Google, langsung set tanpa verifikasi

    $hash_baru = password_hash($password_baru, PASSWORD_BCRYPT);
    $query = "UPDATE akun SET password='$hash_baru' WHERE id_akun='$id_akun'";

    if (mysqli_query($db, $query)) {
        echo json_encode(["status" => "success", "message" => "Password berhasil diperbarui"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal memperbarui password"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
}
?>
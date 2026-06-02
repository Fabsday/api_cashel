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

    if (empty($id_akun)) {
        echo json_encode(["status" => "error", "message" => "id_akun kosong"]);
        exit;
    }

    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(["status" => "error", "message" => "File foto tidak ditemukan"]);
        exit;
    }

    $file     = $_FILES['foto'];
    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed  = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($ext, $allowed)) {
        echo json_encode(["status" => "error", "message" => "Format file tidak didukung"]);
        exit;
    }

    // folder simpan foto
    $uploadDir = __DIR__ . '/../uploads/foto_profil/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // hapus foto lama jika ada
    $cek = mysqli_query($db, "SELECT foto FROM akun WHERE id_akun='$id_akun'");
    if ($cek && mysqli_num_rows($cek) > 0) {
        $row = mysqli_fetch_assoc($cek);
        if (!empty($row['foto'])) {
            $oldFile = __DIR__ . '/../' . $row['foto'];
            if (file_exists($oldFile)) unlink($oldFile);
        }
    }

    // nama file unikk
    $namaFile = 'profil_' . $id_akun . '_' . time() . '.' . $ext;
    $destPath  = $uploadDir . $namaFile;

    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        $fotoPath = 'uploads/foto_profil/' . $namaFile;
        $query = "UPDATE akun SET foto='$fotoPath' WHERE id_akun='$id_akun'";

        if (mysqli_query($db, $query)) {
            echo json_encode([
                "status"  => "success",
                "message" => "Foto profil berhasil diperbarui",
                "foto"    => $fotoPath,
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "Gagal update database"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal upload file"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
}
?>
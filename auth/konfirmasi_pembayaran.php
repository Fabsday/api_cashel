<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "cashel";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Koneksi DB gagal: " . $conn->connect_error]);
    exit;
}

// validasi id_pesanan
$id_pesanan = isset($_POST['id_pesanan']) ? (int)$_POST['id_pesanan'] : 0;
if ($id_pesanan <= 0) {
    echo json_encode(["status" => "error", "message" => "id_pesanan tidak valid: $id_pesanan"]);
    exit;
}

// validasi file gambar
if (!isset($_FILES['bukti_pembayaran']) || $_FILES['bukti_pembayaran']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode([
        "status"  => "error",
        "message" => "File bukti pembayaran tidak diterima",
        "error_code" => $_FILES['bukti_pembayaran']['error'] ?? 'tidak ada file'
    ]);
    exit;
}

$file    = $_FILES['bukti_pembayaran'];
$ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg', 'jpeg', 'png', 'webp'];

if (!in_array($ext, $allowed)) {
    echo json_encode(["status" => "error", "message" => "Format file tidak didukung. Gunakan JPG/PNG."]);
    exit;
}

$uploadDir = __DIR__ . "/../uploads/bukti/";

if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0777, true)) {
        echo json_encode(["status" => "error", "message" => "Gagal membuat folder uploads: $uploadDir"]);
        exit;
    }
}

$namaFile   = "bukti_{$id_pesanan}_" . time() . ".$ext";
$uploadPath = $uploadDir . $namaFile;

if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
    echo json_encode(["status" => "error", "message" => "Gagal memindahkan file ke: $uploadPath"]);
    exit;
}

$pathDB = "uploads/bukti/$namaFile";

// update tabel pembayaran
$tgl_pembayaran = date('Y-m-d');
$stmt = $conn->prepare(
    "UPDATE pembayaran 
     SET bukti_pembayaran   = ?,
         status_pembayaran  = 'tertunda',
         tanggal_pembayaran = ?
     WHERE id_pesanan = ?"
);
$stmt->bind_param("ssi", $pathDB, $tgl_pembayaran, $id_pesanan);

if (!$stmt->execute()) {
    echo json_encode(["status" => "error", "message" => "Gagal update pembayaran: " . $stmt->error]);
    $stmt->close();
    exit;
}
$stmt->close();

echo json_encode([
    "status"     => "success",
    "message"    => "Bukti pembayaran berhasil diupload",
    "id_pesanan" => $id_pesanan,
    "file"       => $pathDB
]);

$conn->close();
?>
<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin");
header("Access-Control-Max-Age: 3600");
header("Content-Type: application/json; charset=UTF-8");

date_default_timezone_set('Asia/Jakarta'); // WIB UTC+7

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host = "localhost";
$user = "root";
$pass = "";
$db = "cashel";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Koneksi DB gagal: " . $conn->connect_error]);
    exit;
}

// Baca input
$rawInput = file_get_contents("php://input");
if (empty($rawInput) && !empty($_POST)) {
    $rawInput = json_encode($_POST);
}
$data = json_decode($rawInput, true);

if (empty($rawInput) || !$data) {
    echo json_encode(["status" => "error", "message" => "Data tidak diterima", "raw" => $rawInput]);
    exit;
}

$id_pesanan = isset($data['id_pesanan']) ? (int) $data['id_pesanan'] : 0;
$alasan = isset($data['alasan']) ? trim($data['alasan']) : '';
$diminta_oleh = isset($data['diminta_oleh']) ? trim($data['diminta_oleh']) : 'Pembeli';

if ($id_pesanan <= 0) {
    echo json_encode(["status" => "error", "message" => "id_pesanan tidak valid: $id_pesanan"]);
    exit;
}
if (empty($alasan)) {
    echo json_encode(["status" => "error", "message" => "Alasan pembatalan tidak boleh kosong"]);
    exit;
}

// Cek status pesanan
$cek = $conn->prepare("SELECT status FROM pesanan WHERE id_pesanan = ?");
$cek->bind_param("i", $id_pesanan);
$cek->execute();
$cek->bind_result($status_pesanan);
$cek->fetch();
$cek->close();

if (empty($status_pesanan)) {
    echo json_encode(["status" => "error", "message" => "Pesanan tidak ditemukan"]);
    exit;
}
if (!in_array($status_pesanan, ['tertunda', 'proses'])) {
    echo json_encode(["status" => "error", "message" => "Pesanan tidak bisa dibatalkan. Status: $status_pesanan"]);
    exit;
}

// STEP 1: Update tabel pesanan → 'dibatalkan'
$stmt_pesanan = $conn->prepare("UPDATE pesanan SET status = 'dibatalkan' WHERE id_pesanan = ?");
$stmt_pesanan->bind_param("i", $id_pesanan);
if (!$stmt_pesanan->execute()) {
    echo json_encode(["status" => "error", "message" => "Gagal update pesanan: " . $stmt_pesanan->error]);
    $stmt_pesanan->close();
    exit;
}
$stmt_pesanan->close();

// update tabel pembayaran
$tgl_batal = date('Y-m-d H:i:s');
$stmt_bayar = $conn->prepare(
    "UPDATE pembayaran 
     SET status_pembayaran  = 'dibatalkan',
         alasan_pembatalan  = ?,
         tanggal_pembayaran = NULL,
         tanggal_pembatalan = ?
     WHERE id_pesanan = ?"
);
$stmt_bayar->bind_param("ssi", $alasan, $tgl_batal, $id_pesanan);
if (!$stmt_bayar->execute()) {
    echo json_encode(["status" => "error", "message" => "Gagal update pembayaran: " . $stmt_bayar->error]);
    $stmt_bayar->close();
    exit;
}
$stmt_bayar->close();

echo json_encode([
    "status" => "success",
    "message" => "Pesanan berhasil dibatalkan",
    "id_pesanan" => $id_pesanan,
    "alasan" => $alasan,
    "tgl_batal" => $tgl_batal
]);

$conn->close();
?>
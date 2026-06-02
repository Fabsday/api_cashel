<?php
header("Access-Control-Allow-Origin: *");

header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json; charset=UTF-8");

$host     = "localhost";
$username = "root";
$password = "";
$database = "cashel";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(["success" => false, "message" => "Koneksi database gagal"]));
}

// Menerima input POST berbentuk JSON dari Flutter
$data = json_decode(file_get_contents("php://input"), true);

if (isset($data['id_pesanan']) && isset($data['status'])) {
    $id_pesanan = intval($data['id_pesanan']);
    $status_baru = $conn->real_escape_string($data['status']);

    // Validasi enum status sesuai dengan struktur tabelmu
    $status_valid = ['tertunda', 'proses', 'selesai', 'dibatalkan'];
    
    if (in_array($status_baru, $status_valid)) {
        $query = "UPDATE pesanan SET status = '$status_baru' WHERE id_pesanan = $id_pesanan";
        
        if ($conn->query($query) === TRUE) {
            echo json_encode([
                "success" => true, 
                "message" => "Status pesanan #$id_pesanan berhasil diubah menjadi '$status_baru'"
            ]);
        } else {
            echo json_encode(["success" => false, "message" => "Gagal memperbarui database: " . $conn->error]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "Status tidak valid"]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Data tidak lengkap"]);
}

$conn->close();
?>
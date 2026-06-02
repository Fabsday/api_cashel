<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json; charset=UTF-8");

$host     = "localhost";
$username = "root";
$password = "";
$database = "cashel";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Koneksi database gagal"]);
    exit;
}

$id_produk = isset($_POST['id_produk']) ? (int) $_POST['id_produk'] : 0;

if ($id_produk <= 0) {
    echo json_encode(["success" => false, "message" => "ID produk tidak valid"]);
    exit;
}

// Mulai transaksi agar semua query berhasil atau semua dibatalkan
$conn->begin_transaction();

try {
    // Langkah 1: Hapus semua baris di detail_pesanan yang merujuk ke produk ini
    $stmt1 = $conn->prepare("DELETE FROM detail_pesanan WHERE id_produk = ?");
    $stmt1->bind_param("i", $id_produk);
    $stmt1->execute();
    $stmt1->close();

    // Langkah 2: Hapus produk dari tabel produk
    $stmt2 = $conn->prepare("DELETE FROM produk WHERE id_produk = ?");
    $stmt2->bind_param("i", $id_produk);
    $stmt2->execute();

    if ($stmt2->affected_rows === 0) {
        // Produk tidak ditemukan
        $conn->rollback();
        $stmt2->close();
        echo json_encode(["success" => false, "message" => "Produk tidak ditemukan"]);
        exit;
    }

    $stmt2->close();

    // Semua berhasil → commit
    $conn->commit();
    echo json_encode(["success" => true, "message" => "Produk berhasil dihapus"]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["success" => false, "message" => "Gagal menghapus: " . $e->getMessage()]);
}

$conn->close();
?>
<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: GET");
header("Content-Type: application/json; charset=UTF-8");

$host     = "localhost";
$username = "root";
$password = "";
$database = "cashel";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(["success" => false, "message" => "Koneksi database gagal"]));
}

// Ambil id_pesanan dari query string: ?id=6
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(["success" => false, "message" => "Parameter id tidak ditemukan"]);
    exit;
}

$id_pesanan = intval($_GET['id']);

// ── 1. Ambil data utama pesanan + akun + pembayaran ──────────────────────────
$queryPesanan = "
    SELECT 
        p.id_pesanan,
        p.tgl_pesanan,
        p.total_harga,
        p.status,
        a.nama         AS nama_customer,
        a.foto         AS foto_customer,
        pb.metode_pembayaran,
        pb.bukti_pembayaran
    FROM pesanan p
    LEFT JOIN akun a  ON p.id_akun       = a.id_akun
    LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
    WHERE p.id_pesanan = $id_pesanan
    LIMIT 1
";

$resPesanan = $conn->query($queryPesanan);

if (!$resPesanan || $resPesanan->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Pesanan tidak ditemukan"]);
    exit;
}

$pesanan = $resPesanan->fetch_assoc();

// ── 2. Ambil daftar produk di pesanan ────────────────────────────────────────
$queryDetail = "
    SELECT 
        pr.nama_produk,
        pr.gambar,
        dp.jumlah,
        dp.sub_total
    FROM detail_pesanan dp
    LEFT JOIN produk pr ON dp.id_produk = pr.id_produk
    WHERE dp.id_pesanan = $id_pesanan
";

$resDetail = $conn->query($queryDetail);

$daftarProduk = [];
$daftarProdukStr = []; // format lama: "nama|gambar" untuk kompatibilitas Flutter

while ($row = $resDetail->fetch_assoc()) {
    $daftarProduk[] = [
        "nama_produk" => $row['nama_produk'],
        "gambar"      => $row['gambar'],
        "jumlah"      => (int) $row['jumlah'],
        "sub_total"   => (int) $row['sub_total'],
    ];
    $daftarProdukStr[] = $row['nama_produk'] . '|' . $row['gambar'];
}

// ── 3. Susun response ────────────────────────────────────────────────────────
echo json_encode([
    "success" => true,
    "data" => [
        "id_pesanan"         => (string) $pesanan['id_pesanan'],
        "tgl_pesanan"        => $pesanan['tgl_pesanan'],
        "total_harga"        => (string) $pesanan['total_harga'],
        "status"             => $pesanan['status'],
        "nama_customer"      => $pesanan['nama_customer'] ?? 'User',
        "foto_customer"      => $pesanan['foto_customer'] ?? '',
        "metode_pembayaran"  => $pesanan['metode_pembayaran'] ?? 'tunai',
        "bukti_pembayaran"   => $pesanan['bukti_pembayaran'],  // nullable
        "daftar_produk"      => implode('; ', $daftarProdukStr), // kompatibel dengan Flutter
        "produk_list"        => $daftarProduk, // versi detail (opsional)
    ]
]);

$conn->close();
?>

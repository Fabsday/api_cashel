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
    die(json_encode(["error" => "Koneksi database gagal"]));
}

$query = "
    SELECT 
        p.id_pesanan  AS no_order,
        a.nama        AS pelanggan,
        DATE_FORMAT(p.tgl_pesanan, '%d %b %Y') AS tanggal,
        p.total_harga AS total_harga
    FROM pesanan p
    JOIN akun a ON p.id_akun = a.id_akun
    ORDER BY p.tgl_pesanan DESC, p.id_pesanan DESC
";

$result = $conn->query($query);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = [
        "no_order"    => "#" . $row['no_order'],
        "pelanggan"   => $row['pelanggan'],
        "tanggal"     => $row['tanggal'],
        "total_harga" => (int) $row['total_harga'],
    ];
}

echo json_encode($data);
$conn->close();
?>
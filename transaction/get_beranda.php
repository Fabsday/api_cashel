<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");
header('Content-Type: application/json');

// 1. Koneksi Database
$host     = "localhost";
$username = "root";
$password = "";
$database = "cashel";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(["error" => "Koneksi database gagal: " . $conn->connect_error]));
}

$response = [];

// 2. Query untuk Cards (New Orders & Pending Orders)
$queryCards = "SELECT 
    COUNT(CASE WHEN status = 'tertunda' THEN 1 END) as new_orders,
    COUNT(CASE WHEN status = 'proses' THEN 1 END) as pending_orders
FROM pesanan";
$resultCards = $conn->query($queryCards);
$rowCards = $resultCards->fetch_assoc();

$response['new_orders']     = (int)$rowCards['new_orders'];
$response['pending_orders'] = (int)$rowCards['pending_orders'];

// 3. Query untuk Grafik Activities — 5 bulan terbaru yang ada transaksi selesai
//    Subquery dipakai agar urutan tampil dari lama ke baru (kiri ke kanan)
$queryChart = "SELECT month, value FROM (
    SELECT 
        DATE_FORMAT(tgl_pesanan, '%b') AS month,
        MONTH(tgl_pesanan)             AS month_num,
        YEAR(tgl_pesanan)              AS year_num,
        SUM(total_harga)               AS value
    FROM pesanan
    WHERE status = 'selesai'
    GROUP BY YEAR(tgl_pesanan), MONTH(tgl_pesanan)
    ORDER BY YEAR(tgl_pesanan) DESC, MONTH(tgl_pesanan) DESC
    LIMIT 5
) AS sub
ORDER BY year_num ASC, month_num ASC";

$resultChart = $conn->query($queryChart);

$response['activities'] = [];
while ($rowChart = $resultChart->fetch_assoc()) {
    $response['activities'][] = [
        "month" => $rowChart['month'],
        "value" => (double)$rowChart['value']
    ];
}

// 4. Query untuk Tabel Histori Pemesanan (5 Data Terbaru + total_harga)
$queryHistory = "SELECT 
    p.id_pesanan  AS no_order,
    a.nama        AS pelanggan,
    DATE_FORMAT(p.tgl_pesanan, '%d %b') AS tanggal,
    p.total_harga AS total_harga
FROM pesanan p
JOIN akun a ON p.id_akun = a.id_akun
ORDER BY p.tgl_pesanan DESC, p.id_pesanan DESC
LIMIT 5";
$resultHistory = $conn->query($queryHistory);

$response['order_history'] = [];
while ($rowHistory = $resultHistory->fetch_assoc()) {
    $response['order_history'][] = [
        "no_order"    => "#" . $rowHistory['no_order'],
        "pelanggan"   => $rowHistory['pelanggan'],
        "tanggal"     => $rowHistory['tanggal'],
        "total_harga" => (int)$rowHistory['total_harga']
    ];
}

// 5. Cetak Output JSON
echo json_encode($response);

$conn->close();
?>
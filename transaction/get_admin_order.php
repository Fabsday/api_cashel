<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . '/../config/db.php';

$sql = "SELECT 
            o.*,
            a.nama  AS nama_customer,
            a.foto  AS foto_customer,
            IFNULL(
                GROUP_CONCAT(CONCAT(p.nama_produk, '|', p.gambar) SEPARATOR '; '),
                'Belum ada produk'
            ) AS daftar_produk
        FROM pesanan o
        JOIN akun a ON o.id_akun = a.id_akun
        LEFT JOIN detail_pesanan dp ON o.id_pesanan = dp.id_pesanan
        LEFT JOIN produk p ON dp.id_produk = p.id_produk
        GROUP BY o.id_pesanan
        ORDER BY o.tgl_pesanan DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
    exit;
}

$orders = [];
while ($row = mysqli_fetch_assoc($result)) {
    $orders[] = $row;
}

echo json_encode([
    "status" => "success",
    "data"   => $orders
]);
?>
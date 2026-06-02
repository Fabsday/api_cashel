<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../config/db.php';

// ambil & validasi id_user dari flutter
$id_user = isset($_GET['id_user']) ? (int) $_GET['id_user'] : 0;

if ($id_user === 0) {
  echo json_encode([
    'status' => 'error',
    'message' => 'id_user tidak valid',
  ]);
  exit;
}

$sql = "
  SELECT 
    p.id_pesanan,
    p.status,
    p.total_harga                                              AS total_bayar,
    DATE_FORMAT(COALESCE(pb.tanggal_pembayaran, p.tgl_pesanan), '%d-%m-%Y %H:%i') AS waktu_pesanan,
    DATE_FORMAT(pb.tanggal_pembatalan, '%d-%m-%Y %H:%i')      AS waktu_batal,
    pb.metode_pembayaran,
    pb.alasan_pembatalan                                       AS alasan_batal,
    dp.id_produk,
    pr.nama_produk,
    pr.gambar                                                  AS image_path,
    dp.sub_total                                               AS harga,
    dp.jumlah
  FROM pesanan p
  LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan
  LEFT JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
  LEFT JOIN produk pr ON dp.id_produk = pr.id_produk
  WHERE p.id_akun = ?
  ORDER BY p.id_pesanan DESC, dp.id_detail ASC
";

// menggunakan prepared statement agar aman dari SQL injection
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
  echo json_encode([
    'status' => 'error',
    'message' => 'Prepare gagal: ' . mysqli_error($conn),
  ]);
  exit;
}

mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result) {
  echo json_encode([
    'status' => 'error',
    'message' => 'Query gagal: ' . mysqli_error($conn),
  ]);
  exit;
}

$pesananMap = [];
while ($row = mysqli_fetch_assoc($result)) {
  $id = $row['id_pesanan'];

  if (!isset($pesananMap[$id])) {
    $pesananMap[$id] = [
      'id_pesanan' => $id,
      'status' => $row['status'],
      'metode_pembayaran' => $row['metode_pembayaran'] ?? '-',
      'alasan_batal' => $row['alasan_batal'] ?? '-',
      'total_bayar' => (int) $row['total_bayar'],
      'ongkir' => 0,
      'waktu_pesanan' => $row['waktu_pesanan'] ?? '-',
      'waktu_batal' => $row['waktu_batal'] ?? '-',
      'items' => [],
    ];
  }

  if ($row['id_produk']) {
    $pesananMap[$id]['items'][] = [
      'nama_produk' => $row['nama_produk'] ?? '',
      'image_path' => $row['image_path'] ?? '',
      'harga' => (int) $row['harga'],
      'jumlah' => (int) $row['jumlah'],
    ];
  }
}

echo json_encode([
  'status' => 'success',
  'data' => array_values($pesananMap),
]);

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
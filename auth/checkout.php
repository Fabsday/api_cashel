<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin");
header("Access-Control-Max-Age: 3600");
header("Content-Type: application/json; charset=UTF-8");

date_default_timezone_set('Asia/Jakarta');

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

$rawInput = file_get_contents("php://input");
if (empty($rawInput) && !empty($_POST)) {
    $rawInput = json_encode($_POST);
}

$data = json_decode($rawInput, true);

if (empty($rawInput) || !$data) {
    echo json_encode([
        "status"  => "error",
        "message" => "Data tidak diterima. Pastikan Content-Type: application/json",
        "raw"     => $rawInput,
        "post"    => $_POST,
        "method"  => $_SERVER['REQUEST_METHOD'],
    ]);
    exit;
}

$id_akun           = isset($data['id_akun'])          ? (int)$data['id_akun']            : 0;
$total_harga       = isset($data['total_harga'])       ? (int)$data['total_harga']        : 0;
$items             = isset($data['items'])             ? $data['items']                   : [];
$metode_str        = isset($data['metode_pembayaran']) ? trim($data['metode_pembayaran']) : 'Tunai';
$metode_pembayaran = ($metode_str === 'QRIS') ? 'QRIS' : 'Tunai';

if ($id_akun <= 0) {
    echo json_encode(["status" => "error", "message" => "id_akun tidak valid: $id_akun"]);
    exit;
}
if (empty($items)) {
    echo json_encode(["status" => "error", "message" => "Items kosong"]);
    exit;
}

//  validasi id_produk + cek stok mencukupi 
foreach ($items as $index => $item) {
    $id_produk = isset($item['id_produk']) ? (int)$item['id_produk'] : 0;
    $jumlah    = isset($item['jumlah'])    ? (int)$item['jumlah']    : 1;

    if ($id_produk <= 0) {
        echo json_encode(["status" => "error", "message" => "id_produk item ke-$index tidak valid"]);
        exit;
    }

    $cek = $conn->prepare("SELECT nama_produk, stok FROM produk WHERE id_produk = ?");
    $cek->bind_param("i", $id_produk);
    $cek->execute();
    $result = $cek->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(["status" => "error", "message" => "Produk id=$id_produk tidak ditemukan"]);
        $cek->close();
        exit;
    }

    $produk = $result->fetch_assoc();
    $cek->close();

    // cek stok mencukupi sebelum proses apapun
    if ($produk['stok'] < $jumlah) {
        echo json_encode([
            "status"  => "error",
            "message" => "Stok '{$produk['nama_produk']}' tidak mencukupi. Tersisa: {$produk['stok']}, diminta: $jumlah"
        ]);
        exit;
    }
}

// ── STEP 2: Validasi id_akun ─────────────────────────────────────────────────
$cek_akun = $conn->prepare("SELECT id_akun FROM akun WHERE id_akun = ?");
$cek_akun->bind_param("i", $id_akun);
$cek_akun->execute();
$cek_akun->store_result();
if ($cek_akun->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "Akun id=$id_akun tidak ditemukan"]);
    $cek_akun->close();
    exit;
}
$cek_akun->close();

// mulai transaksi 
$conn->begin_transaction();

try {
    // inset tabel pesanan
    $tgl_pesanan  = date('Y-m-d H:i:s');
    $status       = 'tertunda';
    $stmt_pesanan = $conn->prepare(
        "INSERT INTO pesanan (tgl_pesanan, total_harga, status, id_akun) VALUES (?, ?, ?, ?)"
    );
    $stmt_pesanan->bind_param("sisi", $tgl_pesanan, $total_harga, $status, $id_akun);
    if (!$stmt_pesanan->execute()) {
        throw new Exception("Gagal insert pesanan: " . $stmt_pesanan->error);
    }
    $id_pesanan = $conn->insert_id;
    $stmt_pesanan->close();

    // insert detail_pesanan + kurangi stok
    foreach ($items as $item) {
        $id_produk = (int)$item['id_produk'];
        $jumlah    = isset($item['jumlah'])    ? (int)$item['jumlah']    : 1;
        $harga     = isset($item['harga'])     ? (int)$item['harga']     : 0;
        $sub_total = isset($item['sub_total']) ? (int)$item['sub_total'] : ($jumlah * $harga);

        // Insert detail pesanan
        $stmt_detail = $conn->prepare(
            "INSERT INTO detail_pesanan (id_pesanan, jumlah, sub_total, id_produk) VALUES (?, ?, ?, ?)"
        );
        $stmt_detail->bind_param("iiii", $id_pesanan, $jumlah, $sub_total, $id_produk);
        if (!$stmt_detail->execute()) {
            throw new Exception("Gagal insert detail_pesanan: " . $stmt_detail->error);
        }
        $stmt_detail->close();

        // kurangi stok produk secara realtime
        $stmt_stok = $conn->prepare(
            "UPDATE produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?"
        );
        $stmt_stok->bind_param("iii", $jumlah, $id_produk, $jumlah);
        if (!$stmt_stok->execute()) {
            throw new Exception("Gagal update stok produk id=$id_produk: " . $stmt_stok->error);
        }
        if ($stmt_stok->affected_rows === 0) {
            // Kondisi race condition: stok habis tepat saat transaksi berjalan
            throw new Exception("Stok produk id=$id_produk habis atau tidak mencukupi saat checkout");
        }
        $stmt_stok->close();
    }

    // insert tabel pembayaran
    $tgl_hari_ini     = date('Y-m-d H:i:s');
    $status_bayar     = 'tertunda';
    $bukti_pembayaran = '-';

    $stmt_bayar = $conn->prepare(
        "INSERT INTO pembayaran
            (id_pesanan, metode_pembayaran, bukti_pembayaran, status_pembayaran, tanggal_pembayaran, tanggal_pembatalan)
         VALUES (?, ?, ?, ?, ?, NULL)"
    );
    $stmt_bayar->bind_param("issss", $id_pesanan, $metode_pembayaran, $bukti_pembayaran, $status_bayar, $tgl_hari_ini);
    if (!$stmt_bayar->execute()) {
        throw new Exception("Gagal insert pembayaran: " . $stmt_bayar->error);
    }
    $id_pembayaran = $conn->insert_id;
    $stmt_bayar->close();


    $conn->commit();

    echo json_encode([
        "status"        => "success",
        "message"       => "Pesanan berhasil disimpan",
        "id_pesanan"    => $id_pesanan,
        "id_pembayaran" => $id_pembayaran
    ]);

} catch (Exception $e) {

    $conn->rollback();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}

$conn->close();
?>
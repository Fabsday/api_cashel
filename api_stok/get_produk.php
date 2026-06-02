<?php
include 'cors.php';
include 'koneksi.php';

$data = mysqli_query($koneksi, "SELECT * FROM produk ORDER BY id_produk DESC");
$result = array();

while($row = mysqli_fetch_assoc($data)) {
    $result[] = $row;
}

echo json_encode($result);
?>
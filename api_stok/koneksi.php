<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");

$koneksi = mysqli_connect("localhost", "root", "", "cashel");

if (!$koneksi) {
    die(json_encode(["error" => "Koneksi gagal"]));
}
?>
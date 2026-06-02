<?php
$host = "localhost";
$user = "root";
$pass = "";
$database = "cashel"; 

$koneksi_utama = mysqli_connect($host, $user, $pass, $database);

if (!$koneksi_utama) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

$conn = $koneksi_utama; // Untuk fitur Produk
$db   = $koneksi_utama; // Untuk fitur Registrasi
?>
<?php
// db_connection.php

$servername = "localhost";    // Biasanya "localhost"
$username = "aioaomjk_elinktech";           // Ganti dengan username database Anda
$password = "VBY.lN.nntH~qHoT";               // Ganti dengan password database Anda
$dbname = "aioaomjk_db_gurubudi";   // Nama database yang Anda buat

// Membuat koneksi
$conn = new mysqli($servername, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Mengatur header agar output berupa JSON
header('Content-Type: application/json');
?>
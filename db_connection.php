<?php
// db_connection.php

$servername = "localhost";    
$username = "aioaomjk_elinktech";
$password = "VBY.lN.nntH~qHoT";
$dbname = "aioaomjk_shantinareswari";

// Membuat koneksi
$conn = new mysqli($servername, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    // Jika gagal, catat di error log server, jangan tampilkan ke user agar layout tidak rusak
    error_log("Koneksi gagal: " . $conn->connect_error);
} else {
    // Set timezone
    date_default_timezone_set('Asia/Makassar');
    try {
        $conn->query("SET time_zone = '+08:00'");
    } catch (Exception $e) {}
}
?>
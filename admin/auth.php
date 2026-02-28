<?php
session_start();

// Cek apakah sesi 'admin_loggedin' tidak ada ATAU nilainya bukan true
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    // Arahkan ke halaman login yang benar (index.php)
    header("location: index.php");
    // Hentikan eksekusi skrip untuk keamanan
    exit;
}
?>
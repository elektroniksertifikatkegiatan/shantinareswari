<?php
session_start();
// Pastikan path ke db_connection.php benar (naik satu folder)
include '../db_connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil data dan sanitasi sederhana
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Gunakan Prepared Statement untuk keamanan
    $stmt = $conn->prepare("SELECT id, password FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        // Verifikasi password hash
        if (password_verify($password, $row['password'])) {
            // Set session variables
            $_SESSION['admin_loggedin'] = true;
            $_SESSION['username'] = $username;
            $_SESSION['admin_id'] = $row['id']; // Menyimpan ID admin juga berguna
            
            header("location: dashboard.php");
            exit;
        }
    }
    
    // Jika gagal
    header("location: index.php?error=Username atau password salah!");
    exit;
} else {
    // Jika diakses tanpa POST, kembalikan ke form login
    header("location: index.php");
    exit;
}
?>
<?php
// save_message.php

// Matikan error HTML agar tidak merusak format JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');
include 'db_connection.php';

// 1. Cek Koneksi
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Koneksi database gagal']);
    exit;
}

// 2. Ambil Data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (isset($data['name'], $data['email'], $data['message'])) {
    
    $name = strip_tags(trim($data['name']));
    $email = strip_tags(trim($data['email']));
    $message = strip_tags(trim($data['message']));

    if (empty($name) || empty($email) || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Mohon lengkapi semua kolom.']);
        exit;
    }

    // 3. Simpan
    $stmt = $conn->prepare("INSERT INTO messages (name, email, message) VALUES (?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("sss", $name, $email, $message);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Pesan berhasil dikirim ke Admin.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan pesan.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
}
$conn->close();
?>
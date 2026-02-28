<?php
// delete_checkout.php
session_start();
include 'auth.php'; // Pastikan hanya admin yang bisa mengakses
include '../db_connection.php';

// Matikan error display html agar tidak merusak format balasan JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Set header response wajib JSON
header('Content-Type: application/json');

// Pastikan request mengirimkan parameter 'id' melalui method GET (Sesuai dengan fetch di JavaScript)
if (isset($_GET['id'])) {
    
    // Konversi ke integer untuk keamanan tambahan
    $id = intval($_GET['id']);

    // Siapkan statement DELETE berdasarkan ID
    $stmt = $conn->prepare("DELETE FROM sales WHERE id = ?");
    $stmt->bind_param("i", $id);

    // Eksekusi statement dan kembalikan respon JSON
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'Pesanan berhasil dihapus secara permanen.'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Gagal menghapus pesanan. Error: ' . $stmt->error
        ]);
    }

    $stmt->close();
} else {
    // Jika ID tidak dikirimkan
    echo json_encode([
        'success' => false, 
        'message' => 'Akses tidak sah atau ID tidak ditemukan.'
    ]);
}

$conn->close();
?>
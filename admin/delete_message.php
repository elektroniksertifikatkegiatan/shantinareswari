<?php
// delete_message.php

include 'auth.php'; // Keamanan: Pastikan hanya admin yang bisa mengakses
include '../db_connection.php';

// Cek apakah metode request adalah POST dan 'message_id' ada
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_id'])) {
    
    $messageId = (int)$_POST['message_id'];

    // Gunakan prepared statement untuk mencegah SQL injection
    $stmt = $conn->prepare("DELETE FROM messages WHERE id = ?");
    $stmt->bind_param("i", $messageId);

    // Eksekusi query dan cek apakah berhasil
    if ($stmt->execute()) {
        // Jika berhasil, arahkan kembali dengan status 'deleted'
        header("Location: messages.php?status=deleted");
    } else {
        // Jika gagal, arahkan kembali dengan status 'error'
        header("Location: messages.php?status=error");
    }

    $stmt->close();
    $conn->close();

} else {
    // Jika akses tidak sah (bukan POST atau tidak ada ID), arahkan kembali ke halaman pesan
    header("Location: messages.php");
}
exit;
?>
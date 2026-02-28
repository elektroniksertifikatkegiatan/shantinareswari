<?php
// admin/delete_product.php
header('Content-Type: application/json'); // Penting agar JS tidak bingung
include 'auth.php';
include '../db_connection.php';

$response = ['success' => false, 'message' => 'Terjadi kesalahan'];

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // 1. Ambil nama file gambar sebelum data dihapus
    $stmt_select = $conn->prepare("SELECT image FROM products WHERE id = ?");
    $stmt_select->bind_param("i", $id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    if ($row = $result->fetch_assoc()) {
        // Hapus file fisik gambar jika ada
        $image_path = '../' . $row['image']; // Path relatif dari folder admin
        
        // Cek apakah file ada dan bukan link eksternal (http)
        if (!empty($row['image']) && file_exists($image_path) && strpos($row['image'], 'http') === false) {
            unlink($image_path);
        }
    }
    $stmt_select->close();

    // 2. Hapus data dari database
    $stmt_delete = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt_delete->bind_param("i", $id);

    if ($stmt_delete->execute()) {
        $response['success'] = true;
        $response['message'] = 'Produk dan gambar berhasil dihapus!';
    } else {
        $response['message'] = 'Gagal menghapus data dari database.';
    }
    $stmt_delete->close();
} else {
    $response['message'] = 'ID produk tidak ditemukan.';
}

$conn->close();
echo json_encode($response);
?>
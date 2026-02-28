<?php
// admin/delete_rating.php
include __DIR__ . '/auth.php';
include __DIR__ . '/../db_connection.php';

if (isset($_GET['id']) && isset($_GET['key'])) {
    $id = intval($_GET['id']);
    $product_key = $conn->real_escape_string($_GET['key']);

    // 1. Hapus ulasan
    $sql_delete = "DELETE FROM ratings WHERE id = $id";
    if ($conn->query($sql_delete) === TRUE) {
        
        // 2. Hitung ulang rata-rata rating produk setelah penghapusan
        $sql_avg = "SELECT AVG(rating_value) as avg_rating, COUNT(*) as total_reviews 
                    FROM ratings WHERE product_key = '$product_key'";
        $result_avg = $conn->query($sql_avg);
        $row_avg = $result_avg->fetch_assoc();
        
        // Jika tidak ada review tersisa, set ke 5.0 atau 0 (default)
        $new_rating = $row_avg['avg_rating'] ? number_format($row_avg['avg_rating'], 1) : 5.0;
        $total_reviews = $row_avg['total_reviews'];

        // Update tabel products
        $sql_update_product = "UPDATE products SET rating = '$new_rating', reviews = '$total_reviews' WHERE product_key = '$product_key'";
        $conn->query($sql_update_product);

        // Redirect Sukses
        echo "<script>
            alert('Ulasan berhasil dihapus.');
            window.location.href = 'ratings.php';
        </script>";
    } else {
        echo "Error deleting record: " . $conn->error;
    }
} else {
    header("Location: ratings.php");
    exit;
}
?>
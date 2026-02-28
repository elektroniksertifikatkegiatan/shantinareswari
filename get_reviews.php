<?php
// get_reviews.php
ini_set('display_errors', 0);
ob_start();

header('Content-Type: application/json');
include 'db_connection.php';

$reviews = [];

if (isset($_GET['product_id'])) {
    $product_id = intval($_GET['product_id']);

    // Ambil product_key
    $stmt = $conn->prepare("SELECT product_key FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $product_key = $row['product_key'];

        // Ambil review (PERBAIKAN NAMA KOLOM DI SINI)
        // Kita ambil 'rating_value' sebagai 'rating', dan 'review_text' sebagai 'review' agar frontend tidak perlu diubah
        $query = $conn->prepare("SELECT name, rating_value as rating, review_text as review, created_at FROM ratings WHERE product_key = ? ORDER BY created_at DESC");
        $query->bind_param("s", $product_key);
        $query->execute();
        $reviews_res = $query->get_result();
        
        while ($r = $reviews_res->fetch_assoc()) {
            $reviews[] = $r;
        }
    }
}

ob_end_clean();
echo json_encode($reviews);
?>
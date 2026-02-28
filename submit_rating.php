<?php
// FILE: submit_rating.php
header('Content-Type: application/json');
include 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_key = $_POST['product_key'] ?? '';
    $name = $_POST['name'] ?? 'Anonim';
    $rating = (int)($_POST['rating'] ?? 0);
    $review = $_POST['review'] ?? '';

    if (empty($product_key) || $rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Data tidak valid.']);
        exit;
    }

    // Pastikan koneksi DB ada
    if ($conn->connect_error) {
        echo json_encode(['success' => false, 'message' => 'Koneksi database gagal.']);
        exit;
    }

    // Insert ke Database
    // FITUR 3: Data tersimpan di DB, otomatis terbaca oleh Admin & Landing Page
    $stmt = $conn->prepare("INSERT INTO ratings (product_key, customer_name, rating_value, review_text, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("ssis", $product_key, $name, $rating, $review);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan ulasan: ' . $conn->error]);
    }

    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Metode request salah.']);
}
?>
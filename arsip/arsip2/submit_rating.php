<?php
// submit_rating.php

include 'db_connection.php';

// Mengambil data JSON yang dikirim dari JavaScript
$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['productId']) && isset($data['ratingValue'])) {
    $productId = $data['productId'];
    $ratingValue = (int)$data['ratingValue'];

    // Validasi sederhana
    if ($ratingValue >= 1 && $ratingValue <= 5) {
        
        // Menggunakan prepared statement untuk keamanan
        $stmt = $conn->prepare("INSERT INTO ratings (product_key, rating_value) VALUES (?, ?)");
        $stmt->bind_param("si", $productId, $ratingValue);

        if ($stmt->execute()) {
            // Query untuk mendapatkan data rating terbaru
            $sql = "SELECT 
                        COALESCE(AVG(r.rating_value), 0) as newRating,
                        COUNT(r.id) as newReviews
                    FROM ratings r WHERE r.product_key = ?";
            
            $stmt_new = $conn->prepare($sql);
            $stmt_new->bind_param("s", $productId);
            $stmt_new->execute();
            $result = $stmt_new->get_result()->fetch_assoc();
            
            echo json_encode([
                'success' => true,
                'message' => 'Rating berhasil disimpan!',
                'newRating' => (float)$result['newRating'],
                'newReviews' => (int)$result['newReviews']
            ]);
            $stmt_new->close();
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan rating.']);
        }
        $stmt->close();
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Nilai rating tidak valid.']);
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
}

$conn->close();
?>
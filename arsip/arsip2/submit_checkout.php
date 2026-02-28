<?php
// submit_checkout.php

include 'db_connection.php';

// Mengambil data cart (keranjang) dari JavaScript
$cartData = json_decode(file_get_contents('php://input'), true);

if (is_array($cartData) && !empty($cartData)) {
    // Siapkan statement SQL untuk memasukkan data penjualan
    $stmt = $conn->prepare("INSERT INTO sales (product_key, quantity) VALUES (?, ?)");

    $success = true;
    foreach ($cartData as $item) {
        if (isset($item['id']) && isset($item['quantity'])) {
            $productId = $item['id'];
            $quantity = (int)$item['quantity'];

            // Bind parameter dan eksekusi untuk setiap item di keranjang
            $stmt->bind_param("si", $productId, $quantity);
            if (!$stmt->execute()) {
                $success = false;
                // Anda bisa menambahkan logging error di sini jika perlu
            }
        }
    }

    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Checkout berhasil dicatat.']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal mencatat beberapa item checkout.']);
    }

    $stmt->close();

} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data keranjang tidak valid.']);
}

$conn->close();
?>
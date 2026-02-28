<?php
// get_products.php

// Matikan error display agar tidak merusak format JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Header JSON wajib ada di sini
header('Content-Type: application/json');

include 'db_connection.php';

// Cek koneksi sebelum lanjut
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Koneksi database bermasalah']);
    exit;
}

// PERBAIKAN: 
// 1. Menggunakan r.rating_value (bukan r.rating)
// 2. Menambahkan p.id, p.category, dan p.cost_price ke dalam SELECT dan GROUP BY
$sql = "SELECT 
            p.id as real_id,
            p.product_key, 
            p.name, 
            p.category,
            p.price, 
            p.cost_price,
            p.image, 
            p.description,
            COALESCE(AVG(r.rating_value), 0) as rating, 
            COUNT(DISTINCT r.id) as reviews,
            COALESCE(sales_summary.total_quantity, 0) as sold_count
        FROM 
            products p
        LEFT JOIN 
            ratings r ON p.product_key = r.product_key
        LEFT JOIN (
            SELECT 
                product_key, 
                SUM(quantity) as total_quantity 
            FROM sales 
            GROUP BY product_key
        ) AS sales_summary ON p.product_key = sales_summary.product_key
        GROUP BY
            p.id, p.product_key, p.name, p.category, p.price, p.cost_price, p.image, p.description
        ORDER BY
            p.id DESC";

$result = $conn->query($sql);

if ($result) {
    $products = [];
    while ($row = $result->fetch_assoc()) {
        // Konversi tipe data
        $row['rating'] = (float)$row['rating'];
        $row['reviews'] = (int)$row['reviews'];
        $row['price'] = (int)$row['price'];
        $row['cost_price'] = (int)$row['cost_price'];
        $row['sold_count'] = (int)$row['sold_count'];
        
        // Mapping ID (Mengikuti struktur awal yang dibutuhkan JS)
        $row['id'] = $row['real_id']; 
        
        $products[] = $row;
    }
    echo json_encode($products);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal mengambil data produk: ' . $conn->error]);
}

$conn->close();
?>
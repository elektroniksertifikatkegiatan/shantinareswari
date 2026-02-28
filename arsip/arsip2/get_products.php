<?php
// get_products.php

include 'db_connection.php';

$response = [];

// [DIUBAH] Query sekarang menggunakan subquery untuk menghitung 'sold_count' secara akurat
// Ini mencegah perkalian data penjualan yang disebabkan oleh join dengan tabel ratings.
$sql = "SELECT 
            p.product_key, 
            p.name, 
            p.price, 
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
            p.product_key, p.name, p.price, p.image, p.description
        ORDER BY
            p.id";

$result = $conn->query($sql);

if ($result) {
    $products = [];
    while ($row = $result->fetch_assoc()) {
        // Mengubah tipe data agar sesuai dengan JavaScript
        $row['rating'] = (float)$row['rating'];
        $row['reviews'] = (int)$row['reviews'];
        $row['price'] = (int)$row['price'];
        $row['sold_count'] = (int)$row['sold_count'];
        
        // Menggunakan product_key sebagai 'id' di frontend
        $row['id'] = $row['product_key'];
        unset($row['product_key']); // Hapus kolom duplikat
        $products[] = $row;
    }
    echo json_encode($products);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal mengambil data produk: ' . $conn->error]);
}

$conn->close();
?>
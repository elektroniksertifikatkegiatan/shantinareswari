<?php
// save_rating.php
include 'db_connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil dan bersihkan data input
    $product_key = $conn->real_escape_string($_POST['product_key']);
    $product_id = intval($_POST['product_id']); // ID untuk redirect
    $name = $conn->real_escape_string($_POST['name']);
    $rating = intval($_POST['rating']);
    $review = $conn->real_escape_string($_POST['review']);

    // Validasi input
    if (empty($name) || empty($rating) || empty($product_key)) {
        echo "<script>alert('Mohon lengkapi semua data!'); window.history.back();</script>";
        exit;
    }

    // 1. Simpan ke tabel ratings
    // Kita simpan nama ke kolom 'customer_name' dan 'name' untuk kompatibilitas database
    $sql_insert = "INSERT INTO ratings (product_key, name, customer_name, rating_value, review_text, rating_date) 
                   VALUES ('$product_key', '$name', '$name', '$rating', '$review', NOW())";

    if ($conn->query($sql_insert) === TRUE) {
        
        // 2. Update Rata-rata Rating di tabel products
        // Hitung rata-rata baru
        $sql_avg = "SELECT AVG(rating_value) as avg_rating, COUNT(*) as total_reviews 
                    FROM ratings WHERE product_key = '$product_key'";
        $result_avg = $conn->query($sql_avg);
        $row_avg = $result_avg->fetch_assoc();
        
        $new_rating = $row_avg['avg_rating'] ? number_format($row_avg['avg_rating'], 1) : 5.0;
        $total_reviews = $row_avg['total_reviews'];

        // Update tabel products
        $sql_update_product = "UPDATE products SET rating = '$new_rating', reviews = '$total_reviews' WHERE product_key = '$product_key'";
        $conn->query($sql_update_product);

        // Redirect kembali ke halaman detail produk dengan pesan sukses
        echo "<script>
                alert('Terima kasih! Ulasan Anda telah berhasil dikirim.');
                window.location.href = 'product_detail.php?id=$product_id';
              </script>";
    } else {
        echo "Error: " . $sql_insert . "<br>" . $conn->error;
    }
} else {
    header("Location: index.php");
    exit;
}
?>
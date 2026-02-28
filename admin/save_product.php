<?php
include __DIR__ . '/auth.php';
include __DIR__ . '/../db_connection.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $cost_price = isset($_POST['cost_price']) ? $_POST['cost_price'] : 0; // Menangkap Harga Modal
    $desc = $_POST['description'];
    
    // Generate unique product key
    $product_key = uniqid('prod_');

    // Upload Image
    $target_dir = "../uploads/";
    if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
    
    $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
    $new_filename = "prodimg_" . uniqid() . "." . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    // Path untuk disimpan di DB (relatif terhadap index.php utama)
    $db_image_path = "uploads/" . $new_filename;

    if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
        // Simpan ke DB dengan cost_price
        $stmt = $conn->prepare("INSERT INTO products (product_key, name, category, price, cost_price, description, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiiss", $product_key, $name, $category, $price, $cost_price, $desc, $db_image_path);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal upload gambar']);
    }
}
?>
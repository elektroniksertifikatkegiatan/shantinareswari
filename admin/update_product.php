<?php
include __DIR__ . '/auth.php';
include __DIR__ . '/../db_connection.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $cost_price = isset($_POST['cost_price']) ? $_POST['cost_price'] : 0; // Tangkap data modal
    $desc = $_POST['description'];

    // Cek apakah ada gambar baru
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "../uploads/";
        $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $new_filename = "prodimg_" . uniqid() . "." . $file_extension;
        $target_file = $target_dir . $new_filename;
        $db_image_path = "uploads/" . $new_filename;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            // Update dengan gambar & cost_price
            $stmt = $conn->prepare("UPDATE products SET name=?, category=?, price=?, cost_price=?, description=?, image=? WHERE id=?");
            $stmt->bind_param("ssiissi", $name, $category, $price, $cost_price, $desc, $db_image_path, $id);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal upload gambar']);
            exit;
        }
    } else {
        // Update tanpa gambar, hanya data (termasuk cost_price)
        $stmt = $conn->prepare("UPDATE products SET name=?, category=?, price=?, cost_price=?, description=? WHERE id=?");
        $stmt->bind_param("ssiisi", $name, $category, $price, $cost_price, $desc, $id);
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $conn->error]);
    }
}
?>
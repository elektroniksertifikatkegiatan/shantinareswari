<?php
// submit_checkout.php
// Matikan display error agar tidak merusak format JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Pastikan tidak ada output sebelum header JSON
header('Content-Type: application/json; charset=utf-8');

include 'db_connection.php';

try {
    // Ambil data JSON dari request
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('Data JSON tidak valid.');
    }

    // Validasi Data Customer
    if (empty($data['customerData']['name']) || empty($data['customerData']['wa'])) {
        throw new Exception('Nama dan Nomor WhatsApp wajib diisi.');
    }

    $customerName = trim($data['customerData']['name']);
    $customerWa = trim($data['customerData']['wa']);
    $customerMessage = isset($data['customerData']['message']) ? trim($data['customerData']['message']) : '-';
    
    // Pastikan nomor WA hanya angka
    $customerWa = preg_replace('/[^0-9]/', '', $customerWa); 

    $cartData = $data['cartData'];
    if (empty($cartData)) {
        throw new Exception('Keranjang belanja kosong.');
    }

    // Generate Token Unik
    $receiptToken = bin2hex(random_bytes(16));

    // Siapkan Query Insert
    $stmt = $conn->prepare("INSERT INTO sales (product_key, quantity, customer_name, customer_wa, customer_message, receipt_token) VALUES (?, ?, ?, ?, ?, ?)");

    if (!$stmt) {
        throw new Exception("Database Error: " . $conn->error);
    }

    $successCount = 0;
    $errors = [];

    foreach ($cartData as $item) {
        $incomingId = $item['id'];
        $quantity = (int)$item['quantity'];
        $finalProductKey = null;

        // LOGIKA PENCARIAN KEY PRODUK (Agar kompatibel dengan ID angka atau String Key)
        
        // 1. Cek apakah incomingId sudah berupa product_key?
        $checkKey = $conn->prepare("SELECT product_key FROM products WHERE product_key = ?");
        $checkKey->bind_param("s", $incomingId);
        $checkKey->execute();
        $resKey = $checkKey->get_result();

        if ($resKey->num_rows > 0) {
            $finalProductKey = $incomingId;
        } else {
            // 2. Jika bukan key, cek apakah itu ID (Integer)?
            $checkId = $conn->prepare("SELECT product_key FROM products WHERE id = ?");
            $checkId->bind_param("i", $incomingId);
            $checkId->execute();
            $resId = $checkId->get_result();

            if ($resId->num_rows > 0) {
                $row = $resId->fetch_assoc();
                $finalProductKey = $row['product_key'];
            }
            $checkId->close();
        }
        $checkKey->close();

        // Simpan jika key ditemukan
        if ($finalProductKey) {
            $stmt->bind_param("sissss", $finalProductKey, $quantity, $customerName, $customerWa, $customerMessage, $receiptToken);
            if ($stmt->execute()) {
                $successCount++;
            }
        }
    }

    $stmt->close();
    $conn->close();

    if ($successCount > 0) {
        echo json_encode([
            'success' => true,
            'receipt_token' => $receiptToken,
            'message' => 'Pesanan berhasil disimpan.'
        ]);
    } else {
        throw new Exception('Gagal menyimpan pesanan. Produk tidak ditemukan di database.');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
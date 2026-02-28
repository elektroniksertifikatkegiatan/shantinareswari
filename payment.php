<?php
// payment.php - Fix Logo Mobile & Payment Logic

// Include database connection
include 'db_connection.php';

// Check if token is present
if (!isset($_GET['token'])) {
    die("Akses ditolak: Token tidak valid.");
}

$token = $_GET['token'];

// Fetch checkout data based on token
// JOIN KE TABEL PRODUCTS UNTUK MENGAMBIL HARGA DAN NAMA PRODUK
$query = "SELECT s.quantity, s.customer_name, s.customer_wa, p.name AS product_name, p.price 
          FROM sales s 
          JOIN products p ON s.product_key = p.product_key 
          WHERE s.receipt_token = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

$total_price = 0;
$product_list_array = [];
$customer_name = "";
$customer_wa = "";
$found = false;

if ($result->num_rows > 0) {
    $found = true;
    // Loop melalui semua item yang dibeli dengan token ini
    while ($row = $result->fetch_assoc()) {
        // Ambil data customer (diambil dari baris mana saja sama)
        $customer_name = $row['customer_name'];
        $customer_wa = $row['customer_wa'];
        
        // Hitung subtotal per item (Harga x Jumlah)
        $subtotal = $row['price'] * $row['quantity'];
        
        // Tambahkan ke total keseluruhan
        $total_price += $subtotal;
        
        // Buat format list produk, misal: "Buku (x2)"
        $product_list_array[] = $row['product_name'] . " (x" . $row['quantity'] . ")";
    }
    
    // Gabungkan array produk menjadi string
    $product_details = implode(", ", $product_list_array);
    
    // Format pesan WhatsApp untuk konfirmasi
    $wa_number = "6281936513573"; 
    $message = "Halo Admin Shanti Nareswari,\n\n";
    $message .= "Saya sudah melakukan pembayaran untuk pesanan berikut:\n";
    $message .= "--------------------------------------------------\n";
    $message .= "*Nama*: " . $customer_name . "\n";
    $message .= "*No. WA*: " . $customer_wa . "\n";
    $message .= "*Detail Produk*: " . $product_details . "\n";
    $message .= "*Total Bayar*: Rp " . number_format($total_price, 0, ',', '.') . "\n";
    $message .= "--------------------------------------------------\n";
    $message .= "Mohon segera diproses. Terima kasih! 🙏";
    
    $wa_link = "https://wa.me/" . $wa_number . "?text=" . urlencode($message);

} else {
    die("Pesanan tidak ditemukan atau token kadaluarsa.");
}

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Shanti Nareswari</title>
    <link rel="icon" type="image/png" href="https://shantinareswari.elinktech.id/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background-color: #f3f4f6;
        }
        .copy-btn {
            background-color: #e5e7eb; 
            color: #374151;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            cursor: pointer;
            transition: background-color 0.2s;
            margin-top: 5px;
            display: inline-flex;
            align-items: center;
        }
        .copy-btn:hover {
            background-color: #d1d5db;
        }
        .copy-btn svg {
            width: 12px;
            height: 12px;
            margin-right: 4px;
        }
    </style>
</head>
<body class="font-sans text-gray-800">

    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden">
            
            <div class="bg-white p-6 text-center border-b border-gray-100">
                <img src="uploads/logo.png" 
                     onerror="this.onerror=null; this.src='https://shantinareswari.elinktech.id/logo.png';" 
                     alt="Shanti Nareswari Logo" 
                     class="h-16 mx-auto mb-2 object-contain">
                     
                <h1 class="text-xl font-bold text-blue-900">Shanti Nareswari</h1>
                <p class="text-sm text-gray-500">Selesaikan pembayaran Anda</p>
            </div>

            <div class="p-6 bg-blue-50 border-b border-blue-100">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-gray-600 font-medium">Total Pembayaran</span>
                    <span class="text-2xl font-bold text-blue-700">Rp <?php echo number_format($total_price, 0, ',', '.'); ?></span>
                </div>
                <div class="text-xs text-gray-500 mt-2 p-2 bg-white rounded border border-blue-200">
                    <strong>Detail Pesanan:</strong><br>
                    <?php echo htmlspecialchars($product_details); ?>
                </div>
            </div>

            <div class="p-6">
                <h2 class="text-lg font-semibold mb-4 text-center">Pilih Metode Pembayaran Anda:</h2>
                
                <div class="space-y-4">
                    
                    <div class="border rounded-lg p-4 flex items-start hover:shadow-md transition-shadow bg-white">
                        <div class="mr-4 flex-shrink-0">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/2/2e/BRI_2020.svg" alt="Bank BRI" class="h-10 w-auto object-contain">
                        </div>
                        <div class="flex-grow">
                            <h3 class="font-bold text-gray-800">Transfer Bank BRI</h3>
                            <p class="text-sm text-gray-600">No. Rekening: <span id="rek-bri" class="font-mono font-semibold">348501017130530</span></p>
                            <p class="text-sm text-gray-600">a.n. I Gede Budi Adi Mahardika</p>
                            <button onclick="copyToClipboard('rek-bri')" class="copy-btn">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                                Salin
                            </button>
                        </div>
                    </div>

                    <div class="border rounded-lg p-4 flex items-start hover:shadow-md transition-shadow bg-white">
                        <div class="mr-4 flex-shrink-0">
                            <img src="uploads/logobpd.jpeg" 
                                 onerror="this.onerror=null; this.src='https://shantinareswari.elinktech.id/uploads/logobpd.jpeg';" 
                                 alt="Bank BPD Bali" 
                                 class="h-10 w-auto object-contain">
                        </div>
                        <div class="flex-grow">
                            <h3 class="font-bold text-gray-800">Transfer Bank BPD Bali</h3>
                            <p class="text-sm text-gray-600">No. Rekening: <span id="rek-bpd" class="font-mono font-semibold">0110205345500</span></p>
                            <p class="text-sm text-gray-600">a.n. I Gede Budi Adi Mahardika</p>
                            <button onclick="copyToClipboard('rek-bpd')" class="copy-btn">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                                Salin
                            </button>
                        </div>
                    </div>

                </div>
            </div>

            <div class="bg-gray-50 p-6 text-center border-t border-gray-100">
                <p class="text-sm text-gray-600 mb-4">Sudah melakukan transfer? Konfirmasi pembayaran Anda sekarang.</p>
                <a href="<?php echo $wa_link; ?>" target="_blank" class="bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-6 rounded-full inline-flex items-center transition-colors shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                    Konfirmasi via WhatsApp
                </a>
            </div>

        </div>
        
        <div class="fixed bottom-4 text-center w-full text-xs text-gray-400">
            &copy; 2026 Shanti Nareswari. All rights reserved.
        </div>
    </div>

    <script>
        function copyToClipboard(elementId) {
            var copyText = document.getElementById(elementId);
            var textArea = document.createElement("textarea");
            textArea.value = copyText.textContent;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand("Copy");
            textArea.remove();
            
            // Optional: Show feedback
            alert("Nomor rekening berhasil disalin: " + copyText.textContent);
        }
    </script>
</body>
</html>
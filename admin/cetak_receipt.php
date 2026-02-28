<?php
// admin/cetak_receipt.php
// UPDATE: Fix Nama File, Spasi Total, Hapus Border Luar

// 1. Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Koneksi
if (!file_exists('../db_connection.php')) {
    die("Error: File koneksi database tidak ditemukan.");
}
include '../db_connection.php';

// 3. Timezone
date_default_timezone_set('Asia/Makassar');

// 4. Token & Data
if (!isset($_GET['token'])) {
    die("Error: Token tidak valid.");
}

$token = $_GET['token'];

$query = "SELECT s.quantity, s.customer_name, s.customer_wa, p.name AS product_name, p.price 
          FROM sales s 
          JOIN products p ON s.product_key = p.product_key 
          WHERE s.receipt_token = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

$total_price = 0;
$items = [];
$customer_name = "Pelanggan";
$customer_wa = "";

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $customer_name = $row['customer_name'];
        $customer_wa = $row['customer_wa'];
        
        $subtotal = $row['price'] * $row['quantity'];
        $total_price += $subtotal;
        
        $items[] = [
            'name' => $row['product_name'],
            'qty' => $row['quantity'],
            'price' => $row['price'],
            'subtotal' => $subtotal
        ];
    }
} else {
    die("Data tidak ditemukan.");
}

// Persiapan Nama File PDF (Ganti spasi dengan underscore)
$filename_clean = preg_replace('/[^A-Za-z0-9]/', '_', $customer_name);
$pdf_filename = "Tanda_Terima_" . $filename_clean . ".pdf";

// QR Code
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
$current_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$qr_api_url = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($current_url);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Tanda Terima</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        body { font-family: 'Courier New', Courier, monospace; }
        .single-line { white-space: nowrap !important; }
        
        @media print {
            .no-print { display: none !important; }
            body { background-color: white; }
        }
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">

    <div id="receipt-content" class="bg-white p-8 pb-12 w-full max-w-3xl relative">
        
        <div class="text-center mb-6 border-b-2 border-dashed border-gray-300 pb-6">
            <img src="../uploads/logo.png" alt="Logo" class="h-24 mx-auto mb-3 object-contain" onerror="this.style.display='none'">
            <h1 class="text-2xl font-bold uppercase tracking-widest text-gray-800">Tanda Terima</h1>
            <p class="text-sm text-gray-600 mt-1 font-semibold">shantinareswari.id | +6281936513573</p>
            <p class="text-xs text-gray-500 mt-2">Dicetak: <?php echo date('d F Y H:i:s'); ?> WITA</p>
        </div>

        <div class="mb-6 text-sm">
            <table class="w-full">
                <tr>
                    <td class="text-gray-600 w-32 py-1">Pelanggan</td>
                    <td class="font-bold text-gray-800 py-1">: <?php echo htmlspecialchars($customer_name); ?></td>
                </tr>
                <tr>
                    <td class="text-gray-600 py-1">WhatsApp</td>
                    <td class="font-bold text-gray-800 py-1">: <?php echo htmlspecialchars($customer_wa); ?></td>
                </tr>
                <tr>
                    <td class="text-gray-600 py-1">ID Transaksi</td>
                    <td class="font-mono text-gray-800 py-1">: <?php echo substr($token, 0, 12) . '...'; ?></td>
                </tr>
            </table>
        </div>

        <table class="w-full text-sm mb-6">
            <thead>
                <tr class="border-b-2 border-gray-800">
                    <th class="text-left py-2 text-gray-600">PRODUK</th>
                    <th class="text-center py-2 text-gray-600">QTY</th>
                    <th class="text-right py-2 text-gray-600 single-line">HARGA</th>
                    <th class="text-right py-2 text-gray-600 single-line">SUBTOTAL</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr class="border-b border-dashed border-gray-300">
                    <td class="py-2 font-medium"><?php echo htmlspecialchars($item['name']); ?></td>
                    <td class="text-center py-2"><?php echo $item['qty']; ?></td>
                    <td class="text-right py-2 single-line">
                        Rp <?php echo number_format($item['price'], 0, ',', '.'); ?>
                    </td>
                    <td class="text-right py-2 font-bold single-line">
                        Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-right py-4 font-bold text-base uppercase text-gray-600 single-line pr-8">
                        Total Pembayaran
                    </td>
                    <td class="text-right py-4 font-bold text-xl text-blue-900 single-line">
                        Rp <?php echo number_format($total_price, 0, ',', '.'); ?>
                    </td>
                </tr>
            </tfoot>
        </table>

        <div class="text-center mt-8 pt-6 border-t-2 border-dashed border-gray-300 mb-4">
            <div class="flex justify-center mb-4">
                <img src="<?php echo $qr_api_url; ?>" alt="QR Code" class="border p-2 bg-white w-24 h-24">
            </div>
            <p class="text-xs text-gray-500 italic max-w-md mx-auto">
                Lembar Tanda Terima Pembayaran ini sah, dicetak dari sistem E-commerce shantinareswari.id
            </p>
            <p class="text-xs text-gray-400 mt-2 font-semibold tracking-wide uppercase">TERIMA KASIH TELAH BERBELANJA</p>
        </div>

        <div class="mt-8 text-center no-print" data-html2canvas-ignore="true">
            <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-full shadow-lg text-sm sm:text-base mb-2 sm:mb-0">
                Cetak
            </button>

            <button onclick="downloadPDF()" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-full shadow-lg ml-2 text-sm sm:text-base mb-2 sm:mb-0">
                Unduh PDF
            </button>

            <button onclick="window.close()" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded-full shadow-lg ml-2 text-sm sm:text-base">
                Tutup
            </button>
        </div>

    </div>

    <script>
        function downloadPDF() {
            var element = document.getElementById('receipt-content');
            
            // Mengambil nama file dari PHP
            var fileName = '<?php echo $pdf_filename; ?>';

            var opt = {
                margin:       [0.2, 0.2, 0.5, 0.2], 
                filename:     fileName, // Nama file sesuai nama pelanggan
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true, scrollY: 0 }, 
                jsPDF:        { unit: 'in', format: 'a4', orientation: 'portrait' }
            };

            html2pdf().set(opt).from(element).save();
        }
    </script>

</body>
</html>
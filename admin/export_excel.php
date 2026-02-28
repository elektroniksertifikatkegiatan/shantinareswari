<?php
// admin/export_excel.php
include __DIR__ . '/auth.php';
include __DIR__ . '/../db_connection.php';

// Nama file saat didownload
$filename = "Laporan_Penjualan_" . date('Ymd') . ".xls";

// Header agar browser mengenali ini sebagai file Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Query Data (Sama seperti di checkouts.php)
$query = "SELECT s.*, p.name as product_name, p.price, p.cost_price 
          FROM sales s 
          LEFT JOIN products p ON s.product_key = p.product_key 
          ORDER BY s.sale_date DESC";
$result = $conn->query($query);

// Membuat tabel HTML yang akan dibaca Excel sebagai spreadsheet
echo '<table border="1">';
echo '<thead>
        <tr style="background-color: #f2f2f2;">
            <th>No</th>
            <th>Tanggal</th>
            <th>Pelanggan</th>
            <th>WhatsApp</th>
            <th>Nama Produk</th>
            <th>Qty</th>
            <th>Harga Jual</th>
            <th>Harga Modal</th>
            <th>Total Pendapatan</th>
            <th>Profit</th>
            <th>Catatan/Token</th>
        </tr>
      </thead>';
echo '<tbody>';

if ($result && $result->num_rows > 0) {
    $no = 1;
    while ($row = $result->fetch_assoc()) {
        $qty = $row['quantity'];
        $price = $row['price'];
        $cost_price = isset($row['cost_price']) ? $row['cost_price'] : 0;
        
        $total_modal = $qty * $cost_price;
        $total_pendapatan = $qty * $price;
        $profit = $total_pendapatan - $total_modal;
        
        echo '<tr>';
        echo '<td>' . $no++ . '</td>';
        echo '<td>' . date('d/m/Y H:i', strtotime($row['sale_date'])) . '</td>';
        echo '<td>' . htmlspecialchars($row['customer_name']) . '</td>';
        // Tanda kutip satu (') di depan WA agar Excel membacanya sebagai teks (biar angka 0 tidak hilang)
        echo '<td>\'' . htmlspecialchars($row['customer_wa']) . '</td>';
        echo '<td>' . htmlspecialchars($row['product_name']) . '</td>';
        echo '<td>' . $qty . '</td>';
        echo '<td>' . $price . '</td>';
        echo '<td>' . $cost_price . '</td>';
        echo '<td>' . $total_pendapatan . '</td>';
        echo '<td>' . $profit . '</td>';
        echo '<td>' . htmlspecialchars($row['receipt_token']) . '</td>';
        echo '</tr>';
    }
} else {
    echo '<tr><td colspan="11">Tidak ada data penjualan.</td></tr>';
}

echo '</tbody>';
echo '</table>';
exit;
?>
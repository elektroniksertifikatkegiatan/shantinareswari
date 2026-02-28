<?php 
include __DIR__ . '/auth.php'; 
include __DIR__ . '/../db_connection.php'; 
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penjualan - Admin</title>
    <link rel="icon" type="image/png" href="https://shantinareswari.id/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    
    <style>
        body { background-color: #f8f9fa; overflow-x: hidden; }
        .main-content { flex-grow: 1; min-width: 0; }
        
        .col-finance {
            white-space: nowrap; 
            font-size: 0.85rem;
            vertical-align: middle;
        }

        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* --- SETUP KHUSUS PDF --- */
        #pdf-header {
            display: none;
            text-align: center;
            margin-bottom: 15px;
            color: #000;
        }
        #pdf-header h2 { margin: 0; font-size: 20px; font-weight: bold; text-transform: uppercase; }
        #pdf-header p { margin: 2px 0 0; font-size: 10px; color: #333; }
        #pdf-header hr { border: 1px solid #000; margin-top: 10px; margin-bottom: 10px; }

        /* Mode PDF Aktif */
        .pdf-mode {
            background-color: #fff !important;
            padding: 0 !important;
        }

        .pdf-mode table {
            width: 99%; /* Lebar maksimal */
            margin: 0 auto;
            border-collapse: collapse;
            border: 1px solid #000 !important;
        }
        
        /* GAYA SEL TABEL DI PDF */
        .pdf-mode th, .pdf-mode td {
            border: 1px solid #000 !important;
            
            /* [PERUBAHAN PENTING] */
            padding: 4px 3px !important; /* Padding diperkecil (AtasBawah 4px, KiriKanan 3px) */
            font-size: 9px !important;   /* Font diperkecil agar muat 1 baris */
            white-space: nowrap !important; /* Memaksa teks TIDAK BOLEH turun baris */
            
            color: #000 !important;
            background-color: #fff !important;
            vertical-align: middle !important;
        }

        /* Khusus kolom No dan Qty bisa center */
        .pdf-mode td.text-center { text-align: center !important; }
        
        /* Khusus kolom Uang rata kanan */
        .pdf-mode td.text-end { text-align: right !important; }

        /* Membolehkan wrap text HANYA untuk Nama Produk & Pelanggan jika terlalu panjang */
        .pdf-mode td.wrap-text {
            white-space: normal !important; 
            line-height: 1.1;
        }

        /* HEADER TABEL PDF */
        .pdf-mode thead { display: table-header-group; }
        .pdf-mode thead th {
            background-color: #d1d1d1 !important;
            font-weight: bold !important;
            text-align: center !important;
            border-bottom: 2px solid #000 !important;
            font-size: 9px !important; /* Font header juga kecil */
        }

        /* ANTI POTONG HALAMAN */
        .pdf-mode tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        /* Border Kanan Kolom Terakhir */
        .pdf-mode th:last-child, .pdf-mode td:last-child {
            border-right: 1px solid #000 !important;
        }

        .pdf-mode .text-primary, .pdf-mode .text-success, .pdf-mode .text-muted {
            color: #000 !important;
        }

        @media (min-width: 992px) {
            .sidebar-nav {
                transform: none !important;
                visibility: visible !important;
                height: 100vh;
                position: sticky;
                top: 0;
                width: 250px;
                display: block !important;
            }
            .offcanvas-backdrop { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include __DIR__ . '/_header.php'; ?>
            <main class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3">Data Penjualan (Checkouts)</h1>
                    
                    <div class="btn-group">
                        <button onclick="downloadPDF()" class="btn btn-danger">
                            <i class="bi bi-file-earmark-pdf me-2"></i>Unduh PDF
                        </button>
                        <a href="export_excel.php" target="_blank" class="btn btn-success">
                            <i class="bi bi-file-earmark-excel me-2"></i>Unduh Excel
                        </a>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div id="print-area">
                            
                            <div id="pdf-header">
                                <h2>Rekapan Laporan Penjualan</h2>
                                <h3 style="font-size: 14px; margin-top: 2px;">shantinareswari.id</h3>
                                <p>Tanggal Cetak: <?php echo date('d F Y, H:i'); ?> WITA</p>
                                <hr>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover align-middle table-bordered mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 25px;">No</th>
                                            <th class="col-finance">Tanggal</th>
                                            <th style="width: 140px;">Pelanggan</th>
                                            <th style="width: 140px;">Produk</th>
                                            <th class="text-center" style="width: 30px;">Qty</th>
                                            <th class="text-end col-finance">Harga Jual</th>
                                            <th class="text-end col-finance">Modal</th>
                                            <th class="text-end col-finance">Profit</th>
                                            <th class="text-end col-finance">Total</th>
                                            <th class="text-center no-print" style="width: 80px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = "SELECT s.*, p.name as product_name, p.price, p.cost_price 
                                                  FROM sales s 
                                                  LEFT JOIN products p ON s.product_key = p.product_key 
                                                  ORDER BY s.sale_date DESC";
                                        
                                        $result = $conn->query($query);
                                        
                                        if ($result && $result->num_rows > 0) {
                                            $no = 1;
                                            $sum_total = 0;
                                            $sum_profit = 0;
                                            
                                            while ($row = $result->fetch_assoc()) {
                                                $qty = $row['quantity'];
                                                $price = $row['price'];
                                                $cost_price = isset($row['cost_price']) ? $row['cost_price'] : 0;
                                                
                                                $total_modal = $qty * $cost_price;
                                                $total_pendapatan = $qty * $price;
                                                $profit = $total_pendapatan - $total_modal;
                                                
                                                $sum_total += $total_pendapatan;
                                                $sum_profit += $profit;
                                                ?>
                                                <tr>
                                                    <td class="text-center"><?php echo $no++; ?></td>
                                                    <td class="col-finance text-center"><?php echo date('d/m/y', strtotime($row['sale_date'])); ?></td>
                                                    
                                                    <td class="wrap-text">
                                                        <strong><?php echo htmlspecialchars($row['customer_name']); ?></strong><br>
                                                        <small class="text-muted no-print"><?php echo htmlspecialchars($row['customer_wa']); ?></small>
                                                    </td>
                                                    <td class="wrap-text"><?php echo htmlspecialchars($row['product_name']); ?></td>
                                                    
                                                    <td class="text-center"><?php echo $qty; ?></td>
                                                    
                                                    <td class="text-end col-finance">Rp <?php echo number_format($price, 0, ',', '.'); ?></td>
                                                    <td class="text-end col-finance text-muted">Rp <?php echo number_format($total_modal, 0, ',', '.'); ?></td>
                                                    <td class="text-end col-finance text-success fw-bold">Rp <?php echo number_format($profit, 0, ',', '.'); ?></td>
                                                    <td class="text-end col-finance text-primary fw-bold">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></td>
                                                    
                                                    <td class="text-center no-print">
                                                        <div class="d-flex justify-content-center gap-1">
                                                            <a href="cetak_receipt.php?token=<?php echo $row['receipt_token']; ?>" target="_blank" class="btn btn-sm btn-info text-white"><i class="bi bi-receipt"></i></a>
                                                            <button onclick="deleteCheckout(<?php echo $row['id']; ?>)" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php
                                            }
                                            // Grand Total
                                            echo '<tr class="no-print fw-bold bg-light" style="page-break-inside: avoid;">';
                                            echo '<td colspan="7" class="text-end">GRAND TOTAL</td>';
                                            echo '<td class="text-end text-success">Rp '.number_format($sum_profit,0,',','.').'</td>';
                                            echo '<td class="text-end text-primary">Rp '.number_format($sum_total,0,',','.').'</td>';
                                            echo '<td></td>';
                                            echo '</tr>';

                                        } else {
                                            echo "<tr><td colspan='10' class='text-center py-4'>Belum ada data penjualan.</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteCheckout(id) {
            if(confirm('Yakin ingin menghapus data penjualan ini?')) {
                fetch('delete_checkout.php?id=' + id)
                    .then(res => res.json())
                    .then(data => {
                        if(data.success) location.reload();
                        else alert('Gagal: ' + data.message);
                    })
                    .catch(err => alert('Koneksi Error'));
            }
        }

        function downloadPDF() {
            const element = document.getElementById('print-area');
            const pdfHeader = document.getElementById('pdf-header');
            
            pdfHeader.style.display = 'block';
            element.classList.add('pdf-mode');
            
            const elementsToHide = document.querySelectorAll('.no-print');
            elementsToHide.forEach(el => el.style.display = 'none');

            const opt = {
                margin:       [10, 5, 10, 5], // Margin Kiri/Kanan diperkecil agar tabel lebih lebar
                filename:     'Rekapan_Penjualan_ShantiNareswari.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true, scrollY: 0 },
                pagebreak:    { mode: ['avoid-all', 'css', 'legacy'] },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' }
            };

            html2pdf().set(opt).from(element).save().then(() => {
                pdfHeader.style.display = 'none';
                element.classList.remove('pdf-mode');
                elementsToHide.forEach(el => el.style.display = '');
            });
        }
    </script>
</body>
</html>
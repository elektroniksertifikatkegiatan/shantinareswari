<?php 
include __DIR__ . '/auth.php'; 
include __DIR__ . '/../db_connection.php'; 

setlocale(LC_TIME, 'id_ID.UTF-8', 'id_ID', 'Indonesian');

if ($conn->connect_error) {
    die("Koneksi ke database gagal: " . $conn->connect_error);
}

function get_query_result($conn, $sql) {
    if (!$conn) return 0;
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $count = $result->fetch_assoc()['count'];
        return $count ?? 0;
    }
    return 0;
}

// 1. STATISTIK UMUM
$today = date("Y-m-d");
$daily_visitors = get_query_result($conn, "SELECT SUM(visits_count) as count FROM visitors WHERE visit_date = '$today'");
$total_visitors = get_query_result($conn, "SELECT SUM(visits_count) as count FROM visitors");
$total_products = get_query_result($conn, "SELECT COUNT(id) as count FROM products");
$total_sales = get_query_result($conn, "SELECT SUM(quantity) as count FROM sales");
$total_ratings = get_query_result($conn, "SELECT COUNT(id) as count FROM ratings");
$total_messages = get_query_result($conn, "SELECT COUNT(id) as count FROM messages");

// 2. HITUNG KEUANGAN (TOTAL)
$sql_finance = "SELECT 
                    SUM(s.quantity * p.price) as total_omset,
                    SUM(s.quantity * p.cost_price) as total_modal
                FROM sales s 
                JOIN products p ON s.product_key = p.product_key";

$result_finance = $conn->query($sql_finance);
$finance_data = $result_finance->fetch_assoc();

$total_omset = $finance_data['total_omset'] ?? 0;
$total_modal = $finance_data['total_modal'] ?? 0;
$total_profit = $total_omset - $total_modal;

// 3. GRAFIK KUNJUNGAN 7 HARI
$chart_labels_7day = [];
$chart_data_visitors = [];
$daily_visits_data = []; 
$sql_chart_visitors = "SELECT DATE(visit_date) as visit_day, SUM(visits_count) as count FROM visitors WHERE visit_date >= CURDATE() - INTERVAL 6 DAY GROUP BY visit_day ORDER BY visit_day ASC";
if ($conn) { $result = $conn->query($sql_chart_visitors); while($row = $result->fetch_assoc()) { $daily_visits_data[$row['visit_day']] = $row['count']; } }
for ($i = 6; $i >= 0; $i--) { $date = date('Y-m-d', strtotime("-$i days")); $chart_labels_7day[] = date('d/m', strtotime($date)); $chart_data_visitors[] = $daily_visits_data[$date] ?? 0; }
$json_chart_labels = json_encode($chart_labels_7day);
$json_chart_visitors = json_encode($chart_data_visitors);

// 4. GRAFIK PENDAPATAN (OMSET) 7 HARI
$chart_revenue_data = [];
$daily_rev_data = [];
$sql_rev = "SELECT DATE(s.sale_date) as day, SUM(s.quantity * p.price) as total FROM sales s JOIN products p ON s.product_key = p.product_key WHERE s.sale_date >= CURDATE() - INTERVAL 6 DAY GROUP BY day";
if ($conn) { $result = $conn->query($sql_rev); while($row = $result->fetch_assoc()) { $daily_rev_data[$row['day']] = $row['total']; } }
for ($i = 6; $i >= 0; $i--) { $date = date('Y-m-d', strtotime("-$i days")); $chart_revenue_data[] = $daily_rev_data[$date] ?? 0; }
$json_chart_revenue = json_encode($chart_revenue_data);

if ($conn) { $conn->close(); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin</title>
    <link rel="icon" type="image/png" href="https://shantinareswari.id/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        body { background-color: #f8f9fa; overflow-x: hidden; }
        .main-content { 
            flex-grow: 1; 
            min-width: 0; /* Mencegah overflow */
        }
        
        .stat-card { border: none; border-left: 5px solid; transition: transform 0.2s; height: 100%; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.1); }
        .stat-card .card-body { padding: 1.25rem; }
        .stat-card i { font-size: 2.5rem; opacity: 0.3; }
        .chart-container { height: 300px; }

        /* [PERBAIKAN] CSS AGAR SIDEBAR MUNCUL DI DESKTOP */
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
            .offcanvas-backdrop {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include __DIR__ . '/_header.php'; ?>
            <main class="p-4">
                <h1 class="h3 mb-4">Dashboard Keuangan</h1>

                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="card shadow-sm stat-card border-primary h-100">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-primary text-uppercase small fw-bold">Total Pendapatan (Omset)</h6>
                                    <h3 class="card-title fw-bold mb-0">Rp <?php echo number_format($total_omset, 0, ',', '.'); ?></h3>
                                </div>
                                <i class="bi bi-wallet2 text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card shadow-sm stat-card border-warning h-100">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-warning text-uppercase small fw-bold">Total Modal</h6>
                                    <h3 class="card-title fw-bold mb-0">Rp <?php echo number_format($total_modal, 0, ',', '.'); ?></h3>
                                </div>
                                <i class="bi bi-bag-dash text-warning"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card shadow-sm stat-card border-success h-100">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-success text-uppercase small fw-bold">Total Profit (Laba)</h6>
                                    <h3 class="card-title fw-bold mb-0">Rp <?php echo number_format($total_profit, 0, ',', '.'); ?></h3>
                                    <small class="text-success fw-bold">
                                        <?php 
                                            $percent = ($total_omset > 0) ? ($total_profit / $total_omset) * 100 : 0;
                                            echo number_format($percent, 1) . "% Margin";
                                        ?>
                                    </small>
                                </div>
                                <i class="bi bi-graph-up-arrow text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <h1 class="h5 mb-3 text-secondary">Statistik Umum</h1>
                
                <div class="row g-4 row-cols-1 row-cols-md-4 mb-4">
                    <div class="col">
                        <div class="card shadow-sm stat-card border-info">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-info small">Pengunjung Hari Ini</h6>
                                    <h4 class="card-title fw-bold"><?php echo number_format($daily_visitors); ?></h4>
                                </div>
                                <i class="bi bi-people text-info"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="card shadow-sm stat-card border-secondary">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-secondary small">Total Produk</h6>
                                    <h4 class="card-title fw-bold"><?php echo number_format($total_products); ?></h4>
                                </div>
                                <i class="bi bi-box-seam text-secondary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="card shadow-sm stat-card border-danger">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-danger small">Total Terjual</h6>
                                    <h4 class="card-title fw-bold"><?php echo number_format($total_sales); ?></h4>
                                </div>
                                <i class="bi bi-cart-check text-danger"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="card shadow-sm stat-card border-dark">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-dark small">Pesan Masuk</h6>
                                    <h4 class="card-title fw-bold"><?php echo number_format($total_messages); ?></h4>
                                </div>
                                <i class="bi bi-envelope text-dark"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-header bg-white border-0 pt-3"><h5 class="card-title mb-0">Tren Kunjungan (7 Hari)</h5></div>
                            <div class="card-body"><div class="chart-container"><canvas id="visitorChart"></canvas></div></div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-header bg-white border-0 pt-3"><h5 class="card-title mb-0">Tren Pendapatan (7 Hari)</h5></div>
                            <div class="card-body"><div class="chart-container"><canvas id="revenueChart"></canvas></div></div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        new Chart(document.getElementById('visitorChart').getContext('2d'), {
            type: 'line',
            data: { labels: <?php echo $json_chart_labels; ?>, datasets: [{ label: 'Pengunjung', data: <?php echo $json_chart_visitors; ?>, borderColor: '#0d6efd', tension: 0.4, fill: true, backgroundColor: 'rgba(13,110,253,0.1)' }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: {display:false} }, scales: { y: {beginAtZero:true, grid:{display:false}}, x:{grid:{display:false}} } }
        });
        new Chart(document.getElementById('revenueChart').getContext('2d'), {
            type: 'bar',
            data: { labels: <?php echo $json_chart_labels; ?>, datasets: [{ label: 'Pendapatan', data: <?php echo $json_chart_revenue; ?>, backgroundColor: '#198754', borderRadius: 4 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: {display:false} }, scales: { y: {beginAtZero:true, grid:{color:'#f0f0f0'}}, x:{grid:{display:false}} } }
        });
    });
    </script>
</body>
</html>
<?php 
include 'auth.php'; 
include '../db_connection.php';

// Set Zona Waktu WITA
date_default_timezone_set('Asia/Makassar');

$page = basename($_SERVER['PHP_SELF']);
$title = 'Daftar Pesan Masuk';

// --- LOGIKA HAPUS PESAN ---
if (isset($_POST['delete_message'])) {
    $msg_id = $_POST['message_id'];
    $stmt = $conn->prepare("DELETE FROM messages WHERE id = ?");
    $stmt->bind_param("i", $msg_id);
    if($stmt->execute()){
        header("Location: messages.php?status=deleted");
        exit;
    } else {
        header("Location: messages.php?status=error");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> - Admin</title>
    <link rel="icon" type="image/png" href="https://shantinareswari.elinktech.id/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <style>
        body { overflow-x: hidden; background-color: #f8f9fa; }
        .main-content { flex-grow: 1; min-height: 100vh; }
        @media (min-width: 992px) { 
            .sidebar-nav { height: 100vh; position: sticky; top: 0; } 
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <div class="offcanvas-lg offcanvas-start bg-dark text-white sidebar-nav" tabindex="-1" id="sidebar">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title">Menu Admin</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar"></button>
            </div>
            <div class="offcanvas-body p-0">
                <nav class="navbar-dark w-100">
                    <div class="p-3 text-center border-bottom border-secondary">
                        <h4 class="mt-2">Admin Panel</h4>
                    </div>
                    <ul class="navbar-nav flex-column p-2">
                        <li class="nav-item"><a href="dashboard.php" class="nav-link p-3 text-white"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                        <li class="nav-item"><a href="products.php" class="nav-link p-3 text-white"><i class="bi bi-box-seam me-2"></i> Produk</a></li>
                        <li class="nav-item"><a href="checkouts.php" class="nav-link p-3 text-white"><i class="bi bi-cart-check me-2"></i> Data Checkout</a></li>
                        <li class="nav-item"><a href="ratings.php" class="nav-link p-3 text-white"><i class="bi bi-star me-2"></i> Ulasan & Rating</a></li>
                        <li class="nav-item"><a href="messages.php" class="nav-link active p-3 bg-primary rounded text-white"><i class="bi bi-envelope me-2"></i> Pesan Masuk</a></li>
                        <li class="nav-item mt-4"><a href="logout.php" class="nav-link p-3 text-danger"><i class="bi bi-box-arrow-left me-2"></i> Logout</a></li>
                    </ul>
                </nav>
            </div>
        </div>

        <div class="d-flex flex-column w-100">
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
                <div class="container-fluid">
                    <button class="btn btn-primary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar"><i class="bi bi-list"></i></button>
                    <span class="navbar-brand ms-2">Pesan Masuk (Contact Us)</span>
                </div>
            </nav>

            <main class="main-content px-4">
                <?php if (isset($_GET['status']) && $_GET['status'] == 'deleted'): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        Pesan berhasil dihapus.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card shadow mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="m-0 font-weight-bold text-primary">Kotak Masuk</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 15%">Waktu (WITA)</th>
                                        <th style="width: 20%">Nama Pengirim</th>
                                        <th style="width: 20%">Email</th>
                                        <th style="width: 35%">Isi Pesan</th>
                                        <th style="width: 10%" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $sql = "SELECT * FROM messages ORDER BY created_at DESC";
                                    $result = $conn->query($sql);

                                    if ($result->num_rows > 0) {
                                        while($row = $result->fetch_assoc()) {
                                            echo "<tr>";
                                            // Format Tanggal Indonesia
                                            echo "<td class='small'>" . date('d/m/Y', strtotime($row['created_at'])) . "<br><span class='text-muted'>" . date('H:i', strtotime($row['created_at'])) . "</span></td>";
                                            echo "<td class='fw-bold'>" . htmlspecialchars($row['name']) . "</td>";
                                            echo "<td><a href='mailto:".htmlspecialchars($row['email'])."'>" . htmlspecialchars($row['email']) . "</a></td>";
                                            echo "<td>" . nl2br(htmlspecialchars($row['message'])) . "</td>";
                                            echo "<td class='text-center'>
                                                    <form method='POST' onsubmit=\"return confirm('Yakin ingin menghapus pesan ini?');\">
                                                        <input type='hidden' name='message_id' value='".$row['id']."'>
                                                        <button type='submit' name='delete_message' class='btn btn-danger btn-sm' title='Hapus Pesan'>
                                                            <i class='bi bi-trash'></i>
                                                        </button>
                                                    </form>
                                                  </td>";
                                            echo "</tr>";
                                        }
                                    }
                                    $conn->close();
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#dataTable').DataTable({
                 "language": { "url": "//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json" },
                 "order": [[ 0, "desc" ]] // Urutkan dari pesan terbaru
            });
        });
    </script>
</body>
</html>
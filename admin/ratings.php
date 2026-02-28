<?php
// FILE: admin/ratings.php
include __DIR__ . '/auth.php';
include __DIR__ . '/../db_connection.php';

// Fitur Hapus Rating (Kontrol Admin)
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM ratings WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $success_msg = "Ulasan berhasil dihapus.";
    } else {
        $error_msg = "Gagal menghapus ulasan.";
    }
}

// Ambil Semua Rating (Join dengan tabel produk agar tau produk apa yang diulas)
$sql = "SELECT r.*, p.name as product_name, p.image 
        FROM ratings r 
        LEFT JOIN products p ON r.product_key = p.product_key 
        ORDER BY r.created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Ulasan & Rating - Admin</title>
    <link rel="icon" type="image/png" href="../uploads/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .product-img { width: 45px; height: 45px; object-fit: cover; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        
        <div class="flex-grow-1" style="min-width: 0;"> 
            <?php include __DIR__ . '/_header.php'; ?>
            
            <main class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3">Kelola Ulasan & Rating</h1>
                </div>

                <?php if(isset($success_msg)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i><?php echo $success_msg; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($error_msg)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error_msg; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Pelanggan</th>
                                        <th>Produk</th>
                                        <th class="text-center">Rating</th>
                                        <th>Ulasan</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result && $result->num_rows > 0): ?>
                                        <?php while($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td class="text-nowrap"><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                            <td class="fw-bold"><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="../<?php echo $row['image']; ?>" class="product-img me-3" onerror="this.src='https://via.placeholder.com/45?text=No+Img'">
                                                    <span class="d-inline-block text-truncate" style="max-width: 150px;" title="<?php echo htmlspecialchars($row['product_name']); ?>">
                                                        <?php echo htmlspecialchars($row['product_name']); ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="text-center text-warning fw-bold text-nowrap">
                                                <?php echo $row['rating_value']; ?> <i class="bi bi-star-fill"></i>
                                            </td>
                                            <td class="fst-italic text-muted">
                                                "<?php echo htmlspecialchars(substr($row['review_text'], 0, 60)) . (strlen($row['review_text'])>60 ? '...' : ''); ?>"
                                            </td>
                                            <td class="text-center">
                                                <a href="ratings.php?delete_id=<?php echo $row['id']; ?>" onclick="return confirm('Yakin ingin menghapus ulasan ini?');" class="btn btn-sm btn-danger">
                                                    <i class="bi bi-trash"></i> Hapus
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">Belum ada ulasan yang masuk.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
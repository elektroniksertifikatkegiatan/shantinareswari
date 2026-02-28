<?php
// FILE: admin/profile.php
include __DIR__ . '/auth.php';
include __DIR__ . '/../db_connection.php';

$message = '';
$message_type = '';

// ============================================
// 1. PROSES RESET DATA DASHBOARD KE 0
// ============================================
if (isset($_POST['reset_dashboard'])) {
    // Menghapus isi tabel sales & visitors, dan mengembalikan penomoran ID (Auto Increment) menjadi 1
    $conn->query("DELETE FROM sales");
    $conn->query("ALTER TABLE sales AUTO_INCREMENT = 1");
    
    $conn->query("DELETE FROM visitors");
    $conn->query("ALTER TABLE visitors AUTO_INCREMENT = 1");
    
    $message = "Berhasil! Data dashboard (Pendapatan, Modal, Profit, Pengunjung) telah di-reset menjadi 0.";
    $message_type = "success";
}

// ============================================
// 2. PROSES UPDATE LOGO
// ============================================
if (isset($_POST['update_logo']) && isset($_FILES['logo_file'])) {
    $target_dir = "../uploads/";
    // Kita menimpa langsung file logo.png agar URL logo di seluruh aplikasi otomatis berubah
    $target_file = $target_dir . "logo.png"; 
    $imageFileType = strtolower(pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION));
    
    // Validasi format yang aman
    $valid_extensions = array("jpg", "jpeg", "png", "gif", "webp");
    if(in_array($imageFileType, $valid_extensions)) {
        if(move_uploaded_file($_FILES['logo_file']['tmp_name'], $target_file)) {
            $message = "Logo berhasil diperbarui! (Catatan: Jika gambar belum berubah, tekan Ctrl + F5 di keyboard untuk clear cache).";
            $message_type = "success";
        } else {
            $message = "Gagal mengunggah gambar logo. Pastikan folder uploads memiliki hak akses tulis.";
            $message_type = "danger";
        }
    } else {
        $message = "Format file tidak didukung. Mohon gunakan format JPG, PNG, atau WEBP.";
        $message_type = "warning";
    }
}

// ============================================
// 3. PROSES UPDATE PROFIL (USERNAME & PASSWORD)
// ============================================
if (isset($_POST['update_profile'])) {
    $new_username = $conn->real_escape_string($_POST['username']);
    $new_password = $_POST['password'];
    
    if (!empty($new_password)) {
        // Jika kolom password diisi, update username sekaligus mengenkripsi password baru
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE admins SET username = ?, password = ? WHERE id = 1");
        $stmt->bind_param("ss", $new_username, $hashed_password);
    } else {
        // Jika password kosong, hanya update username saja
        $stmt = $conn->prepare("UPDATE admins SET username = ? WHERE id = 1");
        $stmt->bind_param("s", $new_username);
    }
    
    if ($stmt->execute()) {
        $message = "Profil akun Admin berhasil diperbarui!";
        $message_type = "success";
        // Perbarui data session (opsional, tergantung dari auth.php Anda)
        if(isset($_SESSION['admin_username'])) $_SESSION['admin_username'] = $new_username;
    } else {
        $message = "Gagal memperbarui profil: " . $stmt->error;
        $message_type = "danger";
    }
    $stmt->close();
}

// Mengambil data Admin saat ini (Username)
$admin_query = $conn->query("SELECT username FROM admins WHERE id = 1");
$admin_data = $admin_query->fetch_assoc();
$current_username = $admin_data['username'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan & Profil - Admin</title>
    <link rel="icon" type="image/png" href="../uploads/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; overflow-x: hidden; }
        .main-content { flex-grow: 1; min-width: 0; }
        .card { border-radius: 10px; border: none; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include __DIR__ . '/_header.php'; ?>
            
            <main class="p-4">
                <h1 class="h3 mb-4">Pengaturan Sistem & Profil</h1>

                <?php if($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header bg-white pt-3 border-0">
                                <h5 class="card-title fw-bold"><i class="bi bi-person-badge text-primary me-2"></i>Ubah Akun Admin</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Username Saat Ini</label>
                                        <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($current_username); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password Baru</label>
                                        <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin ganti password">
                                        <div class="form-text">Biarkan kosong jika Anda hanya ingin mengubah Username.</div>
                                    </div>
                                    <button type="submit" name="update_profile" class="btn btn-primary w-100 mt-2">Simpan Perubahan Profil</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header bg-white pt-3 border-0">
                                <h5 class="card-title fw-bold"><i class="bi bi-image text-success me-2"></i>Ubah Logo Website</h5>
                            </div>
                            <div class="card-body text-center d-flex flex-column justify-content-center">
                                <img src="../uploads/logo.png?v=<?php echo time(); ?>" alt="Logo Saat Ini" class="img-thumbnail mx-auto mb-3" style="max-height: 100px; width: auto;">
                                
                                <form method="POST" enctype="multipart/form-data" class="text-start">
                                    <div class="mb-3">
                                        <input type="file" name="logo_file" class="form-control" accept="image/*" required>
                                        <div class="form-text text-muted mt-2">
                                            Format file yang didukung: PNG (disarankan), JPG, WEBP.
                                        </div>
                                    </div>
                                    <button type="submit" name="update_logo" class="btn btn-success w-100">Unggah & Terapkan Logo</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 mt-4">
                        <div class="card border-danger">
                            <div class="card-header bg-danger text-white pt-3 border-0">
                                <h5 class="card-title fw-bold mb-0"><i class="bi bi-exclamation-triangle-fill me-2"></i>Zona Reset Dashboard (Mulai dari Awal)</h5>
                            </div>
                            <div class="card-body">
                                <p class="text-danger fw-bold">Peringatan Keras: Tindakan ini tidak dapat dibatalkan!</p>
                                <p class="text-muted">
                                    Dengan menekan tombol di bawah, Anda akan <strong>menghapus seluruh history Data Penjualan (Checkouts)</strong> dan <strong>Data Kunjungan Harian</strong>. 
                                    Semua nilai Omset, Modal, Profit, dan Grafik akan langsung <strong>kembali menjadi Rp 0 (Nol)</strong>. Gunakan fitur ini jika Anda ingin menghapus data percobaan (dummy) dan siap memulai penjualan sesungguhnya. (Data *Produk* dan *Ulasan* tetap aman).
                                </p>
                                <form method="POST" onsubmit="return confirm('APAKAH ANDA SANGAT YAKIN?\n\nSemua riwayat penjualan/checkouts akan dihapus permanen dan dashboard kembali menjadi Rp 0. Tidak ada cara untuk mengembalikannya.');">
                                    <button type="submit" name="reset_dashboard" class="btn btn-outline-danger w-100 fw-bold">
                                        <i class="bi bi-arrow-counterclockwise me-2"></i>KOSONGKAN DASHBOARD (KEMBALI KE NOL)
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
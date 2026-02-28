<?php include __DIR__ . '/auth.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Admin</title>
    <link rel="icon" type="image/png" href="../uploads/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .product-img { width: 50px; height: 50px; object-fit: cover; border-radius: 4px; }
        .description-cell { max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        /* Style Sidebar sekarang sudah ditangani di dalam _sidebar.php */
    </style>
</head>
<body class="bg-light">
    <div class="d-flex">
        <?php include __DIR__ . '/_sidebar.php'; ?>
        
        <div class="flex-grow-1" style="min-width: 0;"> 
            <?php include __DIR__ . '/_header.php'; ?>
            
            <main class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3">Daftar Produk</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                        <i class="bi bi-plus-lg me-2"></i>Tambah Produk
                    </button>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Gambar</th>
                                        <th>Nama Produk</th>
                                        <th>Kategori</th>
                                        <th>Harga Jual</th>
                                        <th>Harga Modal</th>
                                        <th>Laba</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="productTableBody">
                                    <tr><td colspan="7" class="text-center">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <div class="modal fade" id="addProductModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="addProductForm" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Produk Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Produk</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="category" class="form-select">
                                <option value="Digital">Digital</option>
                                <option value="Printing">Printing</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Harga Jual (Rp)</label>
                                <input type="number" name="price" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Harga Modal (Rp)</label>
                                <input type="number" name="cost_price" class="form-control" placeholder="0" required>
                                <div class="form-text text-muted">Untuk hitung profit.</div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Gambar Produk</label>
                            <input type="file" name="image" class="form-control" accept="image/*" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Produk</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Load Products
        function loadProducts() {
            fetch('../get_products.php')
                .then(res => res.json())
                .then(data => {
                    const tbody = document.getElementById('productTableBody');
                    tbody.innerHTML = '';
                    if(data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7" class="text-center">Belum ada produk.</td></tr>';
                        return;
                    }

                    data.forEach(p => {
                        const price = parseInt(p.price).toLocaleString('id-ID');
                        const cost = p.cost_price ? parseInt(p.cost_price).toLocaleString('id-ID') : '0';
                        const profit = (p.price - (p.cost_price || 0)).toLocaleString('id-ID');
                        
                        // Perbaikan path gambar agar muncul
                        let imgPath = p.image;
                        if (!imgPath.startsWith('http') && !imgPath.startsWith('../')) {
                            imgPath = '../' + imgPath;
                        }

                        tbody.innerHTML += `
                            <tr>
                                <td><img src="${imgPath}" class="product-img" onerror="this.src='https://via.placeholder.com/50?text=No+Img'"></td>
                                <td class="fw-bold">${p.name}</td>
                                <td><span class="badge bg-secondary">${p.category}</span></td>
                                <td class="text-primary fw-bold">Rp ${price}</td>
                                <td class="text-warning">Rp ${cost}</td>
                                <td class="text-success fw-bold">Rp ${profit}</td>
                                <td>
                                    <a href="edit_product.php?id=${p.id}" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                    <button onclick="deleteProduct(${p.id})" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                </td>
                            </tr>
                        `;
                    });
                })
                .catch(err => {
                    console.error(err);
                    document.getElementById('productTableBody').innerHTML = '<tr><td colspan="7" class="text-center text-danger">Gagal memuat data.</td></tr>';
                });
        }

        // Add Product
        document.getElementById('addProductForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            // Tambahkan loading state jika perlu
            const btn = this.querySelector('button[type="submit"]');
            const originalText = btn.innerText;
            btn.innerText = 'Menyimpan...';
            btn.disabled = true;

            fetch('save_product.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        alert('Produk berhasil ditambahkan!');
                        location.reload();
                    } else {
                        alert('Gagal: ' + data.message);
                        btn.innerText = originalText;
                        btn.disabled = false;
                    }
                })
                .catch(err => {
                    alert('Terjadi kesalahan sistem.');
                    btn.innerText = originalText;
                    btn.disabled = false;
                });
        });

        // Delete Product (PERBAIKAN UTAMA DI SINI)
        window.deleteProduct = function(id) {
            if(confirm('Yakin hapus produk ini? Data dan gambar akan dihapus permanen.')) {
                fetch('delete_product.php?id=' + id)
                    .then(res => res.json())
                    .then(data => {
                        if(data.success) {
                            // Tidak perlu reload, cukup refresh tabel agar lebih cepat
                            loadProducts(); 
                            // Atau alert singkat jika mau
                            // alert(data.message);
                        } else {
                            alert('Gagal: ' + data.message);
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Gagal menghapus produk. Cek console.');
                    });
            }
        };

        loadProducts();
    </script>
</body>
</html>
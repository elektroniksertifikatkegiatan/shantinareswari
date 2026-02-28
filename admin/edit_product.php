<?php 
include __DIR__ . '/auth.php';
include __DIR__ . '/../db_connection.php'; 

$id = $_GET['id'];
$result = $conn->query("SELECT * FROM products WHERE id = $id");
$product = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-5">
    <div class="card max-w-lg mx-auto shadow">
        <div class="card-header">
            <h5 class="mb-0">Edit Produk</h5>
        </div>
        <div class="card-body">
            <form id="editForm" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                
                <div class="mb-3">
                    <label>Nama Produk</label>
                    <input type="text" name="name" class="form-control" value="<?php echo $product['name']; ?>" required>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label>Harga Jual</label>
                        <input type="number" name="price" class="form-control" value="<?php echo $product['price']; ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Harga Modal</label>
                        <input type="number" name="cost_price" class="form-control" value="<?php echo isset($product['cost_price']) ? $product['cost_price'] : 0; ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label>Kategori</label>
                    <select name="category" class="form-control">
                        <option value="Digital" <?php echo ($product['category'] == 'Digital') ? 'selected' : ''; ?>>Digital</option>
                        <option value="Printing" <?php echo ($product['category'] == 'Printing') ? 'selected' : ''; ?>>Printing</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label>Deskripsi</label>
                    <textarea name="description" class="form-control" rows="3"><?php echo $product['description']; ?></textarea>
                </div>

                <div class="mb-3">
                    <label>Ganti Gambar (Opsional)</label>
                    <input type="file" name="image" class="form-control">
                    <small class="text-muted">Biarkan kosong jika tidak ingin mengganti gambar.</small>
                </div>

                <button type="submit" class="btn btn-primary w-100">Simpan Perubahan</button>
                <a href="products.php" class="btn btn-secondary w-100 mt-2">Batal</a>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('editForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch('update_product.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        alert('Produk berhasil diperbarui!');
                        window.location.href = 'products.php';
                    } else {
                        alert('Gagal: ' + data.message);
                    }
                });
        });
    </script>
</body>
</html>
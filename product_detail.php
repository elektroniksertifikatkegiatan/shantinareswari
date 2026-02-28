<?php
// FILE: product_detail.php
include 'db_connection.php';

// 1. Cek Parameter ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$product_key = $_GET['id'];

// 2. Ambil Data Produk
$product = null;
if ($conn) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE product_key = ?");
    $stmt->bind_param("s", $product_key);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
    } else {
        $id_int = intval($product_key);
        if ($id_int > 0) {
            $stmt2 = $conn->prepare("SELECT * FROM products WHERE id = ?");
            $stmt2->bind_param("i", $id_int);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            if ($result2->num_rows > 0) {
                $product = $result2->fetch_assoc();
            }
        }
    }
}

if (!$product) {
    echo "<script>alert('Produk tidak ditemukan!'); window.location.href='index.php';</script>";
    exit;
}

// 3. Ambil Ulasan Produk
$reviews = [];
$avg_rating = $product['rating'] ?? 0; 
$total_reviews = 0;

if ($conn) {
    $stmt_rev = $conn->prepare("SELECT * FROM ratings WHERE product_key = ? ORDER BY created_at DESC");
    $stmt_rev->bind_param("s", $product['product_key']);
    $stmt_rev->execute();
    $res_rev = $stmt_rev->get_result();
    while ($row = $res_rev->fetch_assoc()) {
        $reviews[] = $row;
    }
    $total_reviews = count($reviews);
    
    if ($total_reviews > 0) {
        $sum_rating = 0;
        foreach ($reviews as $rev) {
            $sum_rating += $rev['rating_value'];
        }
        $avg_rating = round($sum_rating / $total_reviews, 1);
    }
}

// 4. Setup Link WhatsApp
$admin_wa = "6281936513573"; 
$wa_ask_msg = "Halo Admin, saya ingin bertanya detail tentang produk *" . $product['name'] . "*.";
$wa_ask_link = "https://wa.me/$admin_wa?text=" . urlencode($wa_ask_msg);

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - Detail Produk</title>
    <link rel="icon" type="image/png" href="uploads/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .btn-primary { background-color: #1e3a8a; color: white; }
        .btn-primary:hover { background-color: #1e40af; }
        .btn-wa { background-color: #25D366; color: white; }
        .btn-wa:hover { background-color: #20BA5A; }
        .text-primary { color: #1e3a8a; }
        
        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { 
            -webkit-appearance: none; margin: 0; 
        }
        .toast { position: fixed; top: 20px; right: 20px; z-index: 3000; transform: translateX(400px); transition: transform 0.3s ease; }
        .toast.show { transform: translateX(0); }

        .desc-collapsed { max-height: 100px; overflow: hidden; position: relative; }
        .desc-overlay { position: absolute; bottom: 0; left: 0; width: 100%; height: 40px; background: linear-gradient(to bottom, rgba(255,255,255,0), rgba(255,255,255,1)); pointer-events: none; }
        
        /* Star Rating Style */
        .star-rating { direction: rtl; display: inline-flex; }
        .star-rating input { display: none; }
        .star-rating label { font-size: 2rem; color: #ddd; cursor: pointer; transition: color 0.2s; }
        .star-rating input:checked ~ label,
        .star-rating label:hover,
        .star-rating label:hover ~ label { color: #facc15; }
    </style>
</head>
<body class="bg-gray-50 flex flex-col min-h-screen">

    <nav class="bg-white shadow-lg fixed w-full top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <a href="index.php" class="text-gray-500 hover:text-blue-900 flex items-center transition font-medium">
                        <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                        Kembali
                    </a>
                </div>
                <div class="flex items-center">
                    <span class="text-lg md:text-xl font-bold truncate text-primary">Shanti Nareswari</span>
                </div>
                 <div class="relative">
                    <a href="index.php?open_checkout=true" class="text-gray-700 p-2 rounded-full hover:bg-gray-100 transition duration-300 relative">
                         <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor"><path d="M17,18 C15.8954305,18 15,18.8954305 15,20 C15,21.1045695 15.8954305,22 17,22 C18.1045695,22 19,21.1045695 19,20 C19,18.8954305 18.1045695,18 17,18 Z M7,18 C5.8954305,18 5,18.8954305 5,20 C5,21.1045695 5.8954305,22 7,22 C8.1045695,22 9,21.1045695 9,20 C9,18.8954305 8.1045695,18 7,18 Z M7.17,14.75 L7.2,14.63 L8.1,13 L15.55,13 C16.3,13 16.96,12.59 17.3,11.97 L20.88,5.48 C20.96,5.34 21,5.17 21,5 C21,4.45 20.55,4 20,4 L5.21,4 L4.27,2 L2,2 L2,4 L3.6,4 L6.6,11.59 L5.25,14.04 C5.09,14.32 5,14.65 5,15 C5,16.1 5.9,17 7,17 L19,17 L19,15 L7.42,15 C7.29,15 7.17,14.89 7.17,14.75 Z"></path></svg>
                         <span id="cart-badge" class="absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full hidden">0</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow pt-24 pb-12 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-0">
                
                <div class="relative bg-gray-100 w-full aspect-square md:aspect-auto md:h-auto flex items-center justify-center p-4">
                    <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                         class="w-full h-full object-contain max-h-[500px]" 
                         onerror="this.src='https://via.placeholder.com/600x600?text=No+Image'">
                    <div class="absolute top-4 left-4">
                        <span class="bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded uppercase tracking-wide">
                            <?php echo htmlspecialchars($product['category'] ?? 'Umum'); ?>
                        </span>
                    </div>
                </div>
                
                <div class="p-6 md:p-10 flex flex-col justify-between">
                    <div>
                        <h1 class="text-2xl md:text-4xl font-bold text-gray-900 mb-2 leading-tight">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </h1>
                        <div class="flex items-center mb-4">
                            <div class="flex text-yellow-400 text-sm">
                                <?php for ($i = 1; $i <= 5; $i++) echo ($i <= $avg_rating) ? '★' : '☆'; ?>
                            </div>
                            <span class="ml-2 text-gray-500 text-sm">(<?php echo $total_reviews; ?> Ulasan)</span>
                        </div>
                        <div class="text-3xl font-bold text-primary mb-6">
                            Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                        </div>
                        <div class="mb-6">
                            <h3 class="font-semibold text-gray-900 mb-2">Deskripsi Produk:</h3>
                            <div id="desc-container" class="desc-collapsed text-gray-600 whitespace-pre-line leading-relaxed transition-all duration-300">
                                <?php echo htmlspecialchars($product['description']); ?>
                                <div id="desc-overlay" class="desc-overlay"></div>
                            </div>
                            <button id="toggle-desc-btn" onclick="toggleDescription()" class="text-blue-700 font-semibold text-sm mt-2 hover:underline focus:outline-none">Baca Selengkapnya</button>
                        </div>
                    </div>

                    <div class="border-t pt-6">
                        <div class="mb-5">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Atur Jumlah Pesanan:</label>
                            <div class="flex items-center w-max border border-gray-300 rounded-lg overflow-hidden">
                                <button onclick="updateQty(-1)" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold transition">-</button>
                                <input type="number" id="qty-input" value="1" min="1" 
                                       class="w-20 text-center py-2 border-x border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                       onchange="validateQty()">
                                <button onclick="updateQty(1)" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold transition">+</button>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3">
                            <div class="grid grid-cols-2 gap-3">
                                <button onclick="addToCartAndStay()" class="w-full bg-white border-2 border-blue-900 text-blue-900 font-bold py-3 px-2 rounded-lg hover:bg-blue-50 transition duration-300 flex items-center justify-center gap-2 text-sm sm:text-base">+ Keranjang</button>
                                <button onclick="buyNow()" class="w-full btn-primary font-bold py-3 px-2 rounded-lg shadow-lg hover:shadow-xl transition duration-300 flex items-center justify-center gap-2 text-sm sm:text-base">Beli Sekarang</button>
                            </div>
                            <a href="<?php echo $wa_ask_link; ?>" target="_blank" class="w-full btn-wa font-bold py-3 px-4 rounded-lg shadow transition duration-300 flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                Tanya Admin via WhatsApp
                            </a>
                            <a href="index.php#products" class="w-full bg-gray-100 text-gray-700 font-semibold py-3 px-4 rounded-lg hover:bg-gray-200 transition duration-300 flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                                Lihat Semua Produk Lainnya
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8 bg-white rounded-2xl shadow-lg p-6 md:p-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-6 border-b pb-4">Berikan Ulasan Anda</h2>
            <form id="review-form" class="space-y-4 mb-8">
                <input type="hidden" name="product_key" value="<?php echo $product['product_key']; ?>">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Anda</label>
                    <input type="text" name="name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-900">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Rating</label>
                    <div class="star-rating">
                        <input type="radio" id="star5" name="rating" value="5" /><label for="star5" title="Sempurna">★</label>
                        <input type="radio" id="star4" name="rating" value="4" /><label for="star4" title="Sangat Bagus">★</label>
                        <input type="radio" id="star3" name="rating" value="3" /><label for="star3" title="Bagus">★</label>
                        <input type="radio" id="star2" name="rating" value="2" /><label for="star2" title="Cukup">★</label>
                        <input type="radio" id="star1" name="rating" value="1" /><label for="star1" title="Buruk">★</label>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Ulasan</label>
                    <textarea name="review" rows="3" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-900"></textarea>
                </div>

                <button type="submit" class="bg-blue-900 text-white px-6 py-2 rounded-lg hover:bg-blue-800 transition">Kirim Ulasan</button>
            </form>

            <h3 class="text-xl font-bold text-gray-900 mb-4">Ulasan Pelanggan</h3>
            <?php if (count($reviews) > 0): ?>
                <div class="space-y-6">
                    <?php foreach ($reviews as $rev): ?>
                    <div class="flex items-start space-x-4">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold">
                                <?php echo strtoupper(substr($rev['customer_name'] ?: 'A', 0, 1)); ?>
                            </div>
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center justify-between mb-1">
                                <h4 class="font-bold text-gray-900"><?php echo htmlspecialchars($rev['customer_name'] ?: 'Anonim'); ?></h4>
                                <span class="text-xs text-gray-500"><?php echo date('d M Y', strtotime($rev['created_at'])); ?></span>
                            </div>
                            <div class="flex text-yellow-400 text-xs mb-2">
                                <?php for ($i = 1; $i <= 5; $i++) echo ($i <= $rev['rating_value']) ? '★' : '☆'; ?>
                            </div>
                            <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($rev['review_text'] ?: ''); ?></p>
                        </div>
                    </div>
                    <hr class="border-gray-100 last:hidden">
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8 text-gray-500">
                    <p>Belum ada ulasan untuk produk ini. Jadilah yang pertama memberikan ulasan!</p>
                </div>
            <?php endif; ?>
        </div>

    </main>

    <footer class="bg-gray-900 text-white py-8 mt-auto">
       <div class="max-w-7xl mx-auto px-4 text-center">
         <p class="text-gray-400 text-sm">© 2026 Shanti Nareswari | All rights reserved.</p>
       </div>
    </footer>

    <div id="toast" class="toast text-white px-6 py-3 rounded-lg shadow-lg bg-blue-900">
        <span id="toast-message">Berhasil!</span>
    </div>

    <script>
        const baseProduct = {
            id: "<?php echo $product['product_key']; ?>",
            name: "<?php echo addslashes($product['name']); ?>",
            price: <?php echo $product['price']; ?>,
            image: "<?php echo $product['image']; ?>"
        };

        function toggleDescription() {
            const container = document.getElementById('desc-container');
            const overlay = document.getElementById('desc-overlay');
            const btn = document.getElementById('toggle-desc-btn');
            if (container.classList.contains('desc-collapsed')) {
                container.classList.remove('desc-collapsed');
                container.style.maxHeight = container.scrollHeight + "px";
                overlay.style.display = 'none';
                btn.textContent = 'Sembunyikan';
            } else {
                container.classList.add('desc-collapsed');
                container.style.maxHeight = null;
                overlay.style.display = 'block';
                btn.textContent = 'Baca Selengkapnya';
            }
        }

        function updateQty(change) {
            const input = document.getElementById('qty-input');
            let newVal = parseInt(input.value) + change;
            if (newVal < 1) newVal = 1;
            input.value = newVal;
        }

        function validateQty() {
            const input = document.getElementById('qty-input');
            let val = parseInt(input.value);
            if (isNaN(val) || val < 1) val = 1;
            input.value = val;
        }

        function addToCartAndStay() {
            const qty = parseInt(document.getElementById('qty-input').value) || 1;
            addToCart(baseProduct, qty);
            showToast(`${qty} produk berhasil ditambahkan!`);
        }

        function buyNow() {
            const qty = parseInt(document.getElementById('qty-input').value) || 1;
            addToCart(baseProduct, qty);
            window.location.href = 'index.php?open_checkout=true';
        }

        function addToCart(item, quantityToAdd) {
            let cart = JSON.parse(localStorage.getItem('shoppingCart')) || [];
            const existingItem = cart.find(i => i.id === item.id);
            if (existingItem) existingItem.quantity += quantityToAdd;
            else { item.quantity = quantityToAdd; cart.push(item); }
            localStorage.setItem('shoppingCart', JSON.stringify(cart));
            updateCartBadge();
        }

        function updateCartBadge() {
            let cart = JSON.parse(localStorage.getItem('shoppingCart')) || [];
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            const badge = document.getElementById('cart-badge');
            if (totalItems > 0) { badge.textContent = totalItems; badge.classList.remove('hidden'); }
            else { badge.classList.add('hidden'); }
        }

        function showToast(message) {
            const toast = document.getElementById('toast');
            document.getElementById('toast-message').textContent = message;
            toast.classList.add('show');
            setTimeout(() => { toast.classList.remove('show'); }, 3000);
        }

        // Logic Submit Review
        document.getElementById('review-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            // Validasi Rating Wajib Dipilih
            if(!formData.get('rating')) {
                showToast('Harap pilih bintang rating!');
                return;
            }

            try {
                const response = await fetch('submit_rating.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    showToast('Ulasan berhasil dikirim!');
                    setTimeout(() => location.reload(), 1500); // Reload agar review muncul
                } else {
                    showToast(result.message || 'Gagal mengirim ulasan');
                }
            } catch (error) {
                console.error(error);
                showToast('Terjadi kesalahan koneksi.');
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            updateCartBadge();
            const container = document.getElementById('desc-container');
            if(container.scrollHeight <= 100) {
                document.getElementById('toggle-desc-btn').style.display = 'none';
                document.getElementById('desc-overlay').style.display = 'none';
                container.classList.remove('desc-collapsed');
            }
        });
    </script>
</body>
</html>
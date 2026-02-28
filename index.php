<?php
// FILE: index.php
// Setup Koneksi Database & Logika Backend
include 'db_connection.php';

// 1. Fitur Tracker Pengunjung (Sesuai kode asli)
if ($_SERVER['REMOTE_ADDR'] !== '127.0.0.1' && $_SERVER['REMOTE_ADDR'] !== '::1') {
    if ($conn && !$conn->connect_error) {
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $visit_date = date("Y-m-d"); 
        $stmt = $conn->prepare("INSERT INTO visitors (ip_address, visit_date, visits_count) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE visits_count = visits_count + 1");
        $stmt->bind_param("ss", $ip_address, $visit_date);
        $stmt->execute();
        $stmt->close();
    }
}

// 2. Fitur Ambil Produk (Perbaikan Utama: Menggunakan PHP langsung agar produk muncul)
$products = [];
if ($conn && !$conn->connect_error) {
    // Query diperbaiki:
    // - Menggunakan r.rating_value (sesuai database) menggantikan r.rating yang salah
    // - Menambahkan p.category agar filter berfungsi
    $sql = "SELECT 
                p.product_key, 
                p.name, 
                p.price, 
                p.image, 
                p.description,
                p.category, 
                COALESCE(AVG(r.rating_value), 0) as rating, 
                COUNT(DISTINCT r.id) as reviews,
                COALESCE(sales_summary.total_quantity, 0) as sold_count
            FROM 
                products p
            LEFT JOIN 
                ratings r ON p.product_key = r.product_key
            LEFT JOIN (
                SELECT 
                    product_key, 
                    SUM(quantity) as total_quantity 
                FROM sales 
                GROUP BY product_key
            ) AS sales_summary ON p.product_key = sales_summary.product_key
            GROUP BY
                p.product_key, p.name, p.price, p.image, p.description, p.category
            ORDER BY
                p.id DESC";

    $result = $conn->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // Konversi tipe data agar sesuai dengan format JSON yang dibutuhkan JS
            $row['rating'] = (float)$row['rating'];
            $row['reviews'] = (int)$row['reviews'];
            $row['price'] = (int)$row['price'];
            $row['sold_count'] = (int)$row['sold_count'];
            
            // Mapping ID: JS menggunakan 'id' untuk operasi keranjang
            $row['id'] = $row['product_key']; 
            
            $products[] = $row;
        }
    }
}
// Tutup koneksi database
$conn->close();
?>
<!doctype html>
<html lang="id" class="scroll-smooth">
 <head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/png" href="https://shantinareswari.id/logo.png">
  <title>Shanti Nareswari - Platform Digital & Printing Terpercaya</title>
  <meta name="description" content="Shanti Nareswari menyediakan layanan digital printing berkualitas, cetak stiker, banner, dan produk digital.">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
       body { box-sizing: border-box; }
       .hero-gradient { background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); }
       .card-hover { transition: transform 0.3s ease, box-shadow 0.3s ease; }
       .card-hover:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
       .back-to-top-container { position: fixed; bottom: 20px; right: 20px; z-index: 1000; }
       .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 2000; opacity: 0; transition: opacity 0.3s ease; }
       .modal.active { display: flex; align-items: center; justify-content: center; opacity: 1; }
       .modal-content { transform: scale(0.95); transition: transform 0.3s ease; }
       .modal.active .modal-content { transform: scale(1); }
       .toast { position: fixed; top: 20px; right: 20px; z-index: 3000; transform: translateX(400px); transition: transform 0.3s ease; }
       .toast.show { transform: translateX(0); }
       .filter-btn { transition: all 0.3s ease; }
       .filter-btn.active { background-color: #1e3a8a; color: white; border-color: #1e3a8a; }
       .filter-btn:hover:not(.active) { background-color: #eff6ff; color: #1e3a8a; }
       /* FAQ Styles */
       #faq-modal .modal-content { display: flex; flex-direction: column; }
       #faq-modal .modal-body { overflow-y: auto; padding: 0 1.5rem 1.5rem 1.5rem; }
       .faq-item { border-bottom: 1px solid #e5e7eb; }
       .faq-item:last-child { border-bottom: none; }
       .faq-question { cursor: pointer; padding: 1rem 0; width: 100%; text-align: left; background: transparent; font-weight: 600; color: #374151; display: flex; justify-content: space-between; align-items: center; }
       .faq-question span:first-child { color: #1e3a8a; }
       .faq-question:hover { color: #1e3a8a; }
       .faq-answer { background-color: white; max-height: 0; overflow: hidden; transition: max-height 0.4s ease-out, padding-bottom 0.4s ease-out; }
       .faq-question.active + .faq-answer { max-height: 500px; padding-bottom: 1.25rem; }
       .faq-question .icon { transition: transform 0.4s ease; color: #9ca3af; }
       .faq-question.active .icon { transform: rotate(45deg); }
  </style>
 </head>
 <body class="font-sans">
    
    <nav class="bg-white shadow-lg fixed w-full top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                
                <div class="flex items-center flex-shrink-0 mr-4">
                    <img src="uploads/logo.png" 
                         onerror="this.onerror=null; this.src='https://shantinareswari.id/logo.png';" 
                         alt="Logo" 
                         class="h-12 w-auto object-contain">
                    <span class="ml-2 text-lg md:text-xl font-bold truncate" style="color: #1e3a8a;">Shanti Nareswari</span>
                </div>

                <div class="hidden md:block">
                    <div class="ml-10 flex items-baseline space-x-4">
                        <a href="#home" class="text-gray-700 px-3 py-2 rounded-md text-sm font-medium hover:text-blue-900">Beranda</a>
                        <a href="#about" class="text-gray-700 px-3 py-2 rounded-md text-sm font-medium hover:text-blue-900">Tentang</a>
                        <a href="#products" class="text-gray-700 px-3 py-2 rounded-md text-sm font-medium hover:text-blue-900">Produk</a>
                        <a href="#testimonials" class="text-gray-700 px-3 py-2 rounded-md text-sm font-medium hover:text-blue-900">Testimoni</a>
                        <a href="#" id="faq-btn" class="text-gray-700 px-3 py-2 rounded-md text-sm font-medium hover:text-blue-900">FAQ</a>
                        <a href="#contact" class="text-gray-700 px-3 py-2 rounded-md text-sm font-medium hover:text-blue-900">Kontak</a>
                    </div>
                </div>
                <div class="flex items-center">
                    <div class="hidden md:flex items-center relative mr-4">
                        <input type="text" id="search-input" placeholder="Cari produk..." class="border border-gray-300 rounded-full py-2 pl-4 pr-10 focus:outline-none focus:ring-2 focus:ring-blue-900 transition duration-300">
                        <button id="search-btn" class="absolute right-0 top-0 mt-2 mr-3 text-gray-500 hover:text-blue-900">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </button>
                    </div>
                    <div class="relative">
                        <button id="cart-btn" class="text-gray-700 p-2 rounded-full hover:bg-gray-100 transition duration-300">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor"><path d="M17,18 C15.8954305,18 15,18.8954305 15,20 C15,21.1045695 15.8954305,22 17,22 C18.1045695,22 19,21.1045695 19,20 C19,18.8954305 18.1045695,18 17,18 Z M7,18 C5.8954305,18 5,18.8954305 5,20 C5,21.1045695 5.8954305,22 7,22 C8.1045695,22 9,21.1045695 9,20 C9,18.8954305 8.1045695,18 7,18 Z M7.17,14.75 L7.2,14.63 L8.1,13 L15.55,13 C16.3,13 16.96,12.59 17.3,11.97 L20.88,5.48 C20.96,5.34 21,5.17 21,5 C21,4.45 20.55,4 20,4 L5.21,4 L4.27,2 L2,2 L2,4 L3.6,4 L6.6,11.59 L5.25,14.04 C5.09,14.32 5,14.65 5,15 C5,16.1 5.9,17 7,17 L19,17 L19,15 L7.42,15 C7.29,15 7.17,14.89 7.17,14.75 Z"></path></svg>
                            <span id="cart-count" class="absolute -top-1 -right-1 bg-red-600 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">0</span>
                        </button>
                    </div>
                    <div class="md:hidden ml-2">
                        <button id="mobile-menu-btn" class="text-gray-700 p-2 rounded-md hover:bg-gray-100">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div id="mobile-menu" class="md:hidden hidden">
            <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3 bg-white border-t">
                <div class="relative px-2 py-2">
                    <input type="text" id="mobile-search-input" placeholder="Cari produk..." class="w-full border border-gray-300 rounded-full py-2 pl-4 pr-10 focus:outline-none focus:ring-2 focus:ring-blue-900">
                    <button id="mobile-search-btn" class="absolute right-0 top-0 mt-4 mr-5 text-gray-500">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </button>
                </div>
                <a href="#home" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium hover:bg-gray-100">Beranda</a>
                <a href="#about" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium hover:bg-gray-100">Tentang</a>
                <a href="#products" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium hover:bg-gray-100">Produk</a>
                <a href="#testimonials" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium hover:bg-gray-100">Testimoni</a>
                <a href="#" id="mobile-faq-btn" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium hover:bg-gray-100">FAQ</a>
                <a href="#contact" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium hover:bg-gray-100">Kontak</a>
            </div>
        </div>
    </nav>
    
    <section id="home" class="hero-gradient text-white pt-20">
       <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
        <div class="text-center">
         <h1 id="hero-title" class="text-3xl md:text-6xl font-bold mb-6 leading-tight">
             Platform Digital & <br class="md:hidden"> Printing Terpercaya
         </h1>
         <p id="hero-subtitle" class="text-xl md:text-2xl mb-8 max-w-3xl mx-auto">Solusi lengkap kebutuhan cetak dan produk digital untuk mendukung branding dan bisnis Anda</p>
            <div class="flex justify-center items-center space-x-3 sm:space-x-4">
                <a href="#products" class="bg-white px-5 sm:px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition duration-300 text-center whitespace-nowrap" style="color: #1e3a8a;">
                    Lihat Produk
                </a>
                <a href="#about" class="border-2 border-white text-white px-5 sm:px-8 py-3 rounded-lg font-semibold transition-colors duration-300 hover:bg-white hover:text-blue-900 text-center whitespace-nowrap">
                    Tentang Kami
                </a>
            </div>
        </div>
       </div>
    </section>
      
    <section id="about" class="py-20 bg-gray-50">
       <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
         <h2 id="about-title" class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Tentang Shanti Nareswari</h2>
         <p class="text-xl text-gray-600 max-w-3xl mx-auto">Kami adalah platform Digital & printing yang berkomitmen menyediakan produk-produk Digital dan Printing yang berkualitas.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
         <div class="text-center">
          <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background-color: rgba(30, 58, 138, 0.1);">
           <svg class="w-8 h-8" style="color: #1e3a8a;" fill="none" stroke="currentColor" viewbox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C20.832 18.477 19.246 18 17.5 18c-1.746 0-3.332.477-4.5 1.253" />
           </svg>
          </div>
          <h3 class="text-xl font-semibold mb-2">Kualitas Cetak Unggul</h3>
          <p class="text-gray-600">Menggunakan mesin cetak terbaru untuk hasil warna yang tajam dan material terbaik.</p>
         </div>
         <div class="text-center">
          <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background-color: rgba(37, 99, 235, 0.1);">
           <svg class="w-8 h-8" style="color: #2563eb;" fill="none" stroke="currentColor" viewbox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
           </svg>
          </div>
          <h3 class="text-xl font-semibold mb-2">Layanan Cepat</h3>
          <p class="text-gray-600">Proses pengerjaan cepat dan tepat waktu untuk memenuhi tenggat waktu kebutuhan bisnis Anda.</p>
         </div>
         <div class="text-center">
          <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background-color: rgba(30, 58, 138, 0.15);">
           <svg class="w-8 h-8" style="color: #1e3a8a;" fill="none" stroke="currentColor" viewbox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
           </svg>
          </div>
          <h3 class="text-xl font-semibold mb-2">Produk Digital Kreatif</h3>
          <p class="text-gray-600">Menyediakan desain digital dan aset grafis yang menarik dan sesuai tren masa kini.</p>
         </div>
        </div>
       </div>
    </section>
      
    <section id="products" class="py-20">
       <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
         <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Produk Kami</h2>
         <p class="text-xl text-gray-600">Pilihan produk cetak dan digital terbaik untuk kebutuhan Anda</p>
        </div>

        <div class="md:hidden mb-8">
            <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Kategori:</label>
            <select id="mobile-cat-select" onchange="setCategory(this.value)" class="w-full bg-white border border-gray-300 text-gray-700 py-2 px-4 rounded-lg focus:outline-none focus:border-blue-900 mb-3">
                <option value="all">Semua Produk</option>
                <option value="digital">Produk Digital</option>
                <option value="printing">Produk Printing</option>
            </select>

            <div class="flex gap-2">
                <div class="relative w-2/3">
                    <input type="text" placeholder="Cari..." oninput="performSearch(this.value)" class="w-full border border-gray-300 rounded-lg py-2 pl-3 pr-8 focus:outline-none focus:border-blue-900 text-sm">
                    <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none text-gray-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                </div>
                <div class="w-1/3">
                     <select onchange="setSort(this.value)" class="w-full bg-white border border-gray-300 text-gray-700 py-2 px-2 rounded-lg focus:outline-none focus:border-blue-900 text-sm">
                        <option value="newest">Terbaru</option>
                        <option value="price_low">Termurah</option>
                        <option value="price_high">Termahal</option>
                        <option value="bestseller">Terlaris</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="hidden md:flex flex-col md:flex-row justify-between items-center mb-8 gap-4 bg-gray-50 p-4 rounded-lg shadow-sm">
            <div class="flex gap-2 w-full md:w-auto overflow-x-auto pb-2 md:pb-0">
                <button onclick="setCategory('all')" id="btn-cat-all" class="filter-btn active whitespace-nowrap px-4 py-2 rounded-full border border-gray-300 text-sm font-semibold">
                    Semua
                </button>
                <button onclick="setCategory('digital')" id="btn-cat-digital" class="filter-btn whitespace-nowrap px-4 py-2 rounded-full border border-gray-300 text-gray-600 text-sm font-semibold">
                    Produk Digital
                </button>
                <button onclick="setCategory('printing')" id="btn-cat-printing" class="filter-btn whitespace-nowrap px-4 py-2 rounded-full border border-gray-300 text-gray-600 text-sm font-semibold">
                    Produk Printing
                </button>
            </div>

            <div class="flex gap-3 w-full md:w-auto">
                 <div class="relative w-full md:w-48">
                     <select onchange="setSort(this.value)" class="w-full appearance-none bg-white border border-gray-300 text-gray-700 py-2 px-4 pr-8 rounded-lg leading-tight focus:outline-none focus:bg-white focus:border-blue-900 text-sm cursor-pointer">
                        <option value="newest">Terbaru</option>
                        <option value="price_low">Harga Terendah</option>
                        <option value="price_high">Harga Tertinggi</option>
                        <option value="bestseller">Terlaris</option>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                        <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 5.757 6.586 4.343 8z"/></svg>
                    </div>
                 </div>
             </div>
        </div>

        <div id="products-grid" class="grid grid-cols-2 gap-4 md:grid-cols-2 lg:grid-cols-3 md:gap-8">
            <p class="text-center col-span-full">Memuat produk...</p>
        </div>
       </div>
    </section>
      
    <section id="testimonials" class="py-20 bg-gray-50">
       <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
         <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Testimoni Pelanggan</h2>
         <p class="text-xl text-gray-600">Apa kata mereka tentang layanan kami</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
         <div class="bg-white p-6 rounded-lg shadow-lg">
          <div class="flex items-center mb-4">
           <div class="w-12 h-12 rounded-full flex items-center justify-center text-white font-bold" style="background-color: #1e3a8a;">
            N
           </div>
           <div class="ml-4">
            <h4 class="font-semibold">Ni Putu Eka Yanti</h4>
            <p class="text-gray-600 text-sm">Pemilik UMKM Bali Snack</p>
           </div>
          </div>
          <p class="text-gray-700">"Kualitas cetak stiker label untuk kemasan produk saya sangat bagus, tajam, dan tidak mudah luntur."</p>
          <div class="flex text-yellow-400 mt-4">
           ⭐⭐⭐⭐⭐
          </div>
         </div>
         <div class="bg-white p-6 rounded-lg shadow-lg">
          <div class="flex items-center mb-4">
           <div class="w-12 h-12 rounded-full flex items-center justify-center text-white font-bold" style="background-color: #2563eb;">
            I
           </div>
           <div class="ml-4">
            <h4 class="font-semibold">I Wayan Agus Pratama</h4>
            <p class="text-gray-600 text-sm">Ketua Panitia Event STT</p>
           </div>
          </div>
          <p class="text-gray-700">"Pesan spanduk dan ID Card untuk acara ulang tahun STT hasilnya sangat memuaskan."</p>
          <div class="flex text-yellow-400 mt-4">
           ⭐⭐⭐⭐⭐
          </div>
         </div>
         <div class="bg-white p-6 rounded-lg shadow-lg">
          <div class="flex items-center mb-4">
           <div class="w-12 h-12 rounded-full flex items-center justify-center text-white font-bold" style="background-color: #1e3a8a;">
            D
           </div>
           <div class="ml-4">
            <h4 class="font-semibold">Dewi Laksmi</h4>
            <p class="text-gray-600 text-sm">Staff Admin Perkantoran</p>
           </div>
          </div>
          <p class="text-gray-700">"Sangat terbantu dengan layanan produk digital dan cetaknya."</p>
          <div class="flex text-yellow-400 mt-4">
           ⭐⭐⭐⭐⭐
          </div>
         </div>
        </div>
       </div>
    </section>
      
    <section id="contact" class="py-20">
       <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
         <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Hubungi Kami</h2>
         <p class="text-xl text-gray-600">Siap membantu Anda dengan pertanyaan atau kebutuhan khusus</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
         <div>
          <h3 class="text-2xl font-semibold mb-6">Informasi Kontak</h3>
          <div class="space-y-4">
           <div class="flex items-center">
            <div class="w-12 h-12 rounded-full flex items-center justify-center mr-4" style="background-color: rgba(30, 58, 138, 0.1);">
             <svg class="w-6 h-6" style="color: #1e3a8a;" fill="none" stroke="currentColor" viewbox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
             </svg>
            </div>
            <div>
             <p class="font-semibold">WhatsApp</p>
             <p id="contact-phone" class="text-gray-600">+6281936513573</p>
            </div>
           </div>
           <div class="flex items-center">
            <div class="w-12 h-12 rounded-full flex items-center justify-center mr-4" style="background-color: rgba(37, 99, 235, 0.1);">
             <svg class="w-6 h-6" style="color: #2563eb;" fill="none" stroke="currentColor" viewbox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
             </svg>
            </div>
            <div>
             <p class="font-semibold">Email</p>
             <p class="text-gray-600">shantinareswari@gmail.com</p>
            </div>
           </div>
           <div class="flex items-center">
            <div class="w-12 h-12 rounded-full flex items-center justify-center mr-4" style="background-color: rgba(30, 58, 138, 0.15);">
             <svg class="w-6 h-6" style="color: #1e3a8a;" fill="none" stroke="currentColor" viewbox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9v-9m0-9v9" />
             </svg>
            </div>
            <div>
             <p class="font-semibold">Website</p>
             <p class="text-gray-600">shantinareswari.id</p>
            </div>
           </div>
          </div>
         </div>
         <div>
          <h3 class="text-2xl font-semibold mb-6">Kirim Pesan</h3>
          <form id="contact-form" class="space-y-4">
           <div><label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama</label> <input type="text" id="name" name="name" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2" style="--tw-ring-color: #1e3a8a;">
           </div>
           <div><label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label> <input type="email" id="email" name="email" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2" style="--tw-ring-color: #1e3a8a;">
           </div>
           <div><label for="message" class="block text-sm font-medium text-gray-700 mb-1">Pesan</label> <textarea id="message" name="message" rows="4" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2" style="--tw-ring-color: #1e3a8a;"></textarea>
           </div><button type="submit" class="w-full text-white py-2 px-4 rounded-md transition duration-300" style="background-color: #1e3a8a;" onmouseover="this.style.backgroundColor='#0f172a'" onmouseout="this.style.backgroundColor='#1e3a8a'">Kirim Pesan</button>
          </form>
         </div>
        </div>
       </div>
    </section>
      
    <footer class="bg-gray-900 text-white py-12">
       <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
         <div class="col-span-2">
          <div class="flex items-center mb-4"><img src="uploads/logo.png" onerror="this.src='https://shantinareswari.id/logo.png'" alt="Logo" class="h-12 w-auto"> <span class="ml-3 text-xl font-bold" style="color: #2563eb;">Shanti Nareswari</span>
          </div>
          <p class="text-gray-300 mb-4">Solusi lengkap kebutuhan cetak dan produk digital untuk mendukung branding dan bisnis Anda.</p>
         </div>
         <div>
          <h4 class="text-lg font-semibold mb-4">Menu</h4>
          <ul class="space-y-2">
           <li><a href="#home" class="text-gray-300 hover:text-white">Beranda</a></li>
           <li><a href="#about" class="text-gray-300 hover:text-white">Tentang</a></li>
           <li><a href="#products" class="text-gray-300 hover:text-white">Produk</a></li>
           <li><a href="#testimonials" class="text-gray-300 hover:text-white">Testimoni</a></li>
          </ul>
         </div>
         <div>
          <h4 class="text-lg font-semibold mb-4">Kontak</h4>
          <ul class="space-y-2">
           <li class="text-gray-300">WhatsApp: +6281936513573</li>
           <li class="text-gray-300">Email: shantinareswari@gmail.com</li>
           <li class="text-gray-300">Website: shantinareswari.id</li>
          </ul>
         </div>
        </div>
        <div class="border-t border-gray-700 mt-8 pt-8 text-center">
         <p class="text-gray-300">© 2026 Shanti Nareswari | All rights reserved.</p>
        </div>
       </div>
    </footer>
    
    <div class="back-to-top-container">
        <button id="back-to-top-btn" class="hidden text-white p-3 rounded-full shadow-lg transition duration-300" style="background-color: #1e3a8a;" onmouseover="this.style.backgroundColor='#0f172a'" onmouseout="this.style.backgroundColor='#1e3a8a'">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
            </svg>
        </button>
    </div>

    <div id="faq-modal" class="modal">
        <div class="bg-white rounded-lg max-w-3xl w-full mx-2 sm:mx-4 max-h-[90vh] overflow-hidden modal-content">
            <div class="flex justify-between items-center p-4 sm:p-6 border-b bg-gray-50 rounded-t-lg">
                <h3 class="text-xl sm:text-2xl font-semibold text-gray-800">Frequently Asked Questions (FAQ)</h3>
                <button id="close-faq" class="text-gray-500 hover:text-gray-800 p-1 rounded-full hover:bg-gray-200 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <div class="modal-body">
                <div id="faq-accordion">
                    <div class="faq-item">
                        <button class="faq-question">
                            <span>Bagaimana cara pemesanan produk?</span>
                            <span class="icon">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            </span>
                        </button>
                        <div class="faq-answer">
                            <p>Pemesanan produk dapat dilakukan dengan mengikuti langkah sebagai berikut:</p>
                            <ol>
                                <li>Klik tombol 'Tambahkan ke Keranjang' pada produk yang ingin dipesan.</li>
                                <li>Jika ada produk lain yang juga ingin ditambahkan, lakukan hal yang sama seperti pada langkah 1.</li>
                                <li>Klik icon keranjang belanja di sudut kanan atas untuk melakukan checkout.</li>
                                <li>Isi Nama, Nomor WhatsApp, dan Catatan untuk Penjual, klik tombol 'Pesan Sekarang'.</li>
                                <li>Lakukan pembayaran menggunakan metode transfer atau QRIS dengan jumlah nominal sesuai total pesanan.</li>
                                <li>Klik tombol konfirmasi, anda akan diarahkan ke pesan WhatsApp, klik kirim, maka pesanan dan konfirmasi pembayaran akan terkirim ke WA admin Shanti Nareswari.</li>
                                <li>Kirimkan bukti pembayaran yang sudah dilakukan, pesanan akan segera diproses oleh Admin.</li>
                            </ol>
                        </div>
                    </div>
                    <div class="faq-item">
                        <button class="faq-question">
                            <span>Apakah Shanti Nareswari memiliki SIPLah?</span>
                             <span class="icon">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            </span>
                        </button>
                        <div class="faq-answer">
                            <p>Sementara saat ini belum memiliki SIPLah atas nama Shanti Nareswari namun kami memiliki SIPLah atas nama elinktech.id yang juga merupakan perusahaan yang berafiliasi dengan kami.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <button class="faq-question">
                            <span>Berapa lama pesanan akan dikirimkan?</span>
                             <span class="icon">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            </span>
                        </button>
                        <div class="faq-answer">
                            <p>Pesanan akan dikirimkan paling lambat 1x24 jam sejak pesanan dibuat.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <button class="faq-question">
                            <span>Bagaimana pesanan dikirimkan?</span>
                            <span class="icon">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            </span>
                        </button>
                        <div class="faq-answer">
                            <p>Pesanan akan dikirimkan melalui WhatsApp untuk produk yang berupa file/aplikasi/software dan akan dikirimkan melalui jasa ekspedisi yang disepakati bila produk berupa barang.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="cart-modal" class="modal">
        <div class="bg-white rounded-lg p-4 sm:p-6 max-w-2xl w-full mx-2 sm:mx-4 max-h-[90vh] overflow-y-auto modal-content">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg sm:text-xl font-semibold">Keranjang Belanja</h3>
                <button id="close-cart" class="text-gray-500 hover:text-gray-700 p-1">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <div id="cart-items" class="space-y-3 mb-6 max-h-60 overflow-y-auto"></div>
            <div class="border-t pt-4">
                <div class="flex justify-between items-center mb-4">
                    <span class="text-base sm:text-lg font-semibold">Total: </span>
                    <span id="cart-total" class="text-base sm:text-lg font-bold" style="color: #2563eb;">Rp 0</span>
                </div>
                <button id="checkout-btn" class="w-full text-white py-3 px-4 rounded-md transition duration-300 text-sm sm:text-base" style="background-color: #1e3a8a;" onmouseover="this.style.backgroundColor='#0f172a'" onmouseout="this.style.backgroundColor='#1e3a8a'">Checkout</button>
            </div>
        </div>
    </div>
    
    <div id="checkout-modal" class="modal">
        <div class="bg-white rounded-lg p-4 sm:p-6 max-w-2xl w-full mx-2 sm:mx-4 max-h-[90vh] overflow-y-auto modal-content">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg sm:text-xl font-semibold">Checkout</h3>
                <button id="close-checkout" class="text-gray-500 hover:text-gray-700 p-1">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <form id="checkout-form" class="space-y-4">
                <div><label for="customer-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label> <input type="text" id="customer-name" name="customer-name" required class="w-full px-3 py-3 text-base border border-gray-300 rounded-md focus:outline-none focus:ring-2" style="--tw-ring-color: #1e3a8a;"></div>
                <div><label for="customer-phone" class="block text-sm font-medium text-gray-700 mb-1">Nomor WhatsApp</label> <input type="tel" id="customer-phone" name="customer-phone" required class="w-full px-3 py-3 text-base border border-gray-300 rounded-md focus:outline-none focus:ring-2" style="--tw-ring-color: #1e3a8a;"></div>
                <div>
                    <label for="customer-address" class="block text-sm font-medium text-gray-700 mb-1">Catatan untuk Penjual</label>
                    <textarea 
                        id="customer-address" 
                        name="customer-address" 
                        rows="3" 
                        required 
                        class="w-full px-3 py-3 text-base border border-gray-300 rounded-md focus:outline-none focus:ring-2" 
                        style="--tw-ring-color: #1e3a8a;"
                        placeholder="Tuliskan catatan tambahan atau permintaan khusus untuk pesanan Anda."></textarea>
                </div>
                
                <div class="bg-yellow-50 p-4 rounded-md border border-yellow-200">
                    <p class="text-sm text-yellow-800 mb-4">
                        Siapkan metode pembayaran Anda, Shanti Nareswari menyediakan 2 metode pembayaran sebagai berikut.
                    </p>
                    <div class="flex justify-around items-center gap-4">
                        <div class="text-center w-1/2">
                            <div class="flex justify-center items-center h-16 p-2 border bg-white rounded-md">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/2/2e/BRI_2020.svg" alt="Logo BRI" class="max-h-10 object-contain">
                            </div>
                            <p class="text-xs font-semibold text-yellow-700 mt-2">Transfer ke BRI</p>
                        </div>
                        <div class="text-center w-1/2">
                            <div class="flex justify-center items-center h-16 p-2 border bg-white rounded-md">
                                 <img src="uploads/logobpd.jpeg" onerror="this.src='https://shantinareswari.id/uploads/logobpd.jpeg';" alt="Logo BPD Bali" class="max-h-12 object-contain">
                            </div>
                            <p class="text-xs font-semibold text-yellow-700 mt-2">Transfer ke BPD</p>
                        </div>
                    </div>
                </div>
                
                <button type="submit" id="place-order-btn" class="w-full text-white py-3 px-4 rounded-md transition duration-300 text-sm sm:text-base" style="background-color: #1e3a8a;" onmouseover="this.style.backgroundColor='#0f172a'" onmouseout="this.style.backgroundColor='#1e3a8a'">
                    <span id="order-btn-text">Pesan Sekarang</span>
                    <span id="order-loading" class="hidden">Memproses...</span>
                </button>
            </form>
        </div>
    </div>

    <div id="toast" class="toast text-white px-6 py-3 rounded-lg shadow-lg" style="background-color: #1e3a8a;">
        <span id="toast-message">Produk ditambahkan ke keranjang!</span>
    </div>

    <script>
        // Data Produk dari PHP langsung masuk ke JS
        // Ini menggantikan fetch('get_products.php')
        let allProducts = <?php echo json_encode($products); ?>;
        
        let cart = [];
        let isLoading = false;
        
        let currentCategory = 'all';
        let currentSort = 'newest';
        let currentSearchTerm = '';
        
        async function initApp() {
            // await fetchProducts(); // Fetch removed, data is already here
            filterAndSortProducts(); // Langsung filter dan tampilkan
            loadCartFromLocalStorage();
            setupEventListeners();
            const urlParams = new URLSearchParams(window.location.search);
            if(urlParams.get('open_checkout') === 'true') {
                 document.getElementById('cart-modal').classList.add('active');
            }
        }

        // fetchProducts function dihapus karena sudah tidak diperlukan
        
        function generateStarRating(rating) { 
            let starsHtml = '<div class="flex items-center text-yellow-400">'; 
            for (let i = 1; i <= 5; i++) { 
                if (rating >= i) { 
                    starsHtml += '<svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>'; 
                } else if (rating >= i - 0.5) { 
                    starsHtml += '<svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><defs><linearGradient id="half"><stop offset="50%" stop-color="currentColor"/><stop offset="50%" stop-color="#e5e7eb"/></linearGradient></defs><path fill="url(#half)" d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
                } else { 
                    starsHtml += '<svg class="w-4 h-4 text-gray-300 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>'; 
                } 
            } 
            starsHtml += '</div>'; 
            return starsHtml; 
        }

        // UPDATE: Tombol Keranjang Langsung di Kartu
        function createProductCard(product) {
            const card = document.createElement('div');
            card.className = 'bg-white rounded-lg shadow-lg overflow-hidden card-hover group flex flex-col transition-all duration-300 hover:-translate-y-1 hover:shadow-xl relative';
            const formattedPrice = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(product.price);
            const ratingValue = product.rating || 0;
            const reviewCount = product.reviews || 0;

            card.innerHTML = `
                <div class="h-48 w-full overflow-hidden relative">
                    <span class="absolute top-2 right-2 bg-black bg-opacity-60 text-white text-[10px] px-2 py-1 rounded uppercase tracking-wider font-semibold z-10">
                        ${product.category || 'Umum'}
                    </span>
                    <a href="product_detail.php?id=${product.id}">
                        <img src="${product.image}" alt="${product.name}" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110" onerror="this.src='https://via.placeholder.com/400x300?text=No+Image'">
                    </a>
                </div>
                <div class="p-4 flex-grow flex flex-col">
                    <a href="product_detail.php?id=${product.id}">
                        <h3 class="text-sm font-bold mb-1 truncate text-gray-900" title="${product.name}">${product.name}</h3>
                        <div class="flex items-center mb-2">
                            ${generateStarRating(ratingValue)}
                            <span class="text-[10px] text-gray-500 ml-1">(${reviewCount})</span>
                        </div>
                    </a>
                    <div class="mt-auto flex justify-between items-end">
                        <div class="flex flex-col">
                            <span class="text-[10px] text-gray-500">Mulai dari</span>
                            <span class="text-sm font-bold text-blue-700">${formattedPrice}</span>
                        </div>
                        <button onclick="addToCartDirect('${product.id}', '${product.name.replace(/'/g, "\\'")}', ${product.price}, '${product.image}')" 
                                class="bg-blue-900 text-white p-2 rounded-full hover:bg-blue-800 transition shadow-md"
                                title="Tambah ke Keranjang">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        </button>
                    </div>
                </div>
            `;
            return card;
        }
        
        // NEW FUNCTION: Langsung Tambah ke Keranjang & Buka Modal
        function addToCartDirect(id, name, price, image) {
            const existingItem = cart.find(item => item.id === String(id));
            if (existingItem) {
                existingItem.quantity += 1;
            } else {
                cart.push({ id: String(id), name, price, image, quantity: 1 });
            }
            saveCartToLocalStorage();
            updateCartUI();
            
            // Langsung Buka Modal Keranjang
            document.getElementById('cart-modal').classList.add('active');
            showToast('Produk ditambahkan ke keranjang!');
        }

        function setCategory(category) {
            currentCategory = category;
            
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
                btn.classList.remove('text-white');
                btn.classList.add('text-gray-600');
            });
            const activeBtn = document.getElementById(`btn-cat-${category}`);
            if(activeBtn) {
                activeBtn.classList.add('active');
                activeBtn.classList.remove('text-gray-600');
            }

            const mobileSelect = document.getElementById('mobile-cat-select');
            if(mobileSelect) {
                mobileSelect.value = category;
            }

            filterAndSortProducts();
        }

        function setSort(sortType) { currentSort = sortType; filterAndSortProducts(); }

        function filterAndSortProducts() {
            let filtered = [...allProducts];
            if (currentCategory !== 'all') {
                filtered = filtered.filter(product => {
                    if (!product.category) return false; 
                    return product.category.toLowerCase() === currentCategory;
                });
            }
            if (currentSearchTerm) {
                const term = currentSearchTerm.toLowerCase();
                filtered = filtered.filter(product => product.name.toLowerCase().includes(term));
            }
            filtered.sort((a, b) => {
                switch (currentSort) {
                    case 'price_low': return a.price - b.price;
                    case 'price_high': return b.price - a.price;
                    case 'bestseller': return (b.sold_count || 0) - (a.sold_count || 0);
                    case 'newest': default: return b.id - a.id; // b.id should be fine if int, or string compare
                }
            });
            loadProducts(filtered);
        }

        function performSearch(searchTerm) {
            currentSearchTerm = searchTerm.trim();
            filterAndSortProducts();
        }

        function loadProducts(productsToDisplay) {
            const productsGrid = document.getElementById('products-grid');
            productsGrid.innerHTML = '';
            
            if (!productsToDisplay || productsToDisplay.length === 0) {
                productsGrid.innerHTML = `<p class="text-gray-600 text-center col-span-full">Produk tidak ditemukan.</p>`;
                return;
            }
            productsToDisplay.forEach(product => {
                const productCard = createProductCard(product);
                productsGrid.appendChild(productCard);
            });
        }

        function saveCartToLocalStorage() { localStorage.setItem('shoppingCart', JSON.stringify(cart)); }
        function loadCartFromLocalStorage() {
            const savedCart = localStorage.getItem('shoppingCart');
            if (savedCart) cart = JSON.parse(savedCart);
            updateCartUI();
        }
        
        // UPDATE: Input Manual di Keranjang
        function updateCartUI() { 
            const cartCount = document.getElementById('cart-count'); 
            const cartItems = document.getElementById('cart-items'); 
            const cartTotal = document.getElementById('cart-total'); 
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0); 
            cartCount.textContent = totalItems; 
            cartItems.innerHTML = ''; 
            
            if (cart.length === 0) { 
                cartItems.innerHTML = '<p class="text-gray-500 text-center">Keranjang kosong</p>'; 
            } else { 
                cart.forEach(item => { 
                    const cartItem = document.createElement('div'); 
                    cartItem.className = 'flex flex-col sm:flex-row sm:justify-between sm:items-center p-3 border rounded-md gap-3'; 
                    cartItem.innerHTML = `
                        <div class="flex-1">
                            <h4 class="font-semibold text-sm sm:text-base">${item.name}</h4>
                            <p class="text-gray-600 text-xs sm:text-sm">Rp ${item.price.toLocaleString('id-ID')}</p>
                        </div>
                        <div class="flex items-center justify-between sm:justify-end space-x-2">
                            <div class="flex items-center">
                                <button onclick="updateQuantity('${item.id}', ${item.quantity - 1})" class="bg-gray-200 text-gray-700 w-8 h-8 rounded-full hover:bg-gray-300 flex items-center justify-center text-sm font-bold">-</button>
                                
                                <input type="number" 
                                       min="1" 
                                       value="${item.quantity}" 
                                       onchange="updateQuantityInput('${item.id}', this.value)"
                                       class="w-16 mx-2 text-center border border-gray-300 rounded p-1 text-sm focus:outline-none focus:ring-2 focus:ring-blue-900"
                                >
                                
                                <button onclick="updateQuantity('${item.id}', ${item.quantity + 1})" class="bg-gray-200 text-gray-700 w-8 h-8 rounded-full hover:bg-gray-300 flex items-center justify-center text-sm font-bold">+</button>
                            </div>
                            <button onclick="removeFromCart('${item.id}')" class="text-red-500 hover:text-red-700 ml-2 p-1">🗑️</button>
                        </div>`; 
                    cartItems.appendChild(cartItem); 
                }); 
            } 
            const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0); 
            cartTotal.textContent = `Rp ${total.toLocaleString('id-ID')}`; 
        }
        
        function updateQuantity(productId, newQuantity) { 
            const itemIndex = cart.findIndex(item => item.id === String(productId));
            if (itemIndex === -1) return;
            if (newQuantity <= 0) cart.splice(itemIndex, 1); else cart[itemIndex].quantity = newQuantity;
            saveCartToLocalStorage();
            updateCartUI(); 
        }

        // NEW FUNCTION: Handle Input Manual
        function updateQuantityInput(productId, value) {
            let newQty = parseInt(value);
            if(isNaN(newQty) || newQty < 1) newQty = 1;
            updateQuantity(productId, newQty);
        }

        function removeFromCart(productId) { 
            cart = cart.filter(item => item.id !== String(productId)); 
            saveCartToLocalStorage();
            updateCartUI(); 
        }

        function showToast(message) { 
            const toast = document.getElementById('toast'); 
            const toastMessage = document.getElementById('toast-message'); 
            toastMessage.textContent = message; 
            toast.classList.add('show'); 
            setTimeout(() => { toast.classList.remove('show'); }, 3000); 
        }

        async function handleContactForm(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            const btn = e.target.querySelector('button[type="submit"]');
            const originalText = btn.innerText;
            btn.innerText = 'Mengirim...';
            btn.disabled = true;

            try {
                const response = await fetch('save_message.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                const result = await response.json();
                if (response.ok && result.success) {
                    showToast('Pesan berhasil terkirim ke Admin!');
                    e.target.reset();
                } else {
                    showToast(result.message || 'Gagal mengirim pesan.');
                }
            } catch (error) {
                console.error("Error:", error);
                showToast('Koneksi error. Gagal mengirim pesan.');
            } finally {
                btn.innerText = originalText;
                btn.disabled = false;
            }
        }

        async function handleCheckout(e) { 
            e.preventDefault(); 
            if (isLoading || cart.length === 0) return; 
            
            isLoading = true; 
            const orderBtnText = document.getElementById('order-btn-text'); 
            const orderLoading = document.getElementById('order-loading'); 
            orderBtnText.classList.add('hidden'); 
            orderLoading.classList.remove('hidden'); 
            
            const form = e.target;
            const checkoutData = {
                customerData: {
                    name: form.querySelector('#customer-name').value,
                    wa: form.querySelector('#customer-phone').value,
                    message: form.querySelector('#customer-address').value
                },
                cartData: cart
            };
            
            try {
                const response = await fetch('submit_checkout.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(checkoutData) 
                });
                
                const result = await response.json();
                if (result.success && result.receipt_token) {
                    showToast('Pesanan tersimpan. Mengarahkan ke pembayaran...');
                    cart = []; 
                    saveCartToLocalStorage();
                    updateCartUI(); 
                    document.getElementById('checkout-modal').classList.remove('active'); 
                    e.target.reset(); 
                    setTimeout(() => {
                        window.location.href = `payment.php?token=${result.receipt_token}`;
                    }, 1000);
                } else {
                    showToast(result.message || 'Gagal menyimpan pesanan.');
                }
            } catch (error) {
                console.error('Checkout error:', error);
                showToast('Terjadi kesalahan koneksi.');
            } finally {
                isLoading = false; 
                orderBtnText.classList.remove('hidden'); 
                orderLoading.classList.add('hidden'); 
            }
        }

        function handleScroll() {
            const backToTopBtn = document.getElementById('back-to-top-btn');
            if (window.scrollY > 300) {
                backToTopBtn.classList.remove('hidden');
            } else {
                backToTopBtn.classList.add('hidden');
            }
        }

        function scrollToTop() { window.scrollTo({ top: 0, behavior: 'smooth' }); }

        function setupEventListeners() {
            document.getElementById('mobile-menu-btn').addEventListener('click', () => {
                document.getElementById('mobile-menu').classList.toggle('hidden');
            });
            document.getElementById('cart-btn').addEventListener('click', () => {
                document.getElementById('cart-modal').classList.add('active');
            });
            document.getElementById('close-cart').addEventListener('click', () => {
                document.getElementById('cart-modal').classList.remove('active');
            });
            document.getElementById('checkout-btn').addEventListener('click', () => {
                if (cart.length === 0) {
                    showToast('Keranjang masih kosong!');
                    return;
                }
                document.getElementById('cart-modal').classList.remove('active');
                document.getElementById('checkout-modal').classList.add('active');
            });
            document.getElementById('close-checkout').addEventListener('click', () => {
                document.getElementById('checkout-modal').classList.remove('active');
            });

            const faqModal = document.getElementById('faq-modal');
            document.getElementById('faq-btn').addEventListener('click', (e) => {
                e.preventDefault();
                faqModal.classList.add('active');
            });
             document.getElementById('mobile-faq-btn').addEventListener('click', (e) => {
                e.preventDefault();
                faqModal.classList.add('active');
                document.getElementById('mobile-menu').classList.add('hidden');
            });
            document.getElementById('close-faq').addEventListener('click', () => {
                faqModal.classList.remove('active');
            });
            
            document.querySelectorAll('.faq-question').forEach(button => {
                button.addEventListener('click', () => {
                    const wasActive = button.classList.contains('active');
                    document.querySelectorAll('.faq-question').forEach(activeButton => {
                        activeButton.classList.remove('active');
                        activeButton.nextElementSibling.style.maxHeight = null;
                        activeButton.nextElementSibling.style.paddingBottom = "0";
                    });
                    if (!wasActive) {
                        button.classList.add('active');
                        const answer = button.nextElementSibling;
                        answer.style.maxHeight = answer.scrollHeight + "px";
                        answer.style.paddingBottom = "1.25rem";
                    }
                });
            });

            ['cart-modal', 'checkout-modal', 'faq-modal'].forEach(modalId => {
                const modal = document.getElementById(modalId);
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) {
                        modal.classList.remove('active');
                    }
                });
            });
            
            const searchInput = document.getElementById('search-input');
            const searchBtn = document.getElementById('search-btn');
            
            if(searchInput) {
                 searchInput.addEventListener('input', () => performSearch(searchInput.value));
                 searchBtn.addEventListener('click', () => performSearch(searchInput.value));
                 searchInput.addEventListener('keyup', (event) => {
                    if (event.key === 'Enter') performSearch(searchInput.value);
                });
            }
            
            document.getElementById('checkout-form').addEventListener('submit', handleCheckout);
            document.getElementById('contact-form').addEventListener('submit', handleContactForm);
            
            document.getElementById('back-to-top-btn').addEventListener('click', scrollToTop);
            window.addEventListener('scroll', handleScroll);
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    if (this.getAttribute('href') !== '#') {
                        e.preventDefault();
                        document.querySelector(this.getAttribute('href')).scrollIntoView({ behavior: 'smooth' });
                    }
                });
            });
        }
        
        document.addEventListener('DOMContentLoaded', initApp);
        
    </script>
 </body>
</html>
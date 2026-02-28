<?php
// Mendapatkan nama file saat ini untuk menandai link aktif
$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
    /* === CSS SIDEBAR STABIL === */
    @media (min-width: 992px) {
        #adminSidebar {
            transform: none !important;
            visibility: visible !important;
            display: flex !important;
            flex-direction: column;
            width: 250px !important;
            min-width: 250px !important;
            height: 100vh !important;
            position: sticky !important;
            top: 0;
            left: 0;
            background-color: #212529 !important;
            z-index: 1040;
            border-right: 1px solid rgba(255,255,255,0.1);
            overflow-y: auto; 
        }
        .offcanvas-backdrop { display: none !important; }
        .btn-close-sidebar-custom { display: none !important; }
    }

    .sidebar-nav .nav-link {
        color: rgba(255, 255, 255, 0.8);
        border-radius: 5px;
        margin: 4px 12px;
        padding: 10px 15px;
        transition: all 0.2s ease-in-out;
        font-weight: 500;
        display: flex;
        align-items: center;
    }

    .sidebar-nav .nav-link:hover {
        background-color: rgba(255, 255, 255, 0.1);
        color: #fff;
        transform: translateX(4px);
    }

    .sidebar-nav .nav-link.active {
        background: linear-gradient(90deg, #0d6efd, #0a58ca);
        color: white !important;
        box-shadow: 0 4px 6px rgba(0,0,0,0.2);
    }
    
    .sidebar-nav .nav-link i {
        font-size: 1.1rem;
        margin-right: 12px;
        width: 20px;
        text-align: center;
    }
    
    .sidebar-footer {
        margin-top: auto;
        padding: 15px;
        font-size: 0.75rem;
        color: #6c757d;
        text-align: center;
        border-top: 1px solid rgba(255,255,255,0.1);
    }
</style>

<div class="offcanvas offcanvas-start bg-dark text-white sidebar-nav" tabindex="-1" id="adminSidebar" aria-labelledby="offcanvasLabel">
    <div class="offcanvas-header border-bottom border-secondary" style="min-height: 70px;">
        <h5 class="offcanvas-title d-flex align-items-center text-white w-100 ps-2" id="offcanvasLabel">
            <img src="../uploads/logo.png" 
                 onerror="this.src='https://via.placeholder.com/30?text=A'" 
                 alt="Logo" 
                 style="height: 35px; width: auto;" 
                 class="bg-white rounded p-1 me-3">
            <span style="font-size: 1rem; font-weight: bold; letter-spacing: 0.5px;">ADMIN PANEL</span>
        </h5>
        <button type="button" class="btn-close btn-close-white text-reset d-lg-none btn-close-sidebar-custom" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body p-0 pt-3 d-flex flex-column">
        <nav class="nav flex-column w-100">
            <a class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            
            <a class="nav-link <?php echo ($current_page == 'products.php') ? 'active' : ''; ?>" href="products.php">
                <i class="bi bi-box-seam"></i> Produk
            </a>
            
            <a class="nav-link <?php echo ($current_page == 'checkouts.php') ? 'active' : ''; ?>" href="checkouts.php">
                <i class="bi bi-cart-check"></i> Checkouts
            </a>
            
            <a class="nav-link <?php echo ($current_page == 'ratings.php') ? 'active' : ''; ?>" href="ratings.php">
                <i class="bi bi-star-half"></i> Ulasan
            </a>
            
            <a class="nav-link <?php echo ($current_page == 'messages.php') ? 'active' : ''; ?>" href="messages.php">
                <i class="bi bi-envelope"></i> Pesan
            </a>

            <a class="nav-link <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>" href="profile.php">
                <i class="bi bi-person-gear"></i> Profil & Pengaturan
            </a>
            
            <hr class="mx-3 text-secondary my-3">
            
            <a class="nav-link" href="../index.php" target="_blank">
                <i class="bi bi-globe"></i> Lihat Website
            </a>
            
            <a class="nav-link text-danger mb-3" href="logout.php" onclick="return confirm('Yakin ingin keluar?');">
                <i class="bi bi-box-arrow-left"></i> Logout
            </a>
        </nav>
        
        <div class="sidebar-footer">
            &copy; <?php echo date('Y'); ?> Shanti Nareswari
        </div>
    </div>
</div>
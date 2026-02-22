<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MeatMart - POS</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
            overflow-x: hidden;
        }
        
        /* Sidebar Styling */
        .sidebar {
            height: 100vh;
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            background-color: #0f172a; /* Dark Navy */
            color: #fff;
            padding-top: 20px;
            transition: all 0.3s;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }

        .brand-logo svg {
            width: 28px;
            height: 28px;
        }

        .brand-logo-text {
            font-size: 20px;
            font-weight: 700;
            color: #ffffff;
        }

        .share-btn {
            background-color: #dc2626; /* Red */
            color: white;
            border: none;
            width: 100%;
            padding: 10px;
            border-radius: 8px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .nav-link {
            color: #94a3b8;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 16px;
            border-left: 3px solid transparent;
        }

        .nav-link:hover, .nav-link.active {
            color: #fff;
            background-color: rgba(255,255,255,0.05);
            border-left-color: #dc2626;
        }

        .nav-link i {
            width: 20px;
            text-align: center;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .badge-count {
            background-color: #dc2626;
            color: white;
            border-radius: 50%;
            padding: 2px 8px;
            font-size: 12px;
            margin-left: auto;
        }

        /* Card Product */
        .product-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            cursor: pointer;
            background: white;
            overflow: hidden;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .product-img {
            height: 150px;
            width: 100%;
            background-color: #e2e8f0;
            position: relative;
            overflow: hidden;
        }

        .product-img img, .product-img i {
            transition: transform 0.5s ease;
        }

        .product-card:hover .product-img img, 
        .product-card:hover .product-img i {
            transform: scale(1.2);
        }

        .product-description {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 10px;
            opacity: 0;
            transition: opacity 0.3s ease;
            font-size: 0.9rem;
            z-index: 2;
        }

        .product-card:hover .product-description {
            opacity: 1;
        }

        .product-body {
            padding: 15px;
        }

        .price-tag {
            font-weight: bold;
            color: #dc2626;
            font-size: 1.1rem;
        }

        /* Cart Sidebar (Right) */
        .cart-sidebar {
            position: fixed;
            top: 0;
            right: 0;
            width: 350px;
            height: 100vh;
            background: white;
            box-shadow: -5px 0 15px rgba(0,0,0,0.05);
            padding: 20px;
            display: flex;
            flex-direction: column;
            z-index: 1001;
            transform: translateX(100%); /* Hidden by default */
            transition: transform 0.3s ease-in-out;
        }

        .cart-sidebar.open {
            transform: translateX(0);
        }

        .cart-items {
            flex-grow: 1;
            overflow-y: auto;
            margin-bottom: 20px;
        }

        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .mobile-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 15px;
            background-color: #0f172a;
            color: #ffffff;
            position: sticky;
            top: 0;
            z-index: 900;
        }

        .mobile-menu-btn {
            background: transparent;
            border: none;
            color: #ffffff;
            font-size: 22px;
            padding: 0;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 220px;
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                padding-top: 60px;
            }
        }

        @media (min-width: 769px) {
            .mobile-topbar {
                display: none;
            }
        }
    </style>
        </style>
    </head>
    <body>

<div class="mobile-topbar d-md-none">
    <button class="mobile-menu-btn" onclick="toggleSidebarMobile()">
        <i class="fas fa-bars"></i>
    </button>
    <div class="fw-bold">MeatMart</div>
</div>

<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
        <div class="brand-logo">
            <svg viewBox="0 0 24 24" fill="none">
                <path d="M5 5.5C7 3.5 11 3 14 4.5C17 6 19.5 9.5 18 13C16.5 16.5 13 18 10 17C7 16 3.5 13.5 5 5.5Z" stroke="#f97373" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M9.5 9.5C9.5 10.6046 10.3954 11.5 11.5 11.5C12.6046 11.5 13.5 10.6046 13.5 9.5C13.5 8.39543 12.6046 7.5 11.5 7.5C10.3954 7.5 9.5 8.39543 9.5 9.5Z" stroke="#f97373" stroke-width="2"/>
            </svg>
            <div class="brand-logo-text">MeatMart</div>
        </div>
        <button class="share-btn">
            <i class="fas fa-share-alt"></i> List Harga (Share)
        </button>
    </div>
    
    <nav class="nav flex-column">
        <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>" href="index.php">
            <i class="fas fa-shopping-bag"></i> Pesanan
            <span class="badge-count" id="cart-count-badge" style="display:none">0</span>
        </a>
        <?php if (!empty($_SESSION['is_admin'])): ?>
            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'stok.php') ? 'active' : ''; ?>" href="stok.php">
                <i class="fas fa-box"></i> Stok Daging
            </a>
            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'hutang.php') ? 'active' : ''; ?>" href="hutang.php">
                <i class="fas fa-credit-card"></i> Daftar Hutang
            </a>
            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'riwayat.php') ? 'active' : ''; ?>" href="riwayat.php">
                <i class="fas fa-file-invoice"></i> Riwayat & Invoice
                <span class="badge-count" id="order-notif-badge" style="display:none">0</span>
            </a>
            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'laporan.php') ? 'active' : ''; ?>" href="laporan.php">
                <i class="fas fa-chart-bar"></i> Laporan Keuangan
            </a>
            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'analisa.php') ? 'active' : ''; ?>" href="analisa.php">
                <i class="fas fa-chart-line"></i> Analisa Produk
            </a>
            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'master.php') ? 'active' : ''; ?>" href="master.php">
                <i class="fas fa-cog"></i> Master Data
            </a>
            <a class="nav-link" href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout Admin
            </a>
        <?php endif; ?>
    </nav>
</div>

<div class="main-content">

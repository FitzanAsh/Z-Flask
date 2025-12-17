<?php
session_start();
require_once 'config/database.php';
$images = require 'config/images.php';

// Check Session
$is_logged_in = isset($_SESSION['user_id']) || isset($_SESSION['admin_id']);
$user_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Akun';
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];

// Database connection
$conn = getDBConnection();

// Filter Logic
// Fetch Featured Product for Banner (Titan Core)
$stmt_feat = $conn->prepare("SELECT * FROM products WHERE nama_produk LIKE '%Titan Core%' LIMIT 1");
$stmt_feat->execute();
$featured_hero = $stmt_feat->get_result()->fetch_assoc();

$category = isset($_GET['category']) ? $_GET['category'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$where_clauses = ["1=1"];
$params = [];
$types = "";

if ($category) {
    $where_clauses[] = "kategori LIKE ?";
    $params[] = "%$category%";
    $types .= "s";
}

if ($search) {
    $where_clauses[] = "nama_produk LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

// Filter Warna
$warna_filter = isset($_GET['warna']) ? $_GET['warna'] : '';
if ($warna_filter) {
    $where_clauses[] = "p.product_id IN (SELECT product_id FROM product_variants WHERE nama_varian = ?)";
    $params[] = $warna_filter;
    $types .= "s";
}

// Filter Harga
$harga_filter = isset($_GET['price_range']) ? $_GET['price_range'] : '';
if ($harga_filter) {
    if ($harga_filter == 'under_200') {
        $where_clauses[] = "harga < 200000";
    } elseif ($harga_filter == '200_500') {
        $where_clauses[] = "harga BETWEEN 200000 AND 500000";
    } elseif ($harga_filter == 'above_500') {
        $where_clauses[] = "harga > 500000";
    }
}

$order_by = "created_at DESC";
if ($sort == 'price_low') {
    $order_by = "harga ASC";
} elseif ($sort == 'price_high') {
    $order_by = "harga DESC";
} elseif ($sort == 'name_asc') {
    $order_by = "nama_produk ASC";
}

$where_sql = implode(" AND ", $where_clauses);

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Get Products
$sql = "SELECT p.*, 
        (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as primary_image,
        (SELECT GROUP_CONCAT(CONCAT_WS(':', nama_varian, image_url, COALESCE(harga_override, p.harga)) SEPARATOR '||') 
         FROM product_variants WHERE product_id = p.product_id) as variants_data,
        (SELECT GROUP_CONCAT(image_url SEPARATOR '||') 
         FROM product_images WHERE product_id = p.product_id ORDER BY is_primary DESC, display_order ASC) as gallery_data
        FROM products p 
        WHERE $where_sql 
        ORDER BY $order_by 
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$params[] = $per_page;
$params[] = $offset;
$types .= "ii";

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get Total Products for Pagination
$count_sql = "SELECT COUNT(*) as total FROM products WHERE $where_sql";
$count_stmt = $conn->prepare($count_sql);
if (!empty($types) && count($params) > 2) {
    // Remove limit/offset params for count
    $count_params = array_slice($params, 0, count($params) - 2);
    $count_types = substr($types, 0, -2);
    if (!empty($count_params)) {
        $count_stmt->bind_param($count_types, ...$count_params);
    }
}
$count_stmt->execute();
$total_products = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_products / $per_page);
$count_stmt->close();

// Get Categories
$cat_result = $conn->query("SELECT DISTINCT kategori FROM products WHERE kategori IS NOT NULL AND kategori != ''");
$categories = [];
while($row = $cat_result->fetch_assoc()) {
    $cats = explode(',', $row['kategori']);
    foreach($cats as $c) {
        $c = trim($c);
        if (!empty($c) && !in_array($c, $categories)) {
            $categories[] = $c;
        }
    }
}
sort($categories);

// Get Colors (Variants)
$color_result = $conn->query("SELECT DISTINCT nama_varian FROM product_variants WHERE nama_varian IS NOT NULL AND nama_varian != '' ORDER BY nama_varian");
$colors = [];
while($row = $color_result->fetch_assoc()) {
    $colors[] = $row['nama_varian'];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk - Z-Flask</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #0D1117; color: #C9D1D9; }
        .card-hover:hover { transform: translateY(-5px); box-shadow: 0 10px 30px -10px rgba(0, 214, 126, 0.2); }
        /* Filter to make image #00D67E (Green) on hover */
        .group:hover .filter-green {
            filter: brightness(0) saturate(100%) invert(66%) sepia(61%) saturate(4635%) hue-rotate(123deg) brightness(93%) contrast(101%);
        }
    </style>
</head>
<body class="flex flex-col min-h-screen">

    <?php include 'header.php'; ?>

    <!-- Hero Section -->
    <section class="relative bg-[#161B22] border-b border-[#30363D] overflow-hidden">
        <div class="absolute top-0 right-0 w-1/2 h-full bg-gradient-to-l from-[#00D67E]/5 to-transparent"></div>
        <div class="container mx-auto px-8 md:px-16 py-12 md:py-16 relative z-10">
            <div class="flex flex-col md:flex-row items-center gap-12">
                
                <!-- Text Content (Left) -->
                <div class="w-full md:w-3/5 text-left order-2 md:order-1">
                    <h1 class="text-4xl md:text-5xl font-black text-white mb-4 leading-tight">
                        Z-Flask Phantom Black – <br>
                        Gear Hidrasi Para Gamer
                    </h1>
                    
                    <!-- Green Feature Text -->
                    <p class="text-[#00D67E] text-lg font-bold mb-6">
                        Tahan suhu 12 jam. Anti tumpah. Desain futuristik.
                    </p>

                    <!-- Price -->
                    <div class="text-4xl font-bold text-white mb-8">
                        Rp 249.000
                    </div>
                    
                    <!-- Buttons -->
                    <div class="flex flex-wrap gap-4 mb-8">
                        <a href="#products" class="px-8 py-3 bg-[#00D67E] text-[#0D1117] font-bold rounded-lg text-base transition-all shadow-[0_0_20px_rgba(0,214,126,0.3)] hover:shadow-[0_0_40px_rgba(0,214,126,0.6)] hover:-translate-y-1 hover:brightness-110">
                            Beli Sekarang
                        </a>
                        <button class="px-8 py-3 border border-[#30363D] bg-[#161B22] text-white font-bold rounded-lg text-base hover:border-[#00D67E] hover:text-[#00D67E] transition-all flex items-center gap-2">
                            <i class="fas fa-shopping-cart"></i> Tambah Keranjang
                        </button>
                    </div>

                    <!-- Rating -->
                    <div class="flex items-center gap-2 text-yellow-400 text-base font-bold">
                        <i class="fas fa-star"></i>
                        <span class="text-gray-400 font-normal">4.9 dari 500+ ulasan gamer</span>
                    </div>
                </div>

                <!-- Product Image (Right) -->
                <div class="w-full md:w-2/5 flex justify-center order-1 md:order-2 relative group">
                     <!-- Glow background -->
                     <div class="absolute w-80 h-80 bg-[#00D67E]/20 rounded-full blur-[80px] animate-pulse"></div>
                    
                    <!-- Specific Image -->
                    <img src="assets/images/produk_hero.png" alt="Z-Flask Phantom Black" class="w-full h-full max-h-[500px] object-contain drop-shadow-[0_0_50px_rgba(0,214,126,0.4)] relative z-10 transition-transform duration-500 group-hover:scale-110 transform rotate-6 group-hover:rotate-0">
                </div>
            </div>
        </div>
    </section>

    <!-- Category Section -->
    <section class="py-12 border-b border-[#30363D]">
        <div class="container mx-auto px-8 md:px-16">
            <h2 class="text-center text-2xl font-bold text-white mb-10">Jelajahi Kategori</h2>
            <div class="flex flex-wrap justify-center gap-8">
                <a href="produk.php" class="group flex flex-col items-center gap-3">
                    <div class="w-16 h-16 rounded-full bg-gradient-to-br from-[#00D67E] to-[#00a35e] flex items-center justify-center text-[#0D1117] text-2xl shadow-[0_0_15px_rgba(0,214,126,0.4)] transition-transform group-hover:scale-110">
                        <i class="fas fa-th-large"></i>
                    </div>
                    <span class="text-sm font-medium text-white group-hover:text-[#00D67E] transition-colors">Semua</span>
                </a>
                <?php 
                $icon_map = [
                    'Panas & Dingin' => 'fas fa-temperature-low',
                    'Sport' => 'fas fa-running',
                    'Mini' => 'fas fa-mug-hot',
                    'Aksesoris' => 'fas fa-puzzle-piece'
                ];
                
                foreach($categories as $cat): 
                    $icon = $icon_map[$cat] ?? 'fas fa-tag';
                    $is_custom_img = ($cat === 'Panas & Dingin');
                    $custom_img_url = 'assets/images/Panas_Dingin.png';
                ?>
                <a href="?category=<?= urlencode($cat) ?>" class="group flex flex-col items-center gap-3">
                    <div class="w-16 h-16 rounded-full bg-[#21262D] border border-[#30363D] flex items-center justify-center text-gray-400 text-2xl group-hover:border-[#00D67E] group-hover:text-[#00D67E] transition-all group-hover:scale-110 overflow-hidden">
                        <?php if ($is_custom_img): ?>
                            <!-- Removed filters to show original image brightness -->
                            <img src="<?= $custom_img_url ?>" alt="<?= htmlspecialchars($cat) ?>" class="w-8 h-8 object-contain filter-green transition-all duration-300">
                        <?php else: ?>
                            <i class="<?= $icon ?>"></i>
                        <?php endif; ?>
                    </div>
                    <span class="text-sm font-medium text-gray-400 group-hover:text-white transition-colors"><?= htmlspecialchars($cat) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section id="products" class="py-16">
        <div class="container mx-auto px-8 md:px-16">
            
            <!-- Filter Bar -->
            <!-- Filter Bar -->
            <div class="bg-[#161B22] p-4 rounded-xl border border-[#30363D] mb-10 flex flex-col xl:flex-row justify-between items-center gap-4">
                
                <!-- Left Filters -->
                <div class="flex flex-wrap items-center gap-3 w-full xl:w-auto">
                    <!-- Kapasitas (Placeholder) -->
                    <div class="relative group">
                        <select class="appearance-none bg-[#0D1117] border border-[#30363D] text-gray-300 rounded-lg py-2.5 px-4 pr-10 focus:outline-none focus:border-[#00D67E] text-sm cursor-pointer min-w-[120px]">
                            <option value="">Kapasitas</option>
                            <option value="500ml">500ml</option>
                            <option value="750ml">750ml</option>
                            <option value="1L">1L</option>
                        </select>
                        <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-500 pointer-events-none"></i>
                    </div>

                    <!-- Warna -->
                    <div class="relative group">
                        <select onchange="updateFilter('warna', this.value)" class="appearance-none bg-[#0D1117] border border-[#30363D] text-gray-300 rounded-lg py-2.5 px-4 pr-10 focus:outline-none focus:border-[#00D67E] text-sm cursor-pointer min-w-[120px]">
                            <option value="">Warna</option>
                            <?php foreach($colors as $col): ?>
                            <option value="<?= urlencode($col) ?>" <?= $warna_filter == $col ? 'selected' : '' ?>><?= htmlspecialchars($col) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-500 pointer-events-none"></i>
                    </div>

                    <!-- Seri (Kategori) -->
                    <div class="relative group">
                        <select onchange="updateFilter('category', this.value)" class="appearance-none bg-[#0D1117] border border-[#30363D] text-gray-300 rounded-lg py-2.5 px-4 pr-10 focus:outline-none focus:border-[#00D67E] text-sm cursor-pointer min-w-[120px]">
                            <option value="">Seri</option>
                            <?php foreach($categories as $cat): ?>
                            <option value="<?= urlencode($cat) ?>" <?= $category == $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-500 pointer-events-none"></i>
                    </div>

                    <!-- Harga -->
                    <div class="relative group">
                        <select onchange="updateFilter('price_range', this.value)" class="appearance-none bg-[#0D1117] border border-[#30363D] text-gray-300 rounded-lg py-2.5 px-4 pr-10 focus:outline-none focus:border-[#00D67E] text-sm cursor-pointer min-w-[120px]">
                            <option value="">Harga</option>
                            <option value="under_200" <?= $harga_filter == 'under_200' ? 'selected' : '' ?>>Di bawah 200rb</option>
                            <option value="200_500" <?= $harga_filter == '200_500' ? 'selected' : '' ?>>200rb - 500rb</option>
                            <option value="above_500" <?= $harga_filter == 'above_500' ? 'selected' : '' ?>>Di atas 500rb</option>
                        </select>
                        <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-500 pointer-events-none"></i>
                    </div>
                </div>

                <!-- Right Controls -->
                <div class="flex flex-wrap items-center gap-4 w-full xl:w-auto justify-between xl:justify-end border-t xl:border-t-0 border-[#30363D] pt-4 xl:pt-0">
                    <div class="text-sm text-gray-500 whitespace-nowrap">
                        Menampilkan <span class="text-white font-bold"><?= count($products) ?></span> dari <span class="text-white font-bold"><?= $total_products ?></span>
                    </div>

                    <div class="flex items-center gap-3">
                        <!-- View Toggle -->
                        <div class="flex bg-[#0D1117] rounded-lg border border-[#30363D] p-1">
                            <button id="btn-grid" onclick="setView('grid')" class="w-8 h-8 rounded flex items-center justify-center bg-[#21262D] text-white shadow-sm transition-all"><i class="fas fa-th-large"></i></button>
                            <button id="btn-list" onclick="setView('list')" class="w-8 h-8 rounded flex items-center justify-center text-gray-500 hover:text-white transition-all"><i class="fas fa-list"></i></button>
                        </div>

                        <!-- Sort -->
                        <div class="flex items-center gap-2">
                            <span class="text-sm text-gray-500 hidden sm:inline">Urutkan:</span>
                            <div class="relative group">
                                <select onchange="updateFilter('sort', this.value)" class="appearance-none bg-[#0D1117] border border-[#30363D] text-gray-300 rounded-lg py-2 px-4 pr-8 focus:outline-none focus:border-[#00D67E] text-sm cursor-pointer min-w-[110px]">
                                    <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Terbaru</option>
                                    <option value="price_low" <?= $sort == 'price_low' ? 'selected' : '' ?>>Termurah</option>
                                    <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Termahal</option>
                                    <option value="name_asc" <?= $sort == 'name_asc' ? 'selected' : '' ?>>Nama A-Z</option>
                                </select>
                                <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-500 pointer-events-none"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script>
            function updateFilter(key, value) {
                const url = new URL(window.location.href);
                if (value) {
                    url.searchParams.set(key, value);
                } else {
                    url.searchParams.delete(key);
                }
                if (key !== 'page') {
                    url.searchParams.delete('page');
                }
                window.location.href = url.toString();
            }

            function setView(view) {
                const container = document.getElementById('product-container');
                const cards = container.querySelectorAll('.product-card');
                const btnGrid = document.getElementById('btn-grid');
                const btnList = document.getElementById('btn-list');

                if (view === 'list') {
                    // Container styles
                    container.classList.remove('grid', 'grid-cols-1', 'sm:grid-cols-2', 'lg:grid-cols-3', 'xl:grid-cols-4');
                    container.classList.add('flex', 'flex-col', 'space-y-4');

                    // Card styles
                    cards.forEach(card => {
                        card.classList.add('flex', 'flex-row', 'items-center');
                        // Image container
                        const imgWrapper = card.querySelector('.img-wrapper');
                        imgWrapper.classList.remove('h-64', 'w-full');
                        imgWrapper.classList.add('h-48', 'w-48', 'shrink-0');
                        
                        // Content container
                        const content = card.querySelector('.card-content');
                        content.classList.add('flex-1', 'flex', 'flex-row', 'justify-between', 'items-center');
                    });

                    // Button active states
                    btnList.classList.add('bg-[#21262D]', 'text-white', 'shadow-sm');
                    btnList.classList.remove('text-gray-500');
                    btnGrid.classList.remove('bg-[#21262D]', 'text-white', 'shadow-sm');
                    btnGrid.classList.add('text-gray-500');
                    
                    localStorage.setItem('productView', 'list');

                } else {
                    // Container styles
                    container.classList.add('grid', 'grid-cols-1', 'sm:grid-cols-2', 'lg:grid-cols-3', 'xl:grid-cols-4');
                    container.classList.remove('flex', 'flex-col', 'space-y-4');

                    // Card styles
                    cards.forEach(card => {
                        card.classList.remove('flex', 'flex-row', 'items-center');
                        // Image container
                        const imgWrapper = card.querySelector('.img-wrapper');
                        imgWrapper.classList.add('h-64', 'w-full');
                        imgWrapper.classList.remove('h-48', 'w-48', 'shrink-0');
                        
                        // Content container
                        const content = card.querySelector('.card-content');
                        content.classList.remove('flex-1', 'flex', 'flex-row', 'justify-between', 'items-center');
                    });

                    // Button active states
                    btnGrid.classList.add('bg-[#21262D]', 'text-white', 'shadow-sm');
                    btnGrid.classList.remove('text-gray-500');
                    btnList.classList.remove('bg-[#21262D]', 'text-white', 'shadow-sm');
                    btnList.classList.add('text-gray-500');
                    
                    localStorage.setItem('productView', 'grid');
                }
            }

            // Initialize view from local storage
            document.addEventListener('DOMContentLoaded', () => {
                const savedView = localStorage.getItem('productView') || 'grid';
                setView(savedView);
            });
            </script>

            <!-- Product Grid -->
            <?php if (count($products) > 0): ?>
            <div id="product-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach($products as $product): ?>
                    <?php
                    // Parse Variants
                    $variants = [];
                    $default_image = $product['primary_image'];
                    $has_green = false;

                    if (!empty($product['variants_data'])) {
                        $vars = explode('||', $product['variants_data']);
                        foreach ($vars as $var) {
                            $parts = explode(':', $var);
                            if (count($parts) >= 2) {
                                $v_name = $parts[0];
                                $v_img = $parts[1];
                                $v_price = isset($parts[2]) ? $parts[2] : $product['harga'];
                                
                                $variants[] = [
                                    'name' => $v_name,
                                    'image' => $v_img,
                                    'price' => $v_price
                                ];

                                // Check for Green variant to set as default
                                if (stripos($v_name, 'Hijau') !== false && !empty($v_img)) {
                                    $default_image = $v_img;
                                    $has_green = true;
                                }
                            }
                        }
                    } 
                    // Fallback to Gallery Images if no variants
                    elseif (!empty($product['gallery_data'])) {
                         $imgs = explode('||', $product['gallery_data']);
                         foreach ($imgs as $idx => $img_url) {
                            // Show max 3-4 images
                            if ($idx >= 4) break;
                            $variants[] = [
                                'name' => 'View ' . ($idx + 1),
                                'image' => $img_url,
                                'price' => $product['harga']
                            ];
                         }
                    }
                    ?>
                <div class="product-card bg-[#161B22] rounded-xl border border-[#30363D] overflow-hidden group card-hover transition-all duration-300 relative">
                    
                    <!-- Wishlist Button (Moved to Left) -->
                    <button onclick="addToWishlist(<?= $product['product_id'] ?>)" class="absolute top-3 left-3 w-9 h-9 rounded-full bg-[#21262D] text-gray-400 hover:bg-white hover:text-red-500 flex items-center justify-center transition-all duration-300 z-20 opacity-0 group-hover:opacity-100 -translate-x-2 group-hover:translate-x-0 shadow-lg">
                        <i class="far fa-heart text-lg"></i>
                    </button>

                    <!-- Discount Badge (Red Ribbon Style) - Moved to Right -->
                    <?php if (!empty($product['harga_diskon']) && $product['harga_diskon'] > 0): ?>
                        <div class="absolute top-0 right-0 bg-red-600 text-white text-xs font-bold px-3 py-1.5 z-20 rounded-bl-lg shadow-md">
                            <?= $product['harga_diskon'] ?>%
                        </div>
                    <?php elseif ($product['stok'] < 5 && $product['stok'] > 0): ?>
                        <div class="absolute top-0 right-0 bg-orange-500 text-white text-xs font-bold px-3 py-1.5 z-20 rounded-bl-lg shadow-md">
                            TERBATAS
                        </div>
                    <?php elseif ($product['stok'] == 0): ?>
                        <div class="absolute top-0 right-0 bg-gray-600 text-white text-xs font-bold px-3 py-1.5 z-20 rounded-bl-lg shadow-md">
                            HABIS
                        </div>
                    <?php else: ?>
                        <!-- NEW Badge - Green Bg, White Text -->
                        <div class="absolute top-0 right-0 bg-[#00D67E] text-white text-xs font-bold px-3 py-1.5 z-20 rounded-bl-lg shadow-md">
                            NEW
                        </div>
                    <?php endif; ?>

                    <!-- Image -->
                    <div class="img-wrapper relative h-72 bg-[#0D1117] p-4 flex items-center justify-center overflow-hidden group-hover:bg-[#0f131a] transition-colors duration-300">
                        <!-- Glow Effect -->
                        <div class="absolute inset-0 bg-gradient-to-t from-[#00D67E]/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500 z-0"></div>
                        
                        <img id="img-<?= $product['product_id'] ?>" 
                             src="<?= $default_image ? $default_image : 'https://placehold.co/300x400/161B22/00D67E?text=No+Image' ?>" 
                             alt="<?= htmlspecialchars($product['nama_produk']) ?>" 
                             class="h-full w-auto object-contain transform group-hover:scale-105 transition-all duration-500 ease-in-out relative z-10 drop-shadow-2xl">
                        
                        <!-- Quick Action (Hover) -->
                        <div class="absolute bottom-6 left-1/2 -translate-x-1/2 translate-y-10 group-hover:translate-y-0 opacity-0 group-hover:opacity-100 transition-all duration-500 z-20">
                            <a href="product-detail.php?id=<?= $product['product_id'] ?>" class="group/btn flex items-center justify-center bg-[#00D67E] text-[#0D1117] h-10 w-10 hover:w-48 rounded-full transition-all duration-300 shadow-[0_0_20px_rgba(0,214,126,0.4)] overflow-hidden whitespace-nowrap">
                                <i class="fas fa-shopping-cart text-base shrink-0"></i>
                                <span class="max-w-0 group-hover/btn:max-w-xs opacity-0 group-hover/btn:opacity-100 transition-all duration-500 ml-0 group-hover/btn:ml-2 font-bold text-sm">Tambah Keranjang</span>
                            </a>
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="card-content p-4 pt-2">
                        <!-- Variant Thumbnails -->
                        <?php if (!empty($variants)): ?>
                        <div class="flex gap-2 mb-3 overflow-x-auto pb-1 custom-scrollbar">
                            <?php foreach ($variants as $var): ?>
                                <?php if(!empty($var['image'])): 
                                    $isActive = ($var['image'] === $default_image);
                                    $activeClass = $isActive ? 'border-[#00D67E] ring-1 ring-[#00D67E]' : 'border-[#30363D] hover:border-[#00D67E]';
                                ?>
                                <button onclick="changeCardImage(<?= $product['product_id'] ?>, '<?= $var['image'] ?>', this, '<?= htmlspecialchars($var['name']) ?>')" 
                                        class="w-10 h-10 rounded border p-1 transition bg-[#0D1117] shrink-0 focus:outline-none focus:border-[#00D67E] group/var <?= $activeClass ?>">
                                    <img src="<?= $var['image'] ?>" class="w-full h-full object-contain opacity-70 group-hover/var:opacity-100 transition-opacity">
                                </button>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="h-10 mb-3"></div> <!-- Spacer if no variants -->
                        <?php endif; ?>

                        <h3 class="text-white font-bold text-lg mb-1 truncate transition-colors leading-tight">
                            <a href="product-detail.php?id=<?= $product['product_id'] ?>"><?= htmlspecialchars($product['nama_produk']) ?></a>
                        </h3>
                        
                        <div class="flex items-end justify-between mt-2">
                            <div class="flex flex-col">
                                <?php if (!empty($product['harga_diskon']) && $product['harga_diskon'] > 0): 
                                    $discounted_price = $product['harga'] - ($product['harga'] * ($product['harga_diskon'] / 100));
                                ?>
                                    <span class="text-xs text-gray-500 line-through">Rp <?= number_format($product['harga'], 0, ',', '.') ?></span>
                                    <span class="text-red-500 font-bold text-lg">Rp <?= number_format($discounted_price, 0, ',', '.') ?></span>
                                <?php else: ?>
                                    <span class="text-xs text-transparent select-none">.</span>
                                    <span class="text-[#00D67E] font-bold text-lg">Rp <?= number_format($product['harga'], 0, ',', '.') ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <script>
            function changeCardImage(productId, imageUrl, btn, variantName) {
                // Update Image
                const img = document.getElementById('img-' + productId);
                if (img) {
                    img.style.opacity = '0';
                    img.style.transform = 'scale(0.95)'; // Slight shrink effect
                    setTimeout(() => {
                        img.src = imageUrl;
                        img.style.opacity = '1';
                        img.style.transform = 'scale(1)'; // Return to normal
                    }, 300);
                }

                // Update Active State of Button
                const container = btn.parentElement;
                const buttons = container.querySelectorAll('button');
                buttons.forEach(b => {
                    b.classList.remove('border-[#00D67E]', 'ring-1', 'ring-[#00D67E]');
                    b.classList.add('border-[#30363D]', 'hover:border-[#00D67E]');
                });
                
                btn.classList.remove('border-[#30363D]', 'hover:border-[#00D67E]');
                btn.classList.add('border-[#00D67E]', 'ring-1', 'ring-[#00D67E]');

                // Update Cart Link with Variant
                const card = btn.closest('.product-card');
                const cartLink = card.querySelector('a[href^="product-detail.php"]');
                if (cartLink) {
                    const url = new URL(cartLink.href, window.location.origin);
                    url.searchParams.set('variant', variantName);
                    cartLink.href = url.toString();
                }
            }

            async function addToWishlist(productId) {
                const isLoggedIn = <?= json_encode($is_logged_in) ?>;
                
                if (!isLoggedIn) {
                    openLoginModal('add_to_wishlist', productId);
                    return;
                }

                try {
                    const response = await fetch('api/wishlist.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ product_id: productId })
                    });
                    const data = await response.json();
                    
                    if (data.success) {
                        // Update navbar wishlist count
                        if (typeof updateWishlistCount === 'function') updateWishlistCount();
                        
                        // Show feedback
                        const counter = document.getElementById('wishlist-count');
                        if (counter) {
                            counter.classList.add('scale-125');
                            setTimeout(() => counter.classList.remove('scale-125'), 200);
                        }
                    }
                } catch (e) {
                    console.error('Failed to add to wishlist:', e);
                }
            }
            </script>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="flex justify-center mt-12 gap-2">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?><?= $category ? '&category=' . urlencode($category) : '' ?><?= $sort ? '&sort=' . $sort : '' ?>" class="w-10 h-10 rounded-lg bg-[#161B22] border border-[#30363D] flex items-center justify-center text-gray-400 hover:text-white hover:border-[#00D67E] transition">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?= $i ?><?= $category ? '&category=' . urlencode($category) : '' ?><?= $sort ? '&sort=' . $sort : '' ?>" class="w-10 h-10 rounded-lg border <?= $i == $page ? 'bg-[#00D67E] border-[#00D67E] text-[#0D1117] font-bold' : 'bg-[#161B22] border-[#30363D] text-gray-400 hover:text-white hover:border-[#00D67E]' ?> flex items-center justify-center transition">
                    <?= $i ?>
                </a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                <a href="?page=<?= $page + 1 ?><?= $category ? '&category=' . urlencode($category) : '' ?><?= $sort ? '&sort=' . $sort : '' ?>" class="w-10 h-10 rounded-lg bg-[#161B22] border border-[#30363D] flex items-center justify-center text-gray-400 hover:text-white hover:border-[#00D67E] transition">
                    <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div class="text-center py-20">
                <div class="w-20 h-20 bg-[#161B22] rounded-full flex items-center justify-center mx-auto mb-6 border border-[#30363D]">
                    <i class="fas fa-search text-3xl text-gray-600"></i>
                </div>
                <h3 class="text-xl font-bold text-white mb-2">Produk Tidak Ditemukan</h3>
                <p class="text-gray-500">Coba ubah filter atau kata kunci pencarian Anda.</p>
                <a href="produk.php" class="inline-block mt-6 px-6 py-2 bg-[#21262D] text-white rounded-lg hover:bg-[#30363D] transition">Reset Filter</a>
            </div>
            <?php endif; ?>

        </div>
    </section>

    <?php include 'footer.php'; ?>

<?php if (!$is_logged_in): ?>
<!-- Login Modal for Guests -->
<div id="loginModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-[#161B22] rounded-2xl border border-[#30363D] max-w-md w-full overflow-hidden transform transition-all duration-300 scale-95 opacity-0" id="loginModalContent">
        <!-- Modal Header -->
        <div class="flex items-center justify-between p-4 border-b border-[#30363D]">
            <div class="flex gap-2">
                <button onclick="switchAuthTab('login')" id="tabLogin" class="auth-tab px-4 py-2 rounded-lg font-semibold transition active">Masuk</button>
                <button onclick="switchAuthTab('register')" id="tabRegister" class="auth-tab px-4 py-2 rounded-lg font-semibold transition">Daftar</button>
            </div>
            <button onclick="closeLoginModal()" class="w-8 h-8 rounded-full bg-[#21262D] text-gray-400 hover:text-white hover:bg-[#30363D] transition flex items-center justify-center">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <!-- Login Form -->
        <div id="loginForm" class="p-6">
            <h3 class="text-xl font-bold text-white mb-1">Selamat Datang Kembali!</h3>
            <p class="text-gray-400 text-sm mb-6">Masuk untuk melanjutkan aksimu</p>
            
            <form onsubmit="handleLogin(event)">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm text-gray-300 mb-2">Email</label>
                        <input type="email" id="loginEmail" required class="w-full bg-[#0D1117] border border-[#30363D] rounded-lg px-4 py-3 text-white focus:outline-none focus:border-[#00D67E] transition" placeholder="email@contoh.com">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-300 mb-2">Password</label>
                        <div class="relative">
                            <input type="password" id="loginPassword" required class="w-full bg-[#0D1117] border border-[#30363D] rounded-lg px-4 py-3 text-white focus:outline-none focus:border-[#00D67E] transition pr-12" placeholder="••••••••">
                            <button type="button" onclick="togglePasswordVisibility('loginPassword', this)" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-300">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div id="loginError" class="hidden mt-4 p-3 bg-red-500/20 border border-red-500/50 rounded-lg text-red-400 text-sm"></div>
                
                <button type="submit" id="loginSubmitBtn" class="w-full mt-6 py-3 bg-gradient-to-r from-[#00D67E] to-[#00a35e] text-[#0D1117] font-bold rounded-xl hover:brightness-110 transition">
                    <span id="loginBtnText">Masuk</span>
                    <i class="fas fa-spinner fa-spin ml-2 hidden" id="loginSpinner"></i>
                </button>
            </form>
            
            <p class="text-center text-gray-400 text-sm mt-6">
                Belum punya akun? <button onclick="switchAuthTab('register')" class="text-[#00D67E] hover:underline">Daftar sekarang</button>
            </p>
        </div>
        
        <!-- Register Form -->
        <div id="registerForm" class="p-6 hidden">
            <h3 class="text-xl font-bold text-white mb-1">Buat Akun Baru</h3>
            <p class="text-gray-400 text-sm mb-6">Daftar untuk mulai berbelanja</p>
            
            <form onsubmit="handleRegister(event)">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm text-gray-300 mb-2">Nama Lengkap</label>
                        <input type="text" id="registerName" required class="w-full bg-[#0D1117] border border-[#30363D] rounded-lg px-4 py-3 text-white focus:outline-none focus:border-[#00D67E] transition" placeholder="Nama kamu">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-300 mb-2">Email</label>
                        <input type="email" id="registerEmail" required class="w-full bg-[#0D1117] border border-[#30363D] rounded-lg px-4 py-3 text-white focus:outline-none focus:border-[#00D67E] transition" placeholder="email@contoh.com">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-300 mb-2">Password</label>
                        <div class="relative">
                            <input type="password" id="registerPassword" required minlength="6" class="w-full bg-[#0D1117] border border-[#30363D] rounded-lg px-4 py-3 text-white focus:outline-none focus:border-[#00D67E] transition pr-12" placeholder="Min. 6 karakter">
                            <button type="button" onclick="togglePasswordVisibility('registerPassword', this)" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-300">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-300 mb-2">Konfirmasi Password</label>
                        <input type="password" id="registerConfirmPassword" required class="w-full bg-[#0D1117] border border-[#30363D] rounded-lg px-4 py-3 text-white focus:outline-none focus:border-[#00D67E] transition" placeholder="Ulangi password">
                    </div>
                </div>
                
                <div id="registerError" class="hidden mt-4 p-3 bg-red-500/20 border border-red-500/50 rounded-lg text-red-400 text-sm"></div>
                <div id="registerSuccess" class="hidden mt-4 p-3 bg-green-500/20 border border-green-500/50 rounded-lg text-green-400 text-sm"></div>
                
                <button type="submit" id="registerSubmitBtn" class="w-full mt-6 py-3 bg-gradient-to-r from-[#00D67E] to-[#00a35e] text-[#0D1117] font-bold rounded-xl hover:brightness-110 transition">
                    <span id="registerBtnText">Daftar</span>
                    <i class="fas fa-spinner fa-spin ml-2 hidden" id="registerSpinner"></i>
                </button>
            </form>
            
            <p class="text-center text-gray-400 text-sm mt-6">
                Sudah punya akun? <button onclick="switchAuthTab('login')" class="text-[#00D67E] hover:underline">Masuk</button>
            </p>
        </div>
    </div>
</div>

<style>
    .auth-tab { background: transparent; color: #8b949e; }
    .auth-tab.active { background: #21262D; color: #00D67E; }
    .auth-tab:hover:not(.active) { color: #c9d1d9; }
</style>

<script>
    let pendingAction = null;
    let pendingProductId = null;
    
    function openLoginModal(action, productId) {
        pendingAction = action;
        pendingProductId = productId;
        const modal = document.getElementById('loginModal');
        const content = document.getElementById('loginModalContent');
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
        document.body.style.overflow = 'hidden';
    }
    
    function closeLoginModal() {
        const modal = document.getElementById('loginModal');
        const content = document.getElementById('loginModalContent');
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 200);
        document.body.style.overflow = '';
    }
    
    function switchAuthTab(tab) {
        const loginForm = document.getElementById('loginForm');
        const registerForm = document.getElementById('registerForm');
        const tabLogin = document.getElementById('tabLogin');
        const tabRegister = document.getElementById('tabRegister');
        
        if (tab === 'login') {
            loginForm.classList.remove('hidden');
            registerForm.classList.add('hidden');
            tabLogin.classList.add('active');
            tabRegister.classList.remove('active');
        } else {
            loginForm.classList.add('hidden');
            registerForm.classList.remove('hidden');
            tabLogin.classList.remove('active');
            tabRegister.classList.add('active');
        }
        
        document.getElementById('loginError').classList.add('hidden');
        document.getElementById('registerError').classList.add('hidden');
        document.getElementById('registerSuccess').classList.add('hidden');
    }
    
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
    
    async function handleLogin(e) {
        e.preventDefault();
        const email = document.getElementById('loginEmail').value;
        const password = document.getElementById('loginPassword').value;
        const errorDiv = document.getElementById('loginError');
        const btn = document.getElementById('loginSubmitBtn');
        const btnText = document.getElementById('loginBtnText');
        const spinner = document.getElementById('loginSpinner');
        
        btn.disabled = true;
        btnText.textContent = 'Memproses...';
        spinner.classList.remove('hidden');
        errorDiv.classList.add('hidden');
        
        try {
            const response = await fetch('api/auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'login', email, password })
            });
            const result = await response.json();
            
            if (result.success) {
                // Redirect to product detail page with pending action
                if (pendingProductId) {
                    window.location.href = `product-detail.php?id=${pendingProductId}&pending_action=${pendingAction}`;
                } else {
                    window.location.reload();
                }
            } else {
                errorDiv.textContent = result.error || 'Login gagal';
                errorDiv.classList.remove('hidden');
            }
        } catch (err) {
            errorDiv.textContent = 'Terjadi kesalahan. Coba lagi.';
            errorDiv.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btnText.textContent = 'Masuk';
            spinner.classList.add('hidden');
        }
    }
    
    async function handleRegister(e) {
        e.preventDefault();
        const nama = document.getElementById('registerName').value;
        const email = document.getElementById('registerEmail').value;
        const password = document.getElementById('registerPassword').value;
        const confirmPassword = document.getElementById('registerConfirmPassword').value;
        const errorDiv = document.getElementById('registerError');
        const successDiv = document.getElementById('registerSuccess');
        const btn = document.getElementById('registerSubmitBtn');
        const btnText = document.getElementById('registerBtnText');
        const spinner = document.getElementById('registerSpinner');
        
        if (password !== confirmPassword) {
            errorDiv.textContent = 'Password tidak cocok';
            errorDiv.classList.remove('hidden');
            return;
        }
        
        btn.disabled = true;
        btnText.textContent = 'Memproses...';
        spinner.classList.remove('hidden');
        errorDiv.classList.add('hidden');
        successDiv.classList.add('hidden');
        
        try {
            const response = await fetch('api/auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'register', nama, email, password })
            });
            const result = await response.json();
            
            if (result.success) {
                successDiv.textContent = 'Registrasi berhasil! Mengalihkan...';
                successDiv.classList.remove('hidden');
                
                setTimeout(() => {
                    if (pendingProductId) {
                        window.location.href = `product-detail.php?id=${pendingProductId}&pending_action=${pendingAction}`;
                    } else {
                        window.location.reload();
                    }
                }, 1000);
            } else {
                errorDiv.textContent = result.error || 'Registrasi gagal';
                errorDiv.classList.remove('hidden');
            }
        } catch (err) {
            errorDiv.textContent = 'Terjadi kesalahan. Coba lagi.';
            errorDiv.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btnText.textContent = 'Daftar';
            spinner.classList.add('hidden');
        }
    }
    
    document.getElementById('loginModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeLoginModal();
    });
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !document.getElementById('loginModal').classList.contains('hidden')) {
            closeLoginModal();
        }
    });
</script>
<?php endif; ?>

</body>
</html>

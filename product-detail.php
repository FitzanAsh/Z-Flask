<?php
session_start();
require_once 'config/database.php';
$images = require 'config/images.php';

// Check Session
$is_logged_in = isset($_SESSION['user_id']) || isset($_SESSION['admin_id']);
$user_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Akun';
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];

// Check for pending action from login redirect (session or URL params)
$pending_action = null;
$pending_product_id = null;
$show_success_popup = false;

// Check session first (from regular login page)
if ($is_logged_in && isset($_SESSION['pending_action'])) {
    $pending_action = $_SESSION['pending_action']['action'];
    $pending_product_id = $_SESSION['pending_action']['product_id'];
    unset($_SESSION['pending_action']);
    $show_success_popup = true;
}
// Then check URL params (from modal login)
elseif ($is_logged_in && isset($_GET['pending_action'])) {
    $pending_action = $_GET['pending_action'];
    $pending_product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $show_success_popup = true;
}

// Database connection
$conn = getDBConnection();

// Get Product ID and selected variant
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$selected_variant = isset($_GET['variant']) ? trim($_GET['variant']) : '';

if ($product_id === 0) {
    header('Location: produk.php');
    exit;
}

// Fetch Product Details
$sql = "SELECT * FROM products WHERE product_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    header('Location: produk.php');
    exit;
}

// Fetch Product Images (global gallery)
$img_sql = "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC";
$img_stmt = $conn->prepare($img_sql);
$img_stmt->bind_param("i", $product_id);
$img_stmt->execute();
$product_images = $img_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$img_stmt->close();

// Fetch Related Products
$rel_sql = "SELECT p.*, 
            (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as primary_image 
            FROM products p 
            WHERE kategori = ? AND product_id != ? 
            LIMIT 4";
$rel_stmt = $conn->prepare($rel_sql);
$rel_stmt->bind_param("si", $product['kategori'], $product_id);
$rel_stmt->execute();
$related_products = $rel_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$rel_stmt->close();

// Fetch Product Variants
$var_sql = "SELECT * FROM product_variants WHERE product_id = ? ORDER BY variant_id ASC";
$var_stmt = $conn->prepare($var_sql);
$var_stmt->bind_param("i", $product_id);
$var_stmt->execute();
$variants = $var_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$var_stmt->close();

// Check if variant_images table exists and fetch images per variant
$variant_images_data = [];
$table_check = $conn->query("SHOW TABLES LIKE 'variant_images'");
if ($table_check->num_rows > 0) {
    foreach ($variants as $variant) {
        $vi_sql = "SELECT * FROM variant_images WHERE variant_id = ? ORDER BY is_primary DESC, display_order ASC";
        $vi_stmt = $conn->prepare($vi_sql);
        $vi_stmt->bind_param("i", $variant['variant_id']);
        $vi_stmt->execute();
        $vi_result = $vi_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $vi_stmt->close();
        
        // If no variant images, use the single image from product_variants.image_url
        if (empty($vi_result) && !empty($variant['image_url'])) {
            $vi_result = [['image_url' => $variant['image_url'], 'is_primary' => 1]];
        }
        
        $variant_images_data[$variant['nama_varian']] = $vi_result;
    }
}

// Fetch Product Specifications
$specs_sql = "SELECT * FROM product_specifications WHERE product_id = ? ORDER BY display_order ASC";
$specs_stmt = $conn->prepare($specs_sql);
$specs_stmt->bind_param("i", $product_id);
$specs_stmt->execute();
$specifications = $specs_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$specs_stmt->close();

// Fetch Product FAQs
$faqs_sql = "SELECT * FROM product_faqs WHERE product_id = ? ORDER BY display_order ASC";
$faqs_stmt = $conn->prepare($faqs_sql);
$faqs_stmt->bind_param("i", $product_id);
$faqs_stmt->execute();
$faqs = $faqs_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$faqs_stmt->close();

// Fetch Reviews
$reviews_sql = "SELECT r.*, u.nama, u.avatar_url FROM reviews r JOIN users u ON r.user_id = u.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC";
$reviews_stmt = $conn->prepare($reviews_sql);
$reviews_stmt->bind_param("i", $product_id);
$reviews_stmt->execute();
$reviews = $reviews_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$reviews_stmt->close();

// Calculate Review Stats
$review_count = count($reviews);
$avg_rating = 0;
if ($review_count > 0) {
    $sum_rating = array_sum(array_column($reviews, 'rating'));
    $avg_rating = round($sum_rating / $review_count, 1);
}

// Calculate Rating Distribution
$rating_counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
foreach ($reviews as $rev) {
    if (isset($rating_counts[$rev['rating']])) {
        $rating_counts[$rev['rating']]++;
    }
}

// Note: Connection will be closed at the end of the file
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['nama_produk']) ?> - Z-Flask</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #0D1117; color: #C9D1D9; }
        /* Custom Number Input */
        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    </style>
</head>
<body class="flex flex-col min-h-screen">

    <?php include 'header.php'; ?>

    <!-- Breadcrumb -->
    <div class="bg-[#161B22] border-b border-[#30363D]">
        <div class="container mx-auto px-8 md:px-16 py-4">
            <div class="flex items-center gap-2 text-sm text-gray-500">
                <a href="index.php" class="hover:text-[#00D67E] transition-colors">Home</a>
                <i class="fas fa-chevron-right text-[10px]"></i>
                <a href="produk.php" class="hover:text-[#00D67E] transition-colors">Produk</a>
                <i class="fas fa-chevron-right text-[10px]"></i>
                <span class="text-white font-medium"><?= htmlspecialchars($product['nama_produk']) ?></span>
            </div>
        </div>
    </div>

    <!-- Product Detail Section -->
    <section class="py-12">
        <div class="container mx-auto px-8 md:px-16">
            <div class="flex flex-col lg:flex-row gap-12">
                
                <!-- Left: Gallery -->
                <div class="lg:w-1/2">
                    <div class="bg-[#161B22] rounded-lg border border-[#30363D] p-1 mb-4 relative group overflow-hidden">
                        <!-- Slider Track -->
                        <div id="sliderTrack" class="flex h-[400px] md:h-[500px] transition-transform duration-500 ease-out w-full">
                            <?php if (!empty($product_images)): ?>
                                <?php foreach($product_images as $img): ?>
                                <div class="w-full h-full flex-shrink-0 p-1 bg-[#161B22]">
                                    <img src="<?= $img['image_url'] ?>" class="w-full h-full object-contain filter drop-shadow-[0_0_15px_rgba(0,214,126,0.1)]">
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="w-full h-full flex-shrink-0 p-1">
                                    <img src="https://placehold.co/500x500/161B22/00D67E?text=No+Image" class="w-full h-full object-contain">
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Navigation Arrows -->
                        <button onclick="slidePrev()" class="absolute left-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-[#0D1117]/80 text-white flex items-center justify-center hover:bg-[#00D67E] transition z-20 opacity-0 group-hover:opacity-100 backdrop-blur-sm border border-white/10">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button onclick="slideNext()" class="absolute right-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-[#0D1117]/80 text-white flex items-center justify-center hover:bg-[#00D67E] transition z-20 opacity-0 group-hover:opacity-100 backdrop-blur-sm border border-white/10">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>

                    <!-- Thumbnails -->
                    <div id="thumbnail-gallery" class="flex gap-4 overflow-x-auto pb-2">
                        <?php 
                        // Show global product images by default
                        foreach($product_images as $index => $img): 
                            $isActive = $index === 0;
                        ?>
                        <div onclick="goToSlide(<?= $index ?>)" 
                             class="thumb-item w-20 h-20 rounded-lg bg-[#161B22] border <?= $isActive ? 'border-[#00D67E]' : 'border-[#30363D]' ?> p-2 cursor-pointer hover:border-[#00D67E] transition shrink-0">
                            <img src="<?= $img['image_url'] ?>" class="w-full h-full object-contain">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Right: Info -->
                <div class="lg:w-1/2">
                    <div class="mb-6">
                        <?php
                        // Calculate discount first (needed for badge display)
                        $discount_percent = $product['harga_diskon'] ?? 0;
                        $original_price = $product['harga'];
                        $discounted_price = $original_price;
                        
                        if ($discount_percent > 0) {
                            $discounted_price = $original_price * (1 - $discount_percent / 100);
                        }
                        
                        // Check if user is first-time buyer (no orders yet)
                        $is_first_purchase = false;
                        $first_purchase_discount = 10; // 10% discount for first purchase
                        if ($is_logged_in && isset($_SESSION['user_id'])) {
                            $order_check = $conn->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
                            $order_check->bind_param("i", $_SESSION['user_id']);
                            $order_check->execute();
                            $order_result = $order_check->get_result()->fetch_assoc();
                            $is_first_purchase = ($order_result['order_count'] == 0);
                            $order_check->close();
                        }
                        ?>
                        
                        <div class="flex flex-wrap items-center gap-3 mb-4">
                            <h1 class="text-3xl md:text-4xl font-bold text-white"><?= htmlspecialchars($product['nama_produk']) ?></h1>
                            <?php if ($discount_percent > 0): ?>
                            <span class="bg-red-500 text-white text-xs font-bold px-3 py-1 rounded-full">DISKON <?= $discount_percent ?>%</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($is_first_purchase): ?>
                        <div class="bg-[#00D67E]/10 border border-[#00D67E]/30 rounded-lg px-4 py-2 mb-4 inline-block">
                            <span class="text-[#00D67E] text-sm font-medium">🎉 Diskon <?= $first_purchase_discount ?>% untuk pembelian pertama!</span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="flex items-center gap-4 mb-6">
                            <?php 
                            // Calculate stock: use variant sum if variants exist, otherwise use main product stock
                            $total_stock = $product['stok'];
                            if (!empty($variants)) {
                                $total_stock = array_sum(array_column($variants, 'stok'));
                            }
                            ?>
                            <span class="text-[#00D67E] text-sm font-medium">Stok Tersedia: <?= $total_stock ?></span>
                        </div>


                        <!-- Price Display -->
                        <div class="flex flex-wrap items-end gap-4 mb-8">
                            <span class="text-4xl font-bold text-white">Rp <?= number_format($discounted_price, 0, ',', '.') ?></span>
                            <?php if ($discount_percent > 0): ?>
                            <span class="text-lg text-gray-500 line-through mb-1">Rp <?= number_format($original_price, 0, ',', '.') ?></span>
                            <?php endif; ?>
                        </div>

                        <p class="text-gray-400 leading-relaxed mb-8">
                            <?= nl2br(htmlspecialchars(substr($product['deskripsi'], 0, 200))) ?>...
                        </p>
                    </div>

                    <div class="h-px w-full bg-[#30363D] mb-8"></div>

                    <!-- Options -->
                    <div class="space-y-6 mb-8">
                        <!-- Color / Variants -->
                        <?php if (!empty($variants)): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-3">Pilih Warna</label>
                            <div class="flex flex-wrap gap-3">
                                <?php foreach ($variants as $variant): 
                                    $variantImgUrl = !empty($variant['image_url']) ? $variant['image_url'] : '';
                                    // Fallback: check variant_images table for primary
                                    if (empty($variantImgUrl)) {
                                        $vi_stmt = $conn->prepare("SELECT image_url FROM variant_images WHERE variant_id = ? AND is_primary = 1 LIMIT 1");
                                        $vi_stmt->bind_param("i", $variant['variant_id']);
                                        $vi_stmt->execute();
                                        $vi_row = $vi_stmt->get_result()->fetch_assoc();
                                        if ($vi_row) $variantImgUrl = $vi_row['image_url'];
                                        $vi_stmt->close();
                                    }
                                ?>
                                    <button 
                                        type="button"
                                        class="variant-btn w-16 h-16 rounded-xl border-2 border-[#30363D] bg-[#161B22] p-1 hover:border-[#00D67E] transition overflow-hidden group"
                                        data-image="<?= $variantImgUrl ?>"
                                        data-price="<?= $variant['harga_override'] ? $variant['harga_override'] : $product['harga'] ?>"
                                        data-name="<?= htmlspecialchars($variant['nama_varian']) ?>"
                                        onclick="selectVariant(this)"
                                        title="<?= htmlspecialchars($variant['nama_varian']) ?>"
                                    >
                                        <?php if ($variantImgUrl): ?>
                                            <img src="<?= $variantImgUrl ?>" alt="<?= htmlspecialchars($variant['nama_varian']) ?>" class="w-full h-full object-contain group-hover:scale-110 transition-transform">
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400 flex items-center justify-center h-full"><?= htmlspecialchars($variant['nama_varian']) ?></span>
                                        <?php endif; ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Quantity -->
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-3">Kuantitas</label>
                            <div class="flex items-center bg-[#161B22] border border-[#30363D] rounded-lg w-fit">
                                <button onclick="if(this.nextElementSibling.value>1) this.nextElementSibling.value--" class="px-4 py-2 text-gray-400 hover:text-white transition hover:bg-[#21262D] rounded-l-lg">-</button>
                                <input type="number" value="1" min="1" max="<?= $product['stok'] ?>" class="w-12 bg-transparent text-center text-white font-bold focus:outline-none">
                                <button onclick="if(this.previousElementSibling.value<<?= $product['stok'] ?>) this.previousElementSibling.value++" class="px-4 py-2 text-gray-400 hover:text-white transition hover:bg-[#21262D] rounded-r-lg">+</button>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex gap-4">
                        <?php if ($is_logged_in): ?>
                        <button id="addToCartBtn" class="flex-1 bg-gradient-to-r from-[#00D67E] to-[#00a35e] text-white font-bold py-4 rounded-xl hover:brightness-110 transition shadow-[0_0_20px_rgba(0,214,126,0.3)] flex items-center justify-center gap-2">
                            <i class="fas fa-shopping-cart"></i> Tambah Keranjang
                        </button>
                        <?php else: ?>
                        <button onclick="openLoginModal('add_to_cart')" class="flex-1 bg-gradient-to-r from-[#00D67E] to-[#00a35e] text-white font-bold py-4 rounded-xl hover:brightness-110 transition shadow-[0_0_20px_rgba(0,214,126,0.3)] flex items-center justify-center gap-2">
                            <i class="fas fa-shopping-cart"></i> Tambah Keranjang
                        </button>
                        <?php endif; ?>
                        <?php if ($is_logged_in): ?>
                        <button id="wishlistBtn" onclick="toggleWishlist(<?= $product['product_id'] ?>)" class="w-14 rounded-xl border border-[#30363D] bg-[#161B22] text-gray-400 flex items-center justify-center hover:bg-white hover:text-red-500 hover:border-red-500 transition">
                            <i id="wishlistIcon" class="fa-regular fa-heart text-xl"></i>
                        </button>
                        <?php else: ?>
                        <button onclick="openLoginModal('add_to_wishlist')" class="w-14 rounded-xl border border-[#30363D] bg-[#161B22] text-gray-400 flex items-center justify-center hover:bg-white hover:text-red-500 hover:border-red-500 transition">
                            <i class="fa-regular fa-heart text-xl"></i>
                        </button>
                        <?php endif; ?>
                    </div>

                    <!-- Guarantee -->
                    <div class="mt-8 grid grid-cols-2 gap-4">
                        <div class="flex items-center gap-3 p-3 rounded-lg bg-[#161B22] border border-[#30363D]">
                            <i class="fas fa-truck text-[#00D67E]"></i>
                            <span class="text-xs text-gray-400">Gratis Ongkir Min. 50rb</span>
                        </div>
                        <div class="flex items-center gap-3 p-3 rounded-lg bg-[#161B22] border border-[#30363D]">
                            <i class="fas fa-shield-alt text-[#00D67E]"></i>
                            <span class="text-xs text-gray-400">Garansi Resmi 1 Tahun</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- Tabs Section -->
    <section class="py-12 bg-[#161B22] border-y border-[#30363D]">
        <div class="container mx-auto px-6">
            <div class="flex gap-8 border-b border-[#30363D] mb-8 overflow-x-auto">
                <button onclick="switchTab('deskripsi')" id="tab-deskripsi" class="tab-btn pb-4 border-b-2 border-[#00D67E] text-[#00D67E] font-bold whitespace-nowrap transition-colors">Deskripsi</button>
                <button onclick="switchTab('spesifikasi')" id="tab-spesifikasi" class="tab-btn pb-4 border-b-2 border-transparent text-gray-400 hover:text-white transition-colors whitespace-nowrap">Spesifikasi</button>
                <button onclick="switchTab('ulasan')" id="tab-ulasan" class="tab-btn pb-4 border-b-2 border-transparent text-gray-400 hover:text-white transition-colors whitespace-nowrap">Ulasan (<?= $review_count ?>)</button>
                <button onclick="switchTab('faq')" id="tab-faq" class="tab-btn pb-4 border-b-2 border-transparent text-gray-400 hover:text-white transition-colors whitespace-nowrap">FAQ</button>
            </div>
            
            <!-- Deskripsi Content -->
            <div id="content-deskripsi" class="tab-content max-w-4xl animate-[fadeIn_0.3s_ease-out]">
                <p class="text-gray-400 leading-relaxed">
                    <?= nl2br(htmlspecialchars($product['deskripsi'])) ?>
                </p>
            </div>

            <!-- Spesifikasi Content -->
            <div id="content-spesifikasi" class="tab-content max-w-4xl hidden animate-[fadeIn_0.3s_ease-out]">
                <?php if (empty($specifications)): ?>
                <p class="text-gray-500 italic">Belum ada spesifikasi.</p>
                <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach ($specifications as $spec): ?>
                    <div class="flex items-center gap-4 bg-[#0D1117] p-4 rounded-lg border border-[#30363D]">
                        <?php if (!empty($spec['icon_url'])): ?>
                            <img src="<?= htmlspecialchars($spec['icon_url']) ?>" class="w-8 h-8 object-contain">
                        <?php else: ?>
                            <div class="w-10 h-10 rounded-full bg-[#161B22] flex items-center justify-center text-[#00D67E]">
                                <i class="fas fa-list-ul"></i>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h4 class="text-gray-400 text-sm"><?= htmlspecialchars($spec['spec_label']) ?></h4>
                            <p class="text-white font-medium"><?= htmlspecialchars($spec['spec_value']) ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Ulasan Content -->
            <div id="content-ulasan" class="tab-content max-w-4xl hidden animate-[fadeIn_0.3s_ease-out]">
                <!-- Rating Summary Board -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-10 bg-[#0D1117] p-8 rounded-2xl border border-[#30363D]">
                    <!-- Left: Total Summary -->
                    <div class="flex flex-col items-center justify-center text-center border-b md:border-b-0 md:border-r border-[#30363D] pb-6 md:pb-0 md:pr-8">
                        <div class="text-6xl font-bold text-white mb-2"><?= $avg_rating ?></div>
                        <div class="flex text-yellow-400 text-xl mb-3 gap-1">
                            <?php for($i=1; $i<=5; $i++): ?>
                            <i class="fas fa-star <?= $i <= round($avg_rating) ? '' : 'text-gray-600' ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="text-gray-400 font-medium"><?= $review_count ?> Ulasan</p>
                    </div>

                    <!-- Right: Progress Bars -->
                    <div class="md:col-span-2 flex flex-col justify-center space-y-3">
                        <?php for($star=5; $star>=1; $star--): 
                            $count = $rating_counts[$star] ?? 0;
                            $percent = $review_count > 0 ? ($count / $review_count) * 100 : 0;
                        ?>
                        <div class="flex items-center gap-4">
                            <span class="text-gray-400 text-sm font-medium w-16 flex items-center gap-1">
                                <?= $star ?> <i class="fas fa-star text-xs text-gray-500"></i>
                            </span>
                            <div class="flex-1 h-2.5 bg-[#21262D] rounded-full overflow-hidden">
                                <div class="h-full bg-[#00D67E] rounded-full" style="width: <?= $percent ?>%"></div>
                            </div>
                            <span class="text-gray-500 text-xs w-10 text-right"><?= $count ?></span>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <?php if (empty($reviews)): ?>
                <div class="text-center py-12">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-[#161B22] mb-4">
                        <i class="fas fa-comment-dots text-2xl text-gray-600"></i>
                    </div>
                    <p class="text-gray-500">Belum ada ulasan tertulis. Jadilah yang pertama mereview!</p>
                </div>
                <?php else: ?>
                <!-- Reviews List Header Removed (merged into summary) -->

                <div class="space-y-6">
                    <?php foreach ($reviews as $review): ?>
                    <div class="border-b border-[#30363D] pb-6 last:border-0">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-full bg-[#21262D] overflow-hidden flex-shrink-0">
                                <img src="<?= $review['avatar_url'] ?? 'https://ui-avatars.com/api/?name='.urlencode($review['nama']).'&background=random' ?>" class="w-full h-full object-cover">
                            </div>
                            <div class="flex-1">
                                <div class="flex justify-between items-start mb-1">
                                    <h4 class="text-white font-bold"><?= htmlspecialchars($review['nama']) ?></h4>
                                    <span class="text-gray-500 text-xs"><?= date('d M Y', strtotime($review['created_at'])) ?></span>
                                </div>
                                <div class="flex text-yellow-400 text-xs mb-2">
                                    <?php for($i=1; $i<=5; $i++): ?>
                                    <i class="fas fa-star <?= $i <= $review['rating'] ? '' : 'text-gray-600' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <p class="text-gray-300 text-sm leading-relaxed"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- FAQ Content -->
            <div id="content-faq" class="tab-content max-w-4xl hidden animate-[fadeIn_0.3s_ease-out]">
                <?php if (empty($faqs)): ?>
                <p class="text-gray-500 italic">Belum ada FAQ.</p>
                <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($faqs as $faq): ?>
                    <div class="bg-[#0D1117] rounded-xl border border-[#30363D] overflow-hidden">
                        <button onclick="toggleFaq(this)" class="w-full flex justify-between items-center p-4 text-left hover:bg-[#161B22] transition-colors">
                            <span class="text-white font-medium"><?= htmlspecialchars($faq['question']) ?></span>
                            <i class="fas fa-chevron-down text-gray-400 transition-transform duration-300"></i>
                        </button>
                        <div class="px-4 pb-4 hidden text-gray-400 text-sm border-t border-[#30363D] pt-4 bg-[#161B22]">
                            <?= nl2br(htmlspecialchars($faq['answer'])) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <script>
    function switchTab(tabName) {
        // Hide all contents
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        // Show selected content
        document.getElementById('content-' + tabName).classList.remove('hidden');
        
        // Reset buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('border-[#00D67E]', 'text-[#00D67E]');
            btn.classList.add('border-transparent', 'text-gray-400');
        });
        
        // Highlight active button
        const activeBtn = document.getElementById('tab-' + tabName);
        activeBtn.classList.remove('border-transparent', 'text-gray-400');
        activeBtn.classList.add('border-[#00D67E]', 'text-[#00D67E]');
    }

    function toggleFaq(btn) {
        const content = btn.nextElementSibling;
        const icon = btn.querySelector('i');
        
        if (content.classList.contains('hidden')) {
            content.classList.remove('hidden');
            icon.classList.add('rotate-180');
        } else {
            content.classList.add('hidden');
            icon.classList.remove('rotate-180');
        }
    }
    </script>

    <!-- Related Products -->
    <section class="py-16">
        <div class="container mx-auto px-6">
            <div class="flex justify-between items-end mb-10">
                <div>
                    <h2 class="text-2xl font-bold text-white mb-2">Kamu Mungkin Juga Suka</h2>
                    <p class="text-gray-500 text-sm">Lengkapi koleksi gear Z-Flask kamu.</p>
                </div>
                <div class="flex gap-2">
                    <button class="w-10 h-10 rounded-full bg-[#161B22] border border-[#30363D] text-gray-400 hover:text-white hover:border-[#00D67E] transition flex items-center justify-center">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="w-10 h-10 rounded-full bg-[#161B22] border border-[#30363D] text-gray-400 hover:text-white hover:border-[#00D67E] transition flex items-center justify-center">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach($related_products as $rel): ?>
                <div class="bg-[#161B22] rounded-xl border border-[#30363D] overflow-hidden group hover:border-[#00D67E] transition-all duration-300">
                    <div class="relative h-56 bg-[#0D1117] p-6 flex items-center justify-center">
                        <img src="<?= $rel['primary_image'] ? 'uploads/products/' . $rel['primary_image'] : 'https://placehold.co/300x400/161B22/00D67E?text=No+Image' ?>" 
                             class="h-full w-auto object-contain transform group-hover:scale-110 transition-transform duration-500">
                    </div>
                    <div class="p-5">
                        <h4 class="text-white font-bold mb-1 truncate"><?= htmlspecialchars($rel['nama_produk']) ?></h4>
                        <p class="text-[#00D67E] font-bold">Rp <?= number_format($rel['harga'], 0, ',', '.') ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>

    <script>
        // Variant images data from PHP
        const variantImagesData = <?= json_encode($variant_images_data) ?>;
        const globalImages = <?= json_encode($product_images) ?>;
        const selectedVariantFromUrl = <?= json_encode($selected_variant) ?>;

        let currentSlide = 0;
        let totalSlides = globalImages.length;

        function updateSliderPosition() {
            const track = document.getElementById('sliderTrack');
            track.style.transform = `translateX(-${currentSlide * 100}%)`;
            
            // Highlight active thumbnail
            document.querySelectorAll('.thumb-item').forEach((thumb, index) => {
                if (index === currentSlide) {
                    thumb.classList.remove('border-[#30363D]');
                    thumb.classList.add('border-[#00D67E]', 'opacity-100');
                } else {
                    thumb.classList.add('border-[#30363D]');
                    thumb.classList.remove('border-[#00D67E]', 'opacity-100');
                }
            });
        }

        function goToSlide(index) {
            currentSlide = index;
            updateSliderPosition();
        }

        function slideNext() {
            if (totalSlides > 1) {
                currentSlide = (currentSlide + 1) % totalSlides;
                updateSliderPosition();
            }
        }

        function slidePrev() {
            if (totalSlides > 1) {
                currentSlide = (currentSlide - 1 + totalSlides) % totalSlides;
                updateSliderPosition();
            }
        }

        function updateThumbnails(images) {
             const gallery = document.getElementById('thumbnail-gallery');
             gallery.innerHTML = '';
             
             images.forEach((img, index) => {
                 const imageUrl = img.image_url || img;
                 const div = document.createElement('div');
                 div.className = `thumb-item w-20 h-20 rounded-lg bg-[#161B22] border ${index === 0 ? 'border-[#00D67E]' : 'border-[#30363D]'} p-2 cursor-pointer hover:border-[#00D67E] transition shrink-0`;
                 div.onclick = () => goToSlide(index);
                 div.innerHTML = `<img src="${imageUrl}" class="w-full h-full object-contain">`;
                 gallery.appendChild(div);
             });
        }

        function updateGallery(images) {
            const track = document.getElementById('sliderTrack');
            track.innerHTML = '';
            
            // Rebuild Slider Track
            images.forEach(img => {
                const imageUrl = img.image_url || img;
                const div = document.createElement('div');
                div.className = 'w-full h-full flex-shrink-0 flex items-center justify-center p-1 bg-[#161B22]';
                div.innerHTML = `<img src="${imageUrl}" class="w-full h-full object-contain filter drop-shadow-[0_0_15px_rgba(0,214,126,0.1)]">`;
                track.appendChild(div);
            });

            totalSlides = images.length;
            currentSlide = 0;
            updateSliderPosition();
            updateThumbnails(images);
        }

        function selectVariant(btn) {
            // Remove active state from all buttons
            document.querySelectorAll('.variant-btn').forEach(b => {
                b.classList.remove('border-[#00D67E]', 'bg-[#00D67E]/10');
                b.classList.add('border-[#30363D]', 'bg-[#161B22]');
            });

            // Add active state to clicked button
            btn.classList.remove('border-[#30363D]', 'bg-[#161B22]');
            btn.classList.add('border-[#00D67E]', 'bg-[#00D67E]/10');

            // Get variant name from data attribute
            const variantName = btn.getAttribute('data-name') || btn.textContent.trim();

            // Update gallery with variant-specific images
            if (variantImagesData[variantName] && variantImagesData[variantName].length > 0) {
                updateGallery(variantImagesData[variantName]);
            } else {
                // Fallback: use the single image from data-image attribute
                const imageUrl = btn.getAttribute('data-image');
                if (imageUrl) {
                    updateGallery([{image_url: imageUrl}]);
                }
            }

            // Update Price (Optional)
            const price = btn.getAttribute('data-price');
            if (price) {
                const formattedPrice = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(price);
                // Could update a price element here if needed
            }
        }

        // Auto-select variant from URL or default to first variant
        document.addEventListener('DOMContentLoaded', () => {
            const variantButtons = document.querySelectorAll('.variant-btn');
            
            if (selectedVariantFromUrl) {
                // Select from URL parameter
                for (const btn of variantButtons) {
                    if (btn.textContent.trim().toLowerCase() === selectedVariantFromUrl.trim().toLowerCase()) {
                        selectVariant(btn);
                        break;
                    }
                }
            } else if (variantButtons.length > 0) {
                // Auto-select first variant if available
                selectVariant(variantButtons[0]);
            } else {
                // No variants, use global images
                updateThumbnails(globalImages);
            }
            
            // Add to Cart functionality
            const addToCartBtn = document.getElementById('addToCartBtn');
            if (addToCartBtn) {
                addToCartBtn.addEventListener('click', async function() {
                    const btn = this;
                    const originalText = btn.innerHTML;
                    
                    // Get quantity
                    const qtyInput = document.querySelector('input[type="number"]') || { value: 1 };
                    const qty = parseInt(qtyInput.value) || 1;
                    
                    // Get selected variant - use a more reliable method
                    let selectedVariantBtn = null;
                    document.querySelectorAll('.variant-btn').forEach(btn => {
                        if (btn.classList.contains('border-[#00D67E]')) {
                            selectedVariantBtn = btn;
                        }
                    });
                    const variantName = selectedVariantBtn ? selectedVariantBtn.getAttribute('data-name') : null;
                    
                    // Find variant_id from variants data
                    let variantId = null;
                    <?php if (!empty($variants)): ?>
                    const variantsData = <?= json_encode($variants) ?>;
                    if (variantName) {
                        const found = variantsData.find(v => v.nama_varian === variantName);
                        if (found) variantId = parseInt(found.variant_id);
                    }
                    <?php endif; ?>
                    
                    // Show loading state
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menambahkan...';
                    
                    try {
                        const response = await fetch('api/cart.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                product_id: <?= $product_id ?>,
                                variant_id: variantId,
                                qty: qty
                            })
                        });
                        
                        const result = await response.json();
                        
                        if (result.success) {
                            // Show success state
                            btn.innerHTML = '<i class="fas fa-check"></i> Berhasil Ditambahkan!';
                            btn.classList.remove('from-[#00D67E]', 'to-[#00a35e]');
                            btn.classList.add('from-green-500', 'to-green-600');
                            
                            // Update cart count in navbar
                            if (typeof updateCartCount === 'function') updateCartCount();
                            
                            // Open cart sidebar after short delay
                            setTimeout(() => {
                                // Reset button
                                btn.innerHTML = originalText;
                                btn.classList.remove('from-green-500', 'to-green-600');
                                btn.classList.add('from-[#00D67E]', 'to-[#00a35e]');
                                btn.disabled = false;
                                
                                // Open cart sidebar
                                if (typeof openCartSidebar === 'function') {
                                    openCartSidebar();
                                }
                            }, 600);
                        } else {
                            throw new Error(result.error || 'Gagal menambahkan');
                        }
                    } catch (error) {
                        btn.innerHTML = '<i class="fas fa-times"></i> ' + error.message;
                        btn.classList.remove('from-[#00D67E]', 'to-[#00a35e]');
                        btn.classList.add('from-red-500', 'to-red-600');
                        
                        setTimeout(() => {
                            btn.innerHTML = originalText;
                            btn.classList.remove('from-red-500', 'to-red-600');
                            btn.classList.add('from-[#00D67E]', 'to-[#00a35e]');
                            btn.disabled = false;
                        }, 2000);
                    }
                });
            }
        });
    
    // =====================
    // WISHLIST FUNCTIONS
    // =====================
    const productId = <?= $product['product_id'] ?>;
    let isInWishlist = false;
    
    async function checkWishlistStatus() {
        try {
            const response = await fetch('api/wishlist.php');
            const data = await response.json();
            if (data.success) {
                isInWishlist = data.items.some(item => item.product_id == productId);
                updateWishlistButton();
            }
        } catch (e) {}
    }
    
    function updateWishlistButton() {
        const btn = document.getElementById('wishlistBtn');
        const icon = document.getElementById('wishlistIcon');
        if (isInWishlist) {
            btn.classList.remove('text-gray-400', 'border-[#30363D]');
            btn.classList.add('text-red-500', 'border-red-500');
            icon.classList.remove('fa-regular');
            icon.classList.add('fa-solid');
        } else {
            btn.classList.remove('text-red-500', 'border-red-500');
            btn.classList.add('text-gray-400', 'border-[#30363D]');
            icon.classList.remove('fa-solid');
            icon.classList.add('fa-regular');
        }
    }
    
    async function toggleWishlist(prodId) {
        <?php if (!$is_logged_in): ?>
        window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.pathname);
        return;
        <?php endif; ?>
        
        const method = isInWishlist ? 'DELETE' : 'POST';
        const response = await fetch('api/wishlist.php', {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: prodId })
        });
        const data = await response.json();
        if (data.success) {
            isInWishlist = !isInWishlist;
            updateWishlistButton();
            if (typeof updateWishlistCount === 'function') updateWishlistCount();
        }
    }
    
    document.addEventListener('DOMContentLoaded', checkWishlistStatus);
    </script>

<?php if ($show_success_popup && $pending_action && $pending_product_id): ?>
<!-- Success Popup Modal -->
<div id="pendingActionPopup" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-[#161B22] rounded-2xl border border-[#30363D] max-w-md w-full p-8 text-center transform animate-[fadeIn_0.3s_ease-out]">
        <div id="popupContent">
            <div class="w-16 h-16 rounded-full bg-[#00D67E] flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-spinner fa-spin text-[#0D1117] text-2xl" id="popupIcon"></i>
            </div>
            <h3 class="text-xl font-bold text-white mb-2" id="popupTitle">Memproses...</h3>
            <p class="text-gray-400 mb-6" id="popupMessage">Menambahkan produk...</p>
        </div>
        <div id="popupButtons" class="hidden space-y-3">
            <a href="<?= $pending_action === 'add_to_cart' ? 'cart' : 'profile?tab=wishlist' ?>" class="block w-full py-3 bg-gradient-to-r from-[#00D67E] to-[#00a35e] text-[#0D1117] font-bold rounded-xl hover:brightness-110 transition">
                <i class="fas fa-<?= $pending_action === 'add_to_cart' ? 'shopping-cart' : 'heart' ?> mr-2"></i>
                <?= $pending_action === 'add_to_cart' ? 'Lihat Keranjang' : 'Lihat Wishlist' ?>
            </a>
            <button onclick="document.getElementById('pendingActionPopup').classList.add('hidden')" class="block w-full py-3 bg-[#21262D] text-gray-300 font-bold rounded-xl hover:bg-[#30363D] transition">
                <i class="fas fa-shopping-bag mr-2"></i> Lanjut Belanja
            </button>
        </div>
    </div>
</div>

<script>
    // Auto-execute pending action
    document.addEventListener('DOMContentLoaded', async function() {
        const action = '<?= $pending_action ?>';
        const productId = <?= $pending_product_id ?>;
        
        const popupIcon = document.getElementById('popupIcon');
        const popupTitle = document.getElementById('popupTitle');
        const popupMessage = document.getElementById('popupMessage');
        const popupButtons = document.getElementById('popupButtons');
        
        try {
            let endpoint = '';
            let successMsg = '';
            
            if (action === 'add_to_cart') {
                endpoint = 'api/cart.php';
                successMsg = 'Produk berhasil ditambahkan ke keranjang!';
            } else if (action === 'add_to_wishlist') {
                endpoint = 'api/wishlist.php';
                successMsg = 'Produk berhasil ditambahkan ke wishlist!';
            }
            
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, qty: 1 })
            });
            
            const result = await response.json();
            
            if (result.success) {
                popupIcon.className = 'fas fa-check text-[#0D1117] text-2xl';
                popupTitle.textContent = 'Berhasil!';
                popupMessage.textContent = successMsg;
                popupButtons.classList.remove('hidden');
                
                // Update counts
                if (typeof updateCartCount === 'function') updateCartCount();
                if (typeof updateWishlistCount === 'function') updateWishlistCount();
                if (typeof checkWishlistStatus === 'function') checkWishlistStatus();
            } else {
                throw new Error(result.error || 'Gagal memproses');
            }
        } catch (error) {
            popupIcon.className = 'fas fa-times text-red-500 text-2xl';
            popupIcon.parentElement.classList.remove('bg-[#00D67E]');
            popupIcon.parentElement.classList.add('bg-red-500/20');
            popupTitle.textContent = 'Gagal';
            popupMessage.textContent = error.message;
            popupButtons.classList.remove('hidden');
        }
    });
</script>
<?php endif; ?>

<?php $conn->close(); ?>

<?php if (!$is_logged_in) include 'includes/login-modal.php'; ?>

</body>
</html>

<?php
session_start();
require_once 'config/database.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login');
    exit;
}

// Variables required by header.php
$is_logged_in = true;
$user_name = $_SESSION['user_name'] ?? 'User';
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Fetch User Data for Address
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch Cart Items
$cart_stmt = $conn->prepare("SELECT ci.*, p.nama_produk, p.harga, p.harga_diskon, pv.nama_varian, 
                             COALESCE(pv.image_url, (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1)) as image_url,
                             COALESCE(pv.harga_override, p.harga) as price
                             FROM cart_items ci
                             JOIN carts c ON ci.cart_id = c.cart_id
                             JOIN products p ON ci.product_id = p.product_id
                             LEFT JOIN product_variants pv ON ci.variant_id = pv.variant_id
                             WHERE c.user_id = ?");
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_items = $cart_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calculate Totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $price = $item['price'];
    if ($item['harga_diskon']) {
        $price = $item['price'] * (1 - $item['harga_diskon'] / 100);
    }
    $subtotal += $price * $item['qty'];
}

$shipping_cost = 15000; // Default
$total = $subtotal + $shipping_cost;

// Fetch User's Saved Addresses
$addr_stmt = $conn->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_primary DESC, created_at DESC");
$addr_stmt->bind_param("i", $user_id);
$addr_stmt->execute();
$saved_addresses = $addr_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch Active Shipping Methods from Admin Settings
$shipping_methods = [];
$ship_result = $conn->query("SELECT * FROM shipping_methods WHERE is_active = 1 ORDER BY display_order");
if ($ship_result) {
    $shipping_methods = $ship_result->fetch_all(MYSQLI_ASSOC);
}

// Fetch Active Payment Settings from Admin Settings
$payment_settings = [];
$pay_result = $conn->query("SELECT * FROM payment_settings WHERE is_enabled = 1");
if ($pay_result) {
    while ($row = $pay_result->fetch_assoc()) {
        $payment_settings[$row['payment_type']] = $row;
    }
}

// Fetch Bank Accounts (if bank_transfer is enabled)
$bank_accounts = [];
if (isset($payment_settings['bank_transfer'])) {
    $bank_result = $conn->query("SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY display_order");
    if ($bank_result) {
        $bank_accounts = $bank_result->fetch_all(MYSQLI_ASSOC);
    }
}

// Fetch E-Wallet Accounts (if ewallet is enabled)
$ewallet_accounts = [];
if (isset($payment_settings['ewallet'])) {
    $ew_result = $conn->query("SELECT * FROM ewallet_accounts WHERE is_active = 1 ORDER BY display_order");
    if ($ew_result) {
        $ewallet_accounts = $ew_result->fetch_all(MYSQLI_ASSOC);
    }
}

// Province-based shipping pricing (store is in Sumatera Utara)
$province_shipping_tiers = [
    // Tier 1: Same province (Sumatera Utara)
    'Sumatera Utara' => ['base' => 12000, 'multiplier' => 1.0],
    
    // Tier 2: Nearby provinces (Sumatera)
    'Aceh' => ['base' => 18000, 'multiplier' => 1.2],
    'Sumatera Barat' => ['base' => 18000, 'multiplier' => 1.2],
    'Riau' => ['base' => 18000, 'multiplier' => 1.2],
    'Kepulauan Riau' => ['base' => 20000, 'multiplier' => 1.3],
    'Jambi' => ['base' => 22000, 'multiplier' => 1.3],
    'Sumatera Selatan' => ['base' => 25000, 'multiplier' => 1.4],
    'Bengkulu' => ['base' => 25000, 'multiplier' => 1.4],
    'Lampung' => ['base' => 28000, 'multiplier' => 1.5],
    'Bangka Belitung' => ['base' => 30000, 'multiplier' => 1.5],
    
    // Tier 3: Java (most common destination)
    'DKI Jakarta' => ['base' => 25000, 'multiplier' => 1.3],
    'Banten' => ['base' => 25000, 'multiplier' => 1.3],
    'Jawa Barat' => ['base' => 26000, 'multiplier' => 1.4],
    'Jawa Tengah' => ['base' => 28000, 'multiplier' => 1.5],
    'DI Yogyakarta' => ['base' => 28000, 'multiplier' => 1.5],
    'Jawa Timur' => ['base' => 30000, 'multiplier' => 1.5],
    
    // Tier 4: Kalimantan
    'Kalimantan Barat' => ['base' => 35000, 'multiplier' => 1.6],
    'Kalimantan Tengah' => ['base' => 38000, 'multiplier' => 1.7],
    'Kalimantan Selatan' => ['base' => 38000, 'multiplier' => 1.7],
    'Kalimantan Timur' => ['base' => 40000, 'multiplier' => 1.8],
    'Kalimantan Utara' => ['base' => 45000, 'multiplier' => 1.9],
    
    // Tier 5: Sulawesi & Bali
    'Bali' => ['base' => 35000, 'multiplier' => 1.6],
    'Nusa Tenggara Barat' => ['base' => 40000, 'multiplier' => 1.7],
    'Nusa Tenggara Timur' => ['base' => 50000, 'multiplier' => 2.0],
    'Sulawesi Utara' => ['base' => 45000, 'multiplier' => 1.8],
    'Gorontalo' => ['base' => 45000, 'multiplier' => 1.8],
    'Sulawesi Tengah' => ['base' => 48000, 'multiplier' => 1.9],
    'Sulawesi Barat' => ['base' => 48000, 'multiplier' => 1.9],
    'Sulawesi Selatan' => ['base' => 45000, 'multiplier' => 1.8],
    'Sulawesi Tenggara' => ['base' => 50000, 'multiplier' => 2.0],
    
    // Tier 6: Papua & Maluku (most expensive)
    'Maluku' => ['base' => 60000, 'multiplier' => 2.2],
    'Maluku Utara' => ['base' => 60000, 'multiplier' => 2.2],
    'Papua' => ['base' => 75000, 'multiplier' => 2.5],
    'Papua Barat' => ['base' => 75000, 'multiplier' => 2.5],
    'Papua Tengah' => ['base' => 80000, 'multiplier' => 2.6],
    'Papua Pegunungan' => ['base' => 85000, 'multiplier' => 2.7],
    'Papua Selatan' => ['base' => 80000, 'multiplier' => 2.6],
];

// Get destination province from saved address
$destination_province = $primary_address['provinsi'] ?? '';
$shipping_tier = $province_shipping_tiers[$destination_province] ?? ['base' => 30000, 'multiplier' => 1.5];

$images = require 'config/images.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Z-Flask</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #0D1117; color: white; }
        
        .form-input { 
            width: 100%;
            background-color: #0D1117 !important; 
            border: 1px solid #30363D; 
            border-radius: 0.5rem; 
            padding: 0.75rem 1rem; 
            color: white !important; 
            font-size: 0.875rem;
            transition: all 0.2s;
        }
        .form-input:focus {
            outline: none;
            border-color: #00D67E;
        }
        /* Fix browser autofill background */
        .form-input:-webkit-autofill,
        .form-input:-webkit-autofill:hover,
        .form-input:-webkit-autofill:focus,
        .form-input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 9999px #0D1117 inset !important;
            -webkit-text-fill-color: white !important;
            caret-color: white !important;
            transition: background-color 5000s ease-in-out 0s;
        }
        textarea.form-input,
        textarea.form-input:-webkit-autofill {
            background-color: #0D1117 !important;
            background: #0D1117 !important;
        }
        input.form-input {
            background-color: #0D1117 !important;
        }
        
        /* Custom Select Arrow */
        select.form-input {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%239CA3AF' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1.5em 1.5em;
            padding-right: 2.5rem;
        }
        
        .form-label { 
            display: block; 
            color: #9CA3AF; 
            font-size: 0.75rem; 
            margin-bottom: 0.5rem; 
        }
        
        /* Subtle shake animation for validation */
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-4px); }
            75% { transform: translateX(4px); }
        }
        .shake {
            animation: shake 0.3s ease-in-out;
        }
        
        .card { 
            background-color: #161B22; 
            border: 1px solid #30363D; 
            border-radius: 0.75rem; 
            padding: 1.5rem; 
        }
        
        .radio-card { 
            background-color: #0D1117;
            border: 1px solid #30363D; 
            border-radius: 0.5rem; 
            padding: 1rem; 
            cursor: pointer; 
            transition: all 0.2s; 
        }
        .radio-card:hover {
            border-color: #6B7280;
        }
        .radio-card.selected { 
            border-color: #00D67E; 
            background-color: rgba(0, 214, 126, 0.05); 
        }
    </style>
</head>
<body class="bg-[#0D1117]">

    <?php include 'header.php'; ?>

    <div class="container mx-auto px-4 md:px-16 py-8 pt-5">
        <h1 class="text-3xl font-bold text-white mb-8 text-center">Checkout</h1>

        <form action="process-checkout.php" method="POST" class="flex flex-col md:flex-row gap-8 items-start relative">
            
            <!-- LEFT COLUMN: Shipping Info -->
            <div class="flex-1 min-w-0 space-y-6">
                
                <!-- Shipping Address -->
                <div class="card">
                    <h2 class="text-lg font-bold text-white mb-6">Informasi Pengiriman</h2>
                    
                    <?php 
                    // Get primary/first address
                    $primary_address = null;
                    foreach ($saved_addresses as $addr) {
                        if ($addr['is_primary']) {
                            $primary_address = $addr;
                            break;
                        }
                    }
                    if (!$primary_address && !empty($saved_addresses)) {
                        $primary_address = $saved_addresses[0];
                    }
                    ?>
                    
                    <?php if ($primary_address): ?>
                    <!-- Compact Address Card (like Eiger) -->
                    <div id="selected-address-card">
                        <div class="p-4 bg-[#0D1117] border border-[#30363D] rounded-lg">
                            <div class="flex items-start gap-2 mb-2">
                                <span class="text-white font-bold"><?= htmlspecialchars($primary_address['label'] ?? 'Rumah') ?></span>
                                <?php if ($primary_address['is_primary']): ?>
                                <span class="text-xs bg-[#00D67E]/20 text-[#00D67E] px-2 py-0.5 rounded font-medium">Alamat Utama</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-white font-medium mb-1"><?= htmlspecialchars($primary_address['nama_penerima'] ?? $user['nama']) ?></p>
                            <p class="text-gray-400 text-sm mb-1"><?= htmlspecialchars($primary_address['alamat']) ?></p>
                            <p class="text-gray-400 text-sm"><?= htmlspecialchars($primary_address['no_telepon'] ?? $user['phone'] ?? '') ?></p>
                        </div>
                        
                        <button type="button" onclick="openAddressSelector()" class="w-full mt-3 p-3 border border-dashed border-[#30363D] rounded-lg flex items-center justify-center gap-2 text-[#00D67E] hover:border-[#00D67E] hover:bg-[#00D67E]/5 transition">
                            <i class="fas fa-pen text-sm"></i>
                            <span class="font-medium">Pilih alamat lain</span>
                        </button>
                        
                        <input type="hidden" name="address_id" id="selected-address-id" value="<?= $primary_address['address_id'] ?>">
                    </div>
                    
                    <!-- Address Selector Panel (hidden) -->
                    <div id="address-selector-panel" class="hidden">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                            <?php foreach ($saved_addresses as $addr): ?>
                            <div class="radio-card cursor-pointer <?= $addr['address_id'] == $primary_address['address_id'] ? 'selected' : '' ?>" 
                                 onclick="selectSavedAddress(<?= htmlspecialchars(json_encode($addr)) ?>, this)">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="text-white font-semibold text-sm"><?= htmlspecialchars($addr['label'] ?? 'Alamat') ?></span>
                                    <?php if ($addr['is_primary']): ?>
                                    <span class="text-xs bg-[#00D67E] text-white px-2 py-0.5 rounded">Utama</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-white text-sm font-medium"><?= htmlspecialchars($addr['nama_penerima'] ?? $user['nama']) ?></p>
                                <p class="text-gray-400 text-xs"><?= htmlspecialchars($addr['no_telepon'] ?? '') ?></p>
                                <p class="text-gray-300 text-xs mt-1 line-clamp-2"><?= htmlspecialchars($addr['alamat']) ?></p>
                            </div>
                            <?php endforeach; ?>
                            
                            <!-- New Address Option -->
                            <div class="radio-card cursor-pointer border-dashed flex items-center justify-center gap-2" onclick="showNewAddressForm()">
                                <i class="fas fa-plus text-[#00D67E]"></i>
                                <span class="text-gray-400 text-sm">Alamat Baru</span>
                            </div>
                        </div>
                        <button type="button" onclick="closeAddressSelector()" class="text-gray-400 hover:text-white text-sm">
                            <i class="fas fa-times mr-1"></i> Batal
                        </button>
                    </div>
                    
                    <!-- New Address Form (hidden) -->
                    <div id="new-address-form" class="hidden">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-white font-medium">Alamat Baru</h3>
                            <button type="button" onclick="cancelNewAddress()" class="text-gray-400 hover:text-white text-sm">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    <?php else: ?>
                    <!-- No saved address - show form directly -->
                    <div id="new-address-form">
                    
                    <!-- Label Alamat -->
                    <div class="mb-4">
                        <label class="form-label">Label Alamat</label>
                        <select name="label_alamat" class="form-input appearance-none" style="background-image: url('data:image/svg+xml,%3csvg xmlns=%27http://www.w3.org/2000/svg%27 fill=%27none%27 viewBox=%270 0 20 20%27%3e%3cpath stroke=%27%239CA3AF%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27 stroke-width=%271.5%27 d=%27M6 8l4 4 4-4%27/%3e%3c/svg%3e'); background-position: right 1rem center; background-repeat: no-repeat; background-size: 1.2em 1.2em; padding-right: 2.5rem;">
                            <option value="Rumah">Rumah</option>
                            <option value="Kantor">Kantor</option>
                            <option value="Kos">Kos</option>
                            <option value="Apartemen">Apartemen</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                        <div>
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama" id="checkout-nama" value="<?= htmlspecialchars($user['nama']) ?>" class="form-input" placeholder="Masukkan nama lengkap">
                        </div>
                        <div>
                            <label class="form-label">Nomor Handphone</label>
                            <div class="flex">
                                <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-[#30363D] bg-[#00D67E] text-white text-sm font-bold">+62</span>
                                <input type="text" name="phone" id="checkout-phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" class="form-input rounded-l-none" placeholder="81234567890">
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Alamat Lengkap</label>
                        <textarea name="alamat" id="checkout-alamat" rows="2" class="form-input resize-none" placeholder="Nama jalan, nomor rumah, RT/RW" oninput="checkAddressFilledCheckout()"></textarea>
                    </div>

                    <!-- Region Fields - Vertical Stack -->
                    <div class="space-y-4 mb-4">
                        <div>
                            <label class="form-label">Negara</label>
                            <input type="text" value="Indonesia" disabled class="form-input bg-[#21262d] text-gray-500 cursor-not-allowed">
                        </div>
                        <div>
                            <label class="form-label">Provinsi</label>
                            <select name="provinsi" id="checkout-provinsi" class="form-input" onchange="loadCheckoutCities(this.value)">
                                <option value="">Pilih Provinsi</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Kota/Kabupaten</label>
                            <select name="kota" id="checkout-kota" class="form-input" disabled onchange="loadCheckoutDistricts(this.value)">
                                <option value="">Pilih Kota/Kabupaten</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Kecamatan</label>
                            <select name="kecamatan" id="checkout-kecamatan" class="form-input" disabled onchange="loadCheckoutKelurahan(this.value)">
                                <option value="">Pilih Kecamatan</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Kelurahan</label>
                            <select name="kelurahan" id="checkout-kelurahan" class="form-input" disabled onchange="zoomToKelurahan(this)">
                                <option value="">Pilih Kelurahan</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Kode Pos</label>
                            <select name="kode_pos" id="checkout-kode-pos" class="form-input" disabled>
                                <option value="">Pilih Kelurahan Dulu</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="form-label">Catatan (Opsional)</label>
                        <input type="text" name="catatan" class="form-input" placeholder="Contoh: Titip di pos satpam">
                    </div>

                    <!-- Map with Overlay -->
                    <div>
                        <label class="form-label">Titik Alamat</label>
                        <div class="relative rounded-lg overflow-hidden border border-[#30363D] isolate">
                            <!-- Leaflet Map Container - explicit height -->
                            <div id="checkout-map" class="w-full h-64 z-0"></div>
                            
                            <!-- Overlay on top of map - stays within container -->
                            <div id="checkout-map-overlay" class="absolute inset-0 rounded-lg flex flex-col items-center justify-center gap-3 z-10" style="background: rgba(13,17,23,0.5); backdrop-filter: blur(3px);">
                                <p class="text-white text-sm">Silakan isi alamat lengkap terlebih dahulu</p>
                                <button type="button" id="checkout-btn-pinpoint" disabled onclick="enableCheckoutMapPinpoint()" class="flex items-center gap-2 px-8 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-700 text-sm cursor-not-allowed opacity-70">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="currentColor"/><path stroke-width="2" d="M12 2v4m0 12v4M2 12h4m12 0h4"/></svg>
                                    <span>Tentukan Pinpoint Lokasi</span>
                                </button>
                            </div>
                            
                            <input type="hidden" id="checkout-lat" name="latitude">
                            <input type="hidden" id="checkout-lng" name="longitude">
                        </div>
                        <p class="text-gray-500 text-xs mt-1 flex items-center gap-1">
                            <i class="fas fa-info-circle"></i>
                            Pastikan titik pinpoint sudah sesuai
                        </p>
                    </div>
                    
                    <div class="flex justify-end gap-3 mt-6">
                        <button type="button" onclick="cancelNewAddress()" class="px-6 py-2 border border-[#30363D] rounded-lg text-gray-400 hover:text-white transition text-sm">Batal</button>
                        <button type="button" onclick="saveAddress()" class="px-6 py-2 bg-[#00D67E] hover:bg-[#00C271] text-white rounded-lg font-bold transition text-sm">Simpan</button>
                    </div>
                    </div><!-- end new-address-form -->
                    <?php endif; ?>
                </div>

                <!-- Shipping Method Section -->
                <div class="card">
                    <h2 class="text-lg font-bold text-white mb-4">Metode Pengiriman</h2>
                    
                    <!-- Message when address not filled - HIDDEN if address exists -->
                    <div id="shipping-message" class="p-4 bg-[#21262d] rounded-lg border border-[#30363D] text-center <?= $primary_address ? 'hidden' : '' ?>">
                        <i class="fas fa-info-circle text-gray-400 mb-2"></i>
                        <p class="text-gray-400 text-sm">Lengkapi alamat pengiriman terlebih dahulu untuk melihat opsi dan biaya pengiriman</p>
                    </div>
                    
                    <!-- Shipping options - VISIBLE if address exists -->
                    <div id="shipping-options" class="space-y-3 <?= $primary_address ? '' : 'hidden' ?>"><?php if (!empty($shipping_methods)): ?>
                            <?php foreach ($shipping_methods as $index => $ship): ?>
                                <?php if ($ship['courier_code'] === 'cod') continue; // Skip COD in shipping options, keep in payment ?>
                                <?php 
                                // Calculate price based on province tier + courier type
                                $base_price = $shipping_tier['base'];
                                $courier_multiplier = match($ship['courier_code']) {
                                    'jne' => 1.2,      // Premium courier
                                    'sicepat' => 1.15, // Fast delivery
                                    'jnt' => 1.0,      // Standard
                                    'anteraja' => 0.95, // Budget
                                    'cod' => 1.1,      // COD has 10% handling fee
                                    default => 1.0
                                };
                                $ship_price = (int)($base_price * $courier_multiplier);
                                
                                $ship_estimate = match($ship['courier_code']) {
                                    'jne' => '2-4 hari',
                                    'jnt' => '3-5 hari',
                                    'sicepat' => '2-4 hari',
                                    'anteraja' => '3-5 hari',
                                    'cod' => 'Bayar saat terima',
                                    default => '3-7 hari'
                                };
                                ?>
                                <label class="radio-card flex items-center justify-between" onclick="selectShipping(this, <?= $ship_price ?>)">
                                    <div class="flex items-center gap-3">
                                        <input type="radio" name="shipping_method" value="<?= $ship['courier_code'] ?>" class="text-[#00D67E] focus:ring-[#00D67E]">
                                        <div>
                                            <p class="text-white font-bold text-sm"><?= htmlspecialchars($ship['courier_name']) ?></p>
                                            <p class="text-gray-500 text-xs">Estimasi <?= $ship_estimate ?></p>
                                        </div>
                                    </div>
                                    <span class="text-white font-bold text-sm"><?= $ship_price > 0 ? 'Rp ' . number_format($ship_price, 0, ',', '.') : 'Gratis' ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- Fallback if no shipping methods in database -->
                            <label class="radio-card flex items-center justify-between" onclick="selectShipping(this, 15000)">
                                <div class="flex items-center gap-3">
                                    <input type="radio" name="shipping_method" value="reguler" class="text-[#00D67E] focus:ring-[#00D67E]">
                                    <div>
                                        <p class="text-white font-bold text-sm">Reguler</p>
                                        <p class="text-gray-500 text-xs">Estimasi 5-7 hari kerja</p>
                                    </div>
                                </div>
                                <span class="text-white font-bold text-sm">Rp 15.000</span>
                            </label>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Payment Method - Dynamic from database -->
                <div class="card">
                    <h2 class="text-lg font-bold text-white mb-4">Metode Pembayaran</h2>
                    <div class="space-y-3">
                        <?php if (isset($payment_settings['bank_transfer'])): ?>
                        <label class="radio-card flex items-center gap-3" onclick="selectPayment(this)">
                            <i class="fas fa-university text-[#00D67E] text-lg w-6"></i>
                            <div class="flex-1">
                                <span class="text-white font-bold text-sm">Transfer Bank</span>
                                <?php if (!empty($bank_accounts)): ?>
                                <p class="text-gray-500 text-xs"><?= implode(', ', array_column($bank_accounts, 'bank_name')) ?></p>
                                <?php endif; ?>
                            </div>
                            <input type="radio" name="payment_method" value="bank_transfer" class="ml-auto text-[#00D67E] focus:ring-[#00D67E]">
                        </label>
                        <?php endif; ?>
                        
                        <?php if (isset($payment_settings['ewallet'])): ?>
                        <label class="radio-card flex items-center gap-3" onclick="selectPayment(this)">
                            <i class="fas fa-wallet text-[#00D67E] text-lg w-6"></i>
                            <div class="flex-1">
                                <span class="text-white font-bold text-sm">E-Wallet</span>
                                <?php if (!empty($ewallet_accounts)): ?>
                                <p class="text-gray-500 text-xs"><?= implode(', ', array_column($ewallet_accounts, 'ewallet_name')) ?></p>
                                <?php endif; ?>
                            </div>
                            <input type="radio" name="payment_method" value="ewallet" class="ml-auto text-[#00D67E] focus:ring-[#00D67E]">
                        </label>
                        <?php endif; ?>
                        
                        <?php if (isset($payment_settings['qris'])): ?>
                        <label class="radio-card flex items-center gap-3" onclick="selectPayment(this)">
                            <i class="fas fa-qrcode text-[#00D67E] text-lg w-6"></i>
                            <span class="text-white font-bold text-sm flex-1">QRIS</span>
                            <input type="radio" name="payment_method" value="qris" class="ml-auto text-[#00D67E] focus:ring-[#00D67E]">
                        </label>
                        <?php endif; ?>
                        
                        <?php if (isset($payment_settings['cod'])): ?>
                        <label class="radio-card flex items-center gap-3" onclick="selectPayment(this)">
                            <i class="fas fa-hand-holding-usd text-[#00D67E] text-lg w-6"></i>
                            <span class="text-white font-bold text-sm flex-1">COD (Bayar di Tempat)</span>
                            <input type="radio" name="payment_method" value="cod" class="ml-auto text-[#00D67E] focus:ring-[#00D67E]">
                        </label>
                        <?php endif; ?>
                        
                        <?php if (empty($payment_settings)): ?>
                        <p class="text-gray-400 text-center text-sm py-4">Tidak ada metode pembayaran tersedia</p>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN: Summary -->
            <div class="w-full md:w-[32%] relative">
                <div class="sticky top-24 space-y-6">
                    
                    <!-- Promo Code - Clickable Row -->
                    <div class="card p-4">
                        <h3 class="text-white font-bold mb-3">Potongan Harga</h3>
                        <div onclick="openVoucherPanel()" class="flex items-center gap-3 p-3 bg-[#0D1117] border border-[#30363D] rounded-lg cursor-pointer hover:border-[#00D67E] transition group">
                            <i class="fas fa-ticket-alt text-[#00D67E]"></i>
                            <span id="promo-label" class="flex-1 text-gray-400 text-sm group-hover:text-white transition">Gunakan Kode Promo</span>
                            <i class="fas fa-chevron-right text-gray-500 group-hover:text-[#00D67E] transition"></i>
                        </div>
                        <input type="hidden" id="promo-input" name="promo_code" value="">
                        <input type="hidden" id="promo-discount" name="promo_discount" value="0">
                    </div>

                    <!-- Order Summary -->
                    <div class="card">
                        <h3 class="text-white font-bold mb-4">Ringkasan Pesanan</h3>
                        
                        <!-- Items List -->
                        <div class="space-y-4 mb-6 max-h-60 overflow-y-auto custom-scrollbar pr-2">
                            <?php foreach ($cart_items as $item): 
                                $price = $item['price'];
                                if ($item['harga_diskon']) {
                                    $price = $item['price'] * (1 - $item['harga_diskon'] / 100);
                                }
                            ?>
                            <div class="flex gap-3">
                                <div class="w-12 h-12 bg-[#0D1117] rounded border border-[#30363D] overflow-hidden flex-shrink-0">
                                    <img src="<?= $item['image_url'] ?>" class="w-full h-full object-contain">
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h4 class="text-white text-sm font-bold truncate"><?= $item['nama_produk'] ?></h4>
                                    <p class="text-gray-500 text-xs"><?= $item['qty'] ?>x Rp <?= number_format($price, 0, ',', '.') ?></p>
                                </div>
                                <span class="text-white text-sm font-bold">Rp <?= number_format($price * $item['qty'], 0, ',', '.') ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="border-t border-[#30363D] pt-4 space-y-2 mb-6">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-400">Subtotal (<?= count($cart_items) ?> barang)</span>
                                <span class="text-white font-medium">Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
                            </div>
                            <!-- Shipping cost row - initially shows message -->
                            <div class="flex justify-between text-sm" id="shipping-cost-row">
                                <span class="text-gray-400">Ongkos Kirim</span>
                                <span class="text-gray-500 text-xs italic" id="shipping-cost-display">Isi alamat dulu</span>
                            </div>
                            <div class="flex justify-between text-sm hidden" id="discount-row">
                                <span class="text-[#00D67E]"><i class="fas fa-tag mr-1"></i> Diskon Promo</span>
                                <span class="text-[#00D67E] font-medium" id="discount-display">-Rp 0</span>
                            </div>
                        </div>

                        <div class="flex justify-between items-center mb-6 pt-4 border-t border-[#30363D]">
                            <span class="text-white font-bold">Total</span>
                            <span class="text-[#00D67E] font-bold text-xl" id="total-display">Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
                        </div>

                        <button type="submit" class="w-full py-3 bg-[#00D67E] hover:bg-[#00C271] text-white font-bold rounded-lg transition shadow-lg shadow-[#00D67E]/20">
                            Bayar Sekarang
                        </button>
                    </div>

                </div>
            </div>

        </form>
    </div>

    <!-- Voucher Slide Panel -->
    <div id="voucher-overlay" class="fixed inset-0 bg-black/60 z-[998] invisible opacity-0 transition-all duration-300" onclick="closeVoucherPanel()"></div>
    <div id="voucher-panel" class="fixed top-0 right-0 h-full w-[450px] max-w-full bg-[#161B22] z-[999] transform translate-x-full transition-transform duration-300 ease-out flex flex-col shadow-2xl border-l border-[#30363D]">
        
        <!-- Header -->
        <div class="flex items-center gap-4 px-6 py-4 border-b border-[#30363D]">
            <button onclick="closeVoucherPanel()" class="w-8 h-8 rounded-full hover:bg-[#21262D] flex items-center justify-center text-gray-400 hover:text-white transition">
                <i class="fas fa-arrow-left"></i>
            </button>
            <h2 class="text-lg font-bold text-white">Gunakan Kode Promo</h2>
        </div>

        <!-- Promo Code Input -->
        <div class="px-6 py-4 border-b border-[#30363D]">
            <div class="flex gap-2">
                <input 
                    type="text" 
                    id="voucher-code-input" 
                    placeholder="Punya kode promo? Masukkan di sini"
                    class="flex-1 bg-[#0D1117] border border-[#30363D] rounded-lg px-4 py-3 text-white uppercase placeholder-gray-500 focus:outline-none focus:border-[#00D67E] transition text-sm"
                >
                <button 
                    id="voucher-apply-btn" 
                    onclick="applyVoucherCode()"
                    class="px-4 py-3 bg-[#21262D] hover:bg-[#00D67E] text-gray-300 hover:text-white rounded-lg font-medium text-sm transition"
                >
                    Gunakan
                </button>
            </div>
            <div id="voucher-message" class="hidden text-sm mt-2"></div>
        </div>

        <!-- Available Vouchers List -->
        <div class="flex-1 overflow-y-auto custom-scrollbar">
            <div class="px-6 py-4">
                <h3 class="text-sm font-bold text-white mb-4">Voucher Tersedia</h3>
                <div id="checkout-voucher-list" class="space-y-4">
                    <!-- Vouchers will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script>
        function selectShipping(element, cost) {
            // Update UI - only for shipping cards
            document.querySelectorAll('#shipping-options .radio-card').forEach(el => el.classList.remove('selected'));
            element.classList.add('selected');
            element.querySelector('input[type="radio"]').checked = true;

            // Update Totals
            const subtotal = <?= $subtotal ?>;
            const total = subtotal + cost;
            
            document.getElementById('shipping-cost-display').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(cost);
            document.getElementById('total-display').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(total);
        }
        
        function selectPayment(element) {
            // Update UI - only for payment cards
            const paymentSection = element.closest('.card');
            paymentSection.querySelectorAll('.radio-card').forEach(el => el.classList.remove('selected'));
            element.classList.add('selected');
            element.querySelector('input[type="radio"]').checked = true;
        }
        
        // Address Selection Functions
        function openAddressSelector() {
            document.getElementById('selected-address-card').classList.add('hidden');
            document.getElementById('address-selector-panel').classList.remove('hidden');
            document.getElementById('new-address-form')?.classList.add('hidden');
        }
        
        function closeAddressSelector() {
            document.getElementById('selected-address-card').classList.remove('hidden');
            document.getElementById('address-selector-panel').classList.add('hidden');
        }
        
        function selectSavedAddress(addr, element) {
            // Update selected card styling in selector
            document.querySelectorAll('#address-selector-panel .radio-card').forEach(el => el.classList.remove('selected'));
            element.classList.add('selected');
            
            // Store selected address ID
            document.getElementById('selected-address-id').value = addr.address_id || '';
            
            // Update the compact card display
            const card = document.querySelector('#selected-address-card');
            const cardInner = card.querySelector('.p-4');
            cardInner.innerHTML = `
                <div class="flex items-start gap-2 mb-2">
                    <span class="text-white font-bold">${addr.label || 'Alamat'}</span>
                    ${addr.is_primary ? '<span class="text-xs bg-[#00D67E]/20 text-[#00D67E] px-2 py-0.5 rounded font-medium">Alamat Utama</span>' : ''}
                </div>
                <p class="text-white font-medium mb-1">${addr.nama_penerima || ''}</p>
                <p class="text-gray-400 text-sm mb-1">${addr.alamat || ''}</p>
                <p class="text-gray-400 text-sm">${addr.no_telepon || ''}</p>
            `;
            
            // Hide selector, show card
            closeAddressSelector();
        }
        
        function showNewAddressForm() {
            document.getElementById('selected-address-card')?.classList.add('hidden');
            document.getElementById('address-selector-panel').classList.add('hidden');
            document.getElementById('new-address-form').classList.remove('hidden');
            document.getElementById('selected-address-id').value = '';
        }
        
        function cancelNewAddress() {
            const card = document.getElementById('selected-address-card');
            if (card) {
                document.getElementById('new-address-form').classList.add('hidden');
                card.classList.remove('hidden');
            }
        }
        
        function selectAddress(addr, element) {
            // Update selected card styling
            document.querySelectorAll('#address-selector .radio-card').forEach(el => el.classList.remove('selected'));
            element.classList.add('selected');
            
            // Store selected address ID
            const addrIdInput = document.getElementById('selected-address-id');
            if (addrIdInput) addrIdInput.value = addr.address_id || '';
            
            // Auto-fill form fields
            const form = document.querySelector('form');
            if (form.querySelector('[name="nama"]')) form.querySelector('[name="nama"]').value = addr.nama_penerima || '';
            if (form.querySelector('[name="phone"]')) form.querySelector('[name="phone"]').value = addr.no_telepon || '';
            if (form.querySelector('[name="alamat"]')) form.querySelector('[name="alamat"]').value = addr.alamat || '';
            if (form.querySelector('[name="provinsi"]')) form.querySelector('[name="provinsi"]').value = addr.provinsi || '';
            if (form.querySelector('[name="kota"]')) form.querySelector('[name="kota"]').value = addr.kota || '';
            if (form.querySelector('[name="kecamatan"]')) form.querySelector('[name="kecamatan"]').value = addr.kecamatan || '';
            if (form.querySelector('[name="kode_pos"]')) form.querySelector('[name="kode_pos"]').value = addr.kode_pos || '';
            if (form.querySelector('[name="catatan"]')) form.querySelector('[name="catatan"]').value = addr.catatan || '';
        }
        
        function clearAddressForm() {
            // Update selected card styling
            document.querySelectorAll('#address-selector .radio-card').forEach(el => el.classList.remove('selected'));
            event.target.closest('.radio-card').classList.add('selected');
            
            // Clear address ID
            const addrIdInput = document.getElementById('selected-address-id');
            if (addrIdInput) addrIdInput.value = '';
            
            // Clear form fields
            const form = document.querySelector('form');
            if (form.querySelector('[name="nama"]')) form.querySelector('[name="nama"]').value = '<?= htmlspecialchars($user['nama']) ?>';
            if (form.querySelector('[name="phone"]')) form.querySelector('[name="phone"]').value = '<?= htmlspecialchars($user['phone'] ?? '') ?>';
            if (form.querySelector('[name="alamat"]')) form.querySelector('[name="alamat"]').value = '';
            if (form.querySelector('[name="provinsi"]')) form.querySelector('[name="provinsi"]').value = '';
            if (form.querySelector('[name="kota"]')) form.querySelector('[name="kota"]').value = '';
            if (form.querySelector('[name="kecamatan"]')) form.querySelector('[name="kecamatan"]').value = '';
            if (form.querySelector('[name="kode_pos"]')) form.querySelector('[name="kode_pos"]').value = '';
            if (form.querySelector('[name="catatan"]')) form.querySelector('[name="catatan"]').value = '';
        }
        
        // Auto-fill primary address on page load
        document.addEventListener('DOMContentLoaded', function() {
            const primaryCard = document.querySelector('#address-selector .radio-card.selected');
            if (primaryCard) {
                primaryCard.click();
            }
        });
        
        // Promo Code Variables
        let currentDiscount = 0;
        let currentShipping = <?= $shipping_cost ?>;
        const subtotal = <?= $subtotal ?>;
        
        // Apply Promo Code
        async function applyPromoCode() {
            const promoInput = document.getElementById('promo-input');
            const promoMessage = document.getElementById('promo-message');
            const promoBtn = document.getElementById('apply-promo-btn');
            const code = promoInput.value.trim();
            
            if (!code) {
                showPromoMessage('Masukkan kode promo', 'error');
                return;
            }
            
            // Show loading
            const originalBtnText = promoBtn.innerHTML;
            promoBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            promoBtn.disabled = true;
            
            try {
                const response = await fetch(`api/promo.php?code=${encodeURIComponent(code)}&subtotal=${subtotal}`);
                const data = await response.json();
                
                if (data.success) {
                    currentDiscount = data.discount_amount;
                    document.getElementById('promo-discount').value = currentDiscount;
                    showPromoMessage(data.message, 'success');
                    promoInput.disabled = true;
                    promoInput.classList.add('border-[#00D67E]');
                    promoBtn.innerHTML = '<i class="fas fa-check text-[#00D67E]"></i>';
                    updateTotals();
                } else {
                    showPromoMessage(data.message, 'error');
                    promoBtn.innerHTML = originalBtnText;
                    promoBtn.disabled = false;
                }
            } catch (err) {
                showPromoMessage('Gagal memvalidasi promo', 'error');
                promoBtn.innerHTML = originalBtnText;
                promoBtn.disabled = false;
            }
        }
        
        function showPromoMessage(message, type) {
            const promoMessage = document.getElementById('promo-message');
            promoMessage.classList.remove('hidden', 'text-[#00D67E]', 'text-red-500');
            promoMessage.classList.add(type === 'success' ? 'text-[#00D67E]' : 'text-red-500');
            promoMessage.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'times-circle'} mr-1"></i> ${message}`;
        }
        
        function updateTotals() {
            const total = subtotal + currentShipping - currentDiscount;
            document.getElementById('total-display').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(total);
            
            // Show discount row if applicable
            const discountRow = document.getElementById('discount-row');
            if (discountRow) {
                if (currentDiscount > 0) {
                    discountRow.classList.remove('hidden');
                    document.getElementById('discount-display').textContent = '-Rp ' + new Intl.NumberFormat('id-ID').format(currentDiscount);
                } else {
                    discountRow.classList.add('hidden');
                }
            }
        }
        
        // Override selectShipping to work with discount
        function selectShipping(element, cost) {
            document.querySelectorAll('.radio-card').forEach(el => el.classList.remove('selected'));
            element.classList.add('selected');
            element.querySelector('input[type="radio"]').checked = true;
            
            currentShipping = cost;
            document.getElementById('shipping-cost-display').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(cost);
            updateTotals();
        }

        // Custom red/orange marker icon
        const redMarkerIcon = L.icon({
            iconUrl: 'data:image/svg+xml;base64,' + btoa(`
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 36" width="24" height="36">
                    <path fill="#FF5722" stroke="#D84315" stroke-width="1" d="M12 0C5.4 0 0 5.4 0 12c0 9 12 24 12 24s12-15 12-24c0-6.6-5.4-12-12-12z"/>
                    <circle fill="#FFFFFF" cx="12" cy="12" r="5"/>
                </svg>
            `),
            iconSize: [24, 36],
            iconAnchor: [12, 36],
            popupAnchor: [0, -36]
        });

        // ============ CHECKOUT ADDRESS FUNCTIONS ============
        
        // Load provinces on page load
        async function loadCheckoutProvinces() {
            try {
                const response = await fetch('api/regions.php?action=provinces');
                const result = await response.json();
                const select = document.getElementById('checkout-provinsi');
                if (!select) return;
                select.innerHTML = '<option value="">Pilih Provinsi</option>';
                if (result.success && result.data) {
                    result.data.forEach(p => {
                        select.innerHTML += `<option value="${p.id}" data-name="${p.name}">${p.name}</option>`;
                    });
                }
            } catch (err) {
                console.error('Failed to load provinces:', err);
            }
        }
        
        async function loadCheckoutCities(provinceId) {
            const kotaSelect = document.getElementById('checkout-kota');
            const kecSelect = document.getElementById('checkout-kecamatan');
            
            kotaSelect.innerHTML = '<option value="">Pilih Kota/Kabupaten</option>';
            kecSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
            kotaSelect.disabled = true;
            kecSelect.disabled = true;
            
            if (!provinceId) {
                checkAddressFilledCheckout();
                return;
            }
            
            try {
                const response = await fetch(`api/regions.php?action=cities&province_id=${provinceId}`);
                const result = await response.json();
                kotaSelect.disabled = false;
                if (result.success && result.data) {
                    result.data.forEach(c => {
                        kotaSelect.innerHTML += `<option value="${c.id}" data-name="${c.name}">${c.name}</option>`;
                    });
                }
            } catch (err) {
                console.error('Failed to load cities:', err);
            }
            checkAddressFilledCheckout();
        }
        
        async function loadCheckoutDistricts(cityId) {
            const kecSelect = document.getElementById('checkout-kecamatan');
            kecSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
            kecSelect.disabled = true;
            
            if (!cityId) {
                checkAddressFilledCheckout();
                return;
            }
            
            try {
                const response = await fetch(`api/regions.php?action=districts&city_id=${cityId}`);
                const result = await response.json();
                kecSelect.disabled = false;
                if (result.success && result.data) {
                    result.data.forEach(d => {
                        kecSelect.innerHTML += `<option value="${d.id}" data-name="${d.name}">${d.name}</option>`;
                    });
                }
            } catch (err) {
                console.error('Failed to load districts:', err);
            }
            checkAddressFilledCheckout();
        }
        
        async function loadCheckoutKelurahan(districtId) {
            const kelSelect = document.getElementById('checkout-kelurahan');
            const kodePosSelect = document.getElementById('checkout-kode-pos');
            
            kelSelect.innerHTML = '<option value="">Pilih Kelurahan</option>';
            kelSelect.disabled = true;
            kodePosSelect.innerHTML = '<option value="">Pilih Kelurahan Dulu</option>';
            kodePosSelect.disabled = true;
            
            if (!districtId) {
                return;
            }
            
            try {
                const response = await fetch(`api/regions.php?action=kelurahan&district_id=${districtId}`);
                const result = await response.json();
                kelSelect.disabled = false;
                if (result.success && result.data) {
                    result.data.forEach(k => {
                        kelSelect.innerHTML += `<option value="${k.id}" data-name="${k.name}" data-lat="${k.lat || ''}" data-lng="${k.lng || ''}" data-postal="${k.postal_code || ''}">${k.name}</option>`;
                    });
                }
            } catch (err) {
                console.error('Failed to load kelurahan:', err);
            }
        }
        
        // Zoom map to selected kelurahan and auto-fill postal code
        function zoomToKelurahan(selectElement) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const lat = parseFloat(selectedOption.dataset.lat);
            const lng = parseFloat(selectedOption.dataset.lng);
            const postalCode = selectedOption.dataset.postal || '';
            
            // Auto-fill postal code dropdown
            const kodePosSelect = document.getElementById('checkout-kode-pos');
            if (postalCode) {
                kodePosSelect.innerHTML = `<option value="${postalCode}" selected>${postalCode}</option>`;
                kodePosSelect.disabled = false;
            } else {
                kodePosSelect.innerHTML = '<option value="">Tidak tersedia</option>';
                kodePosSelect.disabled = true;
            }
            
            if (lat && lng && checkoutMap) {
                // Remove overlay if present
                const overlay = document.getElementById('checkout-map-overlay');
                if (overlay) {
                    overlay.classList.add('hidden');
                }
                
                // Fly to the kelurahan location
                checkoutMap.flyTo([lat, lng], 16);
                
                // Update or add marker
                if (checkoutMarker) {
                    checkoutMarker.setLatLng([lat, lng]);
                } else {
                    checkoutMarker = L.marker([lat, lng], {icon: redMarkerIcon}).addTo(checkoutMap);
                }
                
                // Update hidden inputs
                document.getElementById('checkout-lat').value = lat;
                document.getElementById('checkout-lng').value = lng;
                
                // Enable shipping options
                checkAddressFilledCheckout();
            }
        }
        
        // Check if address fields are filled to enable pinpoint button (no longer auto-shows shipping)
        function checkAddressFilledCheckout() {
            const alamat = document.getElementById('checkout-alamat')?.value.trim();
            const provinsi = document.getElementById('checkout-provinsi')?.value;
            const kota = document.getElementById('checkout-kota')?.value;
            
            const btn = document.getElementById('checkout-btn-pinpoint');
            
            if (alamat && provinsi && kota) {
                // Enable pinpoint button
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('cursor-not-allowed', 'opacity-70');
                    btn.classList.add('cursor-pointer', 'hover:bg-gray-50');
                }
            } else {
                if (btn) {
                    btn.disabled = true;
                    btn.classList.add('cursor-not-allowed', 'opacity-70');
                    btn.classList.remove('cursor-pointer', 'hover:bg-gray-50');
                }
            }
        }
        
        // Save address and show shipping options
        async function saveAddress() {
            // List of required fields
            const requiredFields = [
                { id: 'checkout-nama', label: 'Nama Lengkap' },
                { id: 'checkout-phone', label: 'Nomor Handphone' },
                { id: 'checkout-alamat', label: 'Alamat Lengkap' },
                { id: 'checkout-provinsi', label: 'Provinsi' },
                { id: 'checkout-kota', label: 'Kota/Kabupaten' },
                { id: 'checkout-kecamatan', label: 'Kecamatan' },
                { id: 'checkout-kelurahan', label: 'Kelurahan' },
                { id: 'checkout-kode-pos', label: 'Kode Pos' }
            ];
            
            let isValid = true;
            let firstInvalidField = null;
            const emptyFields = [];
            
            // Validate each field
            requiredFields.forEach(field => {
                const el = document.getElementById(field.id);
                if (el) {
                    const value = el.value?.trim();
                    if (!value) {
                        isValid = false;
                        emptyFields.push(field.label);
                        if (!firstInvalidField) firstInvalidField = el;
                        
                        // Add shake animation
                        el.classList.add('shake');
                        setTimeout(() => el.classList.remove('shake'), 300);
                    }
                }
            });
            
            // Show error if validation fails
            if (!isValid) {
                // Show toast notification with missing fields
                const toast = document.createElement('div');
                toast.className = 'fixed top-24 left-1/2 -translate-x-1/2 bg-[#21262D] border border-[#30363D] text-white px-6 py-3 rounded-lg shadow-lg z-50';
                toast.innerHTML = `<i class="fas fa-exclamation-circle text-yellow-400 mr-2"></i>Mohon lengkapi: ${emptyFields.slice(0, 3).join(', ')}${emptyFields.length > 3 ? '...' : ''}`;
                document.body.appendChild(toast);
                setTimeout(() => toast.remove(), 4000);
                
                // Scroll to first invalid field
                if (firstInvalidField) {
                    firstInvalidField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalidField.focus();
                }
                return;
            }
            
            // Get form values for summary card and API
            const nama = document.getElementById('checkout-nama')?.value.trim();
            const phone = document.getElementById('checkout-phone')?.value.trim();
            const alamat = document.getElementById('checkout-alamat')?.value.trim();
            const labelAlamat = document.querySelector('[name="label_alamat"]')?.value || 'Rumah';
            const provinsiValue = document.getElementById('checkout-provinsi')?.value || '';
            const provinsiText = document.getElementById('checkout-provinsi')?.selectedOptions[0]?.text || '';
            const kotaValue = document.getElementById('checkout-kota')?.value || '';
            const kotaText = document.getElementById('checkout-kota')?.selectedOptions[0]?.text || '';
            const kecamatanValue = document.getElementById('checkout-kecamatan')?.value || '';
            const kecamatanText = document.getElementById('checkout-kecamatan')?.selectedOptions[0]?.text || '';
            const kelurahanValue = document.getElementById('checkout-kelurahan')?.value || '';
            const kelurahanText = document.getElementById('checkout-kelurahan')?.selectedOptions[0]?.text || '';
            const kodePos = document.getElementById('checkout-kode-pos')?.value || '';
            const catatan = document.querySelector('[name="catatan"]')?.value || '';
            const latitude = document.getElementById('checkout-lat')?.value || null;
            const longitude = document.getElementById('checkout-lng')?.value || null;
            
            // Save address to database
            try {
                const response = await fetch('api/address.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        label: labelAlamat,
                        nama_penerima: nama,
                        no_telepon: '+62' + phone,
                        alamat: alamat,
                        provinsi: provinsiText,
                        kota: kotaText,
                        kecamatan: kecamatanText,
                        kelurahan: kelurahanText,
                        kode_pos: kodePos,
                        catatan: catatan,
                        is_primary: true,
                        latitude: latitude ? parseFloat(latitude) : null,
                        longitude: longitude ? parseFloat(longitude) : null
                    })
                });
                
                const result = await response.json();
                if (!result.success) {
                    throw new Error(result.message || 'Gagal menyimpan alamat');
                }
                
                // Store address_id for checkout
                const addressId = result.address_id;
                
                // Build full address string
                const fullAddress = [alamat, kelurahanText, kecamatanText, kotaText, provinsiText, kodePos].filter(Boolean).join(', ');
                
                // Hide form and show summary card
                const form = document.getElementById('new-address-form');
                form.innerHTML = `
                    <div id="saved-address-summary">
                        <div class="p-4 bg-[#0D1117] border border-[#30363D] rounded-lg">
                            <div class="flex items-start gap-2 mb-2">
                                <span class="text-white font-bold">${labelAlamat}</span>
                                <span class="text-xs bg-[#00D67E]/20 text-[#00D67E] px-2 py-0.5 rounded font-medium">Tersimpan</span>
                            </div>
                            <p class="text-white font-medium mb-1">${nama}</p>
                            <p class="text-gray-400 text-sm mb-1">${fullAddress}</p>
                            <p class="text-gray-400 text-sm">+62${phone}</p>
                        </div>
                        
                        <button type="button" onclick="showEditAddressForm()" class="w-full mt-3 p-3 border border-dashed border-[#30363D] rounded-lg flex items-center justify-center gap-2 text-[#00D67E] hover:border-[#00D67E] hover:bg-[#00D67E]/5 transition">
                            <i class="fas fa-pen text-sm"></i>
                            <span class="font-medium">Ubah Alamat</span>
                        </button>
                        
                        <input type="hidden" name="address_id" value="${addressId}">
                    </div>
                `;
            
            const shippingMessage = document.getElementById('shipping-message');
            const shippingOptions = document.getElementById('shipping-options');
            const shippingCostDisplay = document.getElementById('shipping-cost-display');
            
            // Show shipping options
            shippingMessage.classList.add('hidden');
            shippingOptions.classList.remove('hidden');
            
            // Call Komerce API for real-time shipping costs
            try {
                const formData = new FormData();
                formData.append('destination_city', kotaText);
                formData.append('destination_kelurahan', kelurahanText);
                formData.append('weight', 1000); // 1kg default
                formData.append('courier', 'all');
                
                const shippingResponse = await fetch('api/komerce-shipping.php', {
                    method: 'POST',
                    body: formData
                });
                const shippingData = await shippingResponse.json();
                console.log('Shipping API response:', shippingData);
                
                // If has services array, update shipping options dynamically
                // For now just use fallback pricing that's already in the options
            } catch (e) {
                console.log('Komerce API fallback:', e);
            }
            
            // Auto-select first shipping option if none selected
            const firstOption = shippingOptions.querySelector('.radio-card');
            if (firstOption && !shippingOptions.querySelector('.radio-card.selected')) {
                firstOption.click(); // This will trigger selectShipping
            }
            
            // Show success notification
            const toast = document.createElement('div');
            toast.className = 'fixed top-24 left-1/2 -translate-x-1/2 bg-[#00D67E] text-white px-6 py-3 rounded-lg shadow-lg z-50';
            toast.innerHTML = '<i class="fas fa-check-circle mr-2"></i>Alamat berhasil disimpan!';
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
            
            } catch (error) {
                console.error('Error saving address:', error);
                const errorToast = document.createElement('div');
                errorToast.className = 'fixed top-24 left-1/2 -translate-x-1/2 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
                errorToast.innerHTML = '<i class="fas fa-times-circle mr-2"></i>Gagal menyimpan alamat: ' + error.message;
                document.body.appendChild(errorToast);
                setTimeout(() => errorToast.remove(), 4000);
            }
        }
        
        // Function to show edit address form (reload page to reset form)
        function showEditAddressForm() {
            location.reload();
        }
        
        // Enable map pinpoint (remove overlay)
        let checkoutMap = null;
        let checkoutMarker = null;
        
        function enableCheckoutMapPinpoint() {
            const overlay = document.getElementById('checkout-map-overlay');
            if (overlay) {
                overlay.style.display = 'none';
            }
            // Invalidate map size after overlay removal
            if (checkoutMap) {
                setTimeout(() => checkoutMap.invalidateSize(), 100);
            }
        }
        
        // Initialize Leaflet Map for checkout
        function initCheckoutMap() {
            const mapContainer = document.getElementById('checkout-map');
            if (!mapContainer || checkoutMap) return;
            
            console.log('Initializing checkout map...'); // Debug
            
            // Default to Jakarta
            checkoutMap = L.map('checkout-map', {
                center: [-6.2088, 106.8456],
                zoom: 12,
                zoomControl: true
            });
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap',
                maxZoom: 19
            }).addTo(checkoutMap);
            
            // Force resize after initialization
            setTimeout(function() {
                checkoutMap.invalidateSize();
                console.log('Map invalidated'); // Debug
            }, 200);
            
            // Click to add marker
            checkoutMap.on('click', function(e) {
                const { lat, lng } = e.latlng;
                document.getElementById('checkout-lat').value = lat.toFixed(8);
                document.getElementById('checkout-lng').value = lng.toFixed(8);
                
                if (checkoutMarker) {
                    checkoutMarker.setLatLng(e.latlng);
                } else {
                    checkoutMarker = L.marker(e.latlng, {icon: redMarkerIcon}).addTo(checkoutMap);
                }
            });
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadCheckoutProvinces();
            initCheckoutMap();
            
            // Add change listeners
            document.getElementById('checkout-provinsi')?.addEventListener('change', checkAddressFilledCheckout);
            document.getElementById('checkout-kota')?.addEventListener('change', checkAddressFilledCheckout);
        });
        
        // ============================================
        // VOUCHER PANEL FUNCTIONS
        // ============================================
        let checkoutAppliedPromo = '';
        
        function openVoucherPanel() {
            document.getElementById('voucher-overlay').classList.remove('invisible', 'opacity-0');
            document.getElementById('voucher-panel').classList.remove('translate-x-full');
            document.body.style.overflow = 'hidden';
            loadCheckoutVouchers();
        }
        
        function closeVoucherPanel() {
            document.getElementById('voucher-overlay').classList.add('invisible', 'opacity-0');
            document.getElementById('voucher-panel').classList.add('translate-x-full');
            document.body.style.overflow = '';
        }
        
        async function loadCheckoutVouchers() {
            const container = document.getElementById('checkout-voucher-list');
            container.innerHTML = `
                <div class="flex items-center justify-center py-8">
                    <div class="animate-spin w-6 h-6 border-2 border-[#00D67E] border-t-transparent rounded-full"></div>
                </div>
            `;
            
            try {
                const response = await fetch(`api/vouchers.php?subtotal=${subtotal}`);
                const data = await response.json();
                
                if (data.vouchers && data.vouchers.length > 0) {
                    container.innerHTML = data.vouchers.map(v => renderVoucherCard(v)).join('');
                } else {
                    container.innerHTML = `
                        <div class="text-center py-8">
                            <i class="fas fa-ticket text-4xl text-gray-600 mb-4"></i>
                            <p class="text-gray-500">Belum ada voucher tersedia</p>
                        </div>
                    `;
                }
            } catch (err) {
                container.innerHTML = `<p class="text-red-500 text-sm">Gagal memuat voucher</p>`;
            }
        }
        
        function renderVoucherCard(voucher) {
            const isEligible = subtotal >= voucher.min_order;
            const isSelected = checkoutAppliedPromo === voucher.code;
            const remaining = voucher.min_order - subtotal;
            const progressPercent = Math.min((subtotal / voucher.min_order) * 100, 100);
            
            let borderClass = isSelected ? 'border-[#00D67E] bg-[#00D67E]/5' : (isEligible ? 'border-[#30363D] hover:border-[#00D67E]' : 'border-[#30363D] opacity-60');
            
            return `
                <div class="bg-[#0D1117] rounded-xl border ${borderClass} overflow-hidden transition cursor-pointer ${isEligible ? '' : 'pointer-events-none'}"
                     onclick="selectAndApplyVoucher('${voucher.code}')">
                    <div class="p-4">
                        <div class="flex justify-between items-start">
                            <div class="flex-1 pr-2">
                                <h4 class="text-white font-bold text-sm mb-1">${voucher.title}</h4>
                                <p class="text-gray-500 text-xs">Min. Belanja Rp${new Intl.NumberFormat('id-ID').format(voucher.min_order)}</p>
                            </div>
                            ${isSelected ? `
                                <div class="w-6 h-6 rounded-full bg-[#00D67E] flex items-center justify-center">
                                    <i class="fas fa-check text-[#0D1117] text-xs"></i>
                                </div>
                            ` : (isEligible ? `
                                <div class="w-6 h-6 rounded-full border border-[#30363D]"></div>
                            ` : '')}
                        </div>
                        ${!isEligible ? `
                            <div class="mt-3">
                                <p class="text-yellow-500 text-xs mb-1"><i class="fas fa-info-circle mr-1"></i>Tambah Rp${new Intl.NumberFormat('id-ID').format(remaining)} lagi</p>
                                <div class="h-1 bg-[#21262D] rounded-full overflow-hidden">
                                    <div class="h-full bg-yellow-500 rounded-full" style="width: ${progressPercent}%"></div>
                                </div>
                            </div>
                        ` : ''}
                    </div>
                    <div class="bg-[#12161b] px-4 py-2 text-xs text-gray-500">
                        Berlaku s/d ${voucher.valid_until || 'Selamanya'}
                    </div>
                </div>
            `;
        }
        
        function selectAndApplyVoucher(code) {
            document.getElementById('voucher-code-input').value = code;
            applyVoucherCode();
        }
        
        async function applyVoucherCode() {
            const input = document.getElementById('voucher-code-input');
            const code = input.value.trim().toUpperCase();
            const btn = document.getElementById('voucher-apply-btn');
            const msg = document.getElementById('voucher-message');
            
            if (!code) {
                msg.classList.remove('hidden');
                msg.className = 'text-sm mt-2 text-red-500';
                msg.innerHTML = '<i class="fas fa-times-circle mr-1"></i> Masukkan kode promo';
                return;
            }
            
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            btn.disabled = true;
            
            try {
                const response = await fetch(`api/promo.php?code=${encodeURIComponent(code)}&subtotal=${subtotal}`);
                const data = await response.json();
                
                if (data.success) {
                    checkoutAppliedPromo = code;
                    currentDiscount = data.discount_amount;
                    document.getElementById('promo-input').value = code;
                    document.getElementById('promo-discount').value = currentDiscount;
                    
                    // Update promo label in checkout
                    const label = document.getElementById('promo-label');
                    label.innerHTML = `<span class="text-[#00D67E]"><i class="fas fa-check-circle mr-1"></i>${code}</span> - Diskon Rp${new Intl.NumberFormat('id-ID').format(currentDiscount)}`;
                    label.classList.remove('text-gray-400');
                    label.classList.add('text-white');
                    
                    updateTotals();
                    
                    msg.classList.remove('hidden');
                    msg.className = 'text-sm mt-2 text-[#00D67E]';
                    msg.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Promo berhasil diterapkan!';
                    
                    setTimeout(() => closeVoucherPanel(), 800);
                } else {
                    msg.classList.remove('hidden');
                    msg.className = 'text-sm mt-2 text-red-500';
                    msg.innerHTML = `<i class="fas fa-times-circle mr-1"></i> ${data.message}`;
                }
            } catch (err) {
                msg.classList.remove('hidden');
                msg.className = 'text-sm mt-2 text-red-500';
                msg.innerHTML = '<i class="fas fa-times-circle mr-1"></i> Gagal memvalidasi promo';
            }
            
            btn.innerHTML = 'Gunakan';
            btn.disabled = false;
        }
    </script>

</body>
</html>

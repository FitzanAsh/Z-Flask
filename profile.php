<?php
session_start();
require_once 'config/database.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login');
    exit;
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $nama = trim($_POST['nama']);
    $phone = trim($_POST['phone']);
    $tanggal_lahir = !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null;
    $jenis_kelamin = !empty($_POST['jenis_kelamin']) ? $_POST['jenis_kelamin'] : null;
    $alamat = trim($_POST['alamat'] ?? '');
    
    // Handle Avatar Upload
    $avatar_url = null;
    if (!empty($_FILES['avatar']['name'])) {
        $upload_dir = 'uploads/avatars/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_ext, $allowed_types)) {
            $new_filename = 'avatar_' . $user_id . '_' . time() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
                $avatar_url = $upload_path;
            }
        }
    }
    
    // Update User Profile
    if ($avatar_url) {
        $stmt = $conn->prepare("UPDATE users SET nama = ?, phone = ?, tanggal_lahir = ?, jenis_kelamin = ?, avatar_url = ? WHERE user_id = ?");
        $stmt->bind_param("sssssi", $nama, $phone, $tanggal_lahir, $jenis_kelamin, $avatar_url, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET nama = ?, phone = ?, tanggal_lahir = ?, jenis_kelamin = ? WHERE user_id = ?");
        $stmt->bind_param("ssssi", $nama, $phone, $tanggal_lahir, $jenis_kelamin, $user_id);
    }
    
    if ($stmt->execute()) {
        $success_msg = "Profil berhasil diperbarui!";
        $_SESSION['user_name'] = $nama;
        
        // Handle Address Update (primary address)
        if (!empty($alamat)) {
            // Check if user has primary address
            $addr_check = $conn->prepare("SELECT address_id FROM user_addresses WHERE user_id = ? AND is_primary = 1");
            $addr_check->bind_param("i", $user_id);
            $addr_check->execute();
            $addr_result = $addr_check->get_result();
            
            if ($addr_result->num_rows > 0) {
                // Update existing primary address
                $addr_row = $addr_result->fetch_assoc();
                $addr_update = $conn->prepare("UPDATE user_addresses SET alamat = ? WHERE address_id = ?");
                $addr_update->bind_param("si", $alamat, $addr_row['address_id']);
                $addr_update->execute();
            } else {
                // Insert new primary address
                $addr_insert = $conn->prepare("INSERT INTO user_addresses (user_id, alamat, provinsi, kota, kecamatan, kode_pos, is_primary) VALUES (?, ?, '', '', '', '', 1)");
                $addr_insert->bind_param("is", $user_id, $alamat);
                $addr_insert->execute();
            }
        }
    } else {
        $error_msg = "Gagal memperbarui profil: " . $conn->error;
    }
}

// Fetch User Data
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch Primary Address
$user_address = '';
$addr_stmt = $conn->prepare("SELECT alamat FROM user_addresses WHERE user_id = ? AND is_primary = 1");
$addr_stmt->bind_param("i", $user_id);
$addr_stmt->execute();
$addr_result = $addr_stmt->get_result();
if ($addr_row = $addr_result->fetch_assoc()) {
    $user_address = $addr_row['alamat'];
}

// Variables required by header.php
$is_logged_in = true;
$user_name = $user['nama'];
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
$avatar_url = $user['avatar_url'] ?? 'https://ui-avatars.com/api/?name='.urlencode($user['nama']).'&background=0D1117&color=fff';

// Get current tab
$tab = $_GET['tab'] ?? 'profile';

// Fetch Orders if needed
$orders = [];
if ($tab === 'orders') {
    $status_filter = $_GET['status'] ?? 'all';
    $sql = "SELECT o.*, 
            (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) as item_count,
            (SELECT p.nama_produk FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = o.order_id LIMIT 1) as first_product_name,
            (SELECT pi.image_url FROM order_items oi JOIN products p ON oi.product_id = p.product_id JOIN product_images pi ON p.product_id = pi.product_id WHERE oi.order_id = o.order_id AND pi.is_primary = 1 LIMIT 1) as first_product_image
            FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC";
    
    $stmt_params = [$user_id];
    $stmt_types = "i";
    
    $where_clause = "";
    if ($status_filter === 'pending') {
        $where_clause = " AND payment_status = 'pending' AND order_status != 'dibatalkan'";
    } elseif ($status_filter === 'processed') {
        $where_clause = " AND (order_status IN ('diproses', 'dikemas') OR (payment_status = 'paid' AND order_status = 'pending'))";
    } elseif ($status_filter === 'shipped') {
        $where_clause = " AND order_status = 'dikirim'";
    } elseif ($status_filter === 'completed') {
        $where_clause = " AND order_status = 'selesai'";
    }

    $sql = "SELECT o.*, 
            (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) as item_count,
            (SELECT p.nama_produk FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = o.order_id LIMIT 1) as first_product_name,
            (SELECT pi.image_url FROM order_items oi JOIN products p ON oi.product_id = p.product_id JOIN product_images pi ON p.product_id = pi.product_id WHERE oi.order_id = o.order_id AND pi.is_primary = 1 LIMIT 1) as first_product_image
            FROM orders o 
            WHERE o.user_id = ? $where_clause 
            ORDER BY o.created_at DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $orders_result = $stmt->get_result();
    while($row = $orders_result->fetch_assoc()) {
        $orders[] = $row;
    }
}

$images = require 'config/images.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Saya - Z-Flask</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #0D1117; color: white; }
        
        .sidebar-link { 
            display: flex; 
            align-items: center; 
            gap: 0.75rem; 
            padding: 0.75rem 1rem; 
            border-radius: 0.5rem; 
            color: #9CA3AF; 
            transition: all 0.2s; 
        }
        .sidebar-link:hover { 
            color: white; 
            background-color: #161B22; 
        }
        .sidebar-link.active { 
            color: white; 
            background-color: #00D67E; 
            font-weight: 600;
            border-left: 4px solid #008f53;
            border-radius: 0 0.5rem 0.5rem 0;
            box-shadow: 0 4px 6px -1px rgba(0, 214, 126, 0.2), 0 2px 4px -1px rgba(0, 214, 126, 0.1);
        }
        
        .form-input { 
            width: 100%;
            background-color: #0D1117; 
            border: 1px solid #30363D; 
            border-radius: 0.5rem; 
            padding: 0.75rem 1rem; 
            color: white; 
            transition: all 0.2s;
        }
        .form-input:focus {
            outline: none;
            border-color: #00D67E;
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
        
        .status-tab { 
            padding: 0.5rem 1rem; 
            font-size: 0.875rem; 
            font-weight: 500; 
            color: #9CA3AF; 
            border-bottom: 2px solid transparent; 
            cursor: pointer; 
            transition: all 0.2s; 
            white-space: nowrap;
        }
        .status-tab:hover {
            color: white;
        }
        .status-tab.active { 
            color: #00D67E; 
            border-color: #00D67E; 
        }
    </style>
</head>
<body class="bg-[#0D1117]">

    <?php include 'header.php'; ?>

    <div class="container mx-auto px-4 md:px-16 py-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            
            <!-- SIDEBAR -->
            <div class="md:col-span-1">
                <div class="bg-[#161B22] rounded-xl p-6 border border-[#30363D] sticky top-24">
                    <!-- Profile Summary -->
                    <div class="text-center mb-8">
                        <div class="w-24 h-24 mx-auto bg-gradient-to-br from-[#00D67E] to-[#00A86B] rounded-full p-1 mb-4">
                            <img src="<?= $user['avatar_url'] ?? 'https://ui-avatars.com/api/?name='.urlencode($user['nama']).'&background=0D1117&color=fff' ?>" alt="Profile" class="w-full h-full rounded-full object-cover border-4 border-[#0D1117]">
                        </div>
                        <h3 class="text-xl font-bold text-white"><?= htmlspecialchars($user['nama']) ?></h3>
                        <a href="?tab=profile" class="text-sm text-gray-400 hover:text-[#00D67E] transition"><i class="fas fa-pen mr-1"></i> Edit Profil</a>
                    </div>

                    <!-- Navigation -->
                    <nav class="space-y-1">

                        <a href="?tab=vouchers" class="sidebar-link <?= $tab === 'vouchers' ? 'active' : '' ?>">
                            <i class="fas fa-ticket w-5 text-center"></i> Voucher Saya
                        </a>
                        <a href="?tab=orders" class="sidebar-link <?= $tab === 'orders' ? 'active' : '' ?>">
                            <i class="fas fa-box w-5 text-center"></i> Transaksi
                        </a>
                        <a href="?tab=reviews" class="sidebar-link <?= $tab === 'reviews' ? 'active' : '' ?>">
                            <i class="fas fa-star w-5 text-center"></i> Ulasan
                        </a>
                        <a href="?tab=profile" class="sidebar-link <?= $tab === 'profile' ? 'active' : '' ?>">
                            <i class="fas fa-id-card w-5 text-center"></i> Ubah Info Akun
                        </a>
                        <a href="?tab=complaints" class="sidebar-link <?= $tab === 'complaints' ? 'active' : '' ?>">
                            <i class="fas fa-headset w-5 text-center"></i> Komplain
                        </a>
                        <a href="?tab=returns" class="sidebar-link <?= $tab === 'returns' ? 'active' : '' ?>">
                            <i class="fas fa-rotate-left w-5 text-center"></i> Pengembalian
                        </a>
                        <a href="?tab=wishlist" class="sidebar-link <?= $tab === 'wishlist' ? 'active' : '' ?>">
                            <i class="fas fa-heart w-5 text-center"></i> Wishlist
                        </a>
                        <a href="?tab=address" class="sidebar-link <?= $tab === 'address' ? 'active' : '' ?>">
                            <i class="fas fa-location-dot w-5 text-center"></i> Alamat Pengiriman
                        </a>
                        <a href="?tab=password" class="sidebar-link <?= $tab === 'password' ? 'active' : '' ?>">
                            <i class="fas fa-lock w-5 text-center"></i> Atur Kata Sandi
                        </a>
                        <a href="logout.php" class="sidebar-link text-red-400 hover:text-red-300 hover:bg-red-900/10">
                            <i class="fas fa-sign-out-alt w-5 text-center"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- MAIN CONTENT -->
            <div class="md:col-span-3">
                
                <?php if ($success_msg): ?>
                    <div class="bg-[#00D67E]/10 border border-[#00D67E] text-[#00D67E] px-4 py-3 rounded-lg mb-6">
                        <?= $success_msg ?>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'profile'): ?>
                    <!-- PROFILE TAB -->
                    <div class="bg-[#161B22] rounded-xl p-8 border border-[#30363D]">
                        <h2 class="text-2xl font-bold text-white mb-6">Ubah Informasi Akun</h2>
                        
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold text-white mb-4">Detail Akun</h3>
                            <form method="POST" action="?tab=profile" enctype="multipart/form-data">
                                
                                <!-- Photo Upload Section -->
                                <div class="mb-8">
                                    <label class="block text-gray-400 text-sm mb-3">Foto Profil</label>
                                    <div class="flex items-center gap-6">
                                        <div class="relative">
                                            <div class="w-24 h-24 bg-gradient-to-br from-[#00D67E] to-[#00A86B] rounded-full p-1">
                                                <img id="avatar-preview" src="<?= $avatar_url ?>" alt="Profile" class="w-full h-full rounded-full object-cover border-4 border-[#0D1117]">
                                            </div>
                                            <label for="avatar-input" class="absolute -bottom-1 -right-1 w-8 h-8 bg-[#00D67E] rounded-full flex items-center justify-center cursor-pointer hover:bg-[#00C271] transition shadow-lg">
                                                <i class="fas fa-camera text-white text-sm"></i>
                                            </label>
                                        </div>
                                        <div class="flex-1">
                                            <input type="file" id="avatar-input" name="avatar" accept="image/*" class="hidden" onchange="previewAvatar(this)">
                                            <p class="text-gray-400 text-sm mb-2">Klik ikon kamera untuk mengubah foto</p>
                                            <p class="text-gray-500 text-xs">Format: JPG, PNG, GIF, WebP. Maks 2MB</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                    <!-- Nama -->
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Nama Lengkap</label>
                                        <input type="text" name="nama" value="<?= htmlspecialchars($user['nama']) ?>" class="form-input">
                                    </div>
                                    
                                    <!-- Email -->
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Alamat email</label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <i class="fab fa-google text-gray-400"></i>
                                            </div>
                                            <input type="email" value="<?= htmlspecialchars($user['email']) ?>" readonly class="form-input pl-10 opacity-70 cursor-not-allowed">
                                        </div>
                                        <a href="#" class="text-[#00D67E] text-xs mt-1 inline-block hover:underline">Verifikasi Email</a>
                                    </div>

                                    <!-- Phone -->
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Nomor handphone</label>
                                        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="08..." class="form-input">
                                    </div>

                                    <!-- DOB -->
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Tanggal Lahir</label>
                                        <input type="date" name="tanggal_lahir" value="<?= $user['tanggal_lahir'] ?? '' ?>" class="form-input">
                                    </div>
                                </div>

                                <!-- Gender -->
                                <div class="mb-6">
                                    <label class="block text-gray-400 text-sm mb-3">Jenis Kelamin</label>
                                    <div class="flex gap-6">
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="radio" name="jenis_kelamin" value="L" <?= ($user['jenis_kelamin'] ?? '') === 'L' ? 'checked' : '' ?> class="text-[#00D67E] focus:ring-[#00D67E]">
                                            <span class="text-white">Laki - laki</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="radio" name="jenis_kelamin" value="P" <?= ($user['jenis_kelamin'] ?? '') === 'P' ? 'checked' : '' ?> class="text-[#00D67E] focus:ring-[#00D67E]">
                                            <span class="text-white">Perempuan</span>
                                        </label>
                                    </div>
                                </div>

                                <!-- Address -->
                                <div class="mb-8">
                                    <label class="block text-gray-400 text-sm mb-2">Alamat Utama</label>
                                    <textarea name="alamat" rows="3" placeholder="Masukkan alamat lengkap Anda..." class="form-input resize-none"><?= htmlspecialchars($user_address) ?></textarea>
                                    <p class="text-gray-500 text-xs mt-1">Alamat ini akan digunakan sebagai default saat checkout</p>
                                </div>

                                <div class="border-t border-[#30363D] pt-6 flex justify-between items-center">
                                    <a href="#" class="text-red-500 hover:text-red-400 flex items-center gap-2 font-medium">
                                        <i class="fas fa-trash-alt"></i> Hapus Akun
                                    </a>
                                    <button type="submit" name="update_profile" class="bg-[#00D67E] hover:bg-[#00C271] text-white px-8 py-3 rounded-lg font-bold transition shadow-lg shadow-[#00D67E]/20">
                                        Simpan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                <?php elseif ($tab === 'orders'): ?>
                    <!-- ORDERS TAB -->
                    <div>
                        <h2 class="text-2xl font-bold text-white mb-6">Riwayat Pesanan</h2>
                        
                        <!-- Status Tabs -->
                        <div class="flex border-b border-[#30363D] mb-6 overflow-x-auto">
                            <a href="?tab=orders&status=all" class="status-tab <?= (!isset($_GET['status']) || $_GET['status'] === 'all') ? 'active' : '' ?>">
                                <i class="fas fa-list mr-2"></i>Semua
                            </a>
                            <a href="?tab=orders&status=pending" class="status-tab <?= (isset($_GET['status']) && $_GET['status'] === 'pending') ? 'active' : '' ?>">
                                <i class="fas fa-wallet mr-2"></i>Menunggu Pembayaran
                            </a>
                            <a href="?tab=orders&status=processed" class="status-tab <?= (isset($_GET['status']) && $_GET['status'] === 'processed') ? 'active' : '' ?>">
                                <i class="fas fa-box mr-2"></i>Sedang Diproses
                            </a>
                            <a href="?tab=orders&status=shipped" class="status-tab <?= (isset($_GET['status']) && $_GET['status'] === 'shipped') ? 'active' : '' ?>">
                                <i class="fas fa-truck mr-2"></i>Dikirim
                            </a>
                            <a href="?tab=orders&status=completed" class="status-tab <?= (isset($_GET['status']) && $_GET['status'] === 'completed') ? 'active' : '' ?>">
                                <i class="fas fa-check-circle mr-2"></i>Selesai
                            </a>
                        </div>

                        <!-- Orders List -->
                        <div class="space-y-4">
                            <?php if (empty($orders)): ?>
                                <div class="text-center py-12 bg-[#161B22] rounded-xl border border-[#30363D]">
                                    <i class="fas fa-box-open text-4xl text-gray-600 mb-4"></i>
                                    <p class="text-gray-400">Belum ada pesanan</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($orders as $order): ?>
                                    <div class="bg-[#161B22] rounded-xl border border-[#30363D] overflow-hidden">
                                        <!-- Order Header -->
                                        <div class="bg-[#0D1117]/50 px-6 py-3 border-b border-[#30363D] flex flex-wrap justify-between items-center gap-4">
                                            <div class="flex items-center gap-4">
                                                <span class="text-gray-400 text-sm">Nomor Pesanan: <span class="text-white font-medium">#<?= $order['kode_order'] ?></span></span>
                                            </div>
                                            <span class="text-gray-400 text-sm"><?= date('d F Y', strtotime($order['created_at'])) ?></span>
                                        </div>

                                        <!-- Order Body -->
                                        <div class="p-6">
                                            <div class="flex flex-col md:flex-row gap-6 items-center">
                                                <!-- Product Image -->
                                                <div class="w-20 h-20 bg-[#0D1117] rounded-lg border border-[#30363D] flex items-center justify-center flex-shrink-0">
                                                    <?php if ($order['first_product_image']): ?>
                                                        <img src="<?= $order['first_product_image'] ?>" alt="Product" class="w-full h-full object-contain p-1">
                                                    <?php else: ?>
                                                        <i class="fas fa-image text-gray-600"></i>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Info -->
                                                <div class="flex-1 text-center md:text-left">
                                                    <h4 class="text-white font-bold text-lg mb-1"><?= $order['first_product_name'] ?></h4>
                                                    <p class="text-gray-400 text-sm mb-2">
                                                        Total: <span class="text-white font-medium">Rp <?= number_format($order['total_akhir'], 0, ',', '.') ?></span>
                                                        <?php if ($order['item_count'] > 1): ?>
                                                            <span class="text-xs ml-1">(+<?= $order['item_count'] - 1 ?> produk lainnya)</span>
                                                        <?php endif; ?>
                                                    </p>
                                                </div>

                                                <!-- Status & Action -->
                                                <div class="flex flex-col items-end gap-3 min-w-[150px]">
                                                    <span class="text-[#00D67E] font-medium text-sm">
                                                        <?= ucfirst($order['order_status']) ?>
                                                    </span>
                                                    
                                                    <div class="flex flex-col gap-2 w-full sm:w-auto">
                                                        <a href="order-detail.php?id=<?= $order['order_id'] ?>" class="px-4 py-2 border border-[#30363D] rounded-lg text-sm text-gray-300 hover:text-white hover:border-gray-500 transition text-center">
                                                            Lihat Detail
                                                        </a>
                                                        
                                                        <?php if ($order['order_status'] === 'dikirim'): ?>
                                                            <button onclick="completeOrder(<?= $order['order_id'] ?>)" class="px-4 py-2 bg-[#00D67E] text-white rounded-lg text-sm font-bold hover:bg-[#00C271] transition shadow-lg shadow-[#00D67E]/20">
                                                                Pesanan Diterima
                                                            </button>
                                                            <button class="px-4 py-2 bg-[#161B22] border border-[#30363D] text-gray-300 rounded-lg text-sm font-medium hover:text-white hover:border-gray-500 transition">
                                                                Lacak
                                                            </button>
                                                        <?php endif; ?>

                                                        <?php if ($order['order_status'] === 'selesai'): ?>
                                                            <button onclick="openReviewModal(<?= $order['order_id'] ?>, <?= $order['item_count'] > 1 ? 'null' : (
                                                                // Fetch product_id from order items - tricky without fetching details
                                                                // For now, simpler to link to order detail or use a generic modal
                                                                'null'
                                                            ) ?>)" class="px-4 py-2 bg-[#00D67E]/10 border border-[#00D67E]/50 text-[#00D67E] rounded-lg text-sm font-bold hover:bg-[#00D67E] hover:text-white transition">
                                                                Beri Ulasan
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'wishlist'): ?>
                    <!-- WISHLIST TAB -->
                    <div>
                        <h2 class="text-2xl font-bold text-white mb-6">Wishlist Saya</h2>
                        <div id="wishlist-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                            <!-- Loading State -->
                            <div class="col-span-full text-center py-12">
                                <i class="fas fa-spinner fa-spin text-3xl text-[#00D67E] mb-4"></i>
                                <p class="text-gray-400">Memuat wishlist...</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'address'): ?>
                    <!-- ADDRESS TAB -->
                    <div>
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-2xl font-bold text-white">Alamat Pengiriman</h2>
                            <button onclick="openAddressModal()" class="flex items-center gap-2 px-4 py-2 bg-[#00D67E] hover:bg-[#00C271] text-white rounded-lg font-medium transition">
                                <i class="fas fa-plus"></i> Tambah Alamat
                            </button>
                        </div>
                        
                        <div id="address-container" class="space-y-4">
                            <!-- Loading State -->
                            <div class="text-center py-12 bg-[#161B22] rounded-xl border border-[#30363D]">
                                <i class="fas fa-spinner fa-spin text-3xl text-[#00D67E] mb-4"></i>
                                <p class="text-gray-400">Memuat alamat...</p>
                            </div>
                        </div>
                    </div>

                    <!-- Address Modal -->
                    <div id="address-modal" class="fixed inset-0 bg-black/60 z-50 hidden items-center justify-center p-4">
                        <div class="bg-[#161B22] rounded-xl border border-[#30363D] w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                            <div class="p-6 border-b border-[#30363D] flex justify-between items-center">
                                <h3 id="modal-title" class="text-lg font-bold text-white">Tambah Alamat Baru</h3>
                                <button onclick="closeAddressModal()" class="text-gray-400 hover:text-white">
                                    <i class="fas fa-times text-xl"></i>
                                </button>
                            </div>
                            <form id="address-form" class="p-6 space-y-4">
                                <input type="hidden" id="address-id" name="address_id">
                                
                                <!-- Label & Recipient -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Label Alamat</label>
                                        <select id="address-label" name="label" class="form-input">
                                            <option value="Rumah">Rumah</option>
                                            <option value="Kantor">Kantor</option>
                                            <option value="Kos">Kos</option>
                                            <option value="Lainnya">Lainnya</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Nama Penerima *</label>
                                        <input type="text" id="address-nama" name="nama_penerima" required class="form-input" placeholder="Nama lengkap penerima">
                                    </div>
                                </div>
                                
                                <!-- Phone -->
                                <div>
                                    <label class="block text-gray-400 text-sm mb-2">Nomor Telepon *</label>
                                    <div class="flex gap-2">
                                        <div class="flex-none w-20 flex items-center justify-center bg-[#00D67E] border border-[#00D67E] rounded-lg text-white font-medium">
                                            +62
                                        </div>
                                        <input type="tel" id="address-phone" name="no_telepon" required class="form-input flex-1" placeholder="8xxxxxxxxxx">
                                    </div>
                                </div>

                                <!-- Auto-fill Checkbox -->
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input type="checkbox" id="use-profile-info" onchange="toggleProfileInfo(this)" 
                                        data-name="<?php echo htmlspecialchars($user['nama'] ?? ''); ?>" 
                                        data-phone="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                        class="appearance-none w-5 h-5 rounded border border-[#30363D] bg-[#0D1117] checked:bg-[#00D67E] checked:border-[#00D67E]"
                                        style="background-size: 100%; background-repeat: no-repeat; background-position: center;">
                                    <span class="text-white text-sm">Gunakan informasi yang sama dengan data pada halaman profil</span>
                                    
                                    <style>
                                        #use-profile-info:checked {
                                            background-image: url("data:image/svg+xml,%3csvg viewBox='0 0 16 16' fill='white' xmlns='http://www.w3.org/2000/svg'%3e%3cpath d='M12.207 4.793a1 1 0 010 1.414l-5 5a1 1 0 01-1.414 0l-2-2a1 1 0 011.414-1.414L6.5 9.086l4.293-4.293a1 1 0 011.414 0z'/%3e%3c/svg%3e");
                                        }
                                    </style>
                                </label>
                                
                                <!-- Address -->
                                <div>
                                    <label class="block text-gray-400 text-sm mb-2">Alamat Lengkap *</label>
                                    <textarea id="address-alamat" name="alamat" required rows="2" class="form-input resize-none" placeholder="Nama jalan, nomor rumah, RT/RW, dll"></textarea>
                                </div>
                                
                                <!-- Province, City, District - Cascading Dropdowns -->
                                <!-- Regions Vertical Stack -->
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Negara</label>
                                        <input type="text" value="Indonesia" disabled class="form-input bg-[#21262d] text-gray-500 cursor-not-allowed border-[#30363D] w-full">
                                    </div>
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Provinsi *</label>
                                        <select id="address-provinsi" name="provinsi" required class="form-input w-full" onchange="loadCities(this.value)">
                                            <option value="">Pilih Provinsi</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Kota/Kabupaten *</label>
                                        <select id="address-kota" name="kota" required class="form-input w-full" onchange="loadDistricts(this.value)" disabled>
                                            <option value="">Pilih Kota/Kabupaten</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Kecamatan</label>
                                        <select id="address-kecamatan" name="kecamatan" class="form-input w-full" disabled onchange="loadKelurahan(this.value)">
                                            <option value="">Pilih Kecamatan</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Kelurahan</label>
                                        <select id="address-kelurahan" name="kelurahan" class="form-input w-full" disabled onchange="setPostalCode(this)">
                                            <option value="">Pilih Kelurahan</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-gray-400 text-sm mb-2">Kode Pos</label>
                                        <select id="address-kodepos" name="kode_pos" class="form-input w-full" disabled>
                                            <option value="">Pilih Kelurahan Dulu</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Notes -->
                                <div>
                                    <label class="block text-gray-400 text-sm mb-2">Catatan (Opsional)</label>
                                    <input type="text" id="address-catatan" name="catatan" class="form-input w-full" placeholder="Patokan, warna rumah, dll">
                                </div>
                                
                                <!-- Map with Overlay -->
                                <div>
                                    <label class="block text-gray-400 text-sm mb-2">Titik Alamat</label>
                                    <div class="relative">
                                        <!-- Map Container -->
                                        <div id="address-map" class="h-64 rounded-lg border border-[#30363D] bg-[#0D1117]"></div>
                                        
                                        <!-- Overlay (shown when address not filled) -->
                                        <div id="map-overlay" class="absolute inset-0 rounded-lg flex flex-col items-center justify-center gap-3" style="background: rgba(13,17,23,0.75); backdrop-filter: blur(4px); z-index: 1000;">
                                            <p class="text-white text-sm">Silakan isi alamat lengkap terlebih dahulu</p>
                                            <button type="button" id="btn-pinpoint" disabled onclick="enableMapPinpoint()" class="flex items-center gap-2 px-8 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-700 text-sm cursor-not-allowed opacity-70">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="currentColor"/><path stroke-width="2" d="M12 2v4m0 12v4M2 12h4m12 0h4"/></svg>
                                                <span>Tentukan Pinpoint Lokasi</span>
                                            </button>
                                        </div>
                                        
                                        <input type="hidden" id="address-lat" name="latitude">
                                        <input type="hidden" id="address-lng" name="longitude">
                                    </div>
                                    <p class="text-gray-500 text-xs mt-1 flex items-center gap-1">
                                        <i class="fas fa-info-circle"></i>
                                        Pastikan titik pinpoint sudah sesuai
                                    </p>
                                </div>
                                
                                <!-- Primary Checkbox -->
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input type="checkbox" id="address-primary" name="is_primary" 
                                        class="appearance-none w-5 h-5 rounded border border-[#30363D] bg-[#0D1117] checked:bg-[#00D67E] checked:border-[#00D67E]"
                                        style="background-size: 100%; background-repeat: no-repeat; background-position: center;">
                                    <span class="text-white">Jadikan Alamat Utama</span>
                                    
                                    <style>
                                        #address-primary:checked {
                                            background-image: url("data:image/svg+xml,%3csvg viewBox='0 0 16 16' fill='white' xmlns='http://www.w3.org/2000/svg'%3e%3cpath d='M12.207 4.793a1 1 0 010 1.414l-5 5a1 1 0 01-1.414 0l-2-2a1 1 0 011.414-1.414L6.5 9.086l4.293-4.293a1 1 0 011.414 0z'/%3e%3c/svg%3e");
                                        }
                                    </style>
                                </label>
                                
                                <!-- Actions -->
                                <div class="flex justify-end gap-3 pt-4 border-t border-[#30363D]">
                                    <button type="button" onclick="closeAddressModal()" class="px-6 py-2 border border-[#30363D] rounded-lg text-gray-400 hover:text-white transition">Batal</button>
                                    <button type="submit" class="px-6 py-2 bg-[#00D67E] hover:bg-[#00C271] text-white rounded-lg font-bold transition">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>



                <?php if ($tab === 'vouchers'): ?>
                    <!-- VOUCHERS TAB -->
                    <div class="bg-[#161B22] rounded-xl p-8 border border-[#30363D]">
                        <h2 class="text-2xl font-bold text-white mb-6">Voucher Saya</h2>
                        <div class="text-center py-16">
                            <div class="w-20 h-20 mx-auto bg-[#00D67E]/10 rounded-full flex items-center justify-center mb-6">
                                <i class="fas fa-ticket text-4xl text-[#00D67E]"></i>
                            </div>
                            <h3 class="text-xl font-bold text-white mb-2">Belum Ada Voucher</h3>
                            <p class="text-gray-400 max-w-md mx-auto">Voucher yang Anda klaim akan muncul di sini. Gunakan voucher saat checkout untuk mendapatkan diskon.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'reviews'): ?>
                    <!-- REVIEWS TAB -->
                    <div class="bg-[#161B22] rounded-xl p-8 border border-[#30363D]">
                        <h2 class="text-2xl font-bold text-white mb-6">Ulasan Saya</h2>
                        <div class="text-center py-16">
                            <div class="w-20 h-20 mx-auto bg-[#00D67E]/10 rounded-full flex items-center justify-center mb-6">
                                <i class="fas fa-star text-4xl text-[#00D67E]"></i>
                            </div>
                            <h3 class="text-xl font-bold text-white mb-2">Belum Ada Ulasan</h3>
                            <p class="text-gray-400 max-w-md mx-auto">Anda belum memberikan ulasan untuk produk yang dibeli. Ulasan membantu pembeli lain!</p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'complaints'): ?>
                    <!-- COMPLAINTS TAB -->
                    <div class="bg-[#161B22] rounded-xl p-8 border border-[#30363D]">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-2xl font-bold text-white">Komplain</h2>
                            <button class="px-4 py-2 bg-[#00D67E] hover:bg-[#00C271] text-white rounded-lg font-medium transition flex items-center gap-2">
                                <i class="fas fa-plus"></i> Buat Komplain
                            </button>
                        </div>
                        <div class="text-center py-16">
                            <div class="w-20 h-20 mx-auto bg-[#00D67E]/10 rounded-full flex items-center justify-center mb-6">
                                <i class="fas fa-headset text-4xl text-[#00D67E]"></i>
                            </div>
                            <h3 class="text-xl font-bold text-white mb-2">Tidak Ada Komplain</h3>
                            <p class="text-gray-400 max-w-md mx-auto">Belum ada komplain yang diajukan. Jika ada masalah dengan pesanan, silakan buat komplain baru.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'returns'): ?>
                    <!-- RETURNS TAB -->
                    <div class="bg-[#161B22] rounded-xl p-8 border border-[#30363D]">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-2xl font-bold text-white">Pengembalian Produk</h2>
                            <button class="px-4 py-2 bg-[#00D67E] hover:bg-[#00C271] text-white rounded-lg font-medium transition flex items-center gap-2">
                                <i class="fas fa-plus"></i> Ajukan Pengembalian
                            </button>
                        </div>
                        <div class="text-center py-16">
                            <div class="w-20 h-20 mx-auto bg-[#00D67E]/10 rounded-full flex items-center justify-center mb-6">
                                <i class="fas fa-rotate-left text-4xl text-[#00D67E]"></i>
                            </div>
                            <h3 class="text-xl font-bold text-white mb-2">Tidak Ada Pengembalian</h3>
                            <p class="text-gray-400 max-w-md mx-auto">Belum ada pengajuan pengembalian produk. Anda dapat mengajukan pengembalian dalam 7 hari setelah barang diterima.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'password'): ?>
                    <!-- PASSWORD TAB -->
                    <div class="bg-[#161B22] rounded-xl p-8 border border-[#30363D]">
                        <h2 class="text-2xl font-bold text-white mb-6">Atur Kata Sandi</h2>
                        <form method="POST" action="?tab=password" class="max-w-md">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-gray-400 text-sm mb-2">Kata Sandi Saat Ini</label>
                                    <input type="password" name="current_password" class="form-input" placeholder="Masukkan kata sandi saat ini">
                                </div>
                                <div>
                                    <label class="block text-gray-400 text-sm mb-2">Kata Sandi Baru</label>
                                    <input type="password" name="new_password" class="form-input" placeholder="Minimal 8 karakter">
                                </div>
                                <div>
                                    <label class="block text-gray-400 text-sm mb-2">Konfirmasi Kata Sandi Baru</label>
                                    <input type="password" name="confirm_password" class="form-input" placeholder="Ulangi kata sandi baru">
                                </div>
                            </div>
                            <button type="submit" name="change_password" class="mt-6 w-full py-3 bg-[#00D67E] hover:bg-[#00C271] text-white font-bold rounded-lg transition">
                                Simpan Kata Sandi
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

<script>
// Avatar Preview
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('avatar-preview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// =====================
// WISHLIST FUNCTIONS
// =====================
const currentTab = '<?= $tab ?>';

if (currentTab === 'wishlist') {
    document.addEventListener('DOMContentLoaded', loadWishlist);
}

async function loadWishlist() {
    const container = document.getElementById('wishlist-container');
    try {
        const response = await fetch('api/wishlist.php');
        const data = await response.json();
        
        if (data.success && data.items.length > 0) {
            container.innerHTML = data.items.map(item => `
                <div class="bg-[#161B22] rounded-xl border border-[#30363D] overflow-hidden group">
                    <a href="product/${item.slug}" class="block">
                        <div class="h-48 bg-[#0D1117] flex items-center justify-center p-4">
                            <img src="${item.image_url || 'assets/images/placeholder.png'}" alt="${item.nama_produk}" class="max-h-full object-contain group-hover:scale-105 transition-transform">
                        </div>
                    </a>
                    <div class="p-4">
                        <a href="product/${item.slug}" class="text-white font-bold hover:text-[#00D67E] transition line-clamp-2 mb-2">${item.nama_produk}</a>
                        <div class="flex items-center gap-2 mb-3">
                            ${item.harga_diskon > 0 ? `
                                <span class="text-gray-500 line-through text-sm">Rp ${item.harga.toLocaleString('id-ID')}</span>
                                <span class="text-[#00D67E] font-bold">Rp ${Math.round(item.harga_final).toLocaleString('id-ID')}</span>
                            ` : `
                                <span class="text-[#00D67E] font-bold">Rp ${item.harga.toLocaleString('id-ID')}</span>
                            `}
                        </div>
                        <div class="flex gap-2">
                            <button onclick="removeFromWishlist(${item.product_id})" class="flex-1 py-2 border border-red-500/50 text-red-400 rounded-lg text-sm hover:bg-red-500/10 transition">
                                <i class="fas fa-trash-alt mr-1"></i> Hapus
                            </button>
                            <button onclick="addToCartFromWishlist(${item.product_id})" class="flex-1 py-2 bg-[#00D67E] text-white rounded-lg text-sm font-medium hover:bg-[#00C271] transition">
                                <i class="fas fa-cart-plus mr-1"></i> Keranjang
                            </button>
                        </div>
                    </div>
                </div>
            `).join('');
        } else {
            container.innerHTML = `
                <div class="col-span-full text-center py-12 bg-[#161B22] rounded-xl border border-[#30363D]">
                    <i class="fas fa-heart text-4xl text-gray-600 mb-4"></i>
                    <p class="text-gray-400 mb-2">Wishlist kosong</p>
                    <a href="produk" class="text-[#00D67E] hover:underline">Mulai Belanja</a>
                </div>
            `;
        }
    } catch (e) {
        container.innerHTML = '<div class="col-span-full text-red-400 text-center py-8">Gagal memuat wishlist</div>';
    }
}

async function removeFromWishlist(productId) {
    if (!confirm('Hapus dari wishlist?')) return;
    const response = await fetch('api/wishlist.php', {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ product_id: productId })
    });
    if ((await response.json()).success) loadWishlist();
}

async function addToCartFromWishlist(productId) {
    const response = await fetch('api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ product_id: productId, qty: 1 })
    });
    if ((await response.json()).success) {
        alert('Ditambahkan ke keranjang!');
        if (typeof updateCartCount === 'function') updateCartCount();
    }
}

// =====================
// ADDRESS FUNCTIONS
// =====================
let addressMap = null;
let addressMarker = null;

if (currentTab === 'address') {
    document.addEventListener('DOMContentLoaded', loadAddresses);
}

async function loadAddresses() {
    const container = document.getElementById('address-container');
    try {
        const response = await fetch('api/address.php');
        const data = await response.json();
        
        if (data.success && data.addresses.length > 0) {
            container.innerHTML = data.addresses.map(addr => `
                <div class="bg-[#161B22] rounded-xl border border-[#30363D] p-6 ${addr.is_primary ? 'ring-2 ring-[#00D67E]' : ''}">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex items-center gap-2">
                            <span class="text-white font-bold">${addr.label || 'Alamat'}</span>
                            ${addr.is_primary ? '<span class="text-xs bg-[#00D67E] text-white px-2 py-0.5 rounded">Utama</span>' : ''}
                        </div>
                        <div class="flex gap-2">
                            <button onclick="editAddress(${addr.address_id})" class="text-gray-400 hover:text-white text-sm"><i class="fas fa-edit"></i></button>
                            <button onclick="deleteAddress(${addr.address_id})" class="text-gray-400 hover:text-red-400 text-sm"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                    <p class="text-white font-medium">${addr.nama_penerima || '-'}</p>
                    <p class="text-gray-400 text-sm mb-1">${addr.no_telepon || '-'}</p>
                    <p class="text-gray-300 text-sm">${addr.alamat}</p>
                    <p class="text-gray-500 text-xs mt-1">${[addr.kecamatan, addr.kota, addr.provinsi, addr.kode_pos].filter(Boolean).join(', ')}</p>
                    ${!addr.is_primary ? `<button onclick="setPrimaryAddress(${addr.address_id})" class="mt-3 text-[#00D67E] text-sm hover:underline">Jadikan Utama</button>` : ''}
                </div>
            `).join('');
        } else {
            container.innerHTML = `
                <div class="text-center py-12 bg-[#161B22] rounded-xl border border-[#30363D]">
                    <i class="fas fa-map-marker-alt text-4xl text-gray-600 mb-4"></i>
                    <p class="text-gray-400 mb-2">Belum ada alamat tersimpan</p>
                    <button onclick="openAddressModal()" class="text-[#00D67E] hover:underline">Tambah Alamat Pertama</button>
                </div>
            `;
        }
    } catch (e) {
        container.innerHTML = '<div class="text-red-400 text-center py-8">Gagal memuat alamat</div>';
    }
}

function openAddressModal(addressId = null) {
    const modal = document.getElementById('address-modal');
    const form = document.getElementById('address-form');
    const title = document.getElementById('modal-title');
    
    form.reset();
    document.getElementById('address-id').value = '';
    title.textContent = addressId ? 'Edit Alamat' : 'Tambah Alamat Baru';
    
    // Reset dropdowns
    const kotaSelect = document.getElementById('address-kota');
    const kecSelect = document.getElementById('address-kecamatan');
    kotaSelect.innerHTML = '<option value="">Pilih Kota/Kabupaten</option>';
    kotaSelect.disabled = true;
    kecSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
    kecSelect.disabled = true;
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    
    // Load provinces
    loadProvinces();
    
    // Initialize map after modal is visible
    setTimeout(initAddressMap, 100);
    
    if (addressId) {
        // Load address data for editing
        loadAddressForEdit(addressId);
    }
}

// Cascading Dropdown Functions
async function loadProvinces() {
    const provSelect = document.getElementById('address-provinsi');
    try {
        const response = await fetch('api/regions.php?action=provinces');
        const data = await response.json();
        if (data.success) {
            provSelect.innerHTML = '<option value="">Pilih Provinsi</option>' + 
                data.data.map(p => `<option value="${p.id}" data-name="${p.name}">${p.name}</option>`).join('');
        }
    } catch (e) {
        console.error('Failed to load provinces:', e);
    }
}

async function loadCities(provinceId) {
    const kotaSelect = document.getElementById('address-kota');
    const kecSelect = document.getElementById('address-kecamatan');
    
    // Reset kota and kecamatan
    kotaSelect.innerHTML = '<option value="">Memuat...</option>';
    kotaSelect.disabled = true;
    kecSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
    kecSelect.disabled = true;
    
    if (!provinceId) {
        kotaSelect.innerHTML = '<option value="">Pilih Kota/Kabupaten</option>';
        return;
    }
    
    try {
        const response = await fetch(`api/regions.php?action=cities&province_id=${provinceId}`);
        const data = await response.json();
        if (data.success && data.data.length > 0) {
            kotaSelect.innerHTML = '<option value="">Pilih Kota/Kabupaten</option>' + 
                data.data.map(c => `<option value="${c.id}" data-name="${c.name}">${c.name}</option>`).join('');
            kotaSelect.disabled = false;
        } else {
            kotaSelect.innerHTML = '<option value="">Tidak ada data</option>';
        }
    } catch (e) {
        kotaSelect.innerHTML = '<option value="">Gagal memuat</option>';
        console.error('Failed to load cities:', e);
    }
}

async function loadDistricts(cityId) {
    const kecSelect = document.getElementById('address-kecamatan');
    
    kecSelect.innerHTML = '<option value="">Memuat...</option>';
    kecSelect.disabled = true;
    
    if (!cityId) {
        kecSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
        return;
    }
    
    try {
        const response = await fetch(`api/regions.php?action=districts&city_id=${cityId}`);
        const data = await response.json();
        if (data.success && data.data.length > 0) {
            kecSelect.innerHTML = '<option value="">Pilih Kecamatan</option>' + 
                data.data.map(d => `<option value="${d.id}" data-name="${d.name}">${d.name}</option>`).join('');
            kecSelect.disabled = false;
        } else {
            kecSelect.innerHTML = '<option value="">Tidak ada data</option>';
        }
    } catch (e) {
        kecSelect.innerHTML = '<option value="">Gagal memuat</option>';
        console.error('Failed to load districts:', e);
    }
}

async function loadKelurahan(districtId) {
    const kelSelect = document.getElementById('address-kelurahan');
    const kodePosSelect = document.getElementById('address-kodepos');
    
    kelSelect.innerHTML = '<option value="">Memuat...</option>';
    kelSelect.disabled = true;
    kodePosSelect.innerHTML = '<option value="">Pilih Kelurahan Dulu</option>';
    kodePosSelect.disabled = true;
    
    if (!districtId) {
        kelSelect.innerHTML = '<option value="">Pilih Kelurahan</option>';
        return;
    }
    
    try {
        const response = await fetch(`api/regions.php?action=kelurahan&district_id=${districtId}`);
        const data = await response.json();
        if (data.success && data.data.length > 0) {
            kelSelect.innerHTML = '<option value="">Pilih Kelurahan</option>' + 
                data.data.map(k => `<option value="${k.id}" data-name="${k.name}" data-postal="${k.postal_code || ''}">${k.name}</option>`).join('');
            kelSelect.disabled = false;
        } else {
            kelSelect.innerHTML = '<option value="">Tidak ada data</option>';
        }
    } catch (e) {
        kelSelect.innerHTML = '<option value="">Gagal memuat</option>';
        console.error('Failed to load kelurahan:', e);
    }
}

function setPostalCode(selectElement) {
    const selectedOption = selectElement.options[selectElement.selectedIndex];
    const postalCode = selectedOption.dataset.postal || '';
    const kodePosSelect = document.getElementById('address-kodepos');
    
    if (postalCode) {
        kodePosSelect.innerHTML = `<option value="${postalCode}" selected>${postalCode}</option>`;
        kodePosSelect.disabled = false;
    } else {
        kodePosSelect.innerHTML = '<option value="">Tidak tersedia</option>';
        kodePosSelect.disabled = true;
    }
}

function closeAddressModal() {
    document.getElementById('address-modal').classList.add('hidden');
    document.getElementById('address-modal').classList.remove('flex');
}

async function loadAddressForEdit(addressId) {
    const response = await fetch('api/address.php');
    const data = await response.json();
    const addr = data.addresses.find(a => a.address_id == addressId);
    if (addr) {
        document.getElementById('address-id').value = addr.address_id;
        document.getElementById('address-label').value = addr.label || 'Rumah';
        document.getElementById('address-nama').value = addr.nama_penerima || '';
        document.getElementById('address-phone').value = addr.no_telepon || '';
        document.getElementById('address-alamat').value = addr.alamat || '';
        document.getElementById('address-provinsi').value = addr.provinsi || '';
        document.getElementById('address-kota').value = addr.kota || '';
        document.getElementById('address-kecamatan').value = addr.kecamatan || '';
        document.getElementById('address-kodepos').value = addr.kode_pos || '';
        document.getElementById('address-catatan').value = addr.catatan || '';
        document.getElementById('address-primary').checked = addr.is_primary == 1;
        document.getElementById('address-lat').value = addr.latitude || '';
        document.getElementById('address-lng').value = addr.longitude || '';
        
        if (addr.latitude && addr.longitude && addressMap) {
            const latlng = [parseFloat(addr.latitude), parseFloat(addr.longitude)];
            addressMap.setView(latlng, 15);
            if (addressMarker) addressMarker.setLatLng(latlng);
            else addressMarker = L.marker(latlng).addTo(addressMap);
        }
    }
}

function editAddress(addressId) {
    openAddressModal(addressId);
}

async function deleteAddress(addressId) {
    if (!confirm('Hapus alamat ini?')) return;
    const response = await fetch('api/address.php', {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ address_id: addressId })
    });
    if ((await response.json()).success) loadAddresses();
}

async function setPrimaryAddress(addressId) {
    const response = await fetch('api/address.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ address_id: addressId, is_primary: true })
    });
    if ((await response.json()).success) loadAddresses();
}

// Address Form Submit
document.getElementById('address-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    
    // Convert Region IDs to Names for storage
    const provSelect = document.getElementById('address-provinsi');
    const kotaSelect = document.getElementById('address-kota');
    const kecSelect = document.getElementById('address-kecamatan');

    if (provSelect.selectedIndex > 0) {
        data.provinsi = provSelect.options[provSelect.selectedIndex].getAttribute('data-name') || provSelect.options[provSelect.selectedIndex].text;
    }
    if (kotaSelect.selectedIndex > 0) {
        data.kota = kotaSelect.options[kotaSelect.selectedIndex].getAttribute('data-name') || kotaSelect.options[kotaSelect.selectedIndex].text;
    }
    if (kecSelect.selectedIndex > 0) {
        data.kecamatan = kecSelect.options[kecSelect.selectedIndex].getAttribute('data-name') || kecSelect.options[kecSelect.selectedIndex].text;
    }

    data.is_primary = document.getElementById('address-primary').checked;
    
    const method = data.address_id ? 'PUT' : 'POST';
    const response = await fetch('api/address.php', {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    
    const result = await response.json();
    if (result.success) {
        closeAddressModal();
        loadAddresses();
    } else {
        alert(result.message || 'Gagal menyimpan alamat');
    }
});

// Toggle Profile Info
function toggleProfileInfo(checkbox) {
    const nameInput = document.getElementById('address-nama');
    const phoneInput = document.getElementById('address-phone');
    
    if (checkbox.checked) {
        nameInput.value = checkbox.getAttribute('data-name');
        
        let phone = checkbox.getAttribute('data-phone');
        // Strip common prefixes to match +62 UI
        if (phone.startsWith('0')) phone = phone.substring(1);
        else if (phone.startsWith('62')) phone = phone.substring(2);
        else if (phone.startsWith('+62')) phone = phone.substring(3);
        
        phoneInput.value = phone;
    } else {
        nameInput.value = '';
        phoneInput.value = '';
    }
}

// Initialize Leaflet Map
function initAddressMap() {
    const mapContainer = document.getElementById('address-map');
    if (!mapContainer || addressMap) return;
    
    // Default to Jakarta
    addressMap = L.map('address-map').setView([-6.2088, 106.8456], 12);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap'
    }).addTo(addressMap);
    
    // Click to add marker
    addressMap.on('click', function(e) {
        const { lat, lng } = e.latlng;
        document.getElementById('address-lat').value = lat.toFixed(8);
        document.getElementById('address-lng').value = lng.toFixed(8);
        
        if (addressMarker) {
            addressMarker.setLatLng(e.latlng);
        } else {
            addressMarker = L.marker(e.latlng).addTo(addressMap);
        }
    });
    
    // Invalidate size after modal animation
    setTimeout(() => addressMap.invalidateSize(), 200);
}

// Check if address fields are filled
function checkAddressFilled() {
    const alamat = document.getElementById('address-alamat')?.value.trim();
    const provinsi = document.getElementById('address-provinsi')?.value;
    const kota = document.getElementById('address-kota')?.value;
    
    const btn = document.getElementById('btn-pinpoint');
    if (alamat && provinsi && kota) {
        btn.disabled = false;
        btn.classList.remove('cursor-not-allowed', 'opacity-70');
        btn.classList.add('cursor-pointer', 'hover:bg-gray-50');
    } else {
        btn.disabled = true;
        btn.classList.add('cursor-not-allowed', 'opacity-70');
        btn.classList.remove('cursor-pointer', 'hover:bg-gray-50');
    }
}

// Enable map pinpoint (remove overlay)
function enableMapPinpoint() {
    const overlay = document.getElementById('map-overlay');
    if (overlay) {
        overlay.style.display = 'none';
    }
    // Reinitialize map size
    if (addressMap) {
        setTimeout(() => addressMap.invalidateSize(), 100);
    }
}

// Add event listeners for address field changes
document.getElementById('address-alamat')?.addEventListener('input', checkAddressFilled);
document.getElementById('address-provinsi')?.addEventListener('change', checkAddressFilled);
document.getElementById('address-kota')?.addEventListener('change', checkAddressFilled);
</script>

<script>
const reviewModalHtml = `
<!-- Review Modal -->
<div id="review-modal" class="fixed inset-0 bg-black/60 z-50 hidden items-center justify-center p-4 backdrop-blur-sm">
    <div class="bg-[#161B22] rounded-xl border border-[#30363D] w-full max-w-md animate-[fadeIn_0.2s_ease-out]">
        <div class="p-6 border-b border-[#30363D] flex justify-between items-center">
            <h3 class="text-lg font-bold text-white">Beri Ulasan</h3>
            <button onclick="document.getElementById('review-modal').classList.remove('flex'); document.getElementById('review-modal').classList.add('hidden');" class="text-gray-400 hover:text-white">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form id="review-form" class="p-6 space-y-4">
            <input type="hidden" id="review-order-id" name="order_id">
            <input type="hidden" id="review-product-id" name="product_id">
            
            <div class="flex justify-center gap-2 mb-4">
                <?php for($i=1; $i<=5; $i++): ?>
                <button type="button" onclick="setRating(<?= $i ?>)" class="text-3xl text-gray-600 hover:text-yellow-400 transition transform hover:scale-110 star-btn" data-value="<?= $i ?>">
                    <i class="fas fa-star"></i>
                </button>
                <?php endfor; ?>
                <input type="hidden" name="rating" id="rating-input" required>
            </div>
            
            <div>
                <label class="block text-gray-400 text-sm mb-2">Produk yang diulas</label>
                <select id="review-product-select" name="product_id_select" class="form-input w-full">
                    <option value="">Pilih Produk...</option>
                </select>
            </div>

            <div>
                <label class="block text-gray-400 text-sm mb-2">Ulasan Anda</label>
                <textarea name="comment" rows="4" class="form-input resize-none" placeholder="Ceritakan pengalaman Anda menggunakan produk ini..." required></textarea>
            </div>
            
            <button type="submit" class="w-full py-3 bg-[#00D67E] hover:bg-[#00C271] text-white rounded-lg font-bold transition shadow-lg shadow-[#00D67E]/20">
                Kirim Ulasan
            </button>
        </form>
    </div>
</div>
`;
document.body.insertAdjacentHTML('beforeend', reviewModalHtml);

async function completeOrder(orderId) {
    if (!confirm('Apakah Anda yakin pesanan sudah diterima dengan baik? Status akan berubah menjadi Selesai.')) return;
    
    try {
        const response = await fetch('api/order-status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: orderId, action: 'complete' })
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Pesanan selesai! Terima kasih.');
            location.reload();
        } else {
            alert('Gagal memperbarui status: ' + result.message);
        }
    } catch (e) {
        alert('Terjadi kesalahan koneksi.');
    }
}

let currentReviewRating = 0;
function setRating(val) {
    currentReviewRating = val;
    document.getElementById('rating-input').value = val;
    document.querySelectorAll('.star-btn').forEach(btn => {
        const btnVal = parseInt(btn.getAttribute('data-value'));
        if (btnVal <= val) {
            btn.classList.add('text-yellow-400');
            btn.classList.remove('text-gray-600');
        } else {
            btn.classList.remove('text-yellow-400');
            btn.classList.add('text-gray-600');
        }
    });
}

function openReviewModal(orderId, productId) {
    document.getElementById('review-order-id').value = orderId;
    const modal = document.getElementById('review-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    
    // Fetch products for this order to populate select
    const select = document.getElementById('review-product-select');
    select.innerHTML = '<option>Memuat produk...</option>';
    
    fetch('api/order-products.php?order_id=' + orderId)
        .then(res => res.json())
        .then(data => {
            select.innerHTML = '';
            data.products.forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.product_id;
                opt.text = p.nama_produk;
                select.appendChild(opt);
            });
            if (productId && productId !== 'null') {
                 select.value = productId;
            }
        });
        
    setRating(0);
}

document.addEventListener('click', async function(e) {
    if(e.target && e.target.closest('#review-form')) {
         // delegate listener
    }
});
// Attach to document body for dynamic form
document.body.addEventListener('submit', async function(e) {
    if (e.target.id === 'review-form') {
        e.preventDefault();
        if (!currentReviewRating) {
            alert('Silakan berikan rating bintang.');
            return;
        }
        
        const formData = new FormData(e.target);
        const selectedProduct = document.getElementById('review-product-select').value;
        if (!selectedProduct) {
             alert('Pilih produk yang ingin diulas.');
             return;
        }
        formData.set('product_id', selectedProduct);

        try {
            const response = await fetch('api/submit-review.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            
            if (result.success) {
                alert('Terima kasih atas ulasan Anda!');
                location.reload();
            } else {
                alert(result.message || 'Gagal mengirim ulasan');
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    }
});
</script>
</body>
</html>

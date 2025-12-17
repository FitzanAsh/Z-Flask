<?php
session_start();
require_once '../../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ../../login');
    exit;
}

$admin_name = $_SESSION['admin_name'];
$initial = strtoupper(substr($admin_name, 0, 1));

$conn = getDBConnection();

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header('Location: index.php');
    exit;
}

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE orders SET order_status = ?, updated_at = NOW() WHERE order_id = ?");
    $stmt->bind_param("si", $new_status, $order_id);
    $stmt->execute();
    $stmt->close();
    header("Location: view.php?id=$order_id&success=1");
    exit;
}

// Handle Payment Verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_payment'])) {
    $payment_status = $_POST['payment_status'];
    
    $stmt = $conn->prepare("UPDATE orders SET payment_status = ?, updated_at = NOW() WHERE order_id = ?");
    $stmt->bind_param("si", $payment_status, $order_id);
    $stmt->execute();
    $stmt->close();
    
    // If payment is confirmed, also update order status to 'dikemas' (Packing)
    if ($payment_status === 'paid') {
        $conn->query("UPDATE orders SET order_status = 'dikemas' WHERE order_id = $order_id");
    }
    
    header("Location: view.php?id=$order_id&payment_updated=1");
    exit;
}

// Get Order Details
$stmt = $conn->prepare("SELECT o.*, u.nama, u.email, u.phone, 
                        ua.alamat, ua.provinsi, ua.kota, ua.kecamatan, ua.kode_pos
                        FROM orders o 
                        JOIN users u ON o.user_id = u.user_id 
                        LEFT JOIN user_addresses ua ON o.alamat_pengiriman = ua.address_id
                        WHERE o.order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Construct address string
$full_address = $order['alamat'];
if ($order['kecamatan']) $full_address .= ", " . $order['kecamatan'];
if ($order['kota']) $full_address .= ", " . $order['kota'];
if ($order['provinsi']) $full_address .= ", " . $order['provinsi'];
if ($order['kode_pos']) $full_address .= " " . $order['kode_pos'];

$order['address_string'] = $full_address ?: '-';

// Set defaults for new fields if they don't exist
$order['payment_status'] = $order['payment_status'] ?? 'pending';
$order['payment_proof'] = $order['payment_proof'] ?? null;
$order['metode_pembayaran'] = $order['metode_pembayaran'] ?? '-';

if (!$order) {
    header('Location: index.php');
    exit;
}

// Get Order Items
$stmt = $conn->prepare("SELECT oi.*, p.nama_produk, p.product_id, 
                        (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as image_url
                        FROM order_items oi 
                        JOIN products p ON oi.product_id = p.product_id 
                        WHERE oi.order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?= $order_id ?> - Z-Flask Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="bg-[#0D1117] text-gray-300 font-sans antialiased overflow-hidden">

    <div class="flex h-screen">
        
        <!-- [--- SIDEBAR ---] -->
        <aside class="w-64 bg-[#161B22] border-r border-[#30363D] flex flex-col transition-all duration-300">
            <!-- Logo -->
            <div class="p-6 border-b border-[#30363D] flex items-center gap-3">
                <img src="../../assets/images/Logo_Z-Flask (Icon).png" alt="Z-Flask Logo" class="w-8 h-8">
                <h1 class="text-xl font-bold text-white tracking-wide">Z-FLASK <span class="text-[#00D67E]">Admin</span></h1>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto py-6 px-3 space-y-2">
                <a href="../dashboard.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-lg transition-all group">
                    <i class="fas fa-th-large w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Dashboard</span>
                </a>
                
                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mt-6 mb-2">Manajemen</p>
                
                <a href="../products/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-lg transition-all group">
                    <i class="fas fa-box w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Produk</span>
                </a>
                <a href="index.php" class="flex items-center gap-3 px-4 py-3 bg-[#00D67E]/10 text-[#00D67E] rounded-lg border border-[#00D67E]/20 transition-all">
                    <i class="fas fa-shopping-cart w-5"></i>
                    <span class="font-semibold">Pesanan</span>
                </a>
                <a href="../users/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-lg transition-all group">
                    <i class="fas fa-users w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Pengguna</span>
                </a>
                <a href="../promos/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-lg transition-all group">
                    <i class="fas fa-ticket-alt w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Promo</span>
                </a>

                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mt-6 mb-2">Akun</p>

                <a href="../settings/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-lg transition-all group">
                    <i class="fas fa-cog w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Pengaturan</span>
                </a>
            </nav>

            <!-- User Profile (Bottom Sidebar) -->
            <div class="p-4 border-t border-[#30363D]">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#00D67E] to-[#00a35e] flex items-center justify-center text-[#0D1117] font-bold text-lg">
                        <?= $initial ?>
                    </div>
                    <div class="overflow-hidden">
                        <h4 class="text-sm font-bold text-white truncate"><?= htmlspecialchars($admin_name) ?></h4>
                        <p class="text-xs text-gray-500 truncate">Admin</p>
                    </div>
                </div>
                <a href="../logout.php" class="flex items-center justify-center gap-2 w-full py-2 bg-[#21262D] hover:bg-[#ff4444] text-gray-300 hover:text-white rounded-lg transition-all text-sm font-medium border border-[#30363D] hover:border-[#ff4444]">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </aside>

        <!-- [--- MAIN CONTENT ---] -->
        <main class="flex-1 flex flex-col h-full overflow-hidden relative">
            
            <!-- Top Header -->
            <header class="h-16 bg-[#0D1117]/50 backdrop-blur-md border-b border-[#30363D] flex items-center justify-between px-8 sticky top-0 z-20">
                <div class="flex items-center gap-4">
                    <a href="index.php" class="text-gray-400 hover:text-white transition"><i class="fas fa-arrow-left"></i></a>
                    <h2 class="text-xl font-bold text-white">Detail Pesanan #<?= $order['kode_order'] ?></h2>
                    <?php
                    $status_colors = [
                        'diproses' => 'bg-yellow-500/10 text-yellow-500 border-yellow-500/20',
                        'dikemas' => 'bg-blue-500/10 text-blue-500 border-blue-500/20',
                        'dikirim' => 'bg-purple-500/10 text-purple-500 border-purple-500/20',
                        'selesai' => 'bg-[#00D67E]/10 text-[#00D67E] border-[#00D67E]/20',
                        'dibatalkan' => 'bg-red-500/10 text-red-500 border-red-500/20',
                    ];
                    $color_class = $status_colors[$order['order_status']] ?? 'bg-gray-500/10 text-gray-500 border-gray-500/20';
                    ?>
                    <span class="px-3 py-1 rounded-full border text-xs font-bold uppercase <?= $color_class ?>"><?= $order['order_status'] ?></span>
                </div>
            </header>

            <!-- Scrollable Content -->
            <div class="flex-1 overflow-y-auto p-8">

                <?php if (isset($_GET['success'])): ?>
                <div class="bg-[#00D67E]/10 border border-[#00D67E]/20 text-[#00D67E] p-4 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fas fa-check-circle"></i>
                    <span>Status pesanan berhasil diperbarui.</span>
                </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    
                    <!-- Left Column: Items -->
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-[#161B22] rounded-xl border border-[#30363D] overflow-hidden">
                            <div class="p-4 border-b border-[#30363D] font-bold text-white">Item Pesanan</div>
                            <div class="divide-y divide-[#30363D]">
                                <?php foreach ($items as $item): ?>
                                <div class="p-4 flex items-center gap-4">
                                    <div class="w-16 h-16 bg-[#0D1117] rounded-lg border border-[#30363D] flex items-center justify-center overflow-hidden">
                                        <?php if (!empty($item['image_url'])): ?>
                                        <img src="../../<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['nama_produk']) ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                        <i class="fas fa-image text-gray-600"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-1">
                                        <h4 class="font-bold text-white"><?= htmlspecialchars($item['nama_produk']) ?></h4>
                                        <p class="text-sm text-gray-500"><?= $item['qty'] ?> x Rp <?= number_format($item['harga'], 0, ',', '.') ?></p>
                                    </div>
                                    <div class="font-bold text-white">
                                        Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="p-4 bg-[#21262D] flex justify-between items-center border-t border-[#30363D]">
                                <span class="text-gray-400">Total Pesanan</span>
                                <span class="text-xl font-bold text-[#00D67E]">Rp <?= number_format($order['total_akhir'], 0, ',', '.') ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Info & Actions -->
                    <div class="space-y-6">
                        
                        <!-- Payment Info & Verification -->
                        <div class="bg-[#161B22] rounded-xl border border-[#30363D] p-6">
                            <h3 class="font-bold text-white mb-4 flex items-center gap-2">
                                <i class="fas fa-credit-card text-[#00D67E]"></i> Informasi Pembayaran
                            </h3>
                            
                            <div class="space-y-4">
                                <!-- Payment Method -->
                                <div class="flex justify-between items-center text-sm">
                                    <span class="text-gray-500">Metode</span>
                                    <span class="text-white font-medium"><?= htmlspecialchars($order['metode_pembayaran']) ?></span>
                                </div>
                                
                                <!-- Payment Status -->
                                <div class="flex justify-between items-center text-sm">
                                    <span class="text-gray-500">Status Bayar</span>
                                    <?php 
                                    $payment_status_colors = [
                                        'pending' => 'bg-yellow-500/10 text-yellow-500 border-yellow-500/20',
                                        'paid' => 'bg-[#00D67E]/10 text-[#00D67E] border-[#00D67E]/20',
                                        'expired' => 'bg-red-500/10 text-red-500 border-red-500/20',
                                        'failed' => 'bg-red-500/10 text-red-500 border-red-500/20',
                                    ];
                                    $ps_color = $payment_status_colors[$order['payment_status']] ?? 'bg-gray-500/10 text-gray-500 border-gray-500/20';
                                    ?>
                                    <span class="px-2 py-1 rounded text-xs font-bold border <?= $ps_color ?> uppercase"><?= $order['payment_status'] ?></span>
                                </div>
                                
                                <!-- Payment Proof -->
                                <?php if (!empty($order['payment_proof'])): ?>
                                <div class="pt-3 border-t border-[#30363D]">
                                    <label class="text-gray-500 text-sm block mb-2">Bukti Pembayaran</label>
                                    <a href="../../<?= htmlspecialchars($order['payment_proof']) ?>" target="_blank" class="block">
                                        <img src="../../<?= htmlspecialchars($order['payment_proof']) ?>" alt="Bukti Bayar" class="w-full max-h-48 object-contain bg-[#0D1117] rounded-lg border border-[#30363D]">
                                    </a>
                                    <p class="text-xs text-gray-500 mt-1">Klik gambar untuk lihat ukuran penuh</p>
                                </div>
                                <?php else: ?>
                                <div class="pt-3 border-t border-[#30363D]">
                                    <div class="bg-[#0D1117] rounded-lg p-4 text-center text-gray-500 text-sm">
                                        <i class="fas fa-image text-2xl mb-2 block"></i>
                                        Belum ada bukti pembayaran
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Verify Payment Form -->
                                <?php if ($order['payment_status'] === 'pending' && !empty($order['payment_proof'])): ?>
                                <form method="POST" class="pt-3 border-t border-[#30363D]">
                                    <input type="hidden" name="verify_payment" value="1">
                                    <div class="flex gap-2">
                                        <button type="submit" name="payment_status" value="paid" class="flex-1 bg-[#00D67E] hover:bg-[#00b86b] text-[#0D1117] font-bold py-2 rounded-lg transition text-sm">
                                            <i class="fas fa-check mr-1"></i> Konfirmasi
                                        </button>
                                        <button type="submit" name="payment_status" value="failed" class="flex-1 bg-red-500 hover:bg-red-600 text-white font-bold py-2 rounded-lg transition text-sm">
                                            <i class="fas fa-times mr-1"></i> Tolak
                                        </button>
                                    </div>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Customer Info -->
                        <div class="bg-[#161B22] rounded-xl border border-[#30363D] p-6">
                            <h3 class="font-bold text-white mb-4 flex items-center gap-2">
                                <i class="fas fa-user text-[#00D67E]"></i> Informasi Pelanggan
                            </h3>
                            <div class="space-y-3 text-sm">
                                <div>
                                    <label class="text-gray-500 block">Nama</label>
                                    <div class="text-white"><?= htmlspecialchars($order['nama']) ?></div>
                                </div>
                                <div>
                                    <label class="text-gray-500 block">Email</label>
                                    <div class="text-white"><?= htmlspecialchars($order['email']) ?></div>
                                </div>
                                <div>
                                    <label class="text-gray-500 block">Telepon</label>
                                    <div class="text-white"><?= htmlspecialchars($order['phone'] ?? '-') ?></div>
                                </div>
                                <div>
                                    <label class="text-gray-500 block">Alamat Pengiriman</label>
                                    <div class="text-white"><?= nl2br(htmlspecialchars($order['address_string'] ?? '-')) ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Update Status -->
                        <div class="bg-[#161B22] rounded-xl border border-[#30363D] p-6">
                            <h3 class="font-bold text-white mb-4 flex items-center gap-2">
                                <i class="fas fa-edit text-[#00D67E]"></i> Update Status
                            </h3>
                            <form method="POST">
                                <input type="hidden" name="update_status" value="1">
                                <div class="mb-4">
                                    <select name="status" class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-2 px-4 focus:outline-none focus:border-[#00D67E]">
                                        <option value="diproses" <?= $order['order_status'] === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                                        <option value="dikemas" <?= $order['order_status'] === 'dikemas' ? 'selected' : '' ?>>Dikemas</option>
                                        <option value="dikirim" <?= $order['order_status'] === 'dikirim' ? 'selected' : '' ?>>Dikirim</option>
                                        <option value="selesai" <?= $order['order_status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                        <option value="dibatalkan" <?= $order['order_status'] === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                                    </select>
                                </div>
                                <button type="submit" class="w-full bg-[#00D67E] hover:bg-[#00b86b] text-[#0D1117] font-bold py-2 rounded-lg transition">
                                    Simpan Status
                                </button>
                            </form>
                        </div>

                    </div>
                </div>

            </div>
        </main>
    </div>

</body>
</html>

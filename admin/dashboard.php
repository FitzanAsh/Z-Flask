<?php
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ../login');
    exit;
}

$admin_name = $_SESSION['admin_name'];
$admin_email = $_SESSION['admin_email'];
$admin_avatar = $_SESSION['admin_avatar'] ?? null;

// Get initial from name
$initial = strtoupper(substr($admin_name, 0, 1));

// Get some basic stats (dummy for now)
$conn = getDBConnection();

// Count total users
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$total_users = $result->fetch_assoc()['total'];

// Count total products
$result = $conn->query("SELECT COUNT(*) as total FROM products");
$total_products = $result->fetch_assoc()['total'];

// Count total orders
$result = $conn->query("SELECT COUNT(*) as total FROM orders");
$total_orders = $result->fetch_assoc()['total'];

// Count active promo codes
$result = $conn->query("SELECT COUNT(*) as total FROM promos WHERE valid_until >= NOW()");
$total_promos = $result ? $result->fetch_assoc()['total'] : 0;

// Calculate total revenue from completed orders
$result = $conn->query("SELECT COALESCE(SUM(total_akhir), 0) as total_revenue FROM orders WHERE order_status = 'selesai' OR payment_status = 'paid'");
$total_revenue = $result ? $result->fetch_assoc()['total_revenue'] : 0;

// Get this month's revenue
$result = $conn->query("SELECT COALESCE(SUM(total_akhir), 0) as monthly_revenue FROM orders WHERE (order_status = 'selesai' OR payment_status = 'paid') AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
$monthly_revenue = $result ? $result->fetch_assoc()['monthly_revenue'] : 0;

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Z-Flask</title>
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
                <img src="../assets/images/Logo_Z-Flask (Icon).png" alt="Z-Flask Logo" class="w-8 h-8">
                <h1 class="text-xl font-bold text-white tracking-wide">Z-FLASK <span class="text-[#00D67E]">Admin</span></h1>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto py-6 px-3 space-y-2">
                <a href="dashboard.php" class="relative flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#01B76D] to-[#02C374] text-white rounded-r-lg overflow-hidden shadow-md transition-all">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-[#018C53]"></div>
                    <i class="fas fa-home w-5"></i>
                    <span class="font-medium">Dashboard</span>
                </a>
                
                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mt-6 mb-2">Manajemen</p>
                
                <a href="products/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-box w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Produk</span>
                </a>
                <a href="orders/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-shopping-cart w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Pesanan</span>
                </a>
                <a href="users/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-users w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Pengguna</span>
                </a>
                <a href="promos/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-ticket-alt w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Promo</span>
                </a>

                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mt-6 mb-2">Akun</p>

                <a href="settings/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-cog w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Pengaturan</span>
                </a>
            </nav>


            <!-- Logout Button (Bottom Sidebar) -->
            <div class="p-4 border-t border-[#30363D]">
                <a href="logout.php" class="flex items-center justify-center gap-2 w-full py-2 bg-[#21262D] hover:bg-[#ff4444] text-gray-300 hover:text-white rounded-lg transition-all text-sm font-medium border border-[#30363D] hover:border-[#ff4444]">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </aside>

        <!-- [--- MAIN CONTENT ---] -->
        <main class="flex-1 flex flex-col h-full overflow-hidden relative">
            
            <!-- Top Header -->
            <header class="h-16 bg-[#0D1117]/50 backdrop-blur-md border-b border-[#30363D] flex items-center justify-between px-8 sticky top-0 z-20">
                <h2 class="text-xl font-bold text-white">Overview</h2>
                <div class="flex items-center gap-4">
                    <button class="w-10 h-10 rounded-full bg-[#161B22] border border-[#30363D] flex items-center justify-center text-gray-400 hover:text-white hover:border-[#00D67E] transition-all relative">
                        <i class="fas fa-bell"></i>
                        <span class="absolute top-2 right-2 w-2 h-2 bg-[#00D67E] rounded-full"></span>
                    </button>
                    
                    <div class="h-8 w-px bg-[#30363D] mx-2"></div>

                    <div class="flex items-center gap-3 group cursor-pointer relative">
                        <div class="text-right hidden md:block">
                            <h4 class="text-sm font-bold text-white group-hover:text-[#00D67E] transition-colors"><?= htmlspecialchars($admin_name) ?></h4>
                            <p class="text-xs text-gray-500">Administrator</p>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#00D67E] to-[#00a35e] flex items-center justify-center text-[#0D1117] font-bold text-lg shadow-[0_0_10px_rgba(0,214,126,0.4)]">
                            <?= $initial ?>
                        </div>
                        
                    </div>
                </div>
            </header>

            <!-- Scrollable Content -->
            <div class="flex-1 overflow-y-auto p-8">
                
                <!-- Stats Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Stat Card 1 -->
                    <div class="bg-[#161B22] p-6 rounded-xl border border-[#30363D] hover:border-[#00D67E] transition-all group">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <p class="text-gray-500 text-sm font-medium mb-1">Total Users</p>
                                <h3 class="text-3xl font-bold text-white"><?= $total_users ?></h3>
                            </div>
                            <div class="w-10 h-10 rounded-lg bg-[#00D67E]/10 flex items-center justify-center text-[#00D67E] group-hover:bg-[#00D67E] group-hover:text-[#0D1117] transition-all">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                        <span class="text-xs text-gray-500">Terdaftar di sistem</span>
                    </div>

                    <!-- Stat Card 2 -->
                    <div class="bg-[#161B22] p-6 rounded-xl border border-[#30363D] hover:border-[#00D67E] transition-all group">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <p class="text-gray-500 text-sm font-medium mb-1">Total Produk</p>
                                <h3 class="text-3xl font-bold text-white"><?= $total_products ?></h3>
                            </div>
                            <div class="w-10 h-10 rounded-lg bg-[#00D67E]/10 flex items-center justify-center text-[#00D67E] group-hover:bg-[#00D67E] group-hover:text-[#0D1117] transition-all">
                                <i class="fas fa-box"></i>
                            </div>
                        </div>
                        <span class="text-xs text-gray-500">Siap dijual</span>
                    </div>

                    <!-- Stat Card 3 -->
                    <div class="bg-[#161B22] p-6 rounded-xl border border-[#30363D] hover:border-[#00D67E] transition-all group">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <p class="text-gray-500 text-sm font-medium mb-1">Total Pesanan</p>
                                <h3 class="text-3xl font-bold text-white"><?= $total_orders ?></h3>
                            </div>
                            <div class="w-10 h-10 rounded-lg bg-[#00D67E]/10 flex items-center justify-center text-[#00D67E] group-hover:bg-[#00D67E] group-hover:text-[#0D1117] transition-all">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                        </div>
                        <span class="text-xs text-gray-500">Transaksi berhasil</span>
                    </div>

                    <!-- Stat Card 4 -->
                    <div class="bg-[#161B22] p-6 rounded-xl border border-[#30363D] hover:border-[#00D67E] transition-all group">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <p class="text-gray-500 text-sm font-medium mb-1">Promo Aktif</p>
                                <h3 class="text-3xl font-bold text-white"><?= $total_promos ?></h3>
                            </div>
                            <div class="w-10 h-10 rounded-lg bg-[#00D67E]/10 flex items-center justify-center text-[#00D67E] group-hover:bg-[#00D67E] group-hover:text-[#0D1117] transition-all">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                        </div>
                        <span class="text-xs text-gray-500">Voucher tersedia</span>
                    </div>
                </div>

                <!-- Finance / Revenue Section -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Total Revenue Card -->
                    <div class="bg-gradient-to-br from-[#00D67E]/20 to-[#00D67E]/5 p-6 rounded-xl border border-[#00D67E]/30 hover:border-[#00D67E] transition-all">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <p class="text-[#00D67E] text-sm font-medium mb-1">Total Pendapatan</p>
                                <h3 class="text-3xl font-bold text-white">Rp <?= number_format($total_revenue, 0, ',', '.') ?></h3>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-[#00D67E] flex items-center justify-center text-[#0D1117] shadow-lg shadow-[#00D67E]/30">
                                <i class="fas fa-wallet text-xl"></i>
                            </div>
                        </div>
                        <span class="text-xs text-gray-400">Dari semua transaksi berhasil</span>
                    </div>

                    <!-- Monthly Revenue Card -->
                    <div class="bg-gradient-to-br from-[#3B82F6]/20 to-[#3B82F6]/5 p-6 rounded-xl border border-[#3B82F6]/30 hover:border-[#3B82F6] transition-all">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <p class="text-[#3B82F6] text-sm font-medium mb-1">Pendapatan Bulan Ini</p>
                                <h3 class="text-3xl font-bold text-white">Rp <?= number_format($monthly_revenue, 0, ',', '.') ?></h3>
                            </div>
                            <div class="w-12 h-12 rounded-xl bg-[#3B82F6] flex items-center justify-center text-white shadow-lg shadow-[#3B82F6]/30">
                                <i class="fas fa-chart-line text-xl"></i>
                            </div>
                        </div>
                        <span class="text-xs text-gray-400"><?= date('F Y') ?></span>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-[#161B22] border border-[#30363D] rounded-xl p-8">
                    <h3 class="text-lg font-bold text-white mb-6">Aksi Cepat</h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <a href="products/create.php" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-[#21262D] hover:bg-[#00D67E]/10 border border-[#30363D] hover:border-[#00D67E] transition-all group">
                            <i class="fas fa-plus-circle text-2xl text-gray-400 group-hover:text-[#00D67E]"></i>
                            <span class="text-sm text-gray-400 group-hover:text-white">Tambah Produk</span>
                        </a>
                        <a href="orders/index.php" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-[#21262D] hover:bg-[#00D67E]/10 border border-[#30363D] hover:border-[#00D67E] transition-all group">
                            <i class="fas fa-clipboard-list text-2xl text-gray-400 group-hover:text-[#00D67E]"></i>
                            <span class="text-sm text-gray-400 group-hover:text-white">Lihat Pesanan</span>
                        </a>
                        <a href="promos/create.php" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-[#21262D] hover:bg-[#00D67E]/10 border border-[#30363D] hover:border-[#00D67E] transition-all group">
                            <i class="fas fa-tag text-2xl text-gray-400 group-hover:text-[#00D67E]"></i>
                            <span class="text-sm text-gray-400 group-hover:text-white">Buat Promo</span>
                        </a>
                        <a href="users/index.php" class="flex flex-col items-center gap-2 p-4 rounded-xl bg-[#21262D] hover:bg-[#00D67E]/10 border border-[#30363D] hover:border-[#00D67E] transition-all group">
                            <i class="fas fa-user-cog text-2xl text-gray-400 group-hover:text-[#00D67E]"></i>
                            <span class="text-sm text-gray-400 group-hover:text-white">Kelola User</span>
                        </a>
                    </div>
                </div>

            </div>
        </main>
    </div>

</body>
</html>

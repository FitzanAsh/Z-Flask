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

// Database connection
$conn = getDBConnection();

// Handle Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM promos WHERE promo_id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();
    header('Location: index.php?deleted=1');
    exit;
}

// Handle Toggle Status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $toggle_id = (int)$_GET['toggle'];
    $conn->query("UPDATE promos SET is_active = NOT is_active WHERE promo_id = $toggle_id");
    header('Location: index.php?toggled=1');
    exit;
}

// Get promos with usage stats
$sql = "SELECT p.*, 
               (SELECT COUNT(*) FROM promo_usage WHERE promo_id = p.promo_id) as actual_usage,
               (SELECT COUNT(*) FROM promo_products WHERE promo_id = p.promo_id) as product_count
        FROM promos p 
        ORDER BY p.created_at DESC";
$result = $conn->query($sql);
$promos = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Promo - Z-Flask Admin</title>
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
                <a href="../dashboard.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-home w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Dashboard</span>
                </a>
                
                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mt-6 mb-2">Manajemen</p>
                
                <a href="../products/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-box w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Produk</span>
                </a>
                <a href="../orders/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-shopping-cart w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Pesanan</span>
                </a>
                <a href="../users/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-users w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Pengguna</span>
                </a>
                <a href="index.php" class="relative flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#01B76D] to-[#02C374] text-white rounded-r-lg overflow-hidden shadow-md transition-all">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-[#018C53]"></div>
                    <i class="fas fa-ticket-alt w-5"></i>
                    <span class="font-medium">Promo</span>
                </a>

                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mt-6 mb-2">Akun</p>

                <a href="../settings/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-cog w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Pengaturan</span>
                </a>
            </nav>


            <!-- Logout Button (Bottom Sidebar) -->
            <div class="p-4 border-t border-[#30363D]">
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
                    <h2 class="text-xl font-bold text-white">Manajemen Promo</h2>
                </div>
                <div class="flex items-center gap-4">

                    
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

                <?php if (isset($_GET['deleted'])): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-4 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fas fa-check-circle"></i>
                    <span>Promo berhasil dihapus.</span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['success'])): ?>
                <div class="bg-[#00D67E]/10 border border-[#00D67E]/20 text-[#00D67E] p-4 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fas fa-check-circle"></i>
                    <span>Promo berhasil ditambahkan.</span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['updated'])): ?>
                <div class="bg-[#00D67E]/10 border border-[#00D67E]/20 text-[#00D67E] p-4 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fas fa-check-circle"></i>
                    <span>Promo berhasil diperbarui.</span>
                </div>
                <?php endif; ?>
                
                <!-- Toolbar -->
                <div class="bg-[#161B22] p-4 rounded-xl border border-[#30363D] mb-6 flex justify-between items-center">
                    <div class="text-sm text-gray-400">
                        Total: <span class="text-white font-bold"><?= count($promos) ?></span> promo
                    </div>
                    <a href="create.php" class="bg-gradient-to-r from-[#01B76D] to-[#02C374] hover:brightness-110 text-white font-medium py-2 px-4 rounded-lg transition flex items-center gap-2">
                        <i class="fas fa-plus"></i> Tambah Promo
                    </a>
                </div>

                <!-- Promos Table -->
                <div class="bg-[#161B22] rounded-xl border border-[#30363D] overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#21262D] text-gray-400 text-sm uppercase tracking-wider border-b border-[#30363D]">
                                <th class="p-4 font-semibold">Kode Promo</th>
                                <th class="p-4 font-semibold">Diskon</th>
                                <th class="p-4 font-semibold">Min. Order</th>
                                <th class="p-4 font-semibold">Penggunaan</th>
                                <th class="p-4 font-semibold">Berlaku</th>
                                <th class="p-4 font-semibold">Status</th>
                                <th class="p-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#30363D]">
                            <?php if (empty($promos)): ?>
                            <tr>
                                <td colspan="7" class="p-8 text-center text-gray-500">
                                    <i class="fas fa-ticket-alt text-4xl mb-4 block"></i>
                                    <p>Belum ada promo.</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($promos as $promo): ?>
                            <tr class="hover:bg-[#21262D]/50 transition group">
                                <td class="p-4">
                                    <div class="flex items-center gap-2">
                                        <?php if ($promo['is_auto']): ?>
                                        <span class="text-xs bg-purple-500/20 text-purple-400 px-2 py-0.5 rounded border border-purple-500/30">AUTO</span>
                                        <?php endif; ?>
                                        <span class="font-mono font-bold text-[#00D67E] bg-[#00D67E]/10 px-2 py-1 rounded border border-[#00D67E]/20">
                                            <?= htmlspecialchars($promo['code'] ?: '(otomatis)') ?>
                                        </span>
                                    </div>
                                    <?php if ($promo['product_count'] > 0): ?>
                                    <span class="text-xs text-gray-500 mt-1 block">
                                        <i class="fas fa-filter"></i> <?= $promo['product_count'] ?> produk
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-white">
                                    <?php if ($promo['discount_type'] === 'percentage'): ?>
                                    <?= $promo['discount_value'] ?>%
                                    <?php if ($promo['max_discount']): ?>
                                    <span class="text-xs text-gray-500">(max Rp<?= number_format($promo['max_discount'], 0, ',', '.') ?>)</span>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    Rp <?= number_format($promo['discount_value'], 0, ',', '.') ?>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-gray-300">
                                    <?php if ($promo['min_order'] > 0): ?>
                                    Rp <?= number_format($promo['min_order'], 0, ',', '.') ?>
                                    <?php else: ?>
                                    <span class="text-gray-500">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4">
                                    <span class="text-white"><?= $promo['actual_usage'] ?? 0 ?></span>
                                    <?php if ($promo['max_usage']): ?>
                                    <span class="text-gray-500">/ <?= $promo['max_usage'] ?></span>
                                    <?php endif; ?>
                                    <span class="text-xs text-gray-500 block"><?= $promo['per_user_limit'] ?? 1 ?>x/user</span>
                                </td>
                                <td class="p-4 text-gray-300">
                                    <?php if ($promo['valid_from']): ?>
                                    <span class="text-xs text-gray-500"><?= date('d M', strtotime($promo['valid_from'])) ?> -</span>
                                    <?php endif; ?>
                                    <?= date('d M Y', strtotime($promo['valid_until'])) ?>
                                </td>
                                <td class="p-4">
                                    <?php 
                                    $is_expired = strtotime($promo['valid_until']) < time();
                                    $is_active = $promo['is_active'] ?? 1;
                                    if ($is_expired): ?>
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-red-500/10 text-red-500 border border-red-500/20">Expired</span>
                                    <?php elseif (!$is_active): ?>
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-gray-500/10 text-gray-400 border border-gray-500/20">Nonaktif</span>
                                    <?php else: ?>
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-[#00D67E]/10 text-[#00D67E] border border-[#00D67E]/20">Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="index.php?toggle=<?= $promo['promo_id'] ?>" class="w-8 h-8 rounded bg-[#21262D] hover:bg-yellow-500 text-gray-400 hover:text-[#0D1117] transition flex items-center justify-center" title="Toggle Status">
                                            <i class="fas fa-power-off"></i>
                                        </a>
                                        <a href="edit.php?id=<?= $promo['promo_id'] ?>" class="w-8 h-8 rounded bg-[#21262D] hover:bg-[#00D67E] text-gray-400 hover:text-[#0D1117] transition flex items-center justify-center">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="index.php?delete=<?= $promo['promo_id'] ?>" onclick="return confirm('Yakin ingin menghapus promo ini?')" class="w-8 h-8 rounded bg-[#21262D] hover:bg-[#ff4444] text-gray-400 hover:text-white transition flex items-center justify-center">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
    </div>

</body>
</html>

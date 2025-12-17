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

// [AUTO-CANCEL] Cancel pending orders older than 24 hours
$cancel_sql = "UPDATE orders SET payment_status = 'failed', order_status = 'dibatalkan' 
               WHERE payment_status = 'pending' AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
$conn->query($cancel_sql);

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Search & Filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

// Build query
$where_clauses = [];
$params = [];
$types = "";

if (!empty($search)) {
    $where_clauses[] = "(o.kode_order LIKE ? OR u.nama LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

if (!empty($status_filter)) {
    if ($status_filter === 'pending' || $status_filter === 'paid') {
         $where_clauses[] = "o.payment_status = ?";
         $params[] = $status_filter;
         $types .= "s";
    } else {
         // Map English filter to Indonesian DB values
         $status_map = [
             'shipped' => 'dikirim',
             'completed' => 'selesai',
             'cancelled' => 'dibatalkan'
         ];
         $db_status = $status_map[$status_filter] ?? $status_filter;
         $where_clauses[] = "o.order_status = ?";
         $params[] = $db_status;
         $types .= "s";
    }
}

$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM orders o JOIN users u ON o.user_id = u.user_id $where_sql";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_orders = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_orders / $per_page);

// Get orders
$sql = "SELECT o.*, u.nama, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.user_id 
        $where_sql
        ORDER BY o.created_at DESC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$params[] = $per_page;
$params[] = $offset;
$types .= "ii";

if (!empty($params)) {
    $bind_names[] = $types;
    for ($i=0; $i<count($params);$i++) {
        $bind_name = 'bind' . $i;
        $$bind_name = $params[$i];
        $bind_names[] = &$$bind_name;
    }
    call_user_func_array(array($stmt, 'bind_param'), $bind_names);
}
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pesanan - Z-Flask Admin</title>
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
                <a href="index.php" class="relative flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#01B76D] to-[#02C374] text-white rounded-r-lg overflow-hidden shadow-md transition-all">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-[#018C53]"></div>
                    <i class="fas fa-shopping-cart w-5"></i>
                    <span class="font-medium">Pesanan</span>
                </a>
                <a href="../users/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-users w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Pengguna</span>
                </a>
                <a href="../promos/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-ticket-alt w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Promo</span>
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
                    <h2 class="text-xl font-bold text-white">Manajemen Pesanan</h2>
                    <span class="px-3 py-1 rounded-full bg-[#161B22] border border-[#30363D] text-xs text-gray-400">Total: <?= $total_orders ?> Pesanan</span>
                </div>
            </header>

            <!-- Scrollable Content -->
            <div class="flex-1 overflow-y-auto p-8">
                
                <!-- Filters -->
                <form method="GET" class="bg-[#161B22] p-4 rounded-xl border border-[#30363D] mb-6 flex flex-col md:flex-row gap-4 justify-between items-center">
                    <div class="relative w-full md:w-96">
                        <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-500"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari ID Pesanan atau Nama User..." class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-2.5 pl-10 pr-4 focus:outline-none focus:border-[#00D67E] transition">
                    </div>
                    <div class="flex gap-4 w-full md:w-auto">
                        <select name="status" class="bg-[#0D1117] border border-[#30363D] text-gray-300 rounded-lg py-2.5 px-4 focus:outline-none focus:border-[#00D67E] transition cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>Paid</option>
                            <option value="shipped" <?= $status_filter === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                            <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                        <button type="submit" class="bg-[#21262D] hover:bg-[#30363D] text-white px-4 py-2 rounded-lg transition">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </form>

                <!-- Orders Table -->
                <div class="bg-[#161B22] rounded-xl border border-[#30363D] overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#21262D] text-gray-400 text-sm uppercase tracking-wider border-b border-[#30363D]">
                                <th class="p-4 font-semibold">ID Pesanan</th>
                                <th class="p-4 font-semibold">Pelanggan</th>
                                <th class="p-4 font-semibold">Tanggal</th>
                                <th class="p-4 font-semibold">Total</th>
                                <th class="p-4 font-semibold">Status</th>
                                <th class="p-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#30363D]">
                            <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="6" class="p-8 text-center text-gray-500">
                                    <i class="fas fa-shopping-bag text-4xl mb-4 block"></i>
                                    <p>Belum ada pesanan.</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                            <tr class="hover:bg-[#21262D]/50 transition group">
                                <td class="p-4 font-mono text-[#00D67E]"><?= $order['kode_order'] ?></td>
                                <td class="p-4">
                                    <div class="font-bold text-white"><?= htmlspecialchars($order['nama']) ?></div>
                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($order['email']) ?></div>
                                </td>
                                <td class="p-4 text-gray-300"><?= date('d M Y H:i', strtotime($order['created_at'])) ?></td>
                                <td class="p-4 font-medium text-white">Rp <?= number_format($order['total_akhir'], 0, ',', '.') ?></td>
                                <td class="p-4">
                                    <?php
                                    // Determine Display Status logic
                                    $display_status = 'Unknown';
                                    $bg_color = 'bg-gray-500/10 text-gray-500 border-gray-500/20';

                                    if ($order['payment_status'] === 'pending') {
                                        $display_status = 'Pending';
                                        $bg_color = 'bg-yellow-500/10 text-yellow-500 border-yellow-500/20';
                                    } elseif ($order['payment_status'] === 'failed' || $order['order_status'] === 'dibatalkan') {
                                        $display_status = 'Cancelled';
                                        $bg_color = 'bg-red-500/10 text-red-500 border-red-500/20';
                                    } elseif ($order['order_status'] === 'selesai') {
                                        $display_status = 'Completed';
                                        $bg_color = 'bg-[#00D67E]/10 text-[#00D67E] border-[#00D67E]/20';
                                    } elseif ($order['order_status'] === 'dikirim') {
                                        $display_status = 'Shipped';
                                        $bg_color = 'bg-purple-500/10 text-purple-500 border-purple-500/20';
                                    } else {
                                        // Paid / Diproses / Dikemas
                                        $display_status = 'Paid (' . ucfirst($order['order_status']) . ')';
                                        $bg_color = 'bg-blue-500/10 text-blue-500 border-blue-500/20';
                                    }
                                    ?>
                                    <span class="px-2 py-1 rounded text-xs font-bold border <?= $bg_color ?> uppercase"><?= $display_status ?></span>
                                </td>
                                <td class="p-4 text-right">
                                    <a href="view.php?id=<?= $order['order_id'] ?>" class="px-3 py-1 rounded bg-[#21262D] hover:bg-[#00D67E] text-gray-400 hover:text-[#0D1117] transition text-sm font-medium">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="p-4 border-t border-[#30363D] flex justify-between items-center">
                        <span class="text-sm text-gray-500">Menampilkan <?= $offset + 1 ?>-<?= min($offset + $per_page, $total_orders) ?> dari <?= $total_orders ?> pesanan</span>
                        <div class="flex gap-2">
                            <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>" class="px-3 py-1 rounded bg-[#21262D] text-gray-400 hover:text-white hover:bg-[#30363D] transition text-sm">Previous</a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>" class="px-3 py-1 rounded <?= $i === $page ? 'bg-[#00D67E] text-[#0D1117] font-bold' : 'bg-[#21262D] text-gray-400 hover:text-white hover:bg-[#30363D]' ?> transition text-sm"><?= $i ?></a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>" class="px-3 py-1 rounded bg-[#21262D] text-gray-400 hover:text-white hover:bg-[#30363D] transition text-sm">Next</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </main>
    </div>

</body>
</html>

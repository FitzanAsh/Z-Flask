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

// Handle Delete User
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    // Prevent deleting self if user table is shared (though usually admins are separate or have role)
    // Assuming 'users' table is for customers.
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();
    header('Location: index.php?deleted=1');
    exit;
}

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$where_clauses = [];
$params = [];
$types = "";

if (!empty($search)) {
    $where_clauses[] = "(nama LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM users $where_sql";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_users = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_users / $per_page);

// Get users
$sql = "SELECT * FROM users $where_sql ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$params[] = $per_page;
$params[] = $offset;
$types .= "ii";

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - Z-Flask Admin</title>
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
                <a href="index.php" class="relative flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#01B76D] to-[#02C374] text-white rounded-r-lg overflow-hidden shadow-md transition-all">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-[#018C53]"></div>
                    <i class="fas fa-users w-5"></i>
                    <span class="font-medium">Pengguna</span>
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
                    <h2 class="text-xl font-bold text-white">Manajemen Pengguna</h2>
                    <span class="px-3 py-1 rounded-full bg-[#161B22] border border-[#30363D] text-xs text-gray-400">Total: <?= $total_users ?> Users</span>
                </div>
            </header>

            <!-- Scrollable Content -->
            <div class="flex-1 overflow-y-auto p-8">

                <?php if (isset($_GET['deleted'])): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-4 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fas fa-check-circle"></i>
                    <span>Pengguna berhasil dihapus.</span>
                </div>
                <?php endif; ?>
                
                <!-- Filters -->
                <form method="GET" class="bg-[#161B22] p-4 rounded-xl border border-[#30363D] mb-6 flex flex-col md:flex-row gap-4 justify-between items-center">
                    <div class="relative w-full md:w-96">
                        <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-500"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari Nama atau Email..." class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-2.5 pl-10 pr-4 focus:outline-none focus:border-[#00D67E] transition">
                    </div>
                    <button type="submit" class="bg-[#21262D] hover:bg-[#30363D] text-white px-4 py-2 rounded-lg transition">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </form>

                <!-- Users Table -->
                <div class="bg-[#161B22] rounded-xl border border-[#30363D] overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#21262D] text-gray-400 text-sm uppercase tracking-wider border-b border-[#30363D]">
                                <th class="p-4 font-semibold">User</th>
                                <th class="p-4 font-semibold">Kontak</th>
                                <th class="p-4 font-semibold">Terdaftar</th>
                                <th class="p-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#30363D]">
                            <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="4" class="p-8 text-center text-gray-500">
                                    <i class="fas fa-users text-4xl mb-4 block"></i>
                                    <p>Belum ada pengguna.</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($users as $user): ?>
                            <tr class="hover:bg-[#21262D]/50 transition group">
                                <td class="p-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-[#21262D] flex items-center justify-center text-[#00D67E] font-bold">
                                            <?= strtoupper(substr($user['nama'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-white"><?= htmlspecialchars($user['nama']) ?></h4>
                                            <span class="text-xs text-gray-500">ID: <?= $user['user_id'] ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 text-gray-300">
                                    <div class="flex flex-col">
                                        <span><i class="fas fa-envelope w-5 text-gray-500"></i> <?= htmlspecialchars($user['email']) ?></span>
                                        <?php if (!empty($user['phone_number'])): ?>
                                        <span class="mt-1"><i class="fas fa-phone w-5 text-gray-500"></i> <?= htmlspecialchars($user['phone_number']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="p-4 text-gray-300"><?= date('d M Y', strtotime($user['created_at'])) ?></td>
                                <td class="p-4 text-right">
                                    <a href="index.php?delete=<?= $user['user_id'] ?>" onclick="return confirm('Yakin ingin menghapus pengguna ini?')" class="w-8 h-8 rounded bg-[#21262D] hover:bg-[#ff4444] text-gray-400 hover:text-white transition flex items-center justify-center inline-flex">
                                        <i class="fas fa-trash"></i>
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
                        <span class="text-sm text-gray-500">Menampilkan <?= $offset + 1 ?>-<?= min($offset + $per_page, $total_users) ?> dari <?= $total_users ?> users</span>
                        <div class="flex gap-2">
                            <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="px-3 py-1 rounded bg-[#21262D] text-gray-400 hover:text-white hover:bg-[#30363D] transition text-sm">Previous</a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" class="px-3 py-1 rounded <?= $i === $page ? 'bg-[#00D67E] text-[#0D1117] font-bold' : 'bg-[#21262D] text-gray-400 hover:text-white hover:bg-[#30363D]' ?> transition text-sm"><?= $i ?></a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="px-3 py-1 rounded bg-[#21262D] text-gray-400 hover:text-white hover:bg-[#30363D] transition text-sm">Next</a>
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

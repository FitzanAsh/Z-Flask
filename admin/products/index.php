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

// Handle Delete Action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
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

// Search & Filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$kategori_filter = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';

// Build query
$where_clauses = [];
$params = [];
$types = "";

if (!empty($search)) {
    $where_clauses[] = "p.nama_produk LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

if (!empty($kategori_filter)) {
    $where_clauses[] = "p.kategori LIKE ?";
    $params[] = "%$kategori_filter%";
    $types .= "s";
}

$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM products p $where_sql";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_products = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_products / $per_page);

// Get products with primary image and variant stock sum
$sql = "SELECT p.*, 
        (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as primary_image,
        (SELECT SUM(stok) FROM product_variants WHERE product_id = p.product_id) as variant_stock
        FROM products p
        $where_sql
        ORDER BY p.created_at DESC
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

// Get all categories for filter dropdown
$categories_result = $conn->query("SELECT DISTINCT kategori FROM products WHERE kategori IS NOT NULL AND kategori != ''");
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $cats = explode(',', $row['kategori']);
    foreach ($cats as $c) {
        $c = trim($c);
        if (!empty($c) && !in_array($c, $categories)) {
            $categories[] = $c;
        }
    }
}
sort($categories);

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - Z-Flask Admin</title>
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
                    <i class="fas fa-home w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Dashboard</span>
                </a>
                
                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mt-6 mb-2">Manajemen</p>
                
                <a href="index.php" class="relative flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#01B76D] to-[#02C374] text-white rounded-r-lg overflow-hidden shadow-md transition-all">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-[#018C53]"></div>
                    <i class="fas fa-box w-5"></i>
                    <span class="font-medium">Produk</span>
                </a>
                <a href="../orders/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-shopping-cart w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Pesanan</span>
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

                <a href="../settings/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-lg transition-all group">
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
                    <h2 class="text-xl font-bold text-white">Manajemen Produk</h2>
                    <span class="px-3 py-1 rounded-full bg-[#161B22] border border-[#30363D] text-xs text-gray-400">Total: <?= $total_products ?> Produk</span>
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
                    <span>Produk berhasil dihapus.</span>
                </div>
                <?php endif; ?>

                <?php if (isset($_GET['success'])): ?>
                <div class="bg-[#00D67E]/10 border border-[#00D67E]/20 text-[#00D67E] p-4 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fas fa-check-circle"></i>
                    <span>Produk berhasil disimpan.</span>
                </div>
                <?php endif; ?>
                
                <!-- Filters -->
                <form method="GET" class="bg-[#161B22] p-4 rounded-xl border border-[#30363D] mb-6 flex flex-col md:flex-row gap-4 justify-between items-center">
                    <div class="relative w-full md:w-96">
                        <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-500"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama produk..." class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-2.5 pl-10 pr-4 focus:outline-none focus:border-[#00D67E] transition">
                    </div>
                    <div class="flex gap-4 w-full md:w-auto">
                        <div class="relative">
                            <select name="kategori" class="appearance-none bg-[#0D1117] border border-[#30363D] text-gray-300 rounded-lg py-2.5 pl-4 pr-10 focus:outline-none focus:border-[#00D67E] transition cursor-pointer w-full md:w-48">
                                <option value="" class="bg-[#0D1117] text-gray-300">Semua Kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>" <?= $kategori_filter === $cat ? 'selected' : '' ?> class="bg-[#0D1117] text-gray-300"><?= htmlspecialchars($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-500">
                                <i class="fas fa-chevron-down text-xs"></i>
                            </div>
                        </div>
                        <button type="submit" class="bg-[#21262D] hover:bg-[#30363D] text-white px-4 py-2 rounded-lg transition">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="create.php" class="bg-gradient-to-r from-[#01B76D] to-[#02C374] hover:brightness-110 text-white font-medium py-2 px-4 rounded-lg transition flex items-center gap-2 whitespace-nowrap">
                            <i class="fas fa-plus"></i> Tambah Produk
                        </a>
                    </div>
                </form>

                <!-- Product Table -->
                <div class="bg-[#161B22] rounded-xl border border-[#30363D] overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#21262D] text-gray-400 text-sm uppercase tracking-wider border-b border-[#30363D]">
                                <th class="p-4 font-semibold">Produk</th>
                                <th class="p-4 font-semibold">Kategori</th>
                                <th class="p-4 font-semibold">Harga</th>
                                <th class="p-4 font-semibold">Stok</th>
                                <th class="p-4 font-semibold">Status</th>
                                <th class="p-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#30363D]">
                            <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="6" class="p-8 text-center text-gray-500">
                                    <i class="fas fa-box-open text-4xl mb-4 block"></i>
                                    <p>Belum ada produk. <a href="create.php" class="text-[#00D67E] hover:underline">Tambah produk pertama</a></p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($products as $product): ?>
                            <tr class="hover:bg-[#21262D]/50 transition group">
                                <td class="p-4">
                                    <div class="flex items-center gap-4">
                                        <div class="w-12 h-12 bg-[#0D1117] rounded-lg border border-[#30363D] flex items-center justify-center overflow-hidden">
                                            <?php if (!empty($product['primary_image'])): ?>
                                            <img src="../../<?= htmlspecialchars($product['primary_image']) ?>" alt="<?= htmlspecialchars($product['nama_produk']) ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                            <i class="fas fa-image text-gray-600"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-white group-hover:text-[#00D67E] transition"><?= htmlspecialchars($product['nama_produk']) ?></h4>
                                            <span class="text-xs text-gray-500">ID: <?= $product['product_id'] ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 text-gray-300"><?= htmlspecialchars($product['kategori'] ?? '-') ?></td>
                                <td class="p-4">
                                    <?php if (!empty($product['harga_diskon']) && $product['harga_diskon'] > 0): 
                                        $discounted_price = $product['harga'] - ($product['harga'] * ($product['harga_diskon'] / 100));
                                    ?>
                                    <span class="line-through text-gray-500 text-sm">Rp <?= number_format($product['harga'], 0, ',', '.') ?></span>
                                    <span class="text-xs bg-red-500/20 text-red-400 px-1 rounded ml-1">-<?= $product['harga_diskon'] ?>%</span><br>
                                    <span class="font-medium text-[#00D67E]">Rp <?= number_format($discounted_price, 0, ',', '.') ?></span>
                                    <?php else: ?>
                                    <span class="font-medium text-white">Rp <?= number_format($product['harga'], 0, ',', '.') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-gray-300">
                                    <?php 
                                    $final_stock = ($product['variant_stock'] !== null && $product['variant_stock'] > 0) ? $product['variant_stock'] : $product['stok'];
                                    echo $final_stock;
                                    ?>
                                </td>
                                <td class="p-4">
                                    <?php if ($final_stock > 50): ?>
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-[#00D67E]/10 text-[#00D67E] border border-[#00D67E]/20">Tersedia</span>
                                    <?php elseif ($final_stock > 0): ?>
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-yellow-500/10 text-yellow-500 border border-yellow-500/20">Stok Tipis</span>
                                    <?php else: ?>
                                    <span class="px-2 py-1 rounded text-xs font-bold bg-red-500/10 text-red-500 border border-red-500/20">Habis</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="edit.php?id=<?= $product['product_id'] ?>" class="w-8 h-8 rounded bg-[#21262D] hover:bg-[#00D67E] text-gray-400 hover:text-[#0D1117] transition flex items-center justify-center">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?= $product['product_id'] ?>)" class="w-8 h-8 rounded bg-[#21262D] hover:bg-[#ff4444] text-gray-400 hover:text-white transition flex items-center justify-center">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="p-4 border-t border-[#30363D] flex justify-between items-center">
                        <span class="text-sm text-gray-500">Menampilkan <?= $offset + 1 ?>-<?= min($offset + $per_page, $total_products) ?> dari <?= $total_products ?> produk</span>
                        <div class="flex gap-2">
                            <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&kategori=<?= urlencode($kategori_filter) ?>" class="px-3 py-1 rounded bg-[#21262D] text-gray-400 hover:text-white hover:bg-[#30363D] transition text-sm">Previous</a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&kategori=<?= urlencode($kategori_filter) ?>" class="px-3 py-1 rounded <?= $i === $page ? 'bg-[#00D67E] text-[#0D1117] font-bold' : 'bg-[#21262D] text-gray-400 hover:text-white hover:bg-[#30363D]' ?> transition text-sm"><?= $i ?></a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&kategori=<?= urlencode($kategori_filter) ?>" class="px-3 py-1 rounded bg-[#21262D] text-gray-400 hover:text-white hover:bg-[#30363D] transition text-sm">Next</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </main>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 z-[100] hidden">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm transition-opacity opacity-0" id="modalBackdrop"></div>
        
        <!-- Modal Content -->
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-md p-4 transform scale-95 opacity-0 transition-all duration-300" id="modalContent">
            <div class="bg-[#161B22] border border-[#30363D] rounded-xl shadow-2xl overflow-hidden">
                <div class="p-6 text-center">
                    <div class="w-16 h-16 bg-red-500/10 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-exclamation-triangle text-2xl text-red-500"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">Hapus Produk?</h3>
                    <p class="text-gray-400 mb-6">Apakah Anda yakin ingin menghapus produk ini? Tindakan ini tidak dapat dibatalkan.</p>
                    
                    <div class="flex gap-3 justify-center">
                        <button onclick="closeDeleteModal()" class="px-5 py-2.5 rounded-lg border border-[#30363D] text-gray-300 hover:text-white hover:bg-[#21262D] transition font-medium">
                            Batal
                        </button>
                        <a id="confirmDeleteBtn" href="#" class="px-5 py-2.5 rounded-lg bg-red-500 hover:bg-red-600 text-white transition font-medium shadow-lg shadow-red-500/20">
                            Ya, Hapus
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function confirmDelete(productId) {
            const modal = document.getElementById('deleteModal');
            const backdrop = document.getElementById('modalBackdrop');
            const content = document.getElementById('modalContent');
            const confirmBtn = document.getElementById('confirmDeleteBtn');
            
            // Set delete link
            confirmBtn.href = `index.php?delete=${productId}`;
            
            // Show modal
            modal.classList.remove('hidden');
            
            // Animate in
            setTimeout(() => {
                backdrop.classList.remove('opacity-0');
                content.classList.remove('scale-95', 'opacity-0');
                content.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            const backdrop = document.getElementById('modalBackdrop');
            const content = document.getElementById('modalContent');
            
            // Animate out
            backdrop.classList.add('opacity-0');
            content.classList.remove('scale-100', 'opacity-100');
            content.classList.add('scale-95', 'opacity-0');
            
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }

        // Close on backdrop click
        document.getElementById('modalBackdrop').addEventListener('click', closeDeleteModal);
    </script>
</body>
</html>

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
$errors = [];

// Get promo ID
$promo_id = (int)($_GET['id'] ?? 0);
if (!$promo_id) {
    header('Location: index.php');
    exit;
}

// Get promo data
$stmt = $conn->prepare("SELECT * FROM promos WHERE promo_id = ?");
$stmt->bind_param("i", $promo_id);
$stmt->execute();
$promo = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$promo) {
    header('Location: index.php');
    exit;
}

// Get products for multi-select
$products_result = $conn->query("SELECT product_id, nama_produk FROM products ORDER BY nama_produk");
$all_products = $products_result->fetch_all(MYSQLI_ASSOC);

// Get categories
$categories_result = $conn->query("SELECT DISTINCT kategori FROM products WHERE kategori IS NOT NULL ORDER BY kategori");
$all_categories = $categories_result->fetch_all(MYSQLI_ASSOC);

// Get selected products for this promo
$selected_products = [];
$sp_result = $conn->query("SELECT product_id FROM promo_products WHERE promo_id = $promo_id");
while ($row = $sp_result->fetch_assoc()) {
    $selected_products[] = $row['product_id'];
}

// Get selected categories for this promo
$selected_categories = [];
$sc_result = $conn->query("SELECT kategori FROM promo_categories WHERE promo_id = $promo_id");
while ($row = $sc_result->fetch_assoc()) {
    $selected_categories[] = $row['kategori'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $description = trim($_POST['description'] ?? '');
    $discount_type = $_POST['discount_type'];
    $discount_value = (float)$_POST['discount_value'];
    $min_order = (int)($_POST['min_order'] ?? 0);
    $max_discount = !empty($_POST['max_discount']) ? (int)$_POST['max_discount'] : null;
    $max_usage = !empty($_POST['max_usage']) ? (int)$_POST['max_usage'] : null;
    $per_user_limit = (int)($_POST['per_user_limit'] ?? 1);
    $is_auto = isset($_POST['is_auto']) ? 1 : 0;
    $valid_from = $_POST['valid_from'] ?: null;
    $valid_until = $_POST['valid_until'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $new_products = $_POST['products'] ?? [];
    $new_categories = $_POST['categories'] ?? [];
    
    // Validation
    if (empty($code) && !$is_auto) $errors[] = "Kode promo harus diisi (kecuali promo otomatis).";
    if ($discount_value <= 0) $errors[] = "Nilai diskon harus lebih dari 0.";
    if (empty($valid_until)) $errors[] = "Tanggal berakhir harus diisi.";
    if ($discount_type === 'percentage' && $discount_value > 100) $errors[] = "Diskon persentase maksimal 100%.";
    
    // Check duplicate code (excluding current)
    if (!empty($code)) {
        $check = $conn->prepare("SELECT promo_id FROM promos WHERE code = ? AND promo_id != ?");
        $check->bind_param("si", $code, $promo_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = "Kode promo sudah ada.";
        }
        $check->close();
    }
    
    if (empty($errors)) {
        $stmt = $conn->prepare("
            UPDATE promos SET 
                code = ?, description = ?, discount_type = ?, discount_value = ?, 
                min_order = ?, max_discount = ?, max_usage = ?, per_user_limit = ?, 
                is_auto = ?, valid_from = ?, valid_until = ?, is_active = ?
            WHERE promo_id = ?
        ");
        $stmt->bind_param("sssdiiiisssii", 
            $code, $description, $discount_type, $discount_value, 
            $min_order, $max_discount, $max_usage, $per_user_limit,
            $is_auto, $valid_from, $valid_until, $is_active, $promo_id
        );
        
        if ($stmt->execute()) {
            // Update product restrictions
            $conn->query("DELETE FROM promo_products WHERE promo_id = $promo_id");
            if (!empty($new_products)) {
                $prod_stmt = $conn->prepare("INSERT INTO promo_products (promo_id, product_id) VALUES (?, ?)");
                foreach ($new_products as $pid) {
                    $prod_stmt->bind_param("ii", $promo_id, $pid);
                    $prod_stmt->execute();
                }
                $prod_stmt->close();
            }
            
            // Update category restrictions
            $conn->query("DELETE FROM promo_categories WHERE promo_id = $promo_id");
            if (!empty($new_categories)) {
                $cat_stmt = $conn->prepare("INSERT INTO promo_categories (promo_id, kategori) VALUES (?, ?)");
                foreach ($new_categories as $cat) {
                    $cat_stmt->bind_param("is", $promo_id, $cat);
                    $cat_stmt->execute();
                }
                $cat_stmt->close();
            }
            
            header('Location: index.php?updated=1');
            exit;
        } else {
            $errors[] = "Gagal menyimpan: " . $conn->error;
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Promo - Z-Flask Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .form-input {
            width: 100%;
            background-color: #0D1117;
            border: 1px solid #30363D;
            color: white;
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            transition: all 0.2s;
        }
        .form-input:focus { outline: none; border-color: #00D67E; }
    </style>
</head>
<body class="bg-[#0D1117] text-gray-300 font-sans antialiased overflow-hidden">

    <div class="flex h-screen">
        
        <!-- SIDEBAR -->
        <aside class="w-64 bg-[#161B22] border-r border-[#30363D] flex flex-col transition-all duration-300">
            <div class="p-6 border-b border-[#30363D] flex items-center gap-3">
                <img src="../../assets/images/Logo_Z-Flask (Icon).png" alt="Z-Flask Logo" class="w-8 h-8">
                <h1 class="text-xl font-bold text-white tracking-wide">Z-FLASK <span class="text-[#00D67E]">Admin</span></h1>
            </div>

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

            <div class="p-4 border-t border-[#30363D]">
                <a href="../logout.php" class="flex items-center justify-center gap-2 w-full py-2 bg-[#21262D] hover:bg-[#ff4444] text-gray-300 hover:text-white rounded-lg transition-all text-sm font-medium border border-[#30363D] hover:border-[#ff4444]">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 flex flex-col h-full overflow-hidden relative">
            
            <header class="h-16 bg-[#0D1117]/50 backdrop-blur-md border-b border-[#30363D] flex items-center justify-between px-8 sticky top-0 z-20">
                <div class="flex items-center gap-4">
                    <a href="index.php" class="text-gray-400 hover:text-white transition"><i class="fas fa-arrow-left"></i></a>
                    <h2 class="text-xl font-bold text-white">Edit Promo: <?= htmlspecialchars($promo['code']) ?></h2>
                </div>
            </header>

            <div class="flex-1 overflow-y-auto p-8">

                <?php if (!empty($errors)): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-4 rounded-lg mb-6">
                    <ul class="list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <form method="POST" class="max-w-3xl mx-auto bg-[#161B22] p-6 rounded-xl border border-[#30363D]">
                    
                    <!-- Basic Info -->
                    <h3 class="text-white font-bold mb-4 flex items-center gap-2">
                        <i class="fas fa-info-circle text-[#00D67E]"></i> Informasi Dasar
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Kode Promo</label>
                            <input type="text" name="code" placeholder="Contoh: DISKON50" class="form-input uppercase" value="<?= htmlspecialchars($promo['code']) ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Deskripsi</label>
                            <input type="text" name="description" placeholder="Deskripsi promo" class="form-input" value="<?= htmlspecialchars($promo['description'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Tipe Diskon</label>
                            <select name="discount_type" class="form-input">
                                <option value="percentage" <?= $promo['discount_type'] === 'percentage' ? 'selected' : '' ?>>Persentase (%)</option>
                                <option value="fixed" <?= $promo['discount_type'] === 'fixed' ? 'selected' : '' ?>>Nominal (Rp)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Nilai Diskon</label>
                            <input type="number" name="discount_value" required min="1" class="form-input" value="<?= $promo['discount_value'] ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Maks. Potongan (Rp)</label>
                            <input type="number" name="max_discount" min="0" placeholder="Tanpa batas" class="form-input" value="<?= $promo['max_discount'] ?? '' ?>">
                        </div>
                    </div>
                    
                    <hr class="border-[#30363D] my-6">
                    
                    <!-- Conditions -->
                    <h3 class="text-white font-bold mb-4 flex items-center gap-2">
                        <i class="fas fa-sliders-h text-[#00D67E]"></i> Ketentuan
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Minimum Order (Rp)</label>
                            <input type="number" name="min_order" min="0" class="form-input" value="<?= $promo['min_order'] ?? 0 ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Maks. Total Penggunaan</label>
                            <input type="number" name="max_usage" min="1" placeholder="Unlimited" class="form-input" value="<?= $promo['max_usage'] ?? '' ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Limit Per User</label>
                            <input type="number" name="per_user_limit" min="1" class="form-input" value="<?= $promo['per_user_limit'] ?? 1 ?>">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Berlaku Dari</label>
                            <input type="date" name="valid_from" class="form-input" value="<?= $promo['valid_from'] ?? '' ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Berlaku Sampai</label>
                            <input type="date" name="valid_until" required class="form-input" value="<?= $promo['valid_until'] ?? '' ?>">
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap gap-6 mb-6">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" <?= ($promo['is_active'] ?? 1) ? 'checked' : '' ?> class="w-4 h-4 rounded border-[#30363D] text-[#00D67E] focus:ring-[#00D67E] bg-[#0D1117]">
                            <span class="text-sm text-gray-300">Aktif</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_auto" value="1" <?= ($promo['is_auto'] ?? 0) ? 'checked' : '' ?> class="w-4 h-4 rounded border-[#30363D] text-[#00D67E] focus:ring-[#00D67E] bg-[#0D1117]">
                            <span class="text-sm text-gray-300">Promo Otomatis (tanpa kode)</span>
                        </label>
                    </div>

                    <!-- Usage Stats -->
                    <div class="bg-[#0D1117] rounded-lg p-4 mb-6">
                        <p class="text-sm text-gray-400">
                            <i class="fas fa-chart-bar text-[#00D67E] mr-2"></i>
                            Sudah digunakan: <span class="text-white font-bold"><?= $promo['usage_count'] ?? 0 ?></span> kali
                        </p>
                    </div>
                    
                    <hr class="border-[#30363D] my-6">
                    
                    <!-- Product/Category Restrictions -->
                    <h3 class="text-white font-bold mb-4 flex items-center gap-2">
                        <i class="fas fa-filter text-[#00D67E]"></i> Batasan Produk/Kategori
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Produk Tertentu</label>
                            <select name="products[]" multiple class="form-input h-32">
                                <?php foreach ($all_products as $prod): ?>
                                <option value="<?= $prod['product_id'] ?>" <?= in_array($prod['product_id'], $selected_products) ? 'selected' : '' ?>><?= htmlspecialchars($prod['nama_produk']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-2">Kategori Tertentu</label>
                            <select name="categories[]" multiple class="form-input h-32">
                                <?php foreach ($all_categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat['kategori']) ?>" <?= in_array($cat['kategori'], $selected_categories) ? 'selected' : '' ?>><?= htmlspecialchars($cat['kategori']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <hr class="border-[#30363D] my-6">

                    <div class="flex justify-end gap-3">
                        <a href="index.php" class="px-4 py-2 rounded-lg border border-[#30363D] text-gray-400 hover:text-white hover:bg-[#21262D] transition">Batal</a>
                        <button type="submit" class="bg-gradient-to-r from-[#01B76D] to-[#02C374] hover:brightness-110 text-white font-medium py-2 px-4 rounded-lg transition flex items-center gap-2">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>

            </div>
        </main>
    </div>

</body>
</html>

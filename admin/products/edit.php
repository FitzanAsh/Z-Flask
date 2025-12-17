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

// Get product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    header('Location: index.php');
    exit;
}

// Fetch product data
$stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    header('Location: index.php');
    exit;
}

// Fetch images
$images_result = $conn->query("SELECT * FROM product_images WHERE product_id = $product_id ORDER BY display_order");
$images = $images_result->fetch_all(MYSQLI_ASSOC);

// Fetch specifications
$specs_result = $conn->query("SELECT * FROM product_specifications WHERE product_id = $product_id ORDER BY display_order");
$specs = $specs_result->fetch_all(MYSQLI_ASSOC);

// Fetch variants
$variants_result = $conn->query("SELECT * FROM product_variants WHERE product_id = $product_id");
$variants = $variants_result->fetch_all(MYSQLI_ASSOC);

// Fetch variant images for each variant
foreach ($variants as &$variant) {
    $v_id = $variant['variant_id'];
    $vi_result = $conn->query("SELECT * FROM variant_images WHERE variant_id = $v_id ORDER BY display_order");
    $variant['gallery'] = $vi_result->fetch_all(MYSQLI_ASSOC);
}
unset($variant);

$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $nama_produk = trim($_POST['nama_produk'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $kategori = isset($_POST['kategori']) && is_array($_POST['kategori']) ? implode(',', $_POST['kategori']) : '';
    $stok = (int)($_POST['stok'] ?? 0);
    $harga = (int)($_POST['harga'] ?? 0);
    $harga_diskon = !empty($_POST['harga_diskon']) ? (int)$_POST['harga_diskon'] : null;
    
    // Validation
    if (empty($nama_produk)) {
        $errors[] = "Nama produk harus diisi.";
    }
    if ($harga <= 0) {
        $errors[] = "Harga harus lebih dari 0.";
    }
    
    if (empty($errors)) {
        // Update product
        $stmt = $conn->prepare("UPDATE products SET nama_produk = ?, deskripsi = ?, harga = ?, harga_diskon = ?, stok = ?, kategori = ?, updated_at = NOW() WHERE product_id = ?");
        $stmt->bind_param("ssiiisi", $nama_produk, $deskripsi, $harga, $harga_diskon, $stok, $kategori, $product_id);
        
        if ($stmt->execute()) {
            $stmt->close();
            
            // Handle new image uploads
            $uploaded_images = []; // Store uploaded image paths by index
            if (!empty($_FILES['images']['name'][0])) {
                $upload_dir = '../../uploads/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                // Check if there are existing images
                $has_existing = count($images) > 0;
                
                foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                    if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                        $original_name = $_FILES['images']['name'][$key];
                        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
                        
                        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'])) {
                            $new_filename = 'product_' . $product_id . '_' . time() . '_' . $key . '.' . $extension;
                            $target_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($tmp_name, $target_path)) {
                                $image_url = 'uploads/products/' . $new_filename;
                                $uploaded_images[$key] = $image_url; // Map index to URL

                                $is_primary = (!$has_existing && $key === 0) ? 1 : 0;
                                $display_order = count($images) + $key;
                                
                                $img_stmt = $conn->prepare("INSERT INTO product_images (product_id, image_url, is_primary, display_order) VALUES (?, ?, ?, ?)");
                                $img_stmt->bind_param("isii", $product_id, $image_url, $is_primary, $display_order);
                                $img_stmt->execute();
                                $img_stmt->close();
                            }
                        }
                    }
                }
            }
            
            // Delete old specs and insert new ones
            $conn->query("DELETE FROM product_specifications WHERE product_id = $product_id");
            
            if (!empty($_POST['spec_label']) && is_array($_POST['spec_label'])) {
                foreach ($_POST['spec_label'] as $key => $label) {
                    $label = trim($label);
                    $value = trim($_POST['spec_value'][$key] ?? '');
                    
                    if (!empty($label)) {
                        $spec_stmt = $conn->prepare("INSERT INTO product_specifications (product_id, spec_type, spec_label, spec_value, display_order) VALUES (?, 'general', ?, ?, ?)");
                        $spec_stmt->bind_param("issi", $product_id, $label, $value, $key);
                        $spec_stmt->execute();
                        $spec_stmt->close();
                    }
                }
            }
            
            // Handle Variants Update/Insert/Delete
            
            // 1. Get IDs of variants submitted in the form
            $submitted_variant_ids = [];
            if (!empty($_POST['variant_id'])) {
                foreach ($_POST['variant_id'] as $vid) {
                    if (!empty($vid)) {
                        $submitted_variant_ids[] = (int)$vid;
                    }
                }
            }
            
            // 2. Delete variants that are NOT in the submitted list
            $existing_variants = $conn->query("SELECT variant_id FROM product_variants WHERE product_id = $product_id");
            while ($row = $existing_variants->fetch_assoc()) {
                if (!in_array($row['variant_id'], $submitted_variant_ids)) {
                    // Delete variant (cascade deletes images usually, but let's be safe)
                    $conn->query("DELETE FROM product_variants WHERE variant_id = " . $row['variant_id']);
                }
            }

            // 3. Handle Image Deletions (Specific images checked for deletion)
            if (!empty($_POST['delete_variant_images'])) {
                foreach ($_POST['delete_variant_images'] as $del_img_id) {
                    $del_img_id = (int)$del_img_id;
                    // Optional: Delete file from server
                    $img_q = $conn->query("SELECT image_url FROM variant_images WHERE variant_image_id = $del_img_id");
                    if ($img_row = $img_q->fetch_assoc()) {
                        $file_path = '../../' . $img_row['image_url'];
                        if (file_exists($file_path)) {
                            unlink($file_path);
                        }
                    }
                    $conn->query("DELETE FROM variant_images WHERE variant_image_id = $del_img_id");
                }
            }
            
            // 4. Process Variants (Update or Insert)
            if (!empty($_POST['variant_nama']) && is_array($_POST['variant_nama'])) {
                foreach ($_POST['variant_nama'] as $key => $nama_varian) {
                    $nama_varian = trim($nama_varian);
                    if (empty($nama_varian)) continue;

                    $variant_id = !empty($_POST['variant_id'][$key]) ? (int)$_POST['variant_id'][$key] : 0;
                    $warna = '';
                    $var_stok = (int)($_POST['variant_stok'][$key] ?? 0);
                    $var_harga = !empty($_POST['variant_harga'][$key]) ? (int)$_POST['variant_harga'][$key] : null;
                    $img_index = $_POST['variant_image_index'][$key] ?? '';
                    
                    // Determine primary variant image URL
                    $variant_image_url = null;
                    if ($img_index !== '') {
                        if (strpos($img_index, 'new_') === 0) {
                            $idx = (int)str_replace('new_', '', $img_index);
                            if (isset($uploaded_images[$idx])) {
                                $variant_image_url = $uploaded_images[$idx];
                            }
                        } else {
                            $variant_image_url = $img_index;
                        }
                    }

                    if ($variant_id > 0) {
                        // UPDATE existing variant
                        $sql = "UPDATE product_variants SET nama_varian = ?, stok = ?, harga_override = ?";
                        $params = ["sii", $nama_varian, $var_stok, $var_harga];
                        
                        if ($variant_image_url) {
                            $sql .= ", image_url = ?";
                            $params[0] .= "s";
                            $params[] = $variant_image_url;
                        }
                        
                        $sql .= " WHERE variant_id = ?";
                        $params[0] .= "i";
                        $params[] = $variant_id;
                        
                        $var_stmt = $conn->prepare($sql);
                        $var_stmt->bind_param(...$params);
                        $var_stmt->execute();
                        $var_stmt->close();
                        
                        $current_variant_id = $variant_id;
                    } else {
                        // INSERT new variant
                        $var_stmt = $conn->prepare("INSERT INTO product_variants (product_id, nama_varian, warna, stok, harga_override, image_url) VALUES (?, ?, ?, ?, ?, ?)");
                        $var_stmt->bind_param("issiis", $product_id, $nama_varian, $warna, $var_stok, $var_harga, $variant_image_url);
                        $var_stmt->execute();
                        $current_variant_id = $conn->insert_id;
                        $var_stmt->close();
                    }
                    
                    // 5. Handle Gallery Uploads for this variant
                    // Check if variant_images table exists
                    $table_check = $conn->query("SHOW TABLES LIKE 'variant_images'");
                    if ($table_check->num_rows > 0) {
                        
                        // SYNC PRIMARY IMAGE: 
                        // Ensure the selected 'Gambar Utama' is marked as primary in variant_images
                        if ($variant_image_url) {
                            // 1. Reset all to non-primary
                            $reset_stmt = $conn->prepare("UPDATE variant_images SET is_primary = 0 WHERE variant_id = ?");
                            $reset_stmt->bind_param("i", $current_variant_id);
                            $reset_stmt->execute();
                            $reset_stmt->close();

                            // 2. Find matching images to Dedup
                            $find_stmt = $conn->prepare("SELECT variant_image_id FROM variant_images WHERE variant_id = ? AND image_url = ?");
                            $find_stmt->bind_param("is", $current_variant_id, $variant_image_url);
                            $find_stmt->execute();
                            $res = $find_stmt->get_result();
                            
                            $found_primary = false;
                            while ($row = $res->fetch_assoc()) {
                                if (!$found_primary) {
                                    // Make this the ONE primary
                                    $conn->query("UPDATE variant_images SET is_primary = 1 WHERE variant_image_id = " . $row['variant_image_id']);
                                    $found_primary = true;
                                } else {
                                    // Delete duplicate rows of the same image
                                    $conn->query("DELETE FROM variant_images WHERE variant_image_id = " . $row['variant_image_id']);
                                }
                            }
                            $find_stmt->close();
                            
                            // 3. If not found at all, insert it as primary
                            if (!$found_primary) {
                                $ins_stmt = $conn->prepare("INSERT INTO variant_images (variant_id, image_url, is_primary, display_order) VALUES (?, ?, 1, 0)");
                                $ins_stmt->bind_param("is", $current_variant_id, $variant_image_url);
                                $ins_stmt->execute();
                                $ins_stmt->close();
                            }
                        }

                        // For now, let's just handle the gallery uploads
                        
                        $gallery_key = "variant_gallery_" . $key;
                        if (!empty($_FILES[$gallery_key]['name'][0])) {
                            $upload_dir = '../../uploads/products/';
                            
                            // Get max display order
                            $order_res = $conn->query("SELECT MAX(display_order) as max_order FROM variant_images WHERE variant_id = $current_variant_id");
                            $max_order = $order_res->fetch_assoc()['max_order'] ?? 0;
                            $order = $max_order + 1;

                            foreach ($_FILES[$gallery_key]['tmp_name'] as $g_key => $g_tmp) {
                                if ($_FILES[$gallery_key]['error'][$g_key] === UPLOAD_ERR_OK) {
                                    $g_name = $_FILES[$gallery_key]['name'][$g_key];
                                    $g_ext = strtolower(pathinfo($g_name, PATHINFO_EXTENSION));
                                    
                                    if (in_array($g_ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                                        $g_filename = 'variant_' . $current_variant_id . '_' . time() . '_' . $g_key . '.' . $g_ext;
                                        $g_target = $upload_dir . $g_filename;
                                        
                                        if (move_uploaded_file($g_tmp, $g_target)) {
                                            $g_url = 'uploads/products/' . $g_filename;
                                            $vi_stmt = $conn->prepare("INSERT INTO variant_images (variant_id, image_url, is_primary, display_order) VALUES (?, ?, 0, ?)");
                                            $vi_stmt->bind_param("isi", $current_variant_id, $g_url, $order);
                                            $vi_stmt->execute();
                                            $vi_stmt->close();
                                            $order++;
                                        }
                                    }
                                }
                            }
                        }
                    }


                }
            }
            
            header('Location: index.php?success=1');
            exit;
        } else {
            $errors[] = "Gagal menyimpan produk: " . $conn->error;
        }
    }
}

// Handle image deletion
if (isset($_GET['delete_image']) && is_numeric($_GET['delete_image'])) {
    $image_id = (int)$_GET['delete_image'];
    $img_result = $conn->query("SELECT image_url FROM product_images WHERE image_id = $image_id AND product_id = $product_id");
    if ($img_row = $img_result->fetch_assoc()) {
        $file_path = '../../' . $img_row['image_url'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        $conn->query("DELETE FROM product_images WHERE image_id = $image_id");
    }
    header("Location: edit.php?id=$product_id");
    exit;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - Z-Flask Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #161B22; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #30363D; border-radius: 3px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #00D67E; }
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
            <header class="h-16 bg-[#0D1117] border-b border-[#30363D] flex items-center justify-between px-8 z-50">
                <div class="flex items-center gap-4">
                    <a href="index.php" class="text-gray-400 hover:text-white transition"><i class="fas fa-arrow-left"></i></a>
                    <h2 class="text-xl font-bold text-white">Edit Produk</h2>
                    <span class="px-3 py-1 rounded-full bg-[#161B22] border border-[#30363D] text-xs text-gray-400">ID: <?= $product_id ?></span>
                </div>
                <div class="flex items-center gap-3">
                    <a href="index.php" class="px-4 py-2 rounded-lg border border-[#30363D] text-gray-400 hover:text-white hover:bg-[#21262D] transition">Batal</a>
                    <button type="submit" form="product-form" class="px-6 py-2 rounded-lg bg-gradient-to-r from-[#01B76D] to-[#02C374] hover:brightness-110 text-white font-medium transition">Update Produk</button>
                    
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

            <!-- Scrollable Form Content -->
            <div class="flex-1 overflow-y-auto p-8 custom-scrollbar">

                <?php if (!empty($errors)): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-4 rounded-lg mb-6">
                    <ul class="list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <form id="product-form" method="POST" enctype="multipart/form-data" class="max-w-5xl mx-auto space-y-8">
                    
                    <!-- 1. Informasi Dasar -->
                    <div class="bg-[#161B22] p-6 rounded-xl border border-[#30363D]">
                        <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                            <i class="fas fa-info-circle text-[#00D67E]"></i> Informasi Dasar
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Nama Produk -->
                            <div class="col-span-2">
                                <label class="block text-sm font-medium text-gray-400 mb-2">Nama Produk <span class="text-red-500">*</span></label>
                                <input type="text" name="nama_produk" value="<?= htmlspecialchars($product['nama_produk']) ?>" required class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-3 px-4 focus:outline-none focus:border-[#00D67E] transition">
                            </div>

                            <!-- Deskripsi -->
                            <div class="col-span-2">
                                <label class="block text-sm font-medium text-gray-400 mb-2">Deskripsi Produk</label>
                                <textarea name="deskripsi" rows="4" class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-3 px-4 focus:outline-none focus:border-[#00D67E] transition"><?= htmlspecialchars($product['deskripsi'] ?? '') ?></textarea>
                            </div>

                            <!-- Kategori -->
                            <!-- Kategori -->
                            <div>
                                <label class="block text-sm font-medium text-gray-400 mb-2">Kategori</label>
                                <div class="grid grid-cols-2 gap-3">
                                    <?php
                                    $categories = ['Panas & Dingin', 'Sport', 'Mini', 'Aksesoris'];
                                    $current_categories = !empty($product['kategori']) ? explode(',', $product['kategori']) : [];
                                    // Trim whitespace from exploded categories just in case
                                    $current_categories = array_map('trim', $current_categories);
                                    
                                    foreach ($categories as $cat):
                                        $checked = in_array($cat, $current_categories) ? 'checked' : '';
                                    ?>
                                    <label class="flex items-center gap-2 p-3 rounded-lg border border-[#30363D] bg-[#0D1117] hover:border-[#00D67E] cursor-pointer transition group">
                                        <input type="checkbox" name="kategori[]" value="<?= $cat ?>" <?= $checked ?> class="w-4 h-4 rounded border-gray-600 text-[#00D67E] focus:ring-[#00D67E] bg-[#161B22]">
                                        <span class="text-gray-300 group-hover:text-white transition"><?= $cat ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Stok -->
                            <div>
                                <label class="block text-sm font-medium text-gray-400 mb-2">Stok</label>
                                <input type="number" name="stok" value="<?= $product['stok'] ?>" min="0" class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-3 px-4 focus:outline-none focus:border-[#00D67E] transition">
                            </div>

                            <!-- Harga -->
                            <div>
                                <label class="block text-sm font-medium text-gray-400 mb-2">Harga (Rp) <span class="text-red-500">*</span></label>
                                <input type="number" name="harga" value="<?= $product['harga'] ?>" required min="1" class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-3 px-4 focus:outline-none focus:border-[#00D67E] transition">
                            </div>

                            <!-- Diskon -->
                            <div>
                                <label class="block text-sm font-medium text-gray-400 mb-2">Diskon (%) <span class="text-gray-500 text-xs">(Opsional)</span></label>
                                <input type="number" name="harga_diskon" value="<?= $product['harga_diskon'] ?? '' ?>" min="0" max="100" class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-3 px-4 focus:outline-none focus:border-[#00D67E] transition">
                            </div>
                        </div>
                    </div>

                    <!-- 2. Media Gambar -->
                    <div class="bg-[#161B22] p-6 rounded-xl border border-[#30363D]">
                        <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                            <i class="fas fa-images text-[#00D67E]"></i> Media Gambar
                        </h3>

                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <!-- Existing Images -->
                            <?php if (!empty($images)): ?>
                                <?php foreach ($images as $img): ?>
                                <div class="relative group aspect-square bg-[#0D1117] rounded-lg border border-[#30363D] overflow-hidden">
                                    <img src="../../<?= htmlspecialchars($img['image_url']) ?>" alt="Product Image" class="w-full h-full object-cover opacity-70 group-hover:opacity-100 transition">
                                    <a href="edit.php?id=<?= $product_id ?>&delete_image=<?= $img['image_id'] ?>" onclick="return confirm('Hapus gambar ini?')" class="absolute top-2 right-2 w-6 h-6 bg-red-500 rounded-full text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                                        <i class="fas fa-times text-xs"></i>
                                    </a>
                                    <?php if ($img['is_primary']): ?>
                                    <span class="absolute bottom-2 left-2 px-2 py-1 bg-[#00D67E] text-[#0D1117] text-xs font-bold rounded">Utama</span>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- New Image Previews Container -->
                            <div id="image-preview-container" class="contents"></div>

                            <!-- Add Image Dropzone -->
                            <div id="drop-zone" class="relative group aspect-square bg-[#0D1117] rounded-lg border-2 border-dashed border-[#30363D] hover:border-[#00D67E] transition flex flex-col items-center justify-center cursor-pointer">
                                <input type="file" id="file-input" name="images[]" multiple accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer z-10">
                                <div class="w-12 h-12 bg-[#21262D] rounded-full flex items-center justify-center mb-3 group-hover:bg-[#00D67E]/20 transition">
                                    <i class="fas fa-plus text-xl text-gray-400 group-hover:text-[#00D67E] transition"></i>
                                </div>
                                <span class="text-sm text-gray-400 font-medium group-hover:text-[#00D67E] transition">Tambah</span>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Spesifikasi -->
                    <div class="bg-[#161B22] p-6 rounded-xl border border-[#30363D]">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="text-lg font-bold text-white flex items-center gap-2">
                                <i class="fas fa-list-ul text-[#00D67E]"></i> Spesifikasi
                            </h3>
                            <button type="button" onclick="addSpec()" class="text-sm text-[#00D67E] hover:underline font-medium">+ Tambah Spec</button>
                        </div>

                        <div id="specs-container" class="space-y-4">
                            <?php foreach ($specs as $spec): ?>
                            <div class="flex gap-4 items-start">
                                <div class="flex-1 grid grid-cols-2 gap-4">
                                    <input type="text" name="spec_label[]" value="<?= htmlspecialchars($spec['spec_label']) ?>" placeholder="Label" class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-2 px-4 focus:outline-none focus:border-[#00D67E] transition text-sm">
                                    <input type="text" name="spec_value[]" value="<?= htmlspecialchars($spec['spec_value'] ?? '') ?>" placeholder="Value" class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-2 px-4 focus:outline-none focus:border-[#00D67E] transition text-sm">
                                </div>
                                <button type="button" onclick="this.parentElement.remove()" class="p-2 text-gray-500 hover:text-red-500 transition"><i class="fas fa-trash"></i></button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 4. Varian Warna (Renamed from Varian Produk) -->
                    <div class="bg-[#161B22] p-6 rounded-xl border border-[#30363D]">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="text-lg font-bold text-white flex items-center gap-2">
                                <i class="fas fa-palette text-[#00D67E]"></i> Varian Warna
                            </h3>
                            <button type="button" onclick="addVariant()" class="text-sm text-[#00D67E] hover:underline font-medium">+ Tambah Warna</button>
                        </div>

                        <div id="variants-container" class="space-y-4">
                            <?php $varIndex = 0; foreach ($variants as $variant): ?>
                            <div class="variant-row bg-[#0D1117] p-4 rounded-lg border border-[#30363D]">
                                <div class="grid grid-cols-12 gap-4 items-center">
                                    <input type="hidden" name="variant_id[]" value="<?= $variant['variant_id'] ?>">
                                    <div class="col-span-3">
                                        <label class="text-xs text-gray-500 block mb-1">Nama Warna</label>
                                        <input type="text" name="variant_nama[]" value="<?= htmlspecialchars($variant['nama_varian']) ?>" placeholder="Nama Warna" class="w-full bg-transparent border border-[#30363D] text-white rounded px-2 py-1 text-sm focus:outline-none focus:border-[#00D67E]">
                                    </div>
                                    <div class="col-span-2">
                                        <label class="text-xs text-gray-500 block mb-1">Stok</label>
                                        <input type="number" name="variant_stok[]" value="<?= $variant['stok'] ?>" placeholder="Stok" class="w-full bg-transparent border border-[#30363D] text-white rounded px-2 py-1 text-sm focus:outline-none focus:border-[#00D67E]">
                                    </div>
                                    <div class="col-span-2">
                                        <label class="text-xs text-gray-500 block mb-1">Harga (Opsional)</label>
                                        <input type="number" name="variant_harga[]" value="<?= $variant['harga_override'] ?? '' ?>" placeholder="Harga" class="w-full bg-transparent border border-[#30363D] text-white rounded px-2 py-1 text-sm focus:outline-none focus:border-[#00D67E]">
                                    </div>
                                    <div class="col-span-3">
                                        <label class="text-xs text-gray-500 block mb-1">Gambar Utama</label>
                                        <select name="variant_image_index[]" class="w-full bg-[#161B22] border border-[#30363D] text-gray-300 rounded text-xs py-1.5 px-2 focus:outline-none focus:border-[#00D67E]">
                                            <option value="">- Pilih Gambar -</option>
                                            <?php foreach ($images as $img): ?>
                                                <?php 
                                                $selected = ($variant['image_url'] === $img['image_url']) ? 'selected' : '';
                                                $filename = basename($img['image_url']);
                                                ?>
                                                <option value="<?= htmlspecialchars($img['image_url']) ?>" <?= $selected ?>><?= $filename ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-span-2 text-right">
                                        <button type="button" onclick="this.closest('.variant-row').remove()" class="text-gray-500 hover:text-red-500 transition p-2"><i class="fas fa-trash"></i></button>
                                    </div>
                                </div>
                                <!-- Gallery Upload Section -->
                                <div class="mt-4 pt-4 border-t border-[#30363D]">
                                    <label class="text-xs text-gray-400 block mb-2"><i class="fas fa-images mr-1"></i> Galeri Tambahan (Tampak Atas, Buka Tutup, dll)</label>
                                    
                                    <!-- Existing Gallery Images -->
                                    <?php if (!empty($variant['gallery'])): ?>
                                        <div class="grid grid-cols-6 gap-2 mb-3">
                                            <?php foreach ($variant['gallery'] as $v_img): ?>
                                                <div class="relative group aspect-square bg-[#161B22] rounded border border-[#30363D] overflow-hidden">
                                                    <img src="../../<?= htmlspecialchars($v_img['image_url']) ?>" class="w-full h-full object-cover">
                                                    
                                                    <!-- Overlay & Controls -->
                                                    <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition duration-200">
                                                        <?php if ($v_img['is_primary']): ?>
                                                            <span class="absolute top-1 left-1 text-[10px] bg-[#00D67E] text-white px-1.5 py-0.5 rounded font-medium shadow-sm">Utama</span>
                                                        <?php else: ?>
                                                            <label class="absolute top-1 right-1 w-6 h-6 bg-red-500 hover:bg-red-600 text-white rounded-full flex items-center justify-center cursor-pointer shadow-md transform scale-0 group-hover:scale-100 transition-all duration-200" title="Hapus Gambar">
                                                                <input type="checkbox" name="delete_variant_images[]" value="<?= $v_img['variant_image_id'] ?>" class="hidden" onchange="this.closest('.group').classList.toggle('opacity-50'); this.closest('.group').classList.toggle('grayscale'); this.parentElement.classList.toggle('bg-gray-500');">
                                                                <i class="fas fa-times text-xs"></i>
                                                            </label>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- New Upload Input -->
                                    <div class="flex flex-col gap-2">
                                        <input type="file" 
                                               id="variant_gallery_input_<?= $varIndex ?>"
                                               name="variant_gallery_<?= $varIndex ?>[]" 
                                               multiple 
                                               accept="image/*" 
                                               class="w-full text-xs text-gray-400 file:mr-2 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:font-medium file:bg-[#00D67E]/20 file:text-[#00D67E] hover:file:bg-[#00D67E]/30 file:cursor-pointer"
                                               onchange="previewVariantGallery(this, 'preview_container_<?= $varIndex ?>')">
                                        
                                        <!-- Preview Container for New Uploads -->
                                        <div id="preview_container_<?= $varIndex ?>" class="grid grid-cols-6 gap-2 mt-2 hidden"></div>
                                        
                                        <p class="text-[10px] text-gray-600">Pilih beberapa gambar sekaligus. Gambar baru akan muncul di preview.</p>
                                    </div>
                                </div>
                            </div>
                            <?php $varIndex++; endforeach; ?>
                        </div>
                    </div>

                </form>

            </div>
        </main>
    </div>

    <script>
        // Pass existing images to JS
        const existingImages = <?= json_encode($images) ?>;
        // Global array to store uploaded filenames
        let uploadedFilenames = [];

        function addSpec() {
            const container = document.getElementById('specs-container');
            const div = document.createElement('div');
            div.className = 'flex gap-4 items-start';
            div.innerHTML = `
                <div class="flex-1 grid grid-cols-2 gap-4">
                    <input type="text" name="spec_label[]" placeholder="Label (ex: Material)" class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-2 px-4 focus:outline-none focus:border-[#00D67E] transition text-sm">
                    <input type="text" name="spec_value[]" placeholder="Value (ex: Stainless Steel)" class="w-full bg-[#0D1117] border border-[#30363D] text-white rounded-lg py-2 px-4 focus:outline-none focus:border-[#00D67E] transition text-sm">
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="p-2 text-gray-500 hover:text-red-500 transition"><i class="fas fa-trash"></i></button>
            `;
            container.appendChild(div);
        }

        // Build dropdown options HTML from existing images AND uploadedFilenames
        function buildImageOptions() {
            let options = '<option value="">- Pilih Gambar -</option>';
            
            // Add existing images
            existingImages.forEach((img, index) => {
                const filename = img.image_url.split('/').pop();
                options += `<option value="uploads/products/${filename}">${filename} (Lama)</option>`;
            });

            // Add new uploaded images
            uploadedFilenames.forEach((name, index) => {
                options += `<option value="new_${index}">${name} (Baru)</option>`;
            });
            
            return options;
        }

        // Update all existing variant dropdowns
        function updateAllDropdowns() {
            const options = buildImageOptions();
            document.querySelectorAll('select[name="variant_image_index[]"]').forEach(select => {
                const currentValue = select.value;
                select.innerHTML = options;
                // Try to restore previous selection
                if (currentValue && select.querySelector(`option[value="${currentValue}"]`)) {
                    select.value = currentValue;
                }
            });
        }

        let variantCounter = <?= count($variants) ?>;
        
        // Preview Variant Gallery
        function previewVariantGallery(input, containerId) {
            const container = document.getElementById(containerId);
            container.innerHTML = '';
            container.classList.remove('hidden');

            if (input.files) {
                Array.from(input.files).forEach(file => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const div = document.createElement('div');
                        div.className = 'aspect-square bg-[#161B22] rounded border border-[#30363D] overflow-hidden relative';
                        div.innerHTML = `
                            <img src="${e.target.result}" class="w-full h-full object-cover">
                            <div class="absolute bottom-0 left-0 right-0 bg-black/60 text-[8px] text-white px-1 truncate">
                                ${file.name}
                            </div>
                        `;
                        container.appendChild(div);
                    }
                    reader.readAsDataURL(file);
                });
            }
        }

        function addVariant() {
            const container = document.getElementById('variants-container');
            const div = document.createElement('div');
            div.className = 'variant-row bg-[#0D1117] p-4 rounded-lg border border-[#30363D]';
            
            const imageOptions = buildImageOptions();
            const currentIndex = variantCounter;
            variantCounter++;

            div.innerHTML = `
                <div class="grid grid-cols-12 gap-4 items-center">
                    <div class="col-span-3">
                        <label class="text-xs text-gray-500 block mb-1">Nama Warna</label>
                        <input type="text" name="variant_nama[]" placeholder="Nama Warna" class="w-full bg-transparent border border-[#30363D] text-white rounded px-2 py-1 text-sm focus:outline-none focus:border-[#00D67E]">
                    </div>
                    <div class="col-span-2">
                        <label class="text-xs text-gray-500 block mb-1">Stok</label>
                        <input type="number" name="variant_stok[]" placeholder="0" class="w-full bg-transparent border border-[#30363D] text-white rounded px-2 py-1 text-sm focus:outline-none focus:border-[#00D67E]">
                    </div>
                    <div class="col-span-2">
                        <label class="text-xs text-gray-500 block mb-1">Harga (Opsional)</label>
                        <input type="number" name="variant_harga[]" placeholder="" class="w-full bg-transparent border border-[#30363D] text-white rounded px-2 py-1 text-sm focus:outline-none focus:border-[#00D67E]">
                    </div>
                    <div class="col-span-3">
                        <label class="text-xs text-gray-500 block mb-1">Gambar Utama</label>
                        <select name="variant_image_index[]" class="w-full bg-[#161B22] border border-[#30363D] text-gray-300 rounded text-xs py-1.5 px-2 focus:outline-none focus:border-[#00D67E]">
                            ${imageOptions}
                        </select>
                    </div>
                    <div class="col-span-2 text-right">
                        <button type="button" onclick="this.closest('.variant-row').remove()" class="text-gray-500 hover:text-red-500 transition p-2"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
                <!-- Gallery Upload Section -->
                <div class="mt-4 pt-4 border-t border-[#30363D]">
                    <label class="text-xs text-gray-400 block mb-2"><i class="fas fa-images mr-1"></i> Galeri Tambahan (Tampak Atas, Buka Tutup, dll)</label>
                    <div class="flex flex-col gap-2">
                        <input type="file" 
                               name="variant_gallery_${currentIndex}[]" 
                               multiple 
                               accept="image/*" 
                               class="w-full text-xs text-gray-400 file:mr-2 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:font-medium file:bg-[#00D67E]/20 file:text-[#00D67E] hover:file:bg-[#00D67E]/30 file:cursor-pointer"
                               onchange="previewVariantGallery(this, 'preview_container_new_${currentIndex}')">
                        <div id="preview_container_new_${currentIndex}" class="grid grid-cols-6 gap-2 mt-2 hidden"></div>
                        <p class="text-[10px] text-gray-600">Pilih beberapa gambar sekaligus. Gambar baru akan muncul di preview.</p>
                    </div>
                </div>
            `;
            container.appendChild(div);
        }

        // Image Upload Preview Logic
        const dropZone = document.getElementById('drop-zone');
        const fileInput = document.getElementById('file-input');
        const previewContainer = document.getElementById('image-preview-container');

        // Highlight drop zone on drag over
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('border-[#00D67E]', 'bg-[#161B22]/50');
        });

        // Remove highlight on drag leave
        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('border-[#00D67E]', 'bg-[#161B22]/50');
        });

        // Handle file drop
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('border-[#00D67E]', 'bg-[#161B22]/50');
            
            if (e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                handleFiles(e.dataTransfer.files);
            }
        });

        // Handle file selection via click
        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                handleFiles(fileInput.files);
            }
        });

        function handleFiles(files) {
            // Ensure container is visible
            previewContainer.classList.remove('hidden');
            
            // We append new previews. 
            // Note: If user selects files multiple times, file input only keeps the last selection.
            // But we are just showing previews here.
            
            Array.from(files).forEach((file, index) => {
                if (file.type.startsWith('image/')) {
                    uploadedFilenames.push(file.name);
                    
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const div = document.createElement('div');
                        div.className = 'relative group aspect-square bg-[#0D1117] rounded-lg border border-[#30363D] overflow-hidden new-preview'; 
                        
                        div.innerHTML = `
                            <img src="${e.target.result}" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                                <span class="text-white text-xs font-medium bg-black/50 px-2 py-1 rounded">${file.name}</span>
                            </div>
                        `;
                        previewContainer.appendChild(div);
                    };
                    reader.readAsDataURL(file);
                }
            });

            // Update all existing variant dropdowns with new filenames
            updateAllDropdowns();
        }
    </script>

</body>
</html>

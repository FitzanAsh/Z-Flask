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
$user_id = $_SESSION['admin_id'];

$conn = getDBConnection();
$errors = [];
$success_msg = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update_store':
            $settings = [
                'store_name' => trim($_POST['store_name'] ?? ''),
                'store_email' => trim($_POST['store_email'] ?? ''),
                'store_phone' => trim($_POST['store_phone'] ?? ''),
                'store_whatsapp' => trim($_POST['store_whatsapp'] ?? ''),
                'store_address' => trim($_POST['store_address'] ?? ''),
                'komerce_api_key' => trim($_POST['komerce_api_key'] ?? ''),
            ];
            
            foreach ($settings as $key => $value) {
                $stmt = $conn->prepare("INSERT INTO store_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->bind_param("sss", $key, $value, $value);
                $stmt->execute();
            }
            $success_msg = "Informasi toko berhasil diperbarui!";
            break;
            
        case 'change_password':
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            // Verify current password
            $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
            if (!password_verify($current_password, $user['password'])) {
                $errors[] = "Password saat ini tidak valid.";
            } elseif (strlen($new_password) < 6) {
                $errors[] = "Password baru minimal 6 karakter.";
            } elseif ($new_password !== $confirm_password) {
                $errors[] = "Konfirmasi password tidak cocok.";
            } else {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $stmt->bind_param("si", $hashed, $user_id);
                if ($stmt->execute()) {
                    $success_msg = "Password berhasil diubah!";
                }
            }
            break;
            
        case 'add_bank':
            $bank_code = strtoupper(trim($_POST['bank_code'] ?? ''));
            $bank_name = trim($_POST['bank_name'] ?? '');
            $account_number = trim($_POST['account_number'] ?? '');
            $account_holder = trim($_POST['account_holder'] ?? '');
            
            if ($bank_code && $bank_name && $account_number && $account_holder) {
                $stmt = $conn->prepare("INSERT INTO bank_accounts (bank_code, bank_name, account_number, account_holder) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $bank_code, $bank_name, $account_number, $account_holder);
                if ($stmt->execute()) {
                    $success_msg = "Rekening bank berhasil ditambahkan!";
                }
            }
            break;
            
        case 'toggle_bank':
            $account_id = (int)($_POST['account_id'] ?? 0);
            $is_active = (int)($_POST['is_active'] ?? 0);
            $stmt = $conn->prepare("UPDATE bank_accounts SET is_active = ? WHERE account_id = ?");
            $stmt->bind_param("ii", $is_active, $account_id);
            $stmt->execute();
            $success_msg = "Status rekening diperbarui!";
            break;
            
        case 'delete_bank':
            $account_id = (int)($_POST['account_id'] ?? 0);
            $stmt = $conn->prepare("DELETE FROM bank_accounts WHERE account_id = ?");
            $stmt->bind_param("i", $account_id);
            $stmt->execute();
            $success_msg = "Rekening berhasil dihapus!";
            break;
            
        case 'add_ewallet':
            $ewallet_code = strtoupper(trim($_POST['ewallet_code'] ?? ''));
            $ewallet_name = trim($_POST['ewallet_name'] ?? '');
            $phone_number = trim($_POST['phone_number'] ?? '');
            $account_name = trim($_POST['account_name'] ?? '');
            
            if ($ewallet_code && $ewallet_name && $phone_number && $account_name) {
                $stmt = $conn->prepare("INSERT INTO ewallet_accounts (ewallet_code, ewallet_name, phone_number, account_name) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $ewallet_code, $ewallet_name, $phone_number, $account_name);
                if ($stmt->execute()) {
                    $success_msg = "E-Wallet berhasil ditambahkan!";
                }
            }
            break;
            
        case 'toggle_ewallet':
            $ewallet_id = (int)($_POST['ewallet_id'] ?? 0);
            $is_active = (int)($_POST['is_active'] ?? 0);
            $stmt = $conn->prepare("UPDATE ewallet_accounts SET is_active = ? WHERE ewallet_id = ?");
            $stmt->bind_param("ii", $is_active, $ewallet_id);
            $stmt->execute();
            $success_msg = "Status e-wallet diperbarui!";
            break;
            
        case 'toggle_shipping':
            $shipping_id = (int)($_POST['shipping_id'] ?? 0);
            $is_active = (int)($_POST['is_active'] ?? 0);
            $stmt = $conn->prepare("UPDATE shipping_methods SET is_active = ? WHERE shipping_id = ?");
            $stmt->bind_param("ii", $is_active, $shipping_id);
            $stmt->execute();
            $success_msg = "Status pengiriman diperbarui!";
            break;
            
        case 'toggle_payment':
            $payment_type = $_POST['payment_type'] ?? '';
            $is_enabled = (int)($_POST['is_enabled'] ?? 0);
            $stmt = $conn->prepare("UPDATE payment_settings SET is_enabled = ? WHERE payment_type = ?");
            $stmt->bind_param("is", $is_enabled, $payment_type);
            $stmt->execute();
            $success_msg = "Metode pembayaran diperbarui!";
            break;
    }
}

// Fetch store settings
$store_settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM store_settings");
while ($row = $result->fetch_assoc()) {
    $store_settings[$row['setting_key']] = $row['setting_value'];
}

// Fetch bank accounts
$bank_accounts = [];
$result = $conn->query("SELECT * FROM bank_accounts ORDER BY display_order, account_id");
while ($row = $result->fetch_assoc()) {
    $bank_accounts[] = $row;
}

// Fetch e-wallet accounts
$ewallet_accounts = [];
$result = $conn->query("SELECT * FROM ewallet_accounts ORDER BY display_order, ewallet_id");
while ($row = $result->fetch_assoc()) {
    $ewallet_accounts[] = $row;
}

// Fetch shipping methods
$shipping_methods = [];
$result = $conn->query("SELECT * FROM shipping_methods ORDER BY display_order, shipping_id");
while ($row = $result->fetch_assoc()) {
    $shipping_methods[] = $row;
}

// Fetch payment settings
$payment_settings = [];
$result = $conn->query("SELECT * FROM payment_settings");
while ($row = $result->fetch_assoc()) {
    $payment_settings[$row['payment_type']] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Z-Flask Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .toggle-checkbox:checked { right: 0; border-color: #00D67E; }
        .toggle-checkbox:checked + .toggle-label { background-color: #00D67E; }
        .section-card { background: #161B22; border: 1px solid #30363D; border-radius: 12px; padding: 24px; margin-bottom: 24px; }
        .form-input { background: #0D1117; border: 1px solid #30363D; color: white; border-radius: 8px; padding: 12px 16px; width: 100%; }
        .form-input:focus { outline: none; border-color: #00D67E; }
        .bank-badge { padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 12px; min-width: 60px; text-align: center; }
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
                <a href="../promos/index.php" class="flex items-center gap-3 px-4 py-3 text-gray-400 hover:bg-[#21262D] hover:text-white rounded-r-lg transition-all group">
                    <i class="fas fa-ticket-alt w-5 group-hover:text-[#00D67E] transition-colors"></i>
                    <span>Promo</span>
                </a>

                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mt-6 mb-2">Akun</p>

                <a href="index.php" class="relative flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-[#01B76D] to-[#02C374] text-white rounded-r-lg overflow-hidden shadow-md transition-all">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-[#018C53]"></div>
                    <i class="fas fa-cog w-5"></i>
                    <span class="font-medium">Pengaturan</span>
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
                    <h2 class="text-xl font-bold text-white">Pengaturan</h2>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm text-gray-400"><?= htmlspecialchars($admin_name) ?></span>
                    <span class="text-xs text-gray-500">Administrator</span>
                    <div class="w-10 h-10 rounded-full bg-[#00D67E] flex items-center justify-center text-white font-bold"><?= $initial ?></div>
                </div>
            </header>

            <!-- Scrollable Content -->
            <div class="flex-1 overflow-y-auto p-8">

                <?php if ($success_msg): ?>
                <div class="bg-[#00D67E]/10 border border-[#00D67E]/20 text-[#00D67E] p-4 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success_msg) ?></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-4 rounded-lg mb-6">
                    <ul class="list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <div class="max-w-4xl mx-auto space-y-6">

                    <!-- Store Information -->
                    <div class="section-card">
                        <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                            <i class="fas fa-store text-[#00D67E]"></i> Informasi Toko
                        </h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_store">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-sm text-gray-400 mb-2">Nama Toko</label>
                                    <input type="text" name="store_name" class="form-input" value="<?= htmlspecialchars($store_settings['store_name'] ?? 'Z-Flask Indonesia') ?>">
                                </div>
                                <div>
                                    <label class="block text-sm text-gray-400 mb-2">Email Toko</label>
                                    <input type="email" name="store_email" class="form-input" value="<?= htmlspecialchars($store_settings['store_email'] ?? '') ?>">
                                </div>
                                <div>
                                    <label class="block text-sm text-gray-400 mb-2">No. Telepon</label>
                                    <input type="text" name="store_phone" class="form-input" value="<?= htmlspecialchars($store_settings['store_phone'] ?? '') ?>">
                                </div>
                                <div>
                                    <label class="block text-sm text-gray-400 mb-2">WhatsApp</label>
                                    <input type="text" name="store_whatsapp" class="form-input" value="<?= htmlspecialchars($store_settings['store_whatsapp'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="block text-sm text-gray-400 mb-2">Alamat Toko</label>
                                <textarea name="store_address" rows="2" class="form-input"><?= htmlspecialchars($store_settings['store_address'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-4">
                                <label class="block text-sm text-gray-400 mb-2">Komerce API Key (untuk ongkir)</label>
                                <input type="text" name="komerce_api_key" class="form-input" placeholder="5GQpiH8A32c6d41fcbc71829xbJ3TBmO" value="<?= htmlspecialchars($store_settings['komerce_api_key'] ?? '') ?>">
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-6 py-2 rounded-lg bg-gradient-to-r from-[#01B76D] to-[#02C374] hover:brightness-110 text-white font-medium transition flex items-center gap-2">
                                    <i class="fas fa-save"></i> Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Change Password -->
                    <div class="section-card">
                        <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                            <i class="fas fa-key text-[#00D67E]"></i> Ubah Password
                        </h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="change_password">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm text-gray-400 mb-2">Password Saat Ini *</label>
                                        <div class="relative">
                                            <input type="password" name="current_password" id="current_password" class="form-input pr-10" placeholder="Masukkan password saat ini">
                                            <button type="button" onclick="togglePassword('current_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-white">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-1">Verifikasi identitas Anda</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm text-gray-400 mb-2">Password Baru *</label>
                                        <div class="relative">
                                            <input type="password" name="new_password" id="new_password" class="form-input pr-10" placeholder="Masukkan password baru">
                                            <button type="button" onclick="togglePassword('new_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-white">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-1">Minimal 6 karakter</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm text-gray-400 mb-2">Konfirmasi Password Baru *</label>
                                        <div class="relative">
                                            <input type="password" name="confirm_password" id="confirm_password" class="form-input pr-10" placeholder="Ulangi password baru">
                                            <button type="button" onclick="togglePassword('confirm_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-white">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <div class="bg-[#21262D] p-4 rounded-lg border border-[#30363D] mb-4">
                                        <h4 class="font-medium text-white mb-3 flex items-center gap-2">
                                            <i class="fas fa-shield-alt text-[#00D67E]"></i> Persyaratan Password
                                        </h4>
                                        <ul class="text-sm text-gray-400 space-y-2">
                                            <li class="flex items-center gap-2"><i class="fas fa-circle text-[4px]"></i> Minimal 6 karakter</li>
                                            <li class="flex items-center gap-2"><i class="fas fa-circle text-[4px]"></i> Mengandung huruf</li>
                                            <li class="flex items-center gap-2"><i class="fas fa-circle text-[4px]"></i> Mengandung angka</li>
                                        </ul>
                                    </div>
                                    <div class="bg-yellow-500/10 p-4 rounded-lg border border-yellow-500/20">
                                        <p class="text-yellow-400 text-sm flex items-start gap-2">
                                            <i class="fas fa-exclamation-triangle mt-0.5"></i>
                                            <span>Setelah mengubah password, Anda akan tetap login, tapi sesi lain akan dihentikan.</span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-end gap-3 mt-6">
                                <button type="button" onclick="this.form.reset()" class="px-4 py-2 border border-[#30363D] rounded-lg text-gray-400 hover:text-white transition">
                                    <i class="fas fa-times mr-1"></i> Batal
                                </button>
                                <button type="submit" class="px-6 py-2 rounded-lg bg-gradient-to-r from-[#01B76D] to-[#02C374] hover:brightness-110 text-white font-medium transition flex items-center gap-2">
                                    <i class="fas fa-key"></i> Ubah Password
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Bank Accounts -->
                    <div class="section-card">
                        <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                            <i class="fas fa-credit-card text-[#00D67E]"></i> Rekening Bank
                        </h3>
                        
                        <div class="space-y-3 mb-6">
                            <?php foreach ($bank_accounts as $bank): ?>
                            <div class="flex items-center justify-between p-4 bg-[#21262D] rounded-lg border border-[#30363D]">
                                <div class="flex items-center gap-4">
                                    <span class="bank-badge bg-<?= strtolower($bank['bank_code']) === 'bsi' ? 'emerald-600' : (strtolower($bank['bank_code']) === 'bca' ? 'blue-600' : (strtolower($bank['bank_code']) === 'mandiri' ? 'yellow-600' : (strtolower($bank['bank_code']) === 'bni' ? 'orange-600' : 'purple-600'))) ?> text-white">
                                        <?= htmlspecialchars($bank['bank_code']) ?>
                                    </span>
                                    <div>
                                        <p class="font-medium text-white"><?= htmlspecialchars($bank['bank_name']) ?></p>
                                        <p class="text-sm text-gray-400"><?= htmlspecialchars($bank['account_number']) ?> - <?= htmlspecialchars($bank['account_holder']) ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="toggle_bank">
                                        <input type="hidden" name="account_id" value="<?= $bank['account_id'] ?>">
                                        <input type="hidden" name="is_active" value="<?= $bank['is_active'] ? 0 : 1 ?>">
                                        <button type="submit" class="px-3 py-1 rounded text-xs font-medium <?= $bank['is_active'] ? 'bg-green-500/20 text-green-400' : 'bg-gray-500/20 text-gray-400' ?>">
                                            <?= $bank['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                        </button>
                                    </form>
                                    <button onclick="openEditBank(<?= htmlspecialchars(json_encode($bank)) ?>)" class="text-gray-400 hover:text-[#00D67E]">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <form method="POST" class="inline" onsubmit="return confirm('Hapus rekening ini?')">
                                        <input type="hidden" name="action" value="delete_bank">
                                        <input type="hidden" name="account_id" value="<?= $bank['account_id'] ?>">
                                        <button type="submit" class="text-gray-400 hover:text-red-400">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <button onclick="document.getElementById('addBankModal').classList.remove('hidden')" class="text-[#00D67E] hover:text-[#00C271] font-medium flex items-center gap-2">
                            <i class="fas fa-plus"></i> Tambah Rekening
                        </button>
                    </div>

                    <!-- E-Wallet -->
                    <div class="section-card">
                        <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                            <i class="fas fa-wallet text-[#00D67E]"></i> E-Wallet
                        </h3>
                        
                        <div class="space-y-3 mb-6">
                            <?php foreach ($ewallet_accounts as $ewallet): ?>
                            <div class="flex items-center justify-between p-4 bg-[#21262D] rounded-lg border border-[#30363D]">
                                <div class="flex items-center gap-4">
                                    <span class="bank-badge bg-<?= strtolower($ewallet['ewallet_code']) === 'dana' ? 'blue-500' : (strtolower($ewallet['ewallet_code']) === 'ovo' ? 'purple-600' : (strtolower($ewallet['ewallet_code']) === 'gopay' ? 'green-500' : 'orange-500')) ?> text-white">
                                        <?= htmlspecialchars($ewallet['ewallet_code']) ?>
                                    </span>
                                    <div>
                                        <p class="font-medium text-white"><?= htmlspecialchars($ewallet['ewallet_name']) ?></p>
                                        <p class="text-sm text-gray-400"><?= htmlspecialchars($ewallet['phone_number']) ?> - <?= htmlspecialchars($ewallet['account_name']) ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="toggle_ewallet">
                                        <input type="hidden" name="ewallet_id" value="<?= $ewallet['ewallet_id'] ?>">
                                        <input type="hidden" name="is_active" value="<?= $ewallet['is_active'] ? 0 : 1 ?>">
                                        <button type="submit" class="px-3 py-1 rounded text-xs font-medium <?= $ewallet['is_active'] ? 'bg-green-500/20 text-green-400' : 'bg-gray-500/20 text-gray-400' ?>">
                                            <?= $ewallet['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <button onclick="document.getElementById('addEwalletModal').classList.remove('hidden')" class="text-[#00D67E] hover:text-[#00C271] font-medium flex items-center gap-2">
                            <i class="fas fa-plus"></i> Tambah E-Wallet
                        </button>
                    </div>

                    <!-- Shipping Methods -->
                    <div class="section-card">
                        <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                            <i class="fas fa-truck text-[#00D67E]"></i> Metode Pengiriman
                        </h3>
                        
                        <div class="space-y-3">
                            <?php foreach ($shipping_methods as $shipping): ?>
                            <div class="flex items-center justify-between p-4 bg-[#21262D] rounded-lg border border-[#30363D]">
                                <div class="flex items-center gap-4">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="toggle_shipping">
                                        <input type="hidden" name="shipping_id" value="<?= $shipping['shipping_id'] ?>">
                                        <input type="hidden" name="is_active" value="<?= $shipping['is_active'] ? 0 : 1 ?>">
                                        <button type="submit" class="w-5 h-5 rounded border-2 <?= $shipping['is_active'] ? 'bg-[#00D67E] border-[#00D67E]' : 'border-gray-500' ?> flex items-center justify-center">
                                            <?php if ($shipping['is_active']): ?>
                                            <i class="fas fa-check text-white text-xs"></i>
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                    <div>
                                        <p class="font-medium text-white"><?= htmlspecialchars($shipping['courier_name']) ?></p>
                                    </div>
                                </div>
                                <div>
                                    <?php 
                                    $services = json_decode($shipping['services'] ?? '[]', true);
                                    echo '<span class="text-sm text-gray-400">' . implode(', ', $services) . '</span>';
                                    ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Payment Methods -->
                    <div class="section-card">
                        <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                            <i class="fas fa-money-bill-wave text-[#00D67E]"></i> Metode Pembayaran
                        </h3>
                        
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <?php 
                            $payment_types = [
                                'bank_transfer' => ['label' => 'Transfer Bank', 'icon' => 'fa-university'],
                                'ewallet' => ['label' => 'E-Wallet', 'icon' => 'fa-wallet'],
                                'qris' => ['label' => 'QRIS', 'icon' => 'fa-qrcode'],
                                'cod' => ['label' => 'COD', 'icon' => 'fa-hand-holding-usd']
                            ];
                            foreach ($payment_types as $type => $info): 
                                $is_enabled = isset($payment_settings[$type]) && $payment_settings[$type]['is_enabled'];
                            ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="toggle_payment">
                                <input type="hidden" name="payment_type" value="<?= $type ?>">
                                <input type="hidden" name="is_enabled" value="<?= $is_enabled ? 0 : 1 ?>">
                                <button type="submit" class="w-full p-4 rounded-lg border-2 transition <?= $is_enabled ? 'border-[#00D67E] bg-[#00D67E]/10' : 'border-[#30363D] bg-[#21262D]' ?>">
                                    <i class="fas <?= $info['icon'] ?> text-2xl mb-2 <?= $is_enabled ? 'text-[#00D67E]' : 'text-gray-500' ?>"></i>
                                    <p class="text-sm font-medium <?= $is_enabled ? 'text-white' : 'text-gray-400' ?>"><?= $info['label'] ?></p>
                                </button>
                            </form>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>
            </div>
        </main>
    </div>

    <!-- Add Bank Modal -->
    <div id="addBankModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center">
        <div class="bg-[#161B22] rounded-xl border border-[#30363D] p-6 w-full max-w-md">
            <h3 class="text-lg font-bold text-white mb-4">Tambah Rekening Bank</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add_bank">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Kode Bank</label>
                        <input type="text" name="bank_code" class="form-input" placeholder="BCA, MANDIRI, BSI, dll" required>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Nama Bank</label>
                        <input type="text" name="bank_name" class="form-input" placeholder="Bank Central Asia" required>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Nomor Rekening</label>
                        <input type="text" name="account_number" class="form-input" placeholder="1234567890" required>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Nama Pemilik</label>
                        <input type="text" name="account_holder" class="form-input" placeholder="Z-Flask Indonesia" required>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="document.getElementById('addBankModal').classList.add('hidden')" class="px-4 py-2 border border-[#30363D] rounded-lg text-gray-400 hover:text-white transition">Batal</button>
                    <button type="submit" class="px-6 py-2 rounded-lg bg-[#00D67E] text-white font-medium">Tambah</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add E-Wallet Modal -->
    <div id="addEwalletModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center">
        <div class="bg-[#161B22] rounded-xl border border-[#30363D] p-6 w-full max-w-md">
            <h3 class="text-lg font-bold text-white mb-4">Tambah E-Wallet</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add_ewallet">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Kode E-Wallet</label>
                        <input type="text" name="ewallet_code" class="form-input" placeholder="DANA, OVO, GOPAY" required>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Nama E-Wallet</label>
                        <input type="text" name="ewallet_name" class="form-input" placeholder="DANA" required>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Nomor HP</label>
                        <input type="text" name="phone_number" class="form-input" placeholder="081234567890" required>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Nama Akun</label>
                        <input type="text" name="account_name" class="form-input" placeholder="Z-Flask Indonesia" required>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="document.getElementById('addEwalletModal').classList.add('hidden')" class="px-4 py-2 border border-[#30363D] rounded-lg text-gray-400 hover:text-white transition">Batal</button>
                    <button type="submit" class="px-6 py-2 rounded-lg bg-[#00D67E] text-white font-medium">Tambah</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function togglePassword(id) {
            const input = document.getElementById(id);
            const icon = input.nextElementSibling.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>

</body>
</html>

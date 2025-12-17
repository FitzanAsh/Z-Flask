<?php
/**
 * Payment Page
 * Shows payment instructions, bank/e-wallet/QRIS info, and proof upload form
 */

session_start();
require_once 'config/database.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login');
    exit;
}

$order_id = $_GET['order_id'] ?? null;
if (!$order_id) {
    header('Location: profile?tab=orders');
    exit;
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Fetch order
$order_stmt = $conn->prepare("SELECT o.*, u.nama as user_nama, u.email 
                              FROM orders o 
                              JOIN users u ON o.user_id = u.user_id 
                              WHERE o.order_id = ? AND o.user_id = ?");
$order_stmt->bind_param("ii", $order_id, $user_id);
$order_stmt->execute();
$order = $order_stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: profile?tab=orders');
    exit;
}

// Fetch order items
$items_stmt = $conn->prepare("SELECT oi.*, p.nama_produk, pv.nama_varian,
                              COALESCE(pv.image_url, (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1)) as image_url
                              FROM order_items oi
                              JOIN products p ON oi.product_id = p.product_id
                              LEFT JOIN product_variants pv ON oi.variant_id = pv.variant_id
                              WHERE oi.order_id = ?");
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$order_items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Load payment config
$payment_config = require 'config/payment.php';

// Determine which payment method was selected
$payment_method = 'bank'; // Default
if (strpos($order['metode_pembayaran'], 'E-Wallet') !== false) {
    $payment_method = 'ewallet';
} elseif (strpos($order['metode_pembayaran'], 'QRIS') !== false) {
    $payment_method = 'qris';
}

$method_info = $payment_config['methods'][$payment_method];

// Variables for header
$is_logged_in = true;
$user_name = $_SESSION['user_name'] ?? 'User';
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];

// Generate WhatsApp link
$wa_message = str_replace(
    ['{order_id}', '{total}', '{method}'],
    [$order['kode_order'], number_format($order['total_akhir'], 0, ',', '.'), $order['metode_pembayaran']],
    $payment_config['wa_template']
);
$wa_link = 'https://wa.me/' . $payment_config['seller_whatsapp'] . '?text=' . urlencode($wa_message);

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - <?= $order['kode_order'] ?> - Z-Flask</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #0D1117; color: white; }
        .card { background-color: #161B22; border: 1px solid #30363D; border-radius: 0.75rem; padding: 1.5rem; }
        .copy-btn { cursor: pointer; transition: all 0.2s; }
        .copy-btn:hover { color: #00D67E; }
        .copy-btn.copied { color: #00D67E; }
    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <div class="container mx-auto px-4 md:px-16 py-8 pt-24">
        
        <!-- Success Alert -->
        <div class="bg-[#00D67E]/10 border border-[#00D67E]/30 rounded-xl p-6 mb-8 flex items-start gap-4">
            <div class="w-12 h-12 rounded-full bg-[#00D67E] flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check text-[#0D1117] text-xl"></i>
            </div>
            <div>
                <h2 class="text-xl font-bold text-white mb-1">Pesanan Berhasil Dibuat!</h2>
                <p class="text-gray-400">Silakan selesaikan pembayaran dalam waktu <span class="text-[#00D67E] font-bold">24 jam</span></p>
            </div>
        </div>

        <div class="flex flex-col md:flex-row gap-8 items-start relative">
            
            <!-- LEFT: Payment Info -->
            <div class="flex-1 min-w-0 space-y-6">
                
                <!-- Order Info -->
                <div class="card">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <p class="text-gray-400 text-sm">Nomor Pesanan</p>
                            <p class="text-[#00D67E] font-mono font-bold text-lg"><?= $order['kode_order'] ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-gray-400 text-sm">Status Pembayaran</p>
                            <?php if ($order['payment_status'] === 'pending'): ?>
                            <span class="inline-block px-3 py-1 bg-yellow-500/10 text-yellow-500 rounded-full text-sm font-bold">Menunggu Pembayaran</span>
                            <?php elseif ($order['payment_status'] === 'paid'): ?>
                            <span class="inline-block px-3 py-1 bg-[#00D67E]/10 text-[#00D67E] rounded-full text-sm font-bold">Sudah Dibayar</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="border-t border-[#30363D] pt-4">
                        <div class="flex justify-between text-sm mb-2">
                            <span class="text-gray-400">Metode Pembayaran</span>
                            <span class="text-white font-medium"><?= htmlspecialchars($order['metode_pembayaran']) ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-400">Tanggal Pesanan</span>
                            <span class="text-white font-medium"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Payment Instructions -->
                <div class="card">
                    <h3 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                        <i class="<?= $method_info['icon'] ?> text-[#00D67E]"></i>
                        <?= $method_info['name'] ?>
                    </h3>
                    
                    <?php if ($payment_method === 'bank'): ?>
                    <!-- Bank Transfer -->
                    <div class="bg-[#0D1117] rounded-lg p-4 mb-4">
                        <p class="text-gray-400 text-sm mb-1">Bank</p>
                        <p class="text-white font-bold"><?= $method_info['bank_name'] ?></p>
                        <p class="text-gray-400 text-sm mt-3 mb-1">Nomor Rekening</p>
                        <div class="flex items-center gap-3">
                            <p class="text-[#00D67E] font-mono font-bold text-xl" id="account-number"><?= $method_info['account_number'] ?></p>
                            <button onclick="copyToClipboard('<?= $method_info['account_number'] ?>')" class="copy-btn text-gray-400">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                        <p class="text-gray-400 text-sm mt-3 mb-1">Atas Nama</p>
                        <p class="text-white font-bold"><?= $method_info['account_name'] ?></p>
                    </div>
                    
                    <?php elseif ($payment_method === 'ewallet'): ?>
                    <!-- E-Wallet -->
                    <div class="bg-[#0D1117] rounded-lg p-4 mb-4">
                        <p class="text-gray-400 text-sm mb-1">Nomor E-Wallet (Dana/GoPay/OVO)</p>
                        <div class="flex items-center gap-3">
                            <p class="text-[#00D67E] font-mono font-bold text-xl" id="phone-number"><?= $method_info['phone_number'] ?></p>
                            <button onclick="copyToClipboard('<?= $method_info['phone_number'] ?>')" class="copy-btn text-gray-400">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                    
                    <?php elseif ($payment_method === 'qris'): ?>
                    <!-- QRIS -->
                    <div class="bg-[#0D1117] rounded-lg p-4 mb-4 text-center">
                        <p class="text-gray-400 text-sm mb-4">Scan QR Code dengan aplikasi e-wallet atau mobile banking</p>
                        <div class="bg-white p-4 rounded-lg inline-block">
                            <?php if (file_exists($method_info['qr_image'])): ?>
                            <img src="<?= $method_info['qr_image'] ?>" alt="QRIS" class="w-48 h-48 mx-auto">
                            <?php else: ?>
                            <div class="w-48 h-48 bg-gray-200 flex items-center justify-center text-gray-500">
                                <div class="text-center">
                                    <i class="fas fa-qrcode text-4xl mb-2"></i>
                                    <p class="text-xs">QRIS belum diupload</p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Total to Pay -->
                    <div class="bg-gradient-to-r from-[#00D67E]/10 to-transparent rounded-lg p-4 border border-[#00D67E]/30 mb-4">
                        <p class="text-gray-400 text-sm mb-1">Total yang harus dibayar</p>
                        <p class="text-[#00D67E] font-bold text-2xl">Rp <?= number_format($order['total_akhir'], 0, ',', '.') ?></p>
                    </div>

                    <!-- Instructions -->
                    <div class="mb-4">
                        <p class="text-white font-bold text-sm mb-2">Cara Pembayaran:</p>
                        <ol class="list-decimal list-inside space-y-1 text-gray-400 text-sm">
                            <?php foreach ($method_info['instructions'] as $instruction): ?>
                            <li><?= $instruction ?></li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                </div>

                <!-- Upload Proof -->
                <?php if ($order['payment_status'] === 'pending'): ?>
                <div class="card">
                    <h3 class="text-lg font-bold text-white mb-4">
                        <i class="fas fa-upload text-[#00D67E] mr-2"></i>
                        Upload Bukti Pembayaran
                    </h3>
                    
                    <form id="proofForm" enctype="multipart/form-data">
                        <input type="hidden" name="order_id" value="<?= $order_id ?>">
                        
                        <div class="border-2 border-dashed border-[#30363D] rounded-lg p-8 text-center hover:border-[#00D67E] transition cursor-pointer" id="dropzone" onclick="document.getElementById('proofInput').click()">
                            <input type="file" name="payment_proof" id="proofInput" accept="image/*" class="hidden" onchange="previewProof(this)">
                            <div id="uploadPlaceholder">
                                <i class="fas fa-cloud-upload-alt text-4xl text-gray-500 mb-4"></i>
                                <p class="text-gray-400 mb-2">Klik atau drag & drop bukti transfer</p>
                                <p class="text-gray-500 text-sm">Format: JPG, PNG (Max 5MB)</p>
                            </div>
                            <div id="previewContainer" class="hidden">
                                <img id="proofPreview" src="" alt="Preview" class="max-h-48 mx-auto rounded-lg mb-4">
                                <p class="text-[#00D67E] text-sm"><i class="fas fa-check-circle mr-1"></i> Gambar siap diupload</p>
                            </div>
                        </div>
                        
                        <div class="flex gap-4 mt-6">
                            <button type="submit" id="uploadBtn" class="flex-1 bg-gradient-to-r from-[#00D67E] to-[#00a35e] text-white font-bold py-3 rounded-xl hover:brightness-110 transition flex items-center justify-center gap-2">
                                <i class="fas fa-upload"></i> Upload Bukti & Konfirmasi
                            </button>
                        </div>
                    </form>
                </div>
                <?php else: ?>
                <!-- Already Paid -->
                <div class="card">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-[#00D67E] flex items-center justify-center">
                            <i class="fas fa-check text-[#0D1117] text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-white">Pembayaran Sudah Dikonfirmasi</h3>
                            <p class="text-gray-400 text-sm">Pesanan Anda sedang diproses</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- RIGHT: Order Summary -->
            <div class="w-full md:w-[32%] relative">
                <div class="card sticky top-24">
                    <h3 class="text-lg font-bold text-white mb-4">Ringkasan Pesanan</h3>
                    
                    <div class="space-y-4 mb-6 max-h-60 overflow-y-auto">
                        <?php foreach ($order_items as $item): ?>
                        <div class="flex gap-3">
                            <div class="w-12 h-12 bg-[#0D1117] rounded border border-[#30363D] overflow-hidden flex-shrink-0">
                                <img src="<?= $item['image_url'] ?>" class="w-full h-full object-contain">
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-white text-sm font-bold truncate"><?= htmlspecialchars($item['nama_produk']) ?></h4>
                                <p class="text-gray-500 text-xs"><?= $item['qty'] ?>x Rp <?= number_format($item['harga'], 0, ',', '.') ?></p>
                            </div>
                            <span class="text-white text-sm font-bold">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="border-t border-[#30363D] pt-4 space-y-2 mb-4">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-400">Subtotal</span>
                            <span class="text-white">Rp <?= number_format($order['total_belanja'], 0, ',', '.') ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-400">Ongkir</span>
                            <span class="text-white">Rp <?= number_format($order['ongkir'], 0, ',', '.') ?></span>
                        </div>
                        <?php if ($order['diskon'] > 0): ?>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-400">Diskon</span>
                            <span class="text-[#00D67E]">-Rp <?= number_format($order['diskon'], 0, ',', '.') ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="border-t border-[#30363D] pt-4">
                        <div class="flex justify-between">
                            <span class="text-white font-bold">Total</span>
                            <span class="text-[#00D67E] font-bold text-xl">Rp <?= number_format($order['total_akhir'], 0, ',', '.') ?></span>
                        </div>
                    </div>

                    <a href="profile?tab=orders" class="block text-center text-gray-400 hover:text-white mt-6 text-sm">
                        <i class="fas fa-arrow-left mr-1"></i> Lihat Semua Pesanan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                // Show copied feedback
                const btns = document.querySelectorAll('.copy-btn');
                btns.forEach(btn => {
                    btn.classList.add('copied');
                    btn.innerHTML = '<i class="fas fa-check"></i>';
                    setTimeout(() => {
                        btn.classList.remove('copied');
                        btn.innerHTML = '<i class="fas fa-copy"></i>';
                    }, 2000);
                });
            });
        }

        function previewProof(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('proofPreview').src = e.target.result;
                    document.getElementById('uploadPlaceholder').classList.add('hidden');
                    document.getElementById('previewContainer').classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Form submission
        document.getElementById('proofForm')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const btn = document.getElementById('uploadBtn');
            const originalText = btn.innerHTML;
            
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Mengupload...';
            btn.disabled = true;
            
            try {
                const response = await fetch('api/payment-confirm.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    btn.innerHTML = '<i class="fas fa-check mr-2"></i> Berhasil!';
                    btn.classList.remove('from-[#00D67E]', 'to-[#00a35e]');
                    btn.classList.add('bg-green-600');
                    
                    setTimeout(() => {
                        const urlParams = new URLSearchParams(window.location.search);
                        const orderId = urlParams.get('order_id');
                        window.location.href = 'payment-success.php?order_id=' + orderId;
                    }, 1500);
                } else {
                    alert(data.message || 'Gagal mengupload bukti pembayaran');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            } catch (err) {
                alert('Terjadi kesalahan. Silakan coba lagi.');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        });
    </script>

</body>
</html>

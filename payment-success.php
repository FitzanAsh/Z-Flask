<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$conn = getDBConnection();
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

// Get Order Details
$stmt = $conn->prepare("SELECT o.*, 
                        (SELECT SUM(quantity) FROM order_items WHERE order_id = o.order_id) as total_items,
                        (SELECT p.nama_produk FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = o.order_id LIMIT 1) as first_product_name
                        FROM orders o 
                        WHERE o.order_id = ? AND o.user_id = ?");
$stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    header('Location: index.php');
    exit;
}

// Get First Item Image
$stmt = $conn->prepare("SELECT pi.image_url 
                        FROM order_items oi 
                        JOIN product_images pi ON oi.product_id = pi.product_id 
                        WHERE oi.order_id = ? AND pi.is_primary = 1 
                        LIMIT 1");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$img_res = $stmt->get_result()->fetch_assoc();
$first_image = $img_res['image_url'] ?? 'assets/images/placeholder.jpg';
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Berhasil - Z-Flask</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="bg-[#0D1117] text-white font-sans antialiased selection:bg-[#00D67E] selection:text-[#0D1117]">

    <!-- Navbar -->
    <?php include 'navbar.php'; ?>

    <!-- Main Content -->
    <div class="min-h-screen flex flex-col justify-center items-center pt-24 pb-12 px-4 relative overflow-hidden">
        
        <!-- Background Elements -->
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden -z-10 pointer-events-none">
            <div class="absolute top-[20%] left-[20%] w-96 h-96 bg-[#00D67E]/5 rounded-full blur-3xl animate-pulse"></div>
            <div class="absolute bottom-[20%] right-[20%] w-96 h-96 bg-[#00D67E]/5 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
        </div>

        <div class="max-w-3xl w-full text-center space-y-8">
            
            <!-- Success Icon -->
            <div class="flex justify-center mb-6">
                <div class="w-24 h-24 rounded-full bg-[#00D67E]/10 flex items-center justify-center relative">
                    <div class="absolute inset-0 rounded-full border border-[#00D67E]/30 animate-ping opacity-20"></div>
                    <i class="fas fa-check text-4xl text-[#00D67E]"></i>
                </div>
            </div>

            <!-- Title & Message -->
            <div class="space-y-4">
                <h1 class="text-4xl md:text-5xl font-bold tracking-tight">Pembayaran Berhasil!</h1>
                <p class="text-gray-400 text-lg">Terima kasih telah memilih Z-Flask, gear hidrasi para gamer sejati.</p>
            </div>

            <!-- Order ID Badge -->
            <div class="inline-block bg-[#161B22] border border-[#30363D] rounded-lg px-6 py-3">
                <span class="text-gray-500 mr-2">Nomor Pesanan:</span>
                <span class="text-white font-mono font-bold font-lg">#<?= $order['kode_order'] ?></span>
            </div>

            <p class="text-gray-400">Kami sedang memproses pesananmu. Kamu akan menerima notifikasi saat pesanan dikirim.</p>

            <!-- Order Summary Card -->
            <div class="bg-[#161B22] border border-[#30363D] rounded-xl p-6 md:p-8 max-w-xl mx-auto text-left relative overflow-hidden group hover:border-[#00D67E]/50 transition-colors duration-300">
                <div class="absolute top-0 left-0 w-1 h-full bg-[#00D67E]"></div>
                
                <h3 class="text-xl font-bold mb-6">Ringkasan Pesanan</h3>
                
                <div class="flex items-center gap-4 pb-6 border-b border-[#30363D]">
                    <div class="w-16 h-16 bg-[#0D1117] rounded-lg border border-[#30363D] flex items-center justify-center overflow-hidden">
                        <img src="<?= htmlspecialchars($first_image) ?>" alt="Product" class="w-full h-full object-cover">
                    </div>
                    <div>
                        <div class="font-bold text-lg"><?= htmlspecialchars($order['first_product_name']) ?></div>
                        <?php if ($order['total_items'] > 1): ?>
                        <div class="text-sm text-gray-400">+ <?= $order['total_items'] - 1 ?> item lainnya</div>
                        <?php else: ?>
                        <div class="text-sm text-gray-400">1x Rp <?= number_format($order['total_akhir'], 0, ',', '.') ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pt-6 space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Metode Pembayaran:</span>
                        <span class="text-white font-medium text-right"><?= htmlspecialchars($order['metode_pembayaran']) ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Metode Pengiriman:</span>
                        <span class="text-white font-medium text-right"><?= htmlspecialchars($order['kurir'] . ' - ' . $order['layanan']) ?></span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col md:flex-row gap-4 justify-center pt-4">
                <a href="profile.php?tab=orders" class="px-8 py-3 bg-[#00D67E] hover:bg-[#00b86b] text-[#0D1117] font-bold rounded-full transition-all transform hover:scale-105 shadow-[0_0_20px_rgba(0,214,126,0.3)]">
                    Lihat Pesanan Saya
                </a>
                <a href="produk.php" class="px-8 py-3 bg-transparent border border-[#00D67E] text-[#00D67E] hover:bg-[#00D67E]/10 font-bold rounded-full transition-all">
                    Kembali ke Halaman Produk
                </a>
            </div>

            <p class="text-sm text-gray-500 pt-8">
                Butuh bantuan? Hubungi tim support kami di <a href="mailto:support@zflask.com" class="text-[#00D67E] hover:underline">support@zflask.com</a> atau melalui <a href="contact.php" class="text-[#00D67E] hover:underline">halaman kontak</a>.
            </p>

        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

</body>
</html>

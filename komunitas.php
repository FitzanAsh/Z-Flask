<?php
/**
 * Komunitas Page - Community Gallery
 */
session_start();
require_once 'config/database.php';

$user_id = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['user_name'] ?? null;
$is_logged_in = isset($_SESSION['user_id']);

$conn = getDBConnection();

// Fetch approved gallery items
$gallery_sql = "SELECT cg.*, u.nama as user_name, u.avatar 
                FROM community_gallery cg 
                JOIN users u ON cg.user_id = u.user_id 
                WHERE cg.status = 'approved' 
                ORDER BY cg.created_at DESC 
                LIMIT 12";
$gallery_result = $conn->query($gallery_sql);
$gallery_items = $gallery_result ? $gallery_result->fetch_all(MYSQLI_ASSOC) : [];

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeri Komunitas - Z-Flask</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #0D1117; color: white; }
        
        .gallery-item {
            position: relative;
            overflow: hidden;
            border-radius: 12px;
            aspect-ratio: 4/3;
        }
        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        .gallery-item:hover img {
            transform: scale(1.1);
        }
        .gallery-item::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.6), transparent);
            opacity: 0;
            transition: opacity 0.3s;
        }
        .gallery-item:hover::after {
            opacity: 1;
        }
        
        .highlight-card {
            background: linear-gradient(145deg, #161B22 0%, #0D1117 100%);
            border: 1px solid #30363D;
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
        }
        .highlight-card:hover {
            border-color: #00D67E;
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="min-h-screen">
        <!-- Hero Section -->
        <section class="py-16 text-center">
            <div class="container mx-auto px-4">
                <h1 class="text-5xl font-bold text-white mb-4 italic">Galeri Komunitas</h1>
                <p class="text-gray-400 text-lg max-w-2xl mx-auto mb-8">
                    Lihat setup gaming dan gaya hidup para Z-Warriors. Bagikan setup-mu dan jadilah inspirasi!
                </p>
                <div class="flex justify-center gap-4 flex-wrap">
                    <a href="#" class="px-8 py-3 bg-[#00D67E] hover:bg-[#00C271] text-white font-bold rounded-lg transition shadow-lg shadow-[#00D67E]/20">
                        <i class="fas fa-camera mr-2"></i>Kirim Foto Kamu
                    </a>
                    <a href="#" class="px-8 py-3 border border-[#00D67E] text-[#00D67E] hover:bg-[#00D67E] hover:text-white font-bold rounded-lg transition">
                        <i class="fab fa-discord mr-2"></i>Gabung di Discord
                    </a>
                </div>
            </div>
        </section>

        <!-- Highlight Bulan Ini -->
        <section class="py-12 bg-[#161B22]/50">
            <div class="container mx-auto px-4">
                <h2 class="text-2xl font-bold text-white text-center mb-10">Highlight Bulan Ini</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-4xl mx-auto">
                    <!-- Setup of the Month -->
                    <div class="highlight-card">
                        <div class="text-5xl mb-4">🏆</div>
                        <h3 class="text-lg font-bold text-white mb-2">Setup of The Month</h3>
                        <p class="text-gray-400 text-sm">Pemenang: <span class="text-[#00D67E]">@CyberNeon</span></p>
                    </div>
                    
                    <!-- Most Active Gamer -->
                    <div class="highlight-card">
                        <div class="text-5xl mb-4">⚡</div>
                        <h3 class="text-lg font-bold text-white mb-2">Most Active Gamer</h3>
                        <p class="text-gray-400 text-sm">Pemenang: <span class="text-[#00D67E]">@RageQuitRina</span></p>
                    </div>
                    
                    <!-- Top Streamer Picks -->
                    <div class="highlight-card">
                        <div class="text-5xl mb-4">⭐</div>
                        <h3 class="text-lg font-bold text-white mb-2">Top Streamer Picks</h3>
                        <p class="text-gray-400 text-sm">Pemenang: <span class="text-[#00D67E]">Z-Flask Vortex RGB</span></p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Gallery Grid -->
        <section class="py-16">
            <div class="container mx-auto px-4">
                <?php if (count($gallery_items) > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($gallery_items as $item): ?>
                    <div class="gallery-item group">
                        <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['caption'] ?? 'Community Setup') ?>">
                        <div class="absolute bottom-0 left-0 right-0 p-4 z-10 opacity-0 group-hover:opacity-100 transition-opacity">
                            <p class="text-white text-sm font-medium"><?= htmlspecialchars($item['caption'] ?? '') ?></p>
                            <p class="text-gray-300 text-xs">by @<?= htmlspecialchars($item['user_name']) ?></p>
                        </div>
                        <div class="absolute bottom-3 right-3 z-10">
                            <span class="text-[#00D67E] text-lg">✦</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <!-- Placeholder gallery when no items -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php for ($i = 0; $i < 6; $i++): ?>
                    <div class="gallery-item bg-[#161B22] border border-[#30363D]">
                        <div class="w-full h-full flex items-center justify-center">
                            <div class="text-center text-gray-500">
                                <i class="fas fa-image text-4xl mb-2"></i>
                                <p class="text-sm">Gaming Setup</p>
                            </div>
                        </div>
                        <div class="absolute bottom-3 right-3 z-10">
                            <span class="text-[#00D67E] text-lg">✦</span>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
                <p class="text-center text-gray-500 mt-8">Belum ada foto komunitas. Jadilah yang pertama!</p>
                <?php endif; ?>
                
                <!-- Load More Button -->
                <div class="text-center mt-10">
                    <button class="px-8 py-3 border border-[#30363D] text-gray-400 hover:text-white hover:border-[#00D67E] rounded-lg transition">
                        Lihat Lebih Banyak <i class="fas fa-arrow-down ml-2"></i>
                    </button>
                </div>
            </div>
        </section>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>

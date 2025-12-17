<?php
/**
 * Tentang (About) Page
 */
session_start();
require_once 'config/database.php';

$user_id = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['user_name'] ?? null;
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami - Z-Flask</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #0D1117; color: white; }
        
        .feature-card {
            background: linear-gradient(145deg, #161B22 0%, #0D1117 100%);
            border: 1px solid #30363D;
            border-radius: 16px;
            padding: 2rem;
            transition: all 0.3s ease;
        }
        .feature-card:hover {
            border-color: #00D67E;
            transform: translateY(-5px);
        }
        
        .stat-item {
            text-align: center;
            padding: 1.5rem;
        }
        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            background: linear-gradient(135deg, #00D67E, #00A86B);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="min-h-screen">
        <!-- Hero Section -->
        <section class="py-20 text-center relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-b from-[#00D67E]/5 to-transparent"></div>
            <div class="container mx-auto px-4 relative z-10">
                <h1 class="text-5xl md:text-6xl font-bold text-white mb-6">
                    Stay Hydrated.<br><span class="text-[#00D67E]">Stay Zoned.</span>
                </h1>
                <p class="text-gray-400 text-lg max-w-2xl mx-auto">
                    Z-Flask hadir untuk memenuhi kebutuhan gamer Indonesia dengan produk hydration premium yang dirancang khusus untuk gaming marathon.
                </p>
            </div>
        </section>

        <!-- Our Story -->
        <section class="py-16 bg-[#161B22]/50">
            <div class="container mx-auto px-4">
                <div class="max-w-4xl mx-auto">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-1 h-10 bg-[#00D67E] rounded-full"></div>
                        <h2 class="text-3xl font-bold text-white">Cerita Kami</h2>
                    </div>
                    <div class="space-y-4 text-gray-300 leading-relaxed">
                        <p>
                            <strong class="text-white">Z-Flask</strong> lahir dari passion kami terhadap gaming dan kesadaran akan pentingnya hidrasi selama sesi gaming yang intens. Sebagai gamer, kami tahu betul rasanya kehilangan fokus karena dehidrasi di tengah ranked match yang crucial.
                        </p>
                        <p>
                            Didirikan pada tahun 2024, Z-Flask memulai perjalanan dengan misi sederhana: menciptakan botol minum yang tidak hanya fungsional, tapi juga menjadi bagian dari identitas setup gaming. Setiap produk kami dirancang dengan mempertimbangkan kebutuhan spesifik gamer Indonesia.
                        </p>
                        <p>
                            Dari pilihan warna RGB yang sync dengan setup gaming, hingga desain leak-proof yang aman diletakkan di meja penuh peripheral gaming – semua detail kami pikirkan untuk para Z-Warriors.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Stats -->
        <section class="py-16">
            <div class="container mx-auto px-4">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 max-w-4xl mx-auto">
                    <div class="stat-item">
                        <div class="stat-number">5K+</div>
                        <p class="text-gray-400">Z-Warriors</p>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">10+</div>
                        <p class="text-gray-400">Varian Produk</p>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">34</div>
                        <p class="text-gray-400">Provinsi Terjangkau</p>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">4.9</div>
                        <p class="text-gray-400">Rating Kepuasan</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Why Z-Flask -->
        <section class="py-16 bg-[#161B22]/50">
            <div class="container mx-auto px-4">
                <h2 class="text-3xl font-bold text-white text-center mb-12">Kenapa Z-Flask?</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl mx-auto">
                    <div class="feature-card text-center">
                        <div class="w-16 h-16 bg-[#00D67E]/10 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-temperature-low text-2xl text-[#00D67E]"></i>
                        </div>
                        <h3 class="text-xl font-bold text-white mb-2">24 Jam Dingin</h3>
                        <p class="text-gray-400 text-sm">Double-wall vacuum insulation menjaga minuman tetap dingin hingga 24 jam penuh.</p>
                    </div>
                    
                    <div class="feature-card text-center">
                        <div class="w-16 h-16 bg-[#00D67E]/10 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-droplet-slash text-2xl text-[#00D67E]"></i>
                        </div>
                        <h3 class="text-xl font-bold text-white mb-2">100% Leak-Proof</h3>
                        <p class="text-gray-400 text-sm">Teknologi seal premium menjamin tidak ada kebocoran. Aman untuk setup gaming kamu.</p>
                    </div>
                    
                    <div class="feature-card text-center">
                        <div class="w-16 h-16 bg-[#00D67E]/10 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-palette text-2xl text-[#00D67E]"></i>
                        </div>
                        <h3 class="text-xl font-bold text-white mb-2">Desain Gaming</h3>
                        <p class="text-gray-400 text-sm">Pilihan warna RGB dan desain estetik yang match dengan setup gaming apapun.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Mission & Vision -->
        <section class="py-16">
            <div class="container mx-auto px-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-4xl mx-auto">
                    <div class="feature-card">
                        <div class="flex items-center gap-3 mb-4">
                            <i class="fas fa-bullseye text-[#00D67E] text-xl"></i>
                            <h3 class="text-xl font-bold text-white">Misi Kami</h3>
                        </div>
                        <p class="text-gray-400">
                            Menyediakan produk hydration berkualitas premium yang mendukung performa gaming optimal, sambil membangun komunitas gamer Indonesia yang sehat dan solid.
                        </p>
                    </div>
                    
                    <div class="feature-card">
                        <div class="flex items-center gap-3 mb-4">
                            <i class="fas fa-eye text-[#00D67E] text-xl"></i>
                            <h3 class="text-xl font-bold text-white">Visi Kami</h3>
                        </div>
                        <p class="text-gray-400">
                            Menjadi brand hydration gaming #1 di Indonesia dan Asia Tenggara dengan produk inovatif yang menjadi standar baru di industri gaming gear.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <section class="py-20 text-center bg-gradient-to-t from-[#00D67E]/10 to-transparent">
            <div class="container mx-auto px-4">
                <h2 class="text-3xl font-bold text-white mb-4">Join the Z-Warriors!</h2>
                <p class="text-gray-400 mb-8">Dapatkan Z-Flask dan rasakan perbedaannya di setiap gaming session.</p>
                <div class="flex justify-center gap-4 flex-wrap">
                    <a href="produk" class="px-8 py-3 bg-[#00D67E] hover:bg-[#00C271] text-white font-bold rounded-lg transition shadow-lg shadow-[#00D67E]/20">
                        <i class="fas fa-shopping-cart mr-2"></i>Lihat Produk
                    </a>
                    <a href="kontak" class="px-8 py-3 border border-[#30363D] text-gray-300 hover:text-white hover:border-[#00D67E] font-bold rounded-lg transition">
                        <i class="fas fa-envelope mr-2"></i>Hubungi Kami
                    </a>
                </div>
            </div>
        </section>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>

<?php
require_once 'config/database.php';
$images = require 'config/images.php';

// Check Session
$is_logged_in = isset($_SESSION['user_id']) || isset($_SESSION['admin_id']);
$user_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Akun';
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];

// Logout Logic
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: home');
    exit;
}
// Initialize Database Connection
$conn = getDBConnection();

// Fetch Featured Product (Titan Core)
$stmt_feat = $conn->prepare("SELECT * FROM products WHERE nama_produk LIKE '%Titan Core%' LIMIT 1");
$stmt_feat->execute();
$featured_product = $stmt_feat->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Z-Flask - Tumbler Gaming Terbaik</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Inter:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* [--- Gaya Tema Gelap ---] */
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #0D1117;
            color: #C9D1D9;
            position: relative;
            overflow-x: hidden;
        }
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: 
                radial-gradient(circle at 20% 30%, rgba(0, 255, 170, 0.08) 0%, transparent 40%),
                radial-gradient(circle at 80% 70%, rgba(0, 150, 255, 0.08) 0%, transparent 40%);
            pointer-events: none;
            z-index: -1;
        }
        .card-bg { background-color: #161B22; border: 1px solid #30363D; }
        .feature-card { border-color: rgba(0, 255, 170, 0.2); }
        .feature-card:hover { border-color: #00d4ff; }
        .btn-primary { background: linear-gradient(90deg, #00D67E, #00ffaa); color: #0D1117; transition: all 0.3s ease; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(0, 255, 170, 0.3); }
        .btn-secondary { background-color: transparent; border: 2px solid #00ffaa; color: #00ffaa; transition: all 0.3s ease; }
        .btn-secondary:hover { background-color: #00ffaa; color: #0D1117; transform: translateY(-2px); }
        
        .hero-bg-1 { background-image: linear-gradient(rgba(13, 17, 23, 0.8), rgba(13, 17, 23, 1)), url('<?= $images['hero_bg_1'] ?>'); background-size: cover; background-position: center; }
        .hero-bg-2 { background-image: linear-gradient(rgba(13, 17, 23, 0.8), rgba(13, 17, 23, 1)), url('<?= $images['hero_bg_2'] ?>'); background-size: cover; background-position: center; }
    </style>
</head>
<body class="antialiased">
    
    <!-- [--- NAVBAR 2 TINGKAT ---] -->
    <!-- [--- NAVBAR NEW DESIGN ---] -->
    <!-- [--- NAVBAR NEW DESIGN ---] -->
    <?php include 'header.php'; ?>

    <main>
        <!-- [--- HERO SECTION (SPLIT LAYOUT) ---] -->
        <!-- [--- HERO SECTION (SLIDER) ---] -->
        <section class="relative w-full h-[550px] overflow-hidden bg-[#0D1117] group">
            
            <!-- Slides Container -->
            <div id="hero-slider" class="relative w-full h-full">
                
                <!-- SLIDE 1 (Active) -->
                <div class="absolute inset-0 w-full h-full transition-opacity duration-700 ease-in-out opacity-100 z-10" data-slide="0">
                    <!-- Background Image -->
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('assets/images/Banner_1.png');">
                        <div class="absolute inset-0 bg-gradient-to-r from-[#0D1117] via-[#0D1117]/80 to-transparent"></div>
                    </div>
                    
                    <!-- Content -->
                    <div class="container mx-auto px-16 relative z-20 h-full flex items-center pb-12">
                        <div class="w-full md:w-1/2 pt-10 md:pt-0">
                            <h1 class="text-4xl md:text-6xl font-black text-white mb-6 tracking-tight leading-[1.5] drop-shadow-lg">
                                TUMBLER<br>
                                PILIHAN<br>
                                PARA GAMER
                            </h1>
                            <p class="text-gray-300 text-base md:text-lg mb-8 leading-relaxed max-w-md drop-shadow-md font-medium">
                                <span class="text-[#00D67E]">Tetap fokus, tetap bertenaga.</span> Nikmati hidrasi cerdas di setiap sesi permainan.
                            </p>
                            <div class="flex flex-wrap gap-4">
                                <a href="#" class="px-8 py-3 rounded-lg border-[1.5px] border-[#01C575] bg-[rgba(56,56,56,0.1)] backdrop-blur-[10px] text-[#02CA7A] font-bold transition-all duration-300 hover:bg-[#00D67E] hover:text-white hover:shadow-[0_4px_17px_0_rgba(0,234,137,0.4)] hover:-translate-y-1">
                                    Lihat Produk
                                </a>
                                <a href="#" class="bg-[#00D67E] hover:bg-[#00b86b] text-white font-bold py-3 px-8 rounded-lg transition shadow-[0_0_20px_rgba(0,214,126,0.3)] hover:shadow-[0_0_30px_rgba(0,214,126,0.5)] hover:-translate-y-1">
                                    Beli Sekarang
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SLIDE 2 -->
                <div class="absolute inset-0 w-full h-full transition-opacity duration-700 ease-in-out opacity-0 z-0" data-slide="1">
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('assets/images/Banner_1.png');"> <!-- Placeholder BG -->
                        <div class="absolute inset-0 bg-gradient-to-r from-[#0D1117] via-[#0D1117]/80 to-transparent"></div>
                    </div>
                    <div class="container mx-auto px-16 relative z-20 h-full flex items-center pb-12">
                        <div class="w-full md:w-1/2 pt-10 md:pt-0">
                            <h1 class="text-5xl md:text-7xl font-black text-white mb-6 tracking-tight leading-[1.5] drop-shadow-lg">
                                DESAIN<br>
                                FUTURISTIK<br>
                                & ERGONOMIS
                            </h1>
                            <p class="text-gray-300 text-base md:text-lg mb-8 leading-relaxed max-w-md drop-shadow-md font-medium">
                                Dirancang khusus untuk kenyamanan genggaman saat bermain game intens.
                            </p>
                            <div class="flex flex-wrap gap-4">
                                <a href="#" class="bg-[#00D67E] hover:bg-[#00b86b] text-[#0D1117] font-bold py-3 px-8 rounded transition shadow-[0_0_20px_rgba(0,214,126,0.3)] hover:shadow-[0_0_30px_rgba(0,214,126,0.5)] hover:-translate-y-1">
                                    Cek Fitur
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SLIDE 3 -->
                <div class="absolute inset-0 w-full h-full transition-opacity duration-700 ease-in-out opacity-0 z-0" data-slide="2">
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('assets/images/Banner_1.png');"> <!-- Placeholder BG -->
                        <div class="absolute inset-0 bg-gradient-to-r from-[#0D1117] via-[#0D1117]/80 to-transparent"></div>
                    </div>
                    <div class="container mx-auto px-16 relative z-20 h-full flex items-center pb-12">
                        <div class="w-full md:w-1/2 pt-10 md:pt-0">
                            <h1 class="text-5xl md:text-7xl font-black text-white mb-6 tracking-tight leading-[1.5] drop-shadow-lg">
                                DINGIN<br>
                                LEBIH LAMA<br>
                                HINGGA 24 JAM
                            </h1>
                            <p class="text-gray-300 text-base md:text-lg mb-8 leading-relaxed max-w-md drop-shadow-md font-medium">
                                Teknologi isolasi vakum ganda menjaga minumanmu tetap segar sepanjang hari.
                            </p>
                            <div class="flex flex-wrap gap-4">
                                <a href="#" class="bg-[#00D67E] hover:bg-[#00b86b] text-[#0D1117] font-bold py-3 px-8 rounded transition shadow-[0_0_20px_rgba(0,214,126,0.3)] hover:shadow-[0_0_30px_rgba(0,214,126,0.5)] hover:-translate-y-1">
                                    Buktikan Sekarang
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Navigation Dots -->
            <div class="absolute bottom-10 left-1/2 -translate-x-1/2 flex space-x-3 z-30">
                <button class="slider-dot w-8 h-2 rounded-full bg-[#00D67E] transition-all duration-300" onclick="goToSlide(0)"></button>
                <button class="slider-dot w-2 h-2 rounded-full bg-gray-600 hover:bg-gray-400 transition-all duration-300" onclick="goToSlide(1)"></button>
                <button class="slider-dot w-2 h-2 rounded-full bg-gray-600 hover:bg-gray-400 transition-all duration-300" onclick="goToSlide(2)"></button>
            </div>

        </section>

        <script>
            let currentSlide = 0;
            const slides = document.querySelectorAll('[data-slide]');
            const dots = document.querySelectorAll('.slider-dot');
            const totalSlides = slides.length;
            let slideInterval;

            function showSlide(index) {
                // Reset all slides
                slides.forEach(slide => {
                    slide.classList.remove('opacity-100', 'z-10');
                    slide.classList.add('opacity-0', 'z-0');
                });
                
                // Reset all dots
                dots.forEach(dot => {
                    dot.classList.remove('w-8', 'bg-[#00D67E]');
                    dot.classList.add('w-2', 'bg-gray-600');
                });

                // Activate current slide
                slides[index].classList.remove('opacity-0', 'z-0');
                slides[index].classList.add('opacity-100', 'z-10');

                // Activate current dot
                dots[index].classList.remove('w-2', 'bg-gray-600');
                dots[index].classList.add('w-8', 'bg-[#00D67E]');

                currentSlide = index;
            }

            function nextSlide() {
                let next = (currentSlide + 1) % totalSlides;
                showSlide(next);
            }

            function goToSlide(index) {
                showSlide(index);
                resetInterval();
            }

            function resetInterval() {
                clearInterval(slideInterval);
                slideInterval = setInterval(nextSlide, 5000);
            }

            // Start Auto Play
            resetInterval();
        </script>

        <!-- [--- FEATURES SECTION (4 COLUMNS) ---] -->
        <section class="py-20 bg-[#0a0e15]">
            <div class="container mx-auto px-16 text-center mb-16">
                <h2 class="text-3xl font-bold text-white">Kenapa Gamer Pilih <span class="text-[#00D67E]">Z-Flask?</span></h2>
                <p class="text-gray-500 mt-3 text-sm">Teknologi dan desain yang dirancang untuk mendukung performa gaming-mu.</p>
            </div>
            
            <div class="container mx-auto px-16">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Feature 1 -->
                    <div class="bg-[#161B22] p-8 rounded-2xl border border-[#30363D] hover:border-[#00D67E] transition group text-center">
                        <div class="w-16 h-16 bg-[#1F2937] rounded-full flex items-center justify-center mx-auto mb-6 group-hover:bg-[#00D67E] transition duration-300">
                            <i class="fas fa-shield-alt text-2xl text-[#00D67E] group-hover:text-[#0D1117]"></i>
                        </div>
                        <h3 class="text-white font-bold mb-2 text-sm">Anti Tumpah 100%</h3>
                        <p class="text-gray-500 text-xs leading-relaxed">Aman untuk setup mahalmu.</p>
                    </div>
                    <!-- Feature 2 -->
                    <div class="bg-[#161B22] p-8 rounded-2xl border border-[#30363D] hover:border-[#00D67E] transition group text-center">
                        <div class="w-16 h-16 bg-[#1F2937] rounded-full flex items-center justify-center mx-auto mb-6 group-hover:bg-[#00D67E] transition duration-300">
                            <i class="fas fa-hand-holding text-2xl text-[#00D67E] group-hover:text-[#0D1117]"></i>
                        </div>
                        <h3 class="text-white font-bold mb-2 text-sm">Desain Ergonomis</h3>
                        <p class="text-gray-500 text-xs leading-relaxed">Nyaman digenggam satu tangan.</p>
                    </div>
                    <!-- Feature 3 -->
                    <div class="bg-[#161B22] p-8 rounded-2xl border border-[#30363D] hover:border-[#00D67E] transition group text-center">
                        <div class="w-16 h-16 bg-[#1F2937] rounded-full flex items-center justify-center mx-auto mb-6 group-hover:bg-[#00D67E] transition duration-300">
                            <i class="fas fa-temperature-low text-2xl text-[#00D67E] group-hover:text-[#0D1117]"></i>
                        </div>
                        <h3 class="text-white font-bold mb-2 text-sm">Tahan Suhu Ekstrim</h3>
                        <p class="text-gray-500 text-xs leading-relaxed">Dingin 24 jam, Panas 12 jam.</p>
                    </div>
                    <!-- Feature 4 -->
                    <div class="bg-[#161B22] p-8 rounded-2xl border border-[#30363D] hover:border-[#00D67E] transition group text-center">
                        <div class="w-16 h-16 bg-[#1F2937] rounded-full flex items-center justify-center mx-auto mb-6 group-hover:bg-[#00D67E] transition duration-300">
                            <i class="fas fa-gem text-2xl text-[#00D67E] group-hover:text-[#0D1117]"></i>
                        </div>
                        <h3 class="text-white font-bold mb-2 text-sm">Material Premium</h3>
                        <p class="text-gray-500 text-xs leading-relaxed">Stainless Steel 304 Food Grade.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- [--- VIDEO SECTION ---] -->
        <section class="py-20 bg-[#0D1117] text-center">
             <div class="container mx-auto px-16">
                 <h2 class="text-3xl font-bold text-white mb-2">Rasakan <span class="text-[#00D67E]">Power-nya</span> di Setiap Permainan</h2>
                 <p class="text-gray-500 mb-10 text-sm">Simak bagaimana Z-Flask jadi bagian dari setiap setup gaming profesional.</p>
                 
                 <div class="relative w-full max-w-5xl mx-auto aspect-video rounded-2xl overflow-hidden border-2 border-[#00D67E] shadow-2xl shadow-[#00D67E]/20 group cursor-pointer">
                    <img src="https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=2070&auto=format&fit=crop" alt="Video Thumbnail" class="w-full h-full object-cover opacity-80 group-hover:opacity-100 transition duration-500">
                    <div class="absolute inset-0 bg-black/50 flex items-center justify-center">
                       <button class="w-20 h-20 bg-[#00D67E]/20 backdrop-blur-sm rounded-full flex items-center justify-center text-white text-3xl border-2 border-[#00D67E] transition-all duration-300 group-hover:scale-110 group-hover:bg-[#00D67E]">
                           <i class="fas fa-play ml-1"></i>
                       </button>
                    </div>
                    <div class="absolute bottom-6 left-0 w-full text-center">
                        <span class="inline-block py-2 px-6 rounded-full bg-[#161B22]/80 backdrop-blur text-gray-300 text-sm border border-[#30363D]">
                            <i class="fas fa-play-circle mr-2 text-[#00D67E]"></i> Tonton Video Lengkap
                        </span>
                    </div>
                 </div>
             </div>
        </section>

        <!-- [--- PRODUCT HIGHLIGHT (TITAN CORE) ---] -->
        <section class="py-24 bg-[#0a0e15] relative overflow-hidden">
            <div class="container mx-auto px-16 relative z-10">
                 <div class="text-center mb-16">
                    <span class="text-gray-400 text-sm uppercase tracking-wider">Pilih Versi</span>
                    <h2 class="text-4xl font-bold text-[#00D67E] mt-2">Z-Flask Kamu</h2>
                </div>
                
                <?php if ($featured_product): ?>
                <div class="flex flex-col md:flex-row items-center gap-12 max-w-6xl mx-auto">
                    <!-- Product Image (Left) -->
                    <div class="w-full md:w-5/12 flex justify-center">
                        <div class="relative bg-[#161B22] rounded-3xl p-8 border border-[#30363D] shadow-2xl w-full max-w-md aspect-square flex items-center justify-center group overflow-hidden">
                            <!-- Use Specific Image as Requested - Enlarge to w-full -->
                            <img src="assets/images/Titan_Core.png" alt="<?= htmlspecialchars($featured_product['nama_produk']) ?>" class="w-full h-full object-contain drop-shadow-[0_0_30px_rgba(0,214,126,0.2)] transition-transform duration-500 group-hover:scale-105">
                        </div>
                    </div>

                    <!-- Product Details (Right) -->
                    <div class="w-full md:w-7/12">
                        <h3 class="text-3xl font-bold text-white mb-4"><?= htmlspecialchars($featured_product['nama_produk']) ?></h3>
                        <p class="text-gray-400 mb-8 leading-relaxed">
                            <?= htmlspecialchars($featured_product['deskripsi']) ?>
                        </p>
                        
                        <!-- Hardcoded Features for Titan Core -->
                        <div class="flex space-x-8 mb-10">
                            <div class="flex items-center text-gray-300">
                                <i class="fas fa-shield-alt text-[#00D67E] mr-3 text-xl"></i>
                                <span class="text-sm font-semibold">Ultra Durable</span>
                            </div>
                            <div class="flex items-center text-gray-300">
                                <i class="fas fa-cube text-[#00D67E] mr-3 text-xl"></i>
                                <span class="text-sm font-semibold">Steel Body</span>
                            </div>
                            <div class="flex items-center text-gray-300">
                                <i class="fas fa-flask text-[#00D67E] mr-3 text-xl"></i>
                                <span class="text-sm font-semibold">600ml</span>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-6">
                            <!-- Added !text-white to force color -->
                            <a href="product-detail.php?id=<?= $featured_product['product_id'] ?>" class="bg-[#00D67E] hover:bg-[#00b86b] !text-white font-bold py-3 px-8 rounded-md transition flex items-center">
                                Lihat Detail <i class="fas fa-chevron-right ml-2"></i>
                            </a>
                            <span class="text-3xl font-bold text-white">Rp <?= number_format($featured_product['harga'], 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                    <p class="text-center text-gray-500">Produk unggulan tidak ditemukan.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- [--- COMMUNITY TESTIMONIALS ---] -->
        <section class="py-20 bg-[#0D1117] text-center">
            <div class="container mx-auto px-16">
                <h2 class="text-3xl font-bold text-white mb-2">Dipercaya oleh Komunitas</h2>
                <h3 class="text-2xl font-bold text-[#00D67E] mb-12">Gaming Indonesia</h3>
                
                <div class="relative max-w-4xl mx-auto">
                    <!-- Testimonial Card -->
                    <div class="bg-[#161B22] p-8 rounded-2xl border border-[#30363D] relative mx-4">
                        <div class="flex items-start gap-6">
                            <img src="https://i.pravatar.cc/150?img=11" alt="User" class="w-16 h-16 rounded-full border-2 border-[#00D67E]">
                            <div class="text-left flex-1">
                                <div class="flex text-yellow-400 mb-2 text-sm">
                                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                                    <span class="text-gray-500 ml-2 font-bold">5.0</span>
                                </div>
                                <p class="text-gray-300 italic mb-4 text-sm leading-relaxed">"Gila sih, dinginnya awet banget. Pas buat nemenin push rank seharian. Desainnya juga masuk banget sama setup gue."</p>
                                <h4 class="text-white font-bold text-sm">RyanGaming</h4>
                                <span class="text-gray-500 text-xs">Pro Player Mobile Legends</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Pagination Dots -->
                    <div class="flex justify-center space-x-2 mt-8">
                        <div class="w-8 h-2 bg-gray-600 rounded-full cursor-pointer"></div>
                        <div class="w-8 h-2 bg-[#00D67E] rounded-full cursor-pointer"></div>
                        <div class="w-8 h-2 bg-gray-600 rounded-full cursor-pointer"></div>
                        <div class="w-8 h-2 bg-gray-600 rounded-full cursor-pointer"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- [--- GAMING SETUP GALLERY ---] -->
        <section class="py-20 bg-[#0a0e15]">
            <div class="container mx-auto px-16">
                <div class="bg-[#161B22] rounded-3xl p-10 md:p-16 border border-[#30363D] relative overflow-hidden">
                    <div class="flex flex-col md:flex-row items-center justify-between gap-8 relative z-10">
                        <div class="w-full md:w-1/2">
                            <h2 class="text-3xl font-bold text-white mb-4">Jadilah Bagian Dari</h2>
                            <h3 class="text-3xl font-bold text-[#00D67E] mb-6">Z-Flask Gamers</h3>
                            <p class="text-gray-400 text-sm leading-relaxed mb-8">Jadilah bagian dari komunitas #MyZFlaskSetup. Upload foto setup gaming kamu dan menangkan Z-Flask edisi khusus setiap bulannya!</p>
                            <button class="bg-[#00D67E] hover:bg-[#00b86b] text-[#0D1117] font-bold py-3 px-8 rounded-md transition">
                                Gabung Komunitas
                            </button>
                        </div>
                        
                        <div class="w-full md:w-1/2 grid grid-cols-2 gap-4">
                            <img src="https://images.unsplash.com/photo-1616588589676-62b3bd4ff6d2?w=400&h=300&fit=crop" alt="Gaming Setup 1" class="rounded-lg w-full h-40 object-cover border border-[#30363D]">
                            <img src="https://images.unsplash.com/photo-1593305841991-05c297ba4575?w=400&h=300&fit=crop" alt="Gaming Setup 2" class="rounded-lg w-full h-40 object-cover border border-[#30363D]">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- [--- SUBSCRIPTION SECTION ---] -->
        <section class="py-20 bg-[#0D1117]">
            <div class="container mx-auto px-16">
                <div class="bg-[#161B22] rounded-3xl p-10 md:p-16 border border-[#30363D] flex flex-col md:flex-row items-center justify-between relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-1/2 h-full bg-gradient-to-l from-[#00D67E]/10 to-transparent"></div>
                    
                    <div class="relative z-10 w-full md:w-1/2 mb-8 md:mb-0">
                        <h2 class="text-3xl font-bold text-white mb-2">Dapatkan <span class="text-[#00D67E]">Promo Eksklusif</span></h2>
                        <h3 class="text-2xl font-bold text-[#00D67E] mb-4">& Update Edisi Terbaru!</h3>
                        <p class="text-gray-400 text-sm">Jadilah yang pertama tahu tentang drop produk limited edition kami.</p>
                    </div>
                    
                    <div class="relative z-10 w-full md:w-1/2">
                        <form class="flex flex-col md:flex-row gap-4">
                            <div class="flex-grow relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <i class="fas fa-envelope text-[#00D67E]"></i>
                                </div>
                                <input type="email" placeholder="Masukkan email kamu..." class="w-full bg-[#0D1117] text-white border border-[#30363D] rounded-lg py-3 pl-10 pr-4 focus:outline-none focus:border-[#00D67E] transition">
                            </div>
                            <button class="bg-[#00D67E] hover:bg-[#00b86b] text-[#0D1117] font-bold py-3 px-8 rounded-lg transition whitespace-nowrap">
                                Berlangganan
                            </button>
                        </form>
                        <p class="text-gray-600 text-xs mt-4 text-center md:text-left">*Kami tidak mengirim spam, hanya promo penting untuk gamer.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php include 'footer.php'; ?>

    <script>
        // Slider Logic (Simple Auto Slide)
        const sliderTrack = document.getElementById('slider-track');
        if (sliderTrack) {
            const slides = sliderTrack.children;
            const totalSlides = slides.length;
            let currentSlide = 0;
            setInterval(() => {
                currentSlide = (currentSlide + 1) % totalSlides;
                sliderTrack.style.transform = `translateX(-${currentSlide * 100}%)`;
            }, 5000);
        }

        // Interactive Product Logic Removed (Single Feature Product)
        /*
        const products = [
            { name: 'Z-Flask Titan Core', desc: 'Tangguh dan maskulin...', price: 'Rp. 349.000', image: '<?= $images['product_titan'] ?>' },
            { name: 'Z-Flask Vortex RGB', desc: 'Cyberpunk vibes...', price: 'Rp. 499.000', image: '<?= $images['product_vortex'] ?>' },
        ];
        // ... previous JS logic ...
        */
        
        lucide.createIcons();
    </script>
</body>
</html>

<?php
/**
 * Kontak (Contact) Page
 */
session_start();
require_once 'config/database.php';

$user_id = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['user_name'] ?? null;
$is_logged_in = isset($_SESSION['user_id']);

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subjek = trim($_POST['subjek'] ?? '');
    $pesan = trim($_POST['pesan'] ?? '');
    
    if ($nama && $email && $subjek && $pesan) {
        // Here you would typically save to database or send email
        // For now, just show success message
        $success_message = 'Pesan berhasil dikirim! Tim kami akan segera menghubungi Anda.';
    } else {
        $error_message = 'Mohon lengkapi semua field.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hubungi Kami - Z-Flask</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #0D1117; color: white; }
        
        .contact-card {
            background: #161B22;
            border: 1px solid #30363D;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        .contact-card:hover {
            border-color: #00D67E;
        }
        
        .form-input {
            width: 100%;
            background-color: #0D1117;
            border: 1px solid #30363D;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            color: white;
            transition: all 0.2s;
        }
        .form-input:focus {
            outline: none;
            border-color: #00D67E;
        }
        .form-input::placeholder {
            color: #6B7280;
        }
        
        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: #9CA3AF;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="min-h-screen">
        <!-- Hero Section -->
        <section class="py-16 text-center">
            <div class="container mx-auto px-4">
                <h1 class="text-4xl md:text-5xl font-bold text-white mb-4">Hubungi Kami</h1>
                <p class="text-gray-400 text-lg max-w-2xl mx-auto">
                    Punya pertanyaan, saran, atau ingin kerjasama? Tim Z-Flask siap membantu!
                </p>
            </div>
        </section>

        <!-- Contact Content -->
        <section class="pb-20">
            <div class="container mx-auto px-4">
                <div class="max-w-5xl mx-auto">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                        
                        <!-- Contact Info Cards -->
                        <div class="space-y-4">
                            <!-- Email -->
                            <div class="contact-card">
                                <div class="flex items-start gap-4">
                                    <div class="w-12 h-12 bg-[#00D67E]/10 rounded-lg flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-envelope text-[#00D67E]"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-white font-bold mb-1">Email</h3>
                                        <p class="text-gray-400 text-sm">support@z-flask.id</p>
                                        <p class="text-gray-400 text-sm">business@z-flask.id</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Phone -->
                            <div class="contact-card">
                                <div class="flex items-start gap-4">
                                    <div class="w-12 h-12 bg-[#00D67E]/10 rounded-lg flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-phone text-[#00D67E]"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-white font-bold mb-1">Telepon</h3>
                                        <p class="text-gray-400 text-sm">+62 21 1234 5678</p>
                                        <p class="text-gray-400 text-sm">WhatsApp: +62 812 3456 7890</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Address -->
                            <div class="contact-card">
                                <div class="flex items-start gap-4">
                                    <div class="w-12 h-12 bg-[#00D67E]/10 rounded-lg flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-location-dot text-[#00D67E]"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-white font-bold mb-1">Alamat</h3>
                                        <p class="text-gray-400 text-sm">
                                            Jl. Gaming Street No. 88<br>
                                            Jakarta Selatan, 12345<br>
                                            Indonesia
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Social Media -->
                            <div class="contact-card">
                                <h3 class="text-white font-bold mb-3">Ikuti Kami</h3>
                                <div class="flex gap-3">
                                    <a href="#" class="w-10 h-10 bg-[#0D1117] rounded-lg flex items-center justify-center text-gray-400 hover:text-[#00D67E] hover:border-[#00D67E] border border-[#30363D] transition">
                                        <i class="fab fa-instagram"></i>
                                    </a>
                                    <a href="#" class="w-10 h-10 bg-[#0D1117] rounded-lg flex items-center justify-center text-gray-400 hover:text-[#00D67E] hover:border-[#00D67E] border border-[#30363D] transition">
                                        <i class="fab fa-tiktok"></i>
                                    </a>
                                    <a href="#" class="w-10 h-10 bg-[#0D1117] rounded-lg flex items-center justify-center text-gray-400 hover:text-[#00D67E] hover:border-[#00D67E] border border-[#30363D] transition">
                                        <i class="fab fa-youtube"></i>
                                    </a>
                                    <a href="#" class="w-10 h-10 bg-[#0D1117] rounded-lg flex items-center justify-center text-gray-400 hover:text-[#00D67E] hover:border-[#00D67E] border border-[#30363D] transition">
                                        <i class="fab fa-discord"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Form -->
                        <div class="lg:col-span-2">
                            <div class="contact-card p-6 md:p-8">
                                <h2 class="text-xl font-bold text-white mb-6">Kirim Pesan</h2>
                                
                                <?php if ($success_message): ?>
                                <div class="mb-6 p-4 bg-[#00D67E]/10 border border-[#00D67E] rounded-lg text-[#00D67E] text-sm">
                                    <i class="fas fa-check-circle mr-2"></i><?= $success_message ?>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($error_message): ?>
                                <div class="mb-6 p-4 bg-red-500/10 border border-red-500 rounded-lg text-red-500 text-sm">
                                    <i class="fas fa-times-circle mr-2"></i><?= $error_message ?>
                                </div>
                                <?php endif; ?>
                                
                                <form method="POST" class="space-y-5">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <div>
                                            <label class="form-label">Nama Lengkap</label>
                                            <input type="text" name="nama" class="form-input" placeholder="Masukkan nama lengkap" required>
                                        </div>
                                        <div>
                                            <label class="form-label">Email</label>
                                            <input type="email" name="email" class="form-input" placeholder="email@contoh.com" required>
                                        </div>
                                    </div>
                                    
                                    <div>
                                        <label class="form-label">Subjek</label>
                                        <select name="subjek" class="form-input" required>
                                            <option value="">Pilih subjek...</option>
                                            <option value="Pertanyaan Produk">Pertanyaan Produk</option>
                                            <option value="Pesanan & Pengiriman">Pesanan & Pengiriman</option>
                                            <option value="Garansi & Retur">Garansi & Retur</option>
                                            <option value="Kerjasama Bisnis">Kerjasama Bisnis</option>
                                            <option value="Saran & Feedback">Saran & Feedback</option>
                                            <option value="Lainnya">Lainnya</option>
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label class="form-label">Pesan</label>
                                        <textarea name="pesan" rows="5" class="form-input resize-none" placeholder="Tulis pesan Anda di sini..." required></textarea>
                                    </div>
                                    
                                    <div class="flex items-center gap-4">
                                        <button type="submit" class="px-8 py-3 bg-[#00D67E] hover:bg-[#00C271] text-white font-bold rounded-lg transition shadow-lg shadow-[#00D67E]/20">
                                            <i class="fas fa-paper-plane mr-2"></i>Kirim Pesan
                                        </button>
                                        <span class="text-gray-500 text-sm">Kami akan merespon dalam 1x24 jam</span>
                                    </div>
                                </form>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ Teaser -->
        <section class="py-16 bg-[#161B22]/50">
            <div class="container mx-auto px-4 text-center">
                <h2 class="text-2xl font-bold text-white mb-4">Pertanyaan Umum?</h2>
                <p class="text-gray-400 mb-6">Cek halaman FAQ kami untuk jawaban atas pertanyaan yang sering diajukan.</p>
                <a href="#" class="inline-flex items-center gap-2 px-6 py-3 border border-[#30363D] text-gray-300 hover:text-white hover:border-[#00D67E] rounded-lg transition">
                    <i class="fas fa-question-circle"></i>
                    Lihat FAQ
                </a>
            </div>
        </section>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>

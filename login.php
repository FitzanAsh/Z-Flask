<?php
require_once 'config/database.php';
$images = require 'config/images.php';

// Handle Login/Register Logic
$auth_error = '';
$auth_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getDBConnection();
    
    // LOGIN
    if (isset($_POST['login'])) {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        
        $stmt = $conn->prepare("SELECT user_id, nama, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                if ($user['role'] === 'admin') {
                    $_SESSION['is_admin'] = true;
                    $_SESSION['admin_id'] = $user['user_id'];
                    $_SESSION['admin_name'] = $user['nama'];
                    $_SESSION['admin_email'] = $user['email'];
                    header('Location: admin/dashboard.php');
                    exit;
                } else {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['user_name'] = $user['nama'];
                    $_SESSION['user_email'] = $user['email'];
                    
                    // Check for pending action (cart/wishlist from guest)
                    $pending_action = isset($_GET['pending_action']) ? $_GET['pending_action'] : null;
                    $pending_product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : null;
                    
                    if ($pending_action && $pending_product_id) {
                        // Save pending action to session to process on redirect page
                        $_SESSION['pending_action'] = [
                            'action' => $pending_action,
                            'product_id' => $pending_product_id
                        ];
                    }
                    
                    // Check for redirect parameter or go to homepage
                    $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';
                    header('Location: ' . $redirect);
                    exit;
                }
            } else {
                $auth_error = 'Password salah!';
            }
        } else {
            $auth_error = 'Email tidak terdaftar!';
        }
    }
    
    // REGISTER
    elseif (isset($_POST['register'])) {
        $nama = trim($_POST['nama']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm = $_POST['confirm_password']; 
        
        if ($password !== $confirm) {
            $auth_error = 'Password tidak cocok!';
        } else {
            $check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $auth_error = 'Email sudah terdaftar!';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'user')");
                $stmt->bind_param("sss", $nama, $email, $hashed);
                if ($stmt->execute()) {
                    $auth_success = 'Registrasi berhasil! Silakan login.';
                } else {
                    $auth_error = 'Gagal mendaftar.';
                }
            }
        }
    }
    
    // LOGOUT
    if (isset($_POST['logout'])) {
        session_destroy();
        header("Location: login.php");
        exit;
    }

    $conn->close();
}

// Check Session
$is_logged_in = isset($_SESSION['user_id']) || isset($_SESSION['admin_id']);
$user_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Akun';
$user_email = $_SESSION['user_email'] ?? $_SESSION['admin_email'] ?? '';
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Z-Flask - Login & Register</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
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
        
        /* Utility Classes */
        .section { display: none; width: 100%; }
        .section.active { display: block; animation: fadeIn 0.5s ease-in-out; }
        
        .card-bg { background-color: #161B22; border: 1px solid #30363D; }
        
        .btn-primary { 
            background-color: #04A161; 
            color: #fff; 
            font-weight: 700;
            transition: background-color 0.5s cubic-bezier(0.4, 0, 0.2, 1), transform 0.5s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.5s cubic-bezier(0.4, 0, 0.2, 1); 
        }
        .btn-primary:hover { 
            background-color: #03CB78; /* Update Warna Hover Baru */
            transform: translateY(-2px); 
            box-shadow: 0 4px 20px rgba(3, 203, 120, 0.4); /* Shadow disesuaikan dengan warna #03CB78 */
        }
        
        /* [--- FIX AUTOFILL BACKGROUND ---] */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active{
            -webkit-box-shadow: 0 0 0 50px #161B22 inset !important; /* Match Card Color */
            -webkit-text-fill-color: white !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        /* [--- FLOATING LABEL & THICK BORDER STYLE ---] */
        .floating-input {
            background-color: #1E293B; 
            border-style: solid;
            border-width: 1px 3px; /* Top/Bottom 1px, Left/Right 3px */
            color: white;
            transition: all 0.3s ease;
            font-size: 1rem;
            height: 3.5rem; 
            padding: 0 1rem; 
            padding-right: 2.5rem;
        }
        
        .floating-input:focus,
        .floating-input:not(:placeholder-shown) {
            outline: none;
            background-color: #161B22; 
            border-top-color: #607086; /* Explicitly set top border to visible dark gray */
        }

        /* TEMA INPUT - Default State (Unfocused) */
        .input-green-theme {
            border-color: #607086 #04A161 #607086 #04A161; /* Top/Bottom #607086, Left/Right Green */
        }
        .input-gray-theme {
            border-color: #607086 #A1A7B1 #607086 #A1A7B1; /* Top/Bottom #607086, Left/Right Gray */
        }

        /* TEMA INPUT - Focus State */
        .input-green-theme:focus,
        .input-green-theme:not(:placeholder-shown) {
            border-top-color: #607086;    /* Keep Top Dark Gray */
            border-bottom-color: #607086; /* Keep Bottom Dark Gray */
            border-left-color: #04A161;
            border-right-color: #04A161;
        }

        .input-gray-theme:focus,
        .input-gray-theme:not(:placeholder-shown) {
            border-top-color: #607086;    /* Keep Top Dark Gray */
            border-bottom-color: #607086; /* Keep Bottom Dark Gray */
            border-left-color: #A1A7B1;
            border-right-color: #A1A7B1;
        }


        /* Label Floating Logic */
        .floating-label {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background-color: transparent; 
            padding: 0;
            color: #9CA3AF;
            font-size: 1rem;
            transition: all 0.2s ease-out;
            pointer-events: none;
            z-index: 10;
        }

        .floating-input:focus ~ .floating-label,
        .floating-input:not(:placeholder-shown) ~ .floating-label {
            top: 0; /* Position on the border line */
            left: 0.75rem;
            transform: translateY(-50%);
            background-color: #161B22; /* Match Card/Input Color */
            padding: 0 0.5rem;
            font-size: 0.875rem;
            color: #9CA3AF; /* Gray text for active label (Changed from Green #04A161) */
        }
        
        /* Specific color for gray theme label when active */
        .input-gray-theme:focus ~ .floating-label,
        .input-gray-theme:not(:placeholder-shown) ~ .floating-label {
            color: #9CA3AF;
        }
        .input-green-theme:focus ~ .floating-label,
        .input-green-theme:not(:placeholder-shown) ~ .floating-label {
            color: #9CA3AF; /* Force Gray Label even for Green Theme */
        }

        .input-green-theme:focus ~ .floating-label,
        .input-green-theme:not(:placeholder-shown) ~ .floating-label {
            color: #04A161;
        }
        .input-gray-theme:focus ~ .floating-label,
        .input-gray-theme:not(:placeholder-shown) ~ .floating-label {
            color: #9CA3AF;
        }

        .custom-input-group {
            position: relative;
        }
        
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        /* [--- Gaya Dashboard ---] */
        .dashboard-content-area { display: none; animation: fadeIn 0.3s ease-in-out; }
        .dashboard-content-area.active { display: block; }
        .sidebar-link { position: relative; transition: all 0.3s ease; font-weight: 500; }
        .sidebar-link:hover { background-color: rgba(0, 255, 170, 0.1); color: #00ffaa; }
        .sidebar-link.active { background-color: rgba(0, 255, 170, 0.1); color: #00ffaa; font-weight: 600; }
        .sidebar-link.active::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background-color: #00ffaa; border-top-right-radius: 4px; border-bottom-right-radius: 4px; }
        
        .auth-notification { transition: all 0.5s ease; overflow: hidden; max-height: 0; padding: 0; margin-bottom: 0; }
        .auth-notification.show { max-height: 100px; padding: 0.75rem 1rem; margin-bottom: 1rem; }
        
        .title-underline { display: block; width: 60px; height: 4px; background-color: #04A161; margin: 8px auto 0; border-radius: 0; }
        .custom-checkbox { accent-color: #04A161; }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

    </style>
</head>
<body class="antialiased flex items-center justify-center">
    
    <?php include 'header.php'; ?>

    <main class="w-full flex-grow flex items-center justify-center py-8">
        
        <!-- [--- HALAMAN LOGIN/REGISTER ---] -->
        <div id="akun" class="section <?= !$is_logged_in ? 'active' : '' ?>">
            <div class="container mx-auto px-4 flex items-center justify-center min-h-[80vh]">
                <!-- Main Card Container -->
                <div class="relative w-full max-w-5xl bg-[#161B22] rounded-2xl shadow-2xl overflow-hidden flex flex-col border border-[#30363D]" style="min-height: 600px;">
                   <!-- Notifikasi Error/Sukses -->
                   <div id="auth-notification" class="auth-notification text-sm text-center font-semibold rounded-t-2xl z-30 relative <?= ($auth_error || $auth_success) ? 'show' : '' ?> <?= $auth_error ? 'bg-red-500 text-white' : ($auth_success ? 'bg-green-500 text-white' : '') ?>">
                        <?= $auth_error ?: $auth_success ?>
                   </div>
                   
                    <div class="flex flex-grow relative">
                        
                        <!-- [FORM LOGIN - Sisi Kiri] -->
                        <div class="w-1/2 p-12 flex flex-col justify-center z-10 bg-[#161B22]">
                            <!-- Margin bottom -->
                            <div class="mb-4 text-center">
                                <h2 class="text-3xl font-bold text-white leading-tight">Selamat Datang <br> Kembali</h2>
                                <span class="title-underline"></span>
                            </div>

                            <!-- Margin top -->
                            <form class="mt-2" method="POST" action="">
                                <input type="hidden" name="login" value="1">
                                <!-- INPUT EMAIL (HIJAU KIRI KANAN) -->
                                <div class="custom-input-group relative mb-3"> 
                                    <input id="login-email" name="email" type="email" class="floating-input input-green-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" placeholder="Email" required>
                                    <label for="login-email" class="floating-label">Email</label>
                                </div>

                                <!-- INPUT PASSWORD (ABU KIRI KANAN) -->
                                <div class="custom-input-group relative mb-3"> 
                                    <input id="login-password" name="password" type="password" class="floating-input input-gray-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" placeholder="Password" required>
                                    <label for="login-password" class="floating-label">Password</label>
                                    <i class="fas fa-eye toggle-password absolute right-4 top-1/2 transform -translate-y-1/2 text-[#BDC4CE] cursor-pointer z-10"></i>
                                </div>
                                
                                <div class="flex items-center justify-between text-sm mt-1">
                                    <label class="flex items-center text-gray-400 cursor-pointer">
                                        <input type="checkbox" class="custom-checkbox w-4 h-4 rounded bg-gray-800 border-gray-600 mr-2">
                                        Ingat Saya
                                    </label>
                                    <a href="#" class="text-gray-400 hover:text-[#04A161] transition">Lupa Password?</a>
                                </div>

                                <!-- Margin top button -->
                                <button id="login-button" type="submit" class="btn-primary w-full py-3.5 rounded-full text-lg mt-5 shadow-lg">Masuk</button>
                            </form>

                            <div class="relative mt-6 mb-4">
                                <div class="absolute inset-0 flex items-center">
                                    <div class="w-full border-t border-gray-700"></div>
                                </div>
                                <div class="relative flex justify-center text-xs uppercase">
                                    <span class="bg-[#161B22] px-2 text-[#BDC4CE]">ATAU</span>
                                </div>
                            </div>

                            <div class="flex space-x-4">
                                <a href="auth/google-login.php" class="flex-1 flex items-center justify-center bg-[#161B22] border border-[#30363D] hover:bg-[#252C36] text-white py-3.5 rounded-md transition text-base font-medium">
                                    <img src="assets/images/Google.png" alt="Google" class="w-6 h-6 mr-2">
                                    Google
                                </a>
                                <button class="flex-1 flex items-center justify-center bg-[#161B22] border border-[#30363D] hover:bg-[#252C36] text-white py-3.5 rounded-md transition text-base font-medium">
                                    <img src="assets/images/Facebook.png" alt="Facebook" class="w-6 h-6 mr-2">
                                    Facebook
                                </button>
                            </div>
                        </div>

                        <!-- [FORM SIGN UP - Sisi Kanan] -->
                        <div class="w-1/2 p-12 flex flex-col justify-center z-10 bg-[#161B22]">
                            <div class="mb-4 text-center">
                                <h2 class="text-3xl font-bold text-white leading-tight">Buat Akun Baru</h2>
                                <span class="title-underline"></span>
                            </div>

                            <form class="mt-2" method="POST" action="">
                                <input type="hidden" name="register" value="1">
                                <!-- INPUT NAMA (HIJAU KIRI KANAN) -->
                                <div class="custom-input-group relative mb-3"> 
                                    <input id="signup-name" name="nama" type="text" class="floating-input input-green-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" placeholder="Nama" required>
                                    <label for="signup-name" class="floating-label">Nama</label>
                                </div>

                                <!-- INPUT EMAIL (HIJAU KIRI KANAN) -->
                                <div class="custom-input-group relative mb-3"> 
                                    <input id="signup-email" name="email" type="email" class="floating-input input-green-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" placeholder="Email" required>
                                    <label for="signup-email" class="floating-label">Email</label>
                                </div>

                                <!-- INPUT PASSWORD (ABU KIRI KANAN) -->
                                <div class="custom-input-group relative mb-3"> 
                                    <input id="signup-password" name="password" type="password" class="floating-input input-gray-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" placeholder="Password" required>
                                    <label for="signup-password" class="floating-label">Password</label>
                                    <i class="fas fa-eye toggle-password absolute right-4 top-1/2 transform -translate-y-1/2 text-[#BDC4CE] cursor-pointer z-10"></i>
                                </div>

                                <!-- INPUT CONFIRM PASSWORD (ABU KIRI KANAN) -->
                                <div class="custom-input-group relative mb-3"> 
                                    <input id="signup-confirm-password" name="confirm_password" type="password" class="floating-input input-gray-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" placeholder="Konfirmasi Password" required>
                                    <label for="signup-confirm-password" class="floating-label">Konfirmasi Password</label>
                                    <i class="fas fa-eye toggle-password absolute right-4 top-1/2 transform -translate-y-1/2 text-[#BDC4CE] cursor-pointer z-10"></i>
                                </div>
                                
                                <div class="flex items-start text-sm mt-3">
                                    <input type="checkbox" class="custom-checkbox w-4 h-4 rounded bg-gray-800 border-gray-600 mt-1 mr-2" required>
                                    <p class="text-gray-400 text-xs leading-relaxed">Saya setuju dengan Syarat & Ketentuan dan Kebijakan Privasi</p>
                                </div>

                                <button id="signup-button" type="submit" class="btn-primary w-full py-3.5 rounded-full text-lg mt-5 shadow-lg">Daftar</button>
                            </form>

                            <div class="relative mt-5 mb-4">
                                <div class="absolute inset-0 flex items-center">
                                    <div class="w-full border-t border-gray-700"></div>
                                </div>
                                <div class="relative flex justify-center text-xs uppercase">
                                    <span class="bg-[#161B22] px-2 text-gray-500">ATAU</span>
                                </div>
                            </div>

                            <div class="flex space-x-4">
                                <a href="auth/google-login.php" class="flex-1 flex items-center justify-center bg-[#161B22] border border-[#30363D] hover:bg-[#252C36] text-white py-3.5 rounded-md transition text-base font-medium">
                                    <img src="assets/images/Google.png" alt="Google" class="w-6 h-6 mr-2">
                                    Google
                                </a>
                                <button class="flex-1 flex items-center justify-center bg-[#161B22] border border-[#30363D] hover:bg-[#252C36] text-white py-3.5 rounded-md transition text-base font-medium">
                                    <img src="assets/images/Facebook.png" alt="Facebook" class="w-6 h-6 mr-2">
                                    Facebook
                                </button>
                            </div>
                        </div>

                         <!-- Sliding Overlay (Bagian yang bisa digeser) -->
                        <div id="auth-overlay" class="absolute top-0 left-1/2 w-1/2 h-full bg-cover bg-center transition-transform duration-700 ease-in-out z-20">
                            <!-- Background Image dengan Overlay Gelap -->
                            <div class="h-full bg-gradient-to-tr from-black/90 via-black/60 to-black/30 backdrop-blur-sm flex flex-col justify-center items-center text-center p-12 text-white border-l border-[#30363D]" style="background-image: url('assets/images/Bg_Login.jpg'); background-size: cover; background-blend-mode: overlay;">
                                
                                <!-- Konten saat Overlay ada di Kanan (Mode Login View) -->
                                <div id="overlay-login-content">
                                    <h2 class="text-3xl font-black mb-4 tracking-wide text-white drop-shadow-lg">Belum Punya Akun?</h2>
                                    <p class="mb-8 text-gray-200 font-medium drop-shadow-md">Daftar sekarang untuk menjadi bagian dari komunitas Z-Flask dan dapatkan promo eksklusif!</p>
                                    <!-- Tombol Pemicu Geser ke Kiri -->
                                    <button id="switch-to-signup" class="group relative px-8 py-2.5 rounded-full border-2 border-white/30 bg-white/10 backdrop-blur-md text-white font-semibold transition-all duration-300 hover:bg-white hover:text-black hover:scale-105 hover:shadow-[0_0_20px_rgba(255,255,255,0.3)]">
                                        <span class="relative z-10">Daftar</span>
                                    </button>
                                </div>

                                <!-- Konten saat Overlay ada di Kiri (Mode Sign Up View) -->
                                <div id="overlay-signup-content" class="hidden">
                                    <h2 class="text-3xl font-black mb-4 tracking-wide text-white drop-shadow-lg">Sudah Punya Akun?</h2>
                                    <p class="mb-8 text-gray-200 font-medium drop-shadow-md">Login untuk melihat riwayat pesanan, wishlist, dan status pengirimanmu.</p>
                                    <!-- Tombol Pemicu Geser ke Kanan -->
                                    <button id="switch-to-login" class="group relative px-8 py-2.5 rounded-full border-2 border-white/30 bg-white/10 backdrop-blur-md text-white font-semibold transition-all duration-300 hover:bg-white hover:text-black hover:scale-105 hover:shadow-[0_0_20px_rgba(255,255,255,0.3)]">
                                        <span class="relative z-10">Masuk</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- [--- DASHBOARD SECTION (Muncul setelah login) ---] -->
        <div id="dashboard" class="section container mx-auto px-6 py-8 <?= $is_logged_in ? 'active' : '' ?>">
            <!-- Konten Dashboard Tetap Ada tapi Hidden -->
            <div class="flex flex-col md:flex-row -mx-4 h-full">
                <aside class="w-full md:w-1/4 px-4 mb-8 md:mb-0">
                    <div class="card-bg rounded-lg p-6 sticky top-8">
                        <div class="text-center mb-6">
                            <img src="https://i.pravatar.cc/150?u=<?= urlencode($user_name) ?>" alt="Foto Profil" class="w-24 h-24 rounded-full mx-auto mb-4 border-4 border-slate-700">
                            <h2 id="dashboard-user-name" class="text-xl font-bold text-white"><?= htmlspecialchars($user_name) ?></h2>
                            <p class="text-gray-400 text-sm"><?= htmlspecialchars($user_email) ?></p>
                        </div>
                        <nav class="space-y-2">
                            <form method="POST" action="">
                                <button type="submit" name="logout" class="w-full sidebar-link flex items-center px-4 py-3 rounded-lg text-red-400 hover:text-red-300 hover:bg-red-900/20">
                                    <i data-lucide="door-open" class="w-5 h-5 mr-3"></i> Logout
                                </button>
                            </form>
                        </nav>
                    </div>
                </aside>
                <main class="w-full md:w-3/4 px-4">
                    <div class="card-bg rounded-lg p-8 text-center">
                        <h2 class="text-2xl font-bold text-white">Dashboard Area</h2>
                        <p class="text-gray-400">Selamat datang di dashboard, <?= htmlspecialchars($user_name) ?>.</p>
                    </div>
                </main>
            </div>
        </div>
    </main>
    
    <!-- [--- MODAL LOGOUT (Optional, but kept for structure) ---] -->
    <div id="logout-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="card-bg rounded-xl shadow-2xl p-8 max-w-sm w-full text-center border border-slate-700">
            <h3 class="text-xl font-bold text-white mb-2">Konfirmasi Logout</h3>
            <div class="flex justify-center space-x-3 mt-6">
                <button id="cancel-logout" class="bg-slate-800 text-gray-300 px-6 py-2 rounded-lg">Batal</button>
                <form method="POST" action="">
                    <button type="submit" name="logout" class="bg-red-600 text-white px-6 py-2 rounded-lg">Ya, Keluar</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Elements
            const authOverlay = document.getElementById('auth-overlay');
            const switchToSignup = document.getElementById('switch-to-signup');
            const switchToLogin = document.getElementById('switch-to-login');
            const overlayLoginContent = document.getElementById('overlay-login-content');
            const overlaySignupContent = document.getElementById('overlay-signup-content');
            const authNotification = document.getElementById('auth-notification');

            // [LOGIKA ANIMASI GESER]
            
            // 1. Geser ke KIRI (Tombol "Daftar" diklik)
            if(switchToSignup) switchToSignup.addEventListener('click', () => {
                // Geser overlay -100% ke kiri
                authOverlay.style.transform = 'translateX(-100%)';
                
                // Ubah konten teks di dalam overlay
                overlaySignupContent.classList.remove('hidden');
                overlayLoginContent.classList.add('hidden');
            });

            // 2. Geser ke KANAN (Tombol "Masuk" diklik)
            if(switchToLogin) switchToLogin.addEventListener('click', () => {
                // Balikin overlay ke posisi awal (0%)
                authOverlay.style.transform = 'translateX(0%)';
                
                // Ubah konten teks di dalam overlay
                overlayLoginContent.classList.remove('hidden');
                overlaySignupContent.classList.add('hidden');
            });

            // [LOGIKA TOGGLE PASSWORD EYES]
            const togglePasswordIcons = document.querySelectorAll('.toggle-password');
            
            togglePasswordIcons.forEach(icon => {
                icon.addEventListener('click', function() {
                    // Cari elemen input yang satu container (sibling sebelumnya)
                    const input = this.previousElementSibling.tagName === 'LABEL' 
                        ? this.previousElementSibling.previousElementSibling 
                        : this.previousElementSibling;
                    
                    if (input && (input.tagName === 'INPUT')) {
                        const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                        input.setAttribute('type', type);
                        
                        // Toggle class icon
                        this.classList.toggle('fa-eye');
                        this.classList.toggle('fa-eye-slash');
                    }
                });
            });

            // Auto-hide notification
            if (authNotification && authNotification.classList.contains('show')) {
                setTimeout(() => {
                    authNotification.classList.remove('show');
                }, 5000);
            }

            // Init Icons
            lucide.createIcons();
        });
    </script>
</body>
</html>

<?php
$current_page = basename($_SERVER['PHP_SELF']);
$is_account_page = in_array($current_page, ['login.php', 'register.php', 'profile.php', 'dashboard.php']);
$is_home_page = ($current_page == 'index.php');
$is_admin = $is_admin ?? false; // Default to false if not set

// Shorten User Name (Take First Name Only)
if (isset($user_name) && strpos($user_name, ' ') !== false) {
    $user_name_parts = explode(' ', $user_name);
    $user_name = $user_name_parts[0];
}

// Classes for Akun Button
$akun_base_class = "flex items-center gap-2 rounded-[5px] px-3.5 py-1.5 transition-all duration-300 text-[13px] font-medium group";
$akun_active_style = "text-white border-transparent bg-gradient-to-br from-[#02D27C] to-[#01BC6F] shadow-[0_6px_15px_rgba(0,207,121,0.56)]";
$akun_inactive_style = "border-[1.3px] border-white/85 text-gray-300 hover:text-white hover:border-transparent hover:bg-gradient-to-br hover:from-[#02D27C] hover:to-[#01BC6F] hover:shadow-[0_6px_15px_rgba(0,207,121,0.56)]";

$akun_class = $akun_base_class . ' ' . ($is_account_page ? $akun_active_style : $akun_inactive_style);

// Classes for Home Button
$home_active_class = "h-full flex items-center relative px-6 cursor-pointer bg-emerald-600/30 font-semibold text-white shadow-inner border-b-4 border-[#2C2C2C] transition-all duration-200";
$home_inactive_class = "h-full flex items-center relative px-6 cursor-pointer nav-item font-medium text-white/70 hover:text-white transition-colors";

$home_class = $is_home_page ? $home_active_class : $home_inactive_class;

// Classes for Produk Button
$is_produk_page = in_array($current_page, ['produk.php', 'product-detail.php']);
$produk_class = $is_produk_page ? $home_active_class : $home_inactive_class;
?>
<header class="sticky top-0 z-50 w-full header-wrapper-bg shadow-lg shadow-emerald-500/10">
    
    <!-- BAGIAN 1: Top Area -->
    <div class="w-full relative z-50"> 
        <div class="container mx-auto px-16 h-20 flex justify-between items-center">

            <!-- LEFT: Language Selector -->
            <div class="relative group z-50">
                <div class="flex items-center gap-2 cursor-pointer py-2 transition-colors relative lang-hover-line inline-block">
                    <img src="assets/images/Earth.png" alt="Language" class="w-[17px] h-[17px] opacity-60 group-hover:opacity-100 transition-opacity">
                    <span class="text-[16px] font-light font-inter tracking-[-0.015em] text-gray-300 group-hover:text-white transition-colors">Indonesia</span>
                    <span class="font-ibm text-xs font-bold text-gray-600 group-hover:text-gray-400 transition-all duration-300 uppercase ml-0 max-w-0 opacity-0 overflow-hidden group-hover:max-w-[20px] group-hover:opacity-100 group-hover:ml-0.5 group-hover:drop-shadow-[0_0_3px_rgba(255,255,255,0.4)] relative top-[1px] -left-[1px]">ID</span>
                </div>

                <!-- Dropdown Bahasa -->
                <div class="absolute top-full left-0 w-52 pt-2 invisible opacity-0 translate-y-2 transition-all duration-300 group-hover:visible group-hover:opacity-100 group-hover:translate-y-0">
                    <div class="bg-[#191D1B] border border-slate-700 rounded-md shadow-xl overflow-hidden">
                        <ul class="flex flex-col text-sm text-gray-300">
                            <li class="hover:bg-slate-800 hover:text-white transition-colors cursor-pointer border-b border-slate-800">
                                <a href="#" class="block px-4 py-3 flex items-center justify-between">
                                    <span class="font-inter whitespace-nowrap">Bahasa Indonesia</span>
                                    <i class="fa-solid fa-check text-emerald-500 text-xs"></i>
                                </a>
                            </li>
                            <li class="hover:bg-slate-800 hover:text-white transition-colors cursor-pointer">
                                <a href="#" class="block px-4 py-3 flex items-center justify-between">
                                    <span class="font-inter">English</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- CENTER: Logo -->
            <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 z-0">
                <a href="home" class="flex flex-col items-center group cursor-pointer transition-transform duration-300 hover:scale-105">
                    <!-- Logo Image with Glow -->
                    <div class="relative flex items-center justify-center">
                        <div class="absolute w-20 h-20 bg-[#02C776]/70 rounded-full blur-[40px] -z-10 transition-all duration-500 group-hover:blur-[50px] group-hover:bg-[#02C776]/90"></div>
                        <img src="<?= $images['logo'] ?? 'assets/images/Logo_Z-Flask (Icon).png' ?>" alt="Z-Flask" class="h-[53px] w-auto object-contain relative z-10 drop-shadow-[0_0_15px_rgba(2,199,118,0.5)]">
                    </div>
                </a>
            </div>

            <!-- RIGHT: Account & Actions -->
            <div class="flex items-center gap-6 z-10">
                
                <!-- AKUN BUTTON -->
                <?php if ($is_logged_in): ?>
                    <div class="relative group cursor-pointer z-50">
                        <a href="<?= $is_admin ? 'admin/dashboard.php' : 'profile.php' ?>" class="<?= $akun_class ?> inline-flex">
                            <i class="fa-regular fa-user hidden"></i>
                            <i class="fa-solid fa-user block"></i>
                            <span><?= htmlspecialchars($user_name) ?></span>
                        </a>

                        <?php if (!$is_admin): ?>
                        <!-- User Dropdown (Komunitas Style) -->
                        <div class="absolute top-full right-0 w-56 pt-0 invisible opacity-0 translate-y-2 transition-all duration-300 ease-out group-hover:visible group-hover:opacity-100 group-hover:translate-y-0">
                            <div class="custom-dropdown-shadow custom-dropdown-border bg-[#191D1B] rounded-b-[5px] rounded-t-none backdrop-blur-sm relative overflow-visible mt-0">
                                <ul class="flex flex-col text-sm text-gray-300 py-0 relative z-10">

                                    <!-- Voucher Saya -->
                                    <li>
                                        <a href="profile.php?tab=vouchers" class="px-4 py-3 slide-right-link flex items-center gap-3">
                                            <i class="fa-solid fa-ticket w-5 text-center"></i>
                                            <span>Voucher Saya</span>
                                        </a>
                                    </li>
                                    <!-- Transaksi -->
                                    <li>
                                        <a href="profile.php?tab=orders" class="px-4 py-3 slide-right-link flex items-center gap-3">
                                            <i class="fa-solid fa-receipt w-5 text-center"></i>
                                            <span>Transaksi</span>
                                        </a>
                                    </li>
                                    <!-- Ulasan -->
                                    <li>
                                        <a href="profile.php?tab=reviews" class="px-4 py-3 slide-right-link flex items-center gap-3">
                                            <i class="fa-regular fa-star w-5 text-center"></i>
                                            <span>Ulasan</span>
                                        </a>
                                    </li>
                                    <!-- Ubah Informasi Akun -->
                                    <li>
                                        <a href="profile.php?tab=profile" class="px-4 py-3 slide-right-link flex items-center gap-3">
                                            <i class="fa-regular fa-id-card w-5 text-center"></i>
                                            <span>Ubah Informasi Akun</span>
                                        </a>
                                    </li>
                                    <!-- Komplain -->
                                    <li>
                                        <a href="profile.php?tab=complaints" class="px-4 py-3 slide-right-link flex items-center gap-3">
                                            <i class="fa-solid fa-headset w-5 text-center"></i>
                                            <span>Komplain</span>
                                        </a>
                                    </li>
                                    <!-- Pengembalian Produk -->
                                    <li>
                                        <a href="profile.php?tab=returns" class="px-4 py-3 slide-right-link flex items-center gap-3">
                                            <i class="fa-solid fa-rotate-left w-5 text-center"></i>
                                            <span>Pengembalian</span>
                                        </a>
                                    </li>
                                    <!-- Alamat Pengiriman -->
                                    <li>
                                        <a href="profile.php?tab=address" class="px-4 py-3 slide-right-link flex items-center gap-3">
                                            <i class="fa-solid fa-location-dot w-5 text-center"></i>
                                            <span>Alamat Pengiriman</span>
                                        </a>
                                    </li>
                                    <!-- Atur Kata Sandi -->
                                    <li>
                                        <a href="profile.php?tab=password" class="px-4 py-3 slide-right-link flex items-center gap-3">
                                            <i class="fa-solid fa-lock w-5 text-center"></i>
                                            <span>Atur Kata Sandi</span>
                                        </a>
                                    </li>
                                    <!-- Keluar -->
                                    <li>
                                        <a href="logout.php" class="px-4 py-3 slide-right-link flex items-center gap-3 text-red-400 hover:!bg-red-500/20 hover:!text-red-300">
                                            <i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i>
                                            <span>Keluar</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <a href="login" class="<?= $akun_class ?>">
                        <?php if ($is_account_page): ?>
                            <i class="fa-solid fa-user"></i>
                        <?php else: ?>
                            <i class="fa-regular fa-user group-hover:hidden"></i>
                            <i class="fa-solid fa-user hidden group-hover:block"></i>
                        <?php endif; ?>
                        <span>Akun</span>
                    </a>
                <?php endif; ?>

                <!-- WISHLIST ICON -->
                <div class="relative cursor-pointer group">
                    <i class="fa-regular fa-heart text-[22px] text-gray-300 transition-all duration-300 group-hover:text-white group-hover:drop-shadow-[0_0_5px_rgba(255,255,255,0.3)]"></i>
                    <span id="wishlist-count" class="absolute -top-1 -right-2 bg-emerald-500 text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center transition-transform duration-300 group-hover:-translate-y-[1px]">0</span>
                </div>

                <!-- CART ICON -->
                <div id="cart-icon-trigger" onclick="openCartSidebar()" class="relative cursor-pointer group">
                    <i class="fa-solid fa-cart-shopping text-[22px] text-gray-300 transition-all duration-300 group-hover:text-white group-hover:drop-shadow-[0_0_5px_rgba(255,255,255,0.3)]"></i>
                    <span id="cart-icon-badge" class="absolute -top-1 -right-2 bg-emerald-500 text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center transition-transform duration-300 group-hover:-translate-y-[1px]">0</span>
                </div>

            </div>
        </div>
    </div>

    <!-- BAGIAN 2: Navbar Strip (Hijau Overlay) -->
    <nav class="w-full navbar-green-overlay h-12 flex items-center relative z-40">
        <div class="container mx-auto px-16 flex justify-between items-center h-full">

            <!-- Search Bar (Left) -->
            <div class="relative w-1/3 max-w-md">
                <div class="flex items-center bg-[#171717] rounded-full overflow-hidden shadow-inner h-[38px] border border-emerald-600/30 transition-all duration-300 focus-within:ring-2 focus-within:ring-emerald-400 focus-within:shadow-lg">
                    <input type="text" 
                           placeholder="Cari produk..." 
                           class="flex-grow py-2 px-4 text-gray-300 outline-none bg-transparent text-[13px] font-medium placeholder-gray-500">
                    <button class="h-8 w-8 mr-1 bg-gray-200 hover:bg-white rounded-full flex items-center justify-center text-slate-900 hover:text-[#02C675] transition-colors duration-200">
                        <i class="fa-solid fa-search text-[13px]"></i>
                    </button>
                </div>
            </div>

            <!-- Navigation Links (Right) -->
            <ul class="flex items-center space-x-1 h-full ml-auto text-[15px]">
                
                <!-- HOME -->
                <li class="<?= $home_class ?>">
                    <a href="home" class="drop-shadow-md">Home</a>
                </li>

                <!-- PRODUK -->
                <li class="<?= $produk_class ?>">
                    <a href="produk">Produk</a>
                </li>
                
                <!-- KOMUNITAS DROPDOWN -->
                <li class="h-full flex items-center relative px-6 cursor-pointer group nav-item">
                    <div class="flex items-center gap-2 font-medium text-white/70 group-hover:text-white transition-colors">
                        <span>Komunitas</span>
                        <img src="assets/images/Arrow_Komunitas.png" alt="Arrow" class="w-3 transition-transform duration-300 group-hover:rotate-180 opacity-70 group-hover:opacity-100">
                    </div>
                    <div class="absolute top-full left-1/2 -translate-x-1/2 ml-8 w-48 pt-0 invisible opacity-0 translate-y-2 transition-all duration-300 ease-out group-hover:visible group-hover:opacity-100 group-hover:translate-y-0">
                        <div class="custom-dropdown-shadow custom-dropdown-border bg-[#191D1B] rounded-b-[5px] rounded-t-none backdrop-blur-sm relative overflow-visible mt-0 h-[88px]">
                            <ul class="flex flex-col text-sm text-gray-300 py-0 relative z-10 h-full">
                                <li class="h-1/2">
                                    <a href="komunitas" class="px-4 h-full slide-right-link square-permanent flex items-center gap-3">
                                        <i class="fa-solid fa-images w-4 text-center"></i>
                                        <span>Galeri Komunitas</span>
                                    </a>
                                </li>
                                <li class="h-1/2">
                                    <a href="blog" class="px-4 h-full slide-right-link blog-news-shape flex items-center gap-3">
                                        <i class="fa-solid fa-newspaper w-4 text-center"></i>
                                        <span>Blog & News</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </li>

                <!-- TENTANG -->
                <li class="h-full flex items-center relative px-6 cursor-pointer nav-item font-medium text-white/70 hover:text-white transition-colors">
                    <a href="tentang">Tentang</a>
                </li>

                <!-- KONTAK -->
                <li class="h-full flex items-center relative pl-6 pr-0 cursor-pointer nav-item nav-item-contact font-medium text-white/70 hover:text-white transition-colors">
                    <a href="kontak">Kontak</a>
                </li>
            </ul>

            <!-- Mobile Menu (Hidden on desktop) -->
            <button class="md:hidden text-white text-2xl ml-4">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
    </nav>

</header>

<?php include_once __DIR__ . '/includes/cart-sidebar.php'; ?>

<!-- Cart & Wishlist Count Script -->
<script>
// Update cart count badge in navbar
async function updateCartCount() {
    try {
        const response = await fetch('api/cart.php?count=1');
        const data = await response.json();
        const badge = document.getElementById('cart-icon-badge');
        if (badge) {
            badge.textContent = data.count || 0;
            badge.style.display = data.count > 0 ? 'flex' : 'none';
        }
    } catch (e) {
        console.error('Failed to fetch cart count:', e);
    }
}

// Update wishlist count badge in navbar
async function updateWishlistCount() {
    try {
        const response = await fetch('api/wishlist.php');
        const data = await response.json();
        const badge = document.getElementById('wishlist-count');
        if (badge) {
            const count = data.count || 0;
            badge.textContent = count;
            badge.style.display = count > 0 ? 'flex' : 'none';
        }
    } catch (e) {
        console.error('Failed to fetch wishlist count:', e);
    }
}

// Run on page load
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    updateWishlistCount();
});
</script>

<footer class="bg-[#0D1117] border-t border-[#30363D] relative mt-auto">
    <!-- Green Glow Line -->
    <div class="absolute top-0 left-0 w-full h-[1px] bg-gradient-to-r from-transparent via-[#00D67E] to-transparent opacity-50 shadow-[0_0_10px_#00D67E]"></div>

    <div class="container mx-auto px-6 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 md:gap-12">
            
            <!-- Brand Section -->
            <div class="md:col-span-1">
                <a href="index.php" class="inline-block mb-6 group">
                    <div class="relative flex items-center justify-center">
                        <div class="absolute w-16 h-16 bg-[#02C776]/20 rounded-full blur-[20px] -z-10 group-hover:bg-[#02C776]/30 transition-all duration-500"></div>
                        <img src="<?= $images['logo'] ?? 'assets/images/Logo_Z-Flask (Icon).png' ?>" alt="Z-Flask" class="h-12 w-auto object-contain">
                    </div>
                </a>
                <h3 class="text-white font-bold text-lg mb-2">Stay Hydrated, Stay Zoned.</h3>
                <p class="text-gray-400 text-sm leading-relaxed">
                    Visi kami adalah menjadi bagian tak terpisahkan dari setiap setup gaming di dunia.
                </p>
            </div>

            <!-- Menu Cepat -->
            <div>
                <h4 class="text-white font-bold uppercase tracking-wider mb-6 text-sm">Menu Cepat</h4>
                <ul class="space-y-3">
                    <li><a href="index.php" class="text-gray-400 hover:text-[#00D67E] transition-colors text-sm">Home</a></li>
                    <li><a href="produk.php" class="text-gray-400 hover:text-[#00D67E] transition-colors text-sm">Produk</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-[#00D67E] transition-colors text-sm">Komunitas</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-[#00D67E] transition-colors text-sm">Tentang</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-[#00D67E] transition-colors text-sm">Kontak</a></li>
                </ul>
            </div>

            <!-- Bantuan -->
            <div>
                <h4 class="text-white font-bold uppercase tracking-wider mb-6 text-sm">Bantuan</h4>
                <ul class="space-y-3">
                    <li><a href="#" class="text-gray-400 hover:text-[#00D67E] transition-colors text-sm">FAQ</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-[#00D67E] transition-colors text-sm">Garansi</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-[#00D67E] transition-colors text-sm">Pengiriman</a></li>
                    <li><a href="#" class="text-gray-400 hover:text-[#00D67E] transition-colors text-sm">Retur</a></li>
                </ul>
            </div>

            <!-- Sosial Media -->
            <div>
                <h4 class="text-white font-bold uppercase tracking-wider mb-6 text-sm">Sosial Media</h4>
                <div class="flex items-center gap-4">
                    <a href="#" class="w-10 h-10 rounded-lg bg-[#161B22] border border-[#30363D] flex items-center justify-center text-gray-400 hover:text-white hover:border-[#00D67E] hover:bg-[#00D67E]/10 transition-all group">
                        <i class="fa-brands fa-instagram text-lg group-hover:scale-110 transition-transform"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-lg bg-[#161B22] border border-[#30363D] flex items-center justify-center text-gray-400 hover:text-white hover:border-[#00D67E] hover:bg-[#00D67E]/10 transition-all group">
                        <i class="fa-brands fa-tiktok text-lg group-hover:scale-110 transition-transform"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-lg bg-[#161B22] border border-[#30363D] flex items-center justify-center text-gray-400 hover:text-white hover:border-[#00D67E] hover:bg-[#00D67E]/10 transition-all group">
                        <i class="fa-brands fa-youtube text-lg group-hover:scale-110 transition-transform"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-lg bg-[#161B22] border border-[#30363D] flex items-center justify-center text-gray-400 hover:text-white hover:border-[#00D67E] hover:bg-[#00D67E]/10 transition-all group">
                        <i class="fa-brands fa-discord text-lg group-hover:scale-110 transition-transform"></i>
                    </a>
                </div>
            </div>

        </div>
    </div>

    <!-- Copyright -->
    <div class="border-t border-[#30363D] bg-[#0D1117]">
        <div class="container mx-auto px-6 py-6 flex flex-col md:flex-row items-center justify-center text-center">
            <p class="text-gray-500 text-sm">
                &copy; <?= date('Y') ?> Z-Flask | Built for Gamers, by Gamers.
            </p>
        </div>
    </div>
</footer>

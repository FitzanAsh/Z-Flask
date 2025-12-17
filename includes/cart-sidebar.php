<!-- Cart Sidebar Overlay -->
<div id="cart-overlay" class="fixed inset-0 bg-black/60 z-[998] opacity-0 invisible transition-all duration-300" onclick="closeCartSidebar()"></div>

<!-- Cart Sidebar Panel -->
<div id="cart-sidebar" class="fixed top-0 right-0 h-full w-[500px] max-w-full bg-[#161B22] z-[999] transform translate-x-full transition-transform duration-300 ease-out flex flex-col shadow-2xl overflow-hidden">
    
    <!-- ============================================ -->
    <!-- CART VIEW (Default) -->
    <!-- ============================================ -->
    <div id="cart-view" class="flex flex-col h-full">
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-[#30363D]">
            <h2 class="text-xl font-bold text-white">Keranjang Belanja</h2>
            <button onclick="closeCartSidebar()" class="w-8 h-8 rounded-full hover:bg-[#21262D] flex items-center justify-center text-gray-400 hover:text-white transition">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <!-- Select All Row -->
        <div class="flex items-center justify-between px-6 py-3 border-b border-[#30363D] bg-[#0D1117]/50">
            <label class="flex items-center gap-3 cursor-pointer group">
                <div class="relative flex items-center justify-center">
                    <input type="checkbox" id="select-all-cart" onchange="toggleSelectAll()" 
                        class="peer appearance-none w-3.5 h-3.5 rounded-[3px] border border-[#30363D] bg-[#0D1117] checked:bg-[#00D67E] checked:border-[#00D67E] transition-all cursor-pointer">
                    <i class="fas fa-check text-[#0D1117] text-[8px] absolute opacity-0 peer-checked:opacity-100 pointer-events-none transition-opacity"></i>
                    <i class="fas fa-minus text-[#0D1117] text-[8px] absolute opacity-0 peer-indeterminate:opacity-100 peer-indeterminate:block hidden pointer-events-none transition-opacity"></i>
                </div>
                <span class="text-sm text-gray-300 group-hover:text-white transition">Pilih Semua</span>
            </label>
            <button onclick="deleteSelectedItems()" class="text-sm text-[#00D67E] hover:underline font-medium">Hapus</button>
        </div>

        <!-- Cart Items Container -->
        <div id="cart-items-container" class="flex-1 overflow-y-auto custom-scrollbar">
            <div id="cart-loading" class="flex items-center justify-center h-32">
                <div class="animate-spin w-8 h-8 border-2 border-[#00D67E] border-t-transparent rounded-full"></div>
            </div>
            <div id="cart-empty" class="hidden flex-col items-center justify-center h-full text-center px-6">
                <i class="fas fa-shopping-cart text-5xl text-gray-600 mb-4"></i>
                <p class="text-gray-400 mb-2">Keranjang masih kosong</p>
                <a href="produk" class="text-[#00D67E] hover:underline text-sm">Mulai Belanja</a>
            </div>
            <div id="cart-items-list" class="px-4 py-2 space-y-3"></div>
        </div>

        <!-- Voucher Section -->
        <div class="px-6 py-4 border-t border-[#30363D]">
            <button onclick="showPromoView()" class="w-full flex items-center justify-between bg-[#21262D] hover:bg-[#30363D] rounded-lg px-4 py-3 transition group">
                <div class="flex items-center gap-3">
                    <i class="fas fa-ticket-alt text-[#00D67E]"></i>
                    <span id="promo-btn-text" class="text-gray-300 group-hover:text-white transition text-sm font-medium">Gunakan Kode Promo</span>
                </div>
                <i class="fas fa-chevron-right text-gray-500 group-hover:text-gray-300 transition"></i>
            </button>
        </div>

        <!-- Footer: Total & Checkout -->
        <div class="px-6 py-4 border-t border-[#30363D] bg-[#0D1117] flex items-end justify-between gap-4">
            <div id="total-container" class="flex flex-col">
                <span class="text-gray-400 text-sm mb-1">Total Harga</span>
                <span id="cart-total" class="text-xl font-bold text-white leading-none">Rp 0</span>
            </div>
            <button id="checkout-btn" onclick="goToCheckout()" class="px-8 py-3 bg-gradient-to-r from-[#00D67E] to-[#00C271] hover:from-[#00E88C] hover:to-[#00D67E] text-white font-bold rounded-lg transition-all transform hover:scale-[1.02] shadow-lg shadow-[#00D67E]/20 disabled:cursor-not-allowed disabled:opacity-50 min-w-[180px]">
                Checkout (<span id="cart-item-count">0</span>)
            </button>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- PROMO VIEW (Shown when clicking promo button) -->
    <!-- ============================================ -->
    <div id="promo-view" class="flex flex-col h-full hidden">
        <!-- Header with Back Button -->
        <div class="flex items-center gap-4 px-6 py-4 border-b border-[#30363D]">
            <button onclick="showCartView()" class="w-8 h-8 rounded-full hover:bg-[#21262D] flex items-center justify-center text-gray-400 hover:text-white transition">
                <i class="fas fa-arrow-left"></i>
            </button>
            <h2 class="text-lg font-bold text-white">Gunakan Kode Promo</h2>
        </div>

        <!-- Promo Code Input -->
        <div class="px-6 py-4 border-b border-[#30363D]">
            <div class="flex gap-2">
                <input 
                    type="text" 
                    id="promo-code-input" 
                    placeholder="Punya kode promo? Masukkan di sini"
                    class="flex-1 bg-[#0D1117] border border-[#30363D] rounded-lg px-4 py-3 text-white uppercase placeholder-gray-500 focus:outline-none focus:border-[#00D67E] transition text-sm"
                >
                <button 
                    id="apply-promo-btn" 
                    onclick="applyPromoCode()"
                    class="px-4 py-3 bg-[#21262D] hover:bg-[#00D67E] text-gray-300 hover:text-white rounded-lg font-medium text-sm transition"
                >
                    Gunakan
                </button>
            </div>
            <div id="promo-message" class="hidden text-sm mt-2"></div>
        </div>

        <!-- Available Vouchers List -->
        <div class="flex-1 overflow-y-auto custom-scrollbar">
            <div class="px-6 py-4">
                <h3 class="text-sm font-bold text-white mb-4">Voucher</h3>
                <div id="voucher-list" class="space-y-4">
                    <!-- Vouchers will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Login Required Modal -->
<div id="login-modal" class="fixed inset-0 bg-black/70 z-[1000] opacity-0 invisible transition-all duration-300 flex items-center justify-center p-4">
    <div class="bg-[#161B22] rounded-2xl w-full max-w-md transform scale-95 transition-transform duration-300 shadow-2xl border border-[#30363D]" id="login-modal-content">
        <div class="relative px-6 pt-6 pb-4 text-center">
            <button onclick="closeLoginModal()" class="absolute top-4 right-4 w-8 h-8 rounded-full hover:bg-[#21262D] flex items-center justify-center text-gray-400 hover:text-white transition">
                <i class="fas fa-times"></i>
            </button>
            <div class="w-16 h-16 bg-gradient-to-br from-[#00D67E] to-[#00A86B] rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-user text-2xl text-white"></i>
            </div>
            <h3 class="text-xl font-bold text-white mb-2">Login Diperlukan</h3>
            <p class="text-gray-400 text-sm">Silakan login atau daftar untuk mengakses keranjang belanja</p>
        </div>
        <div class="px-6 pb-6 space-y-3">
            <a href="login" class="block w-full py-3 bg-gradient-to-r from-[#00D67E] to-[#00C271] hover:from-[#00E88C] hover:to-[#00D67E] text-white font-bold rounded-lg text-center transition-all transform hover:scale-[1.02] shadow-lg shadow-[#00D67E]/20">
                <i class="fas fa-sign-in-alt mr-2"></i> Masuk
            </a>
            <a href="register" class="block w-full py-3 bg-[#21262D] hover:bg-[#30363D] text-white font-medium rounded-lg text-center transition border border-[#30363D]">
                <i class="fas fa-user-plus mr-2"></i> Daftar Akun Baru
            </a>
        </div>
        <div class="px-6 pb-4">
            <div class="flex items-center gap-4">
                <div class="flex-1 h-px bg-[#30363D]"></div>
                <span class="text-gray-500 text-xs">atau</span>
                <div class="flex-1 h-px bg-[#30363D]"></div>
            </div>
        </div>
        <div class="px-6 pb-6">
            <button onclick="closeLoginModal()" class="w-full text-gray-400 hover:text-white text-sm transition">
                Lanjutkan Melihat-lihat
            </button>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div id="cart-toast" class="fixed top-24 left-1/2 transform -translate-x-1/2 z-[1001] flex items-center gap-3 bg-[#333] text-white px-4 py-3 rounded-full shadow-2xl opacity-0 invisible transition-all duration-300 border border-[#444]">
    <i class="fas fa-times-circle text-gray-400 text-lg"></i>
    <span id="cart-toast-message" class="text-sm font-medium">Pesan notifikasi</span>
</div>

<script>
    const isLoggedIn = <?= isset($_SESSION['user_id']) || isset($_SESSION['admin_id']) ? 'true' : 'false' ?>;
    let appliedPromoCode = null;
    let appliedDiscount = 0;
    
    // Store cart items locally to handle selection logic
    let cartDataItems = [];
    let selectedItemIds = new Set();
    let currentTotal = 0;

    // ============================================
    // TOAST NOTIFICATION
    // ============================================
    let toastTimeout;
    function showToast(message) {
        const toast = document.getElementById('cart-toast');
        const msgEl = document.getElementById('cart-toast-message');
        
        msgEl.textContent = message;
        toast.classList.remove('invisible', 'opacity-0', 'top-20');
        toast.classList.add('top-24'); // Animation slide down effect
        
        clearTimeout(toastTimeout);
        toastTimeout = setTimeout(() => {
            toast.classList.add('invisible', 'opacity-0');
            toast.classList.remove('top-24');
            toast.classList.add('top-20');
        }, 3000);
    }

    // ============================================
    // CART SIDEBAR FUNCTIONS
    // ============================================
    function openCartSidebar() {
        if (!isLoggedIn) {
            openLoginModal();
            return;
        }
        
        document.getElementById('cart-overlay').classList.remove('invisible', 'opacity-0');
        document.getElementById('cart-sidebar').classList.remove('translate-x-full');
        document.body.style.overflow = 'hidden';
        
        showCartView();
        loadCartItems();
    }

    function closeCartSidebar() {
        document.getElementById('cart-overlay').classList.add('invisible', 'opacity-0');
        document.getElementById('cart-sidebar').classList.add('translate-x-full');
        document.body.style.overflow = '';
    }

    // ============================================
    // VIEW SWITCHING
    // ============================================
    function showCartView() {
        document.getElementById('cart-view').classList.remove('hidden');
        document.getElementById('promo-view').classList.add('hidden');
    }

    function showPromoView() {
        document.getElementById('cart-view').classList.add('hidden');
        document.getElementById('promo-view').classList.remove('hidden');
        loadAvailableVouchers();
    }

    // ============================================
    // VOUCHER LOGIC
    // ============================================
    async function loadAvailableVouchers() {
        const container = document.getElementById('voucher-list');

        // If no items selected, show specific message
        if (selectedItemIds.size === 0) {
            container.innerHTML = `
                <div class="text-center py-12 px-6">
                    <div class="w-16 h-16 bg-[#21262D] rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-shopping-basket text-2xl text-gray-500"></i>
                    </div>
                    <h3 class="text-white font-bold mb-2">Belum ada produk dipilih</h3>
                    <p class="text-gray-500 text-sm">Pilih produk di keranjang terlebih dahulu untuk melihat voucher yang tersedia.</p>
                </div>
            `;
            return;
        }

        container.innerHTML = `
            <div class="flex items-center justify-center py-8">
                <div class="animate-spin w-6 h-6 border-2 border-[#00D67E] border-t-transparent rounded-full"></div>
            </div>
        `;
        
        // Use the total of SELECTED items
        const selectedTotal = calculateSelectedTotal();

        try {
            const response = await fetch('api/vouchers.php?subtotal=' + selectedTotal);
            const data = await response.json();
            
            if (data.vouchers && data.vouchers.length > 0) {
                container.innerHTML = data.vouchers.map(v => renderVoucherCard(v, selectedTotal)).join('');
            } else {
                container.innerHTML = `
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-ticket-alt text-3xl mb-3"></i>
                        <p class="text-sm">Belum ada voucher tersedia</p>
                    </div>
                `;
            }
        } catch (err) {
            container.innerHTML = `
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-exclamation-circle text-3xl mb-3"></i>
                    <p class="text-sm">Gagal memuat voucher</p>
                </div>
            `;
        }
    }

    function renderVoucherCard(voucher, subtotal) {
        const isEligible = subtotal >= voucher.min_order;
        const remaining = voucher.min_order - subtotal;
        const progressPercent = Math.min((subtotal / voucher.min_order) * 100, 100);
        const isSelected = appliedPromoCode === voucher.code;
        
        // Base classes
        let borderClass = isSelected ? 'border-[#00D67E] bg-[#00D67E]/5' : (isEligible ? 'border-[#30363D] hover:border-[#00D67E]' : 'border-[#30363D] opacity-75');
        
        return `
            <div class="relative bg-[#0D1117] rounded-xl border ${borderClass} overflow-hidden transition group"
                 onclick="${isEligible ? `selectAndApplyVoucher('${voucher.code}')` : ''}">
                
                <div class="p-4">
                    <div class="flex justify-between items-start">
                        <div class="flex-1 pr-2">
                            <h4 class="text-white font-bold text-sm mb-1 line-clamp-2">${voucher.title}</h4>
                            <p class="text-gray-500 text-xs">Min. Belanja Rp${formatNumber(voucher.min_order)}</p>
                        </div>
                        
                        <!-- Checkbox / Status Icon -->
                        ${isSelected ? `
                            <div class="w-6 h-6 rounded-full bg-[#00D67E] flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-check text-[#0D1117] text-xs"></i>
                            </div>
                        ` : (isEligible ? `
                            <div class="w-6 h-6 rounded-full border border-[#30363D] flex items-center justify-center group-hover:border-[#00D67E] transition flex-shrink-0">
                                <div class="w-3 h-3 rounded-full bg-[#00D67E] opacity-0 group-hover:opacity-100 transition"></div>
                            </div>
                        ` : '')}
                    </div>

                    ${!isEligible ? `
                        <div class="mt-3 mb-2">
                            <div class="flex items-center gap-2 text-xs mb-1">
                                <span class="text-yellow-500"><i class="fas fa-info-circle"></i></span>
                                <span class="text-yellow-500">Tambah Rp${formatNumber(remaining)} lagi</span>
                            </div>
                            <div class="h-1 bg-[#21262D] rounded-full overflow-hidden">
                                <div class="h-full bg-yellow-500 rounded-full" style="width: ${progressPercent}%"></div>
                            </div>
                        </div>
                    ` : ''}
                </div>

                <!-- Terms Toggle Section -->
                <div class="bg-[#12161b] p-3 border-t border-[#30363D] text-xs">
                    <div class="flex justify-between items-center text-gray-500">
                        <span>Berlaku s/d ${voucher.valid_until}</span>
                        <button onclick="event.stopPropagation(); toggleTerms(this)" class="text-[#00D67E] hover:underline flex items-center gap-1">
                            S&K <i class="fas fa-chevron-down transform transition-transform"></i>
                        </button>
                    </div>
                    <!-- Hidden Terms Content -->
                    <div class="hidden pt-2 mt-2 border-t border-[#30363D]/50 text-gray-400 leading-relaxed">
                        <ul class="list-disc pl-4 space-y-1">
                            <li>Berlaku untuk semua produk Z-Flask</li>
                            <li>1x transaksi per akun</li>
                            <li>Tidak dapat digabung dengan promo lain</li>
                            <li>Z-Flask berhak membatalkan jika ditemukan kecurangan</li>
                        </ul>
                    </div>
                </div>
            </div>
        `;
    }

    function toggleTerms(btn) {
        const content = btn.parentElement.nextElementSibling;
        const icon = btn.querySelector('i');
        
        if (content.classList.contains('hidden')) {
            content.classList.remove('hidden');
            icon.classList.add('rotate-180');
        } else {
            content.classList.add('hidden');
            icon.classList.remove('rotate-180');
        }
    }

    function selectAndApplyVoucher(code) {
        document.getElementById('promo-code-input').value = code;
        applyPromoCode();
    }

    // ============================================
    // PROMO CODE APPLICATION
    // ============================================
    async function applyPromoCode() {
        const input = document.getElementById('promo-code-input');
        const code = input.value.trim().toUpperCase();
        
        if (!code) {
            showPromoMessage('Masukkan kode promo', 'error');
            return;
        }

        // Validate selection first
        if (selectedItemIds.size === 0) {
            showToast('Pilih produk dulu untuk gunakan promo');
            return;
        }

        const selectedTotal = calculateSelectedTotal();
        const btn = document.getElementById('apply-promo-btn');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        
        try {
            const response = await fetch(`api/promo.php?code=${encodeURIComponent(code)}&subtotal=${selectedTotal}`);
            const data = await response.json();
            
            if (data.success) {
                appliedPromoCode = code;
                appliedDiscount = data.discount_amount;
                
                // Show success and redirect
                showPromoMessage(`Berhasil! Diskon terpasang`, 'success');
                setTimeout(() => {
                    showCartView();
                    updateCartUI(); // Re-render total with discount
                    btn.innerHTML = 'Gunakan';
                }, 800);
            } else {
                showPromoMessage(data.message, 'error');
                btn.innerHTML = 'Gunakan';
            }
        } catch (err) {
            showPromoMessage('Gagal validasi promo', 'error');
            btn.innerHTML = 'Gunakan';
        }
    }

    function showPromoMessage(message, type) {
        const messageDiv = document.getElementById('promo-message');
        messageDiv.classList.remove('hidden', 'text-[#00D67E]', 'text-red-400');
        messageDiv.classList.add(type === 'success' ? 'text-[#00D67E]' : 'text-red-400');
        messageDiv.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'times-circle'} mr-1"></i> ${message}`;
    }

    // ============================================
    // CART & SELECTION LOGIC
    // ============================================
    function calculateSelectedTotal() {
        let total = 0;
        cartDataItems.forEach(item => {
            if (selectedItemIds.has(String(item.item_id))) {
                total += item.price * item.qty;
            }
        });
        return total;
    }

    function updateCartUI() {
        // 1. Calculate base total from selected items
        const baseTotal = calculateSelectedTotal();
        const totalEl = document.getElementById('cart-total');
        const totalContainer = document.getElementById('total-container');
        const checkoutBtn = document.getElementById('checkout-btn');
        const promoBtnText = document.getElementById('promo-btn-text');

        // 2. Handle Display Visibility
        if (selectedItemIds.size === 0) {
            // Nothing selected
            totalContainer.style.opacity = '0'; // Hide price but keep space
            totalEl.innerText = 'Rp 0';
            checkoutBtn.classList.add('bg-gray-600');
            checkoutBtn.classList.remove('bg-gradient-to-r', 'from-[#00D67E]', 'to-[#00C271]', 'cursor-not-allowed'); 
            checkoutBtn.disabled = false; // Enable to capture click -> trigger Toast
            
            // Reset promo if nothing selected
            appliedPromoCode = null;
            appliedDiscount = 0;
            promoBtnText.innerHTML = 'Gunakan Kode Promo';
            
        } else {
            // Items selected
            totalContainer.style.opacity = '1';
            checkoutBtn.disabled = false;
            checkoutBtn.classList.remove('bg-gray-600');
            checkoutBtn.classList.add('bg-gradient-to-r', 'from-[#00D67E]', 'to-[#00C271]');

            // 3. Apply Discount if exists
            let finalTotal = baseTotal;
            if (appliedPromoCode && appliedDiscount > 0) {
                // Ensure discount doesn't exceed total
                const validDiscount = Math.min(appliedDiscount, baseTotal);
                finalTotal = baseTotal - validDiscount;
                
                totalEl.innerHTML = `
                    <span class="text-sm text-gray-500 line-through mr-2">Rp ${formatNumber(baseTotal)}</span>
                    <span class="text-[#00D67E]">Rp ${formatNumber(finalTotal)}</span>
                `;
                
                promoBtnText.innerHTML = `
                    <span class="text-[#00D67E] font-bold">${appliedPromoCode}</span>
                    <span class="text-gray-400 text-xs ml-1">(-Rp ${formatNumber(validDiscount)})</span>
                `;
            } else {
                totalEl.innerText = 'Rp ' + formatNumber(baseTotal);
                promoBtnText.innerText = 'Gunakan Kode Promo';
            }
        }

        // 4. Update Select All Checkbox State
        const selectAllCb = document.getElementById('select-all-cart');
        if (cartDataItems.length > 0) {
            if (selectedItemIds.size === cartDataItems.length) {
                selectAllCb.checked = true;
                selectAllCb.indeterminate = false;
            } else if (selectedItemIds.size === 0) {
                selectAllCb.checked = false;
                selectAllCb.indeterminate = false;
            } else {
                selectAllCb.checked = false;
                selectAllCb.indeterminate = true;
            }
        }
        
        // 5. Update Item Count Button
        document.getElementById('cart-item-count').innerText = selectedItemIds.size;
    }

    function toggleSelectAll() {
        const selectAllCb = document.getElementById('select-all-cart');
        const checkboxes = document.querySelectorAll('.cart-item-checkbox');
        
        if (selectAllCb.checked) {
            cartDataItems.forEach(item => selectedItemIds.add(String(item.item_id)));
            checkboxes.forEach(cb => cb.checked = true);
        } else {
            selectedItemIds.clear();
            checkboxes.forEach(cb => cb.checked = false);
        }
        updateCartUI();
    }

    function toggleItemSelection(itemId, isChecked) {
        if (isChecked) {
            selectedItemIds.add(String(itemId));
        } else {
            selectedItemIds.delete(String(itemId));
        }
        updateCartUI();
    }

    function loadCartItems() {
        const container = document.getElementById('cart-items-list');
        const loading = document.getElementById('cart-loading');
        const empty = document.getElementById('cart-empty');
        
        loading.classList.remove('hidden');
        empty.classList.add('hidden');
        container.innerHTML = '';

        fetch('api/cart.php')
            .then(res => res.json())
            .then(data => {
                loading.classList.add('hidden');
                
                if (data.items && data.items.length > 0) {
                    cartDataItems = data.items;
                    
                    // Keep default UNCHECKED as it matches the flow of "Select first"
                    
                    renderCartItems(data.items);
                    updateCartUI();
                } else {
                    cartDataItems = [];
                    empty.classList.remove('hidden');
                    empty.classList.add('flex');
                    updateCartUI();
                }
            })
            .catch(err => {
                loading.classList.add('hidden');
                console.error(err);
            });
    }

    function renderCartItems(items) {
        const container = document.getElementById('cart-items-list');
        container.innerHTML = items.map(item => `
            <div class="flex gap-3 bg-[#0D1117] rounded-lg p-3 border border-[#30363D]" data-item-id="${item.item_id}">
                <div class="relative flex items-center justify-center mt-1">
                    <input type="checkbox" 
                        class="cart-item-checkbox peer appearance-none w-3.5 h-3.5 rounded-[3px] border border-[#30363D] bg-[#161B22] checked:bg-[#00D67E] checked:border-[#00D67E] transition-all cursor-pointer"
                        onchange="toggleItemSelection('${item.item_id}', this.checked)"
                        ${selectedItemIds.has(String(item.item_id)) ? 'checked' : ''}
                    >
                    <i class="fas fa-check text-[#0D1117] text-[8px] absolute opacity-0 peer-checked:opacity-100 pointer-events-none transition-opacity"></i>
                </div>
                
                <div class="w-16 h-16 bg-[#161B22] rounded-lg overflow-hidden flex-shrink-0">
                    <img src="${item.image_url || 'assets/images/placeholder.png'}" class="w-full h-full object-contain">
                </div>
                
                <div class="flex-1 min-w-0">
                    <h4 class="text-white font-medium text-sm truncate">${item.nama_produk}</h4>
                    <p class="text-gray-500 text-xs">${item.variant_name || ''}</p>
                    <div class="flex items-center gap-1 mt-1">
                        <i class="fas fa-check-circle text-[#00D67E] text-xs"></i>
                        <span class="text-xs text-gray-400">Sisa stok Tersedia</span>
                    </div>
                </div>
                
                <div class="text-right flex flex-col justify-between">
                    <div>
                        <p class="text-[#00D67E] font-bold text-sm">Rp ${formatNumber(item.price)}</p>
                        ${item.original_price && item.original_price > item.price ? `
                            <p class="text-gray-500 text-xs line-through">Rp ${formatNumber(item.original_price)}</p>
                        ` : ''}
                    </div>
                    
                    <div class="flex items-center justify-end gap-3">
                         <button onclick="removeCartItem(${item.item_id})" class="text-gray-500 hover:text-red-400 transition">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                        <div class="flex items-center gap-0.5 bg-[#21262D] rounded-md overflow-hidden border border-[#30363D]">
                            <button onclick="updateQty(${item.item_id}, -1)" class="w-6 h-6 flex items-center justify-center text-white hover:bg-[#30363D] transition">-</button>
                            <span class="px-2 text-white font-medium text-xs">${item.qty}</span>
                            <button onclick="updateQty(${item.item_id}, 1)" class="w-6 h-6 flex items-center justify-center text-white hover:bg-[#30363D] transition">+</button>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    }

    function formatNumber(num) {
        return new Intl.NumberFormat('id-ID').format(num);
    }

    function updateQty(itemId, delta) {
        fetch('api/cart.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ item_id: itemId, delta: delta })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) loadCartItems();
        });
    }

    function removeCartItem(itemId) {
        fetch('api/cart.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ item_id: itemId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Also remove from selection
                selectedItemIds.delete(String(itemId));
                loadCartItems();
                updateNavCartCount();
            }
        });
    }

    function deleteSelectedItems() {
        if (selectedItemIds.size === 0) return;
        const ids = Array.from(selectedItemIds);
        
        fetch('api/cart.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ item_ids: ids })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                selectedItemIds.clear();
                loadCartItems();
                updateNavCartCount();
            }
        });
    }

    function updateNavCartCount() {
        fetch('api/cart.php?count=1')
            .then(res => res.json())
            .then(data => {
                const badge = document.querySelector('#cart-icon-badge');
                if (badge) badge.textContent = data.count || 0;
            });
    }

    function goToCheckout() {
        if(selectedItemIds.size === 0) {
            showToast('Keranjangmu masih kosong');
            return;
        }
        window.location.href = 'checkout';
    }
    
    // Auto-login modal helper
    function openLoginModal() {
        const modal = document.getElementById('login-modal');
        const content = document.getElementById('login-modal-content');
        modal.classList.remove('invisible', 'opacity-0');
        content.classList.remove('scale-95');
        content.classList.add('scale-100');
        document.body.style.overflow = 'hidden';
    }

    function closeLoginModal() {
        const modal = document.getElementById('login-modal');
        const content = document.getElementById('login-modal-content');
        modal.classList.add('invisible', 'opacity-0');
        content.classList.remove('scale-100');
        content.classList.add('scale-95');
        document.body.style.overflow = '';
    }

    document.getElementById('login-modal').addEventListener('click', function(e) {
        if (e.target === this) closeLoginModal();
    });
</script>

<style>
    /* Custom Scrollbar */
    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: #0D1117;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #30363D;
        border-radius: 3px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #00D67E;
    }

    /* Indeterminate Checkbox Style for Webkit (if needed, though 'accent-color' helps) */
    input[type="checkbox"]:indeterminate {
        background-color: #00D67E;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cpath fill='none' stroke='%230D1117' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='M6 10h8'/%3E%3C/svg%3E");
    }
</style>

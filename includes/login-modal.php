<?php
// Login Modal Component - Include this in pages that need login modal for guests
// Usage: <?php if (!$is_logged_in) include 'includes/login-modal.php'; ?>
?>

<!-- Login Modal for Guests -->
<div id="loginModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-[#161B22] rounded-2xl border border-[#30363D] max-w-md w-full overflow-hidden transform transition-all duration-300 scale-95 opacity-0" id="loginModalContent">
        <!-- Modal Header with Tabs -->
        <div class="flex items-center justify-between p-4 border-b border-[#30363D]">
            <div class="flex gap-2">
                <button onclick="switchAuthTab('login')" id="tabLogin" class="auth-modal-tab px-5 py-2 rounded-lg font-semibold transition active">Masuk</button>
                <button onclick="switchAuthTab('register')" id="tabRegister" class="auth-modal-tab px-5 py-2 rounded-lg font-semibold transition">Daftar</button>
            </div>
            <button onclick="closeLoginModal()" class="w-8 h-8 rounded-full bg-[#21262D] text-gray-400 hover:text-white hover:bg-[#30363D] transition flex items-center justify-center">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <!-- Login Form -->
        <div id="loginFormModal" class="p-6">
            <h3 class="text-xl font-bold text-white mb-1">Selamat Datang Kembali</h3>
            <p class="text-gray-400 text-sm mb-6">Masuk untuk melanjutkan aksimu</p>
            
            <form onsubmit="handleModalLogin(event)">
                <!-- Email Input (Green Theme) -->
                <div class="custom-input-group relative mb-4">
                    <input id="modalLoginEmail" name="email" type="email" 
                           class="floating-input input-green-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" 
                           placeholder="Email" required>
                    <label for="modalLoginEmail" class="floating-label">Email</label>
                </div>

                <!-- Password Input (Gray Theme) -->
                <div class="custom-input-group relative mb-4">
                    <input id="modalLoginPassword" name="password" type="password" 
                           class="floating-input input-gray-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" 
                           placeholder="Password" required>
                    <label for="modalLoginPassword" class="floating-label">Password</label>
                    <i class="fas fa-eye toggle-password-modal absolute right-4 top-1/2 transform -translate-y-1/2 text-[#BDC4CE] cursor-pointer z-10" onclick="toggleModalPassword('modalLoginPassword', this)"></i>
                </div>
                
                <div id="modalLoginError" class="hidden mb-4 p-3 bg-red-500/20 border border-red-500/50 rounded-lg text-red-400 text-sm"></div>
                
                <button type="submit" id="modalLoginBtn" class="btn-primary w-full py-3.5 rounded-full text-lg shadow-lg flex items-center justify-center gap-2">
                    <span id="modalLoginBtnText">Masuk</span>
                    <i class="fas fa-spinner fa-spin hidden" id="modalLoginSpinner"></i>
                </button>
            </form>
            
            <p class="text-center text-gray-400 text-sm mt-6">
                Belum punya akun? <button onclick="switchAuthTab('register')" class="text-[#04A161] hover:underline font-semibold">Daftar sekarang</button>
            </p>
        </div>
        
        <!-- Register Form -->
        <div id="registerFormModal" class="p-6 hidden">
            <h3 class="text-xl font-bold text-white mb-1">Buat Akun Baru</h3>
            <p class="text-gray-400 text-sm mb-6">Daftar untuk mulai berbelanja</p>
            
            <form onsubmit="handleModalRegister(event)">
                <!-- Name Input (Green Theme) -->
                <div class="custom-input-group relative mb-4">
                    <input id="modalRegisterName" name="nama" type="text" 
                           class="floating-input input-green-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" 
                           placeholder="Nama" required>
                    <label for="modalRegisterName" class="floating-label">Nama Lengkap</label>
                </div>

                <!-- Email Input (Green Theme) -->
                <div class="custom-input-group relative mb-4">
                    <input id="modalRegisterEmail" name="email" type="email" 
                           class="floating-input input-green-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" 
                           placeholder="Email" required>
                    <label for="modalRegisterEmail" class="floating-label">Email</label>
                </div>

                <!-- Password Input (Gray Theme) -->
                <div class="custom-input-group relative mb-4">
                    <input id="modalRegisterPassword" name="password" type="password" minlength="6"
                           class="floating-input input-gray-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" 
                           placeholder="Password" required>
                    <label for="modalRegisterPassword" class="floating-label">Password</label>
                    <i class="fas fa-eye toggle-password-modal absolute right-4 top-1/2 transform -translate-y-1/2 text-[#BDC4CE] cursor-pointer z-10" onclick="toggleModalPassword('modalRegisterPassword', this)"></i>
                </div>

                <!-- Confirm Password Input (Gray Theme) -->
                <div class="custom-input-group relative mb-4">
                    <input id="modalRegisterConfirm" name="confirm_password" type="password" 
                           class="floating-input input-gray-theme w-full rounded-sm text-white focus:ring-0 peer placeholder-transparent" 
                           placeholder="Konfirmasi Password" required>
                    <label for="modalRegisterConfirm" class="floating-label">Konfirmasi Password</label>
                    <i class="fas fa-eye toggle-password-modal absolute right-4 top-1/2 transform -translate-y-1/2 text-[#BDC4CE] cursor-pointer z-10" onclick="toggleModalPassword('modalRegisterConfirm', this)"></i>
                </div>
                
                <div id="modalRegisterError" class="hidden mb-4 p-3 bg-red-500/20 border border-red-500/50 rounded-lg text-red-400 text-sm"></div>
                <div id="modalRegisterSuccess" class="hidden mb-4 p-3 bg-green-500/20 border border-green-500/50 rounded-lg text-green-400 text-sm"></div>
                
                <button type="submit" id="modalRegisterBtn" class="btn-primary w-full py-3.5 rounded-full text-lg shadow-lg flex items-center justify-center gap-2">
                    <span id="modalRegisterBtnText">Daftar</span>
                    <i class="fas fa-spinner fa-spin hidden" id="modalRegisterSpinner"></i>
                </button>
            </form>
            
            <p class="text-center text-gray-400 text-sm mt-6">
                Sudah punya akun? <button onclick="switchAuthTab('login')" class="text-[#04A161] hover:underline font-semibold">Masuk</button>
            </p>
        </div>
    </div>
</div>

<style>
    /* Modal Tab Styles */
    .auth-modal-tab { background: transparent; color: #8b949e; }
    .auth-modal-tab.active { background: #21262D; color: #04A161; }
    .auth-modal-tab:hover:not(.active) { color: #c9d1d9; }
    
    /* Button Primary for Modal */
    .btn-primary { 
        background-color: #04A161; 
        color: #fff; 
        font-weight: 700;
        transition: background-color 0.5s cubic-bezier(0.4, 0, 0.2, 1), transform 0.5s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.5s cubic-bezier(0.4, 0, 0.2, 1); 
    }
    .btn-primary:hover { 
        background-color: #03CB78;
        transform: translateY(-2px); 
        box-shadow: 0 4px 20px rgba(3, 203, 120, 0.4);
    }
    
    /* Floating Input Styles */
    .floating-input {
        background-color: #1E293B; 
        border-style: solid;
        border-width: 1px 3px;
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
        border-top-color: #607086;
    }

    .input-green-theme {
        border-color: #607086 #04A161 #607086 #04A161;
    }
    .input-gray-theme {
        border-color: #607086 #A1A7B1 #607086 #A1A7B1;
    }

    .input-green-theme:focus,
    .input-green-theme:not(:placeholder-shown) {
        border-top-color: #607086;
        border-bottom-color: #607086;
        border-left-color: #04A161;
        border-right-color: #04A161;
    }

    .input-gray-theme:focus,
    .input-gray-theme:not(:placeholder-shown) {
        border-top-color: #607086;
        border-bottom-color: #607086;
        border-left-color: #A1A7B1;
        border-right-color: #A1A7B1;
    }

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
        top: 0;
        left: 0.75rem;
        transform: translateY(-50%);
        background-color: #161B22;
        padding: 0 0.5rem;
        font-size: 0.875rem;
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
    
    /* Autofill fix */
    input:-webkit-autofill,
    input:-webkit-autofill:hover, 
    input:-webkit-autofill:focus, 
    input:-webkit-autofill:active {
        -webkit-box-shadow: 0 0 0 50px #161B22 inset !important;
        -webkit-text-fill-color: white !important;
        transition: background-color 5000s ease-in-out 0s;
    }
</style>

<script>
    let pendingModalAction = null;
    let pendingModalProductId = null;
    
    function openLoginModal(action, productId) {
        pendingModalAction = action || null;
        pendingModalProductId = productId || null;
        const modal = document.getElementById('loginModal');
        const content = document.getElementById('loginModalContent');
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
        document.body.style.overflow = 'hidden';
    }
    
    function closeLoginModal() {
        const modal = document.getElementById('loginModal');
        const content = document.getElementById('loginModalContent');
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 200);
        document.body.style.overflow = '';
    }
    
    function switchAuthTab(tab) {
        const loginForm = document.getElementById('loginFormModal');
        const registerForm = document.getElementById('registerFormModal');
        const tabLogin = document.getElementById('tabLogin');
        const tabRegister = document.getElementById('tabRegister');
        
        if (tab === 'login') {
            loginForm.classList.remove('hidden');
            registerForm.classList.add('hidden');
            tabLogin.classList.add('active');
            tabRegister.classList.remove('active');
        } else {
            loginForm.classList.add('hidden');
            registerForm.classList.remove('hidden');
            tabLogin.classList.remove('active');
            tabRegister.classList.add('active');
        }
        
        // Clear errors
        document.getElementById('modalLoginError').classList.add('hidden');
        document.getElementById('modalRegisterError').classList.add('hidden');
        document.getElementById('modalRegisterSuccess').classList.add('hidden');
    }
    
    function toggleModalPassword(inputId, btn) {
        const input = document.getElementById(inputId);
        if (input.type === 'password') {
            input.type = 'text';
            btn.classList.remove('fa-eye');
            btn.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            btn.classList.remove('fa-eye-slash');
            btn.classList.add('fa-eye');
        }
    }
    
    async function handleModalLogin(e) {
        e.preventDefault();
        const email = document.getElementById('modalLoginEmail').value;
        const password = document.getElementById('modalLoginPassword').value;
        const errorDiv = document.getElementById('modalLoginError');
        const btn = document.getElementById('modalLoginBtn');
        const btnText = document.getElementById('modalLoginBtnText');
        const spinner = document.getElementById('modalLoginSpinner');
        
        btn.disabled = true;
        btnText.textContent = 'Memproses...';
        spinner.classList.remove('hidden');
        errorDiv.classList.add('hidden');
        
        try {
            const response = await fetch('api/auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'login', email, password })
            });
            const result = await response.json();
            
            if (result.success) {
                if (pendingModalProductId) {
                    window.location.href = `product-detail.php?id=${pendingModalProductId}&pending_action=${pendingModalAction}`;
                } else {
                    window.location.reload();
                }
            } else {
                errorDiv.textContent = result.error || 'Login gagal';
                errorDiv.classList.remove('hidden');
            }
        } catch (err) {
            errorDiv.textContent = 'Terjadi kesalahan. Coba lagi.';
            errorDiv.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btnText.textContent = 'Masuk';
            spinner.classList.add('hidden');
        }
    }
    
    async function handleModalRegister(e) {
        e.preventDefault();
        const nama = document.getElementById('modalRegisterName').value;
        const email = document.getElementById('modalRegisterEmail').value;
        const password = document.getElementById('modalRegisterPassword').value;
        const confirmPassword = document.getElementById('modalRegisterConfirm').value;
        const errorDiv = document.getElementById('modalRegisterError');
        const successDiv = document.getElementById('modalRegisterSuccess');
        const btn = document.getElementById('modalRegisterBtn');
        const btnText = document.getElementById('modalRegisterBtnText');
        const spinner = document.getElementById('modalRegisterSpinner');
        
        if (password !== confirmPassword) {
            errorDiv.textContent = 'Password tidak cocok';
            errorDiv.classList.remove('hidden');
            return;
        }
        
        btn.disabled = true;
        btnText.textContent = 'Memproses...';
        spinner.classList.remove('hidden');
        errorDiv.classList.add('hidden');
        successDiv.classList.add('hidden');
        
        try {
            const response = await fetch('api/auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'register', nama, email, password })
            });
            const result = await response.json();
            
            if (result.success) {
                successDiv.textContent = 'Registrasi berhasil! Mengalihkan...';
                successDiv.classList.remove('hidden');
                
                setTimeout(() => {
                    if (pendingModalProductId) {
                        window.location.href = `product-detail.php?id=${pendingModalProductId}&pending_action=${pendingModalAction}`;
                    } else {
                        window.location.reload();
                    }
                }, 1000);
            } else {
                errorDiv.textContent = result.error || 'Registrasi gagal';
                errorDiv.classList.remove('hidden');
            }
        } catch (err) {
            errorDiv.textContent = 'Terjadi kesalahan. Coba lagi.';
            errorDiv.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btnText.textContent = 'Daftar';
            spinner.classList.add('hidden');
        }
    }
    
    // Close modal on backdrop click
    document.getElementById('loginModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeLoginModal();
    });
    
    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !document.getElementById('loginModal').classList.contains('hidden')) {
            closeLoginModal();
        }
    });
</script>

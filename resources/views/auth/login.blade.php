<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Rona Studio ERP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .font-display { font-family: 'Cormorant Garamond', Georgia, serif; }
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }

        .bg-fashion {
            background-image: url('https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?auto=format&fit=crop&w=1400&q=85');
            background-size: cover;
            background-position: center;
        }
        .glass-stat {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.15);
        }
        .btn-login {
            background: linear-gradient(135deg, #3b1f6e 0%, #7c3aed 100%);
            box-shadow: 0 8px 20px rgba(109,40,217,0.3);
            transition: all 0.25s ease;
        }
        .btn-login:hover {
            box-shadow: 0 12px 28px rgba(109,40,217,0.42);
            transform: translateY(-1px);
        }
        input:focus { outline: none; }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .fadeup  { animation: fadeUp 0.55s cubic-bezier(.22,.68,0,1.2) both; }
        .d1 { animation-delay: 0.08s; }
        .d2 { animation-delay: 0.16s; }
        .d3 { animation-delay: 0.24s; }
        .d4 { animation-delay: 0.32s; }
        ::-webkit-scrollbar { width: 0px; }
    </style>
</head>
<body class="h-screen w-screen flex overflow-hidden">

    <!-- ===== LEFT 70% ===== -->
    <div class="w-[70%] relative bg-fashion flex-col justify-between hidden lg:flex">
        <div class="absolute inset-0 bg-gradient-to-br from-[#160826]/88 via-[#2d1250]/65 to-[#0d0618]/80"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-transparent to-transparent"></div>

        <div class="relative z-10 p-10">
            <span class="inline-flex items-center gap-2 text-[11px] uppercase tracking-[0.2em] text-purple-300 font-semibold bg-white/10 px-4 py-2 rounded-full border border-white/20">
                <span class="w-1.5 h-1.5 rounded-full bg-purple-400 animate-pulse block"></span>
                ERP System v17.0
            </span>
        </div>

        <div class="relative z-10 flex flex-col items-center text-center px-16">
            <div class="w-20 h-20 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center mb-6 shadow-2xl">
                <span class="font-display text-5xl font-bold text-white">R</span>
            </div>
            <h1 class="font-display text-6xl font-bold text-white tracking-[0.15em] mb-3">RONA STUDIO</h1>
            <p class="font-display text-xl text-purple-200 italic mb-10">Fashion for a Better You</p>
        </div>

        <div class="relative z-10 p-10 text-center">
            <p class="text-purple-300/60 text-xs tracking-wider">PT Rona Busana Nusantara &middot; Fashion &amp; Apparel</p>
            <p class="text-purple-400/40 text-[11px] mt-1">&copy; {{ date('Y') }} All rights reserved.</p>
        </div>
    </div>

    <!-- ===== RIGHT 30% ===== -->
    <div class="w-full lg:w-[30%] h-full bg-white flex flex-col justify-between overflow-hidden">
        <div class="w-full h-full flex flex-col justify-between px-9 py-8">

            <!-- TOP: tagline -->
            <div class="fadeup">
                <p class="font-display text-lg italic text-purple-300 tracking-wide">&ldquo; Elegance in Every Thread &rdquo;</p>
                <div class="mt-3 w-16 h-[2px] bg-gradient-to-r from-purple-400 to-purple-100 rounded-full"></div>
            </div>

            <!-- MIDDLE: form -->
            <div class="fadeup d1">
                <!-- Header -->
                <div class="mb-7">
                    <p class="text-xs font-semibold text-purple-500 uppercase tracking-[0.2em] mb-2">Sistem ERP</p>
                    <h2 class="font-display text-5xl font-bold text-gray-900 leading-[1.1]">Welcome to<br>Rona Studio</h2>
                    <p class="text-gray-400 text-base mt-3 leading-relaxed">Login untuk melanjutkan ke sistem ERP</p>
                </div>

                @if($errors->any())
                <div class="mb-5 p-3.5 bg-red-50 border border-red-100 text-red-600 rounded-xl text-sm flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
                @endif

                @if(session('success'))
                <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-xl text-sm flex items-start gap-2">
                    <i class="fa-solid fa-circle-check mt-0.5 shrink-0"></i>
                    <span>{{ session('success') }}</span>
                </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" class="space-y-4 fadeup d2">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-[0.15em] mb-2">Email</label>
                        <div class="relative">
                            <i class="fa-regular fa-envelope absolute left-3.5 top-1/2 -translate-y-1/2 text-purple-400 text-sm"></i>
                            <input type="email" name="email" value="{{ old('email', 'owner@ronastudio.id') }}" required
                                   placeholder="owner@ronastudio.id"
                                   class="w-full pl-10 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium text-gray-800 placeholder-gray-300 focus:border-purple-400 focus:bg-white focus:ring-2 focus:ring-purple-100 transition-all">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-[0.15em] mb-2">Password</label>
                        <div class="relative">
                            <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-purple-400 text-sm"></i>
                            <input type="password" id="password" name="password" value="password" required
                                   placeholder="••••••••"
                                   class="w-full pl-10 pr-11 py-3 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium text-gray-800 placeholder-gray-300 focus:border-purple-400 focus:bg-white focus:ring-2 focus:ring-purple-100 transition-all">
                            <button type="button" onclick="togglePassword()" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-purple-500 transition">
                                <i class="fa-regular fa-eye text-sm" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>
                    <div class="pt-1">
                        <button type="submit" class="btn-login w-full py-3.5 text-white font-semibold text-sm rounded-xl flex items-center justify-center gap-2 active:scale-[0.98]">
                            <i class="fa-solid fa-right-to-bracket"></i>
                            Login
                        </button>
                    </div>
                    <div class="flex items-center justify-between">
                        <a href="{{ route('register') }}" class="text-sm text-purple-600 hover:text-purple-800 font-semibold flex items-center gap-1.5 transition">
                            <i class="fa-solid fa-user-plus text-xs"></i>
                            Belum punya akun? Daftar
                        </a>
                        <a href="#" onclick="alert('Hubungi administrator.')" class="text-sm text-gray-400 hover:text-gray-600 transition">Lupa password?</a>
                    </div>
                </form>
            </div>

            <!-- BOTTOM: modules -->
            <div class="fadeup d3">
                <div class="w-full h-px bg-gradient-to-r from-purple-200 via-purple-100 to-transparent mb-5"></div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-[0.15em] mb-4">Masuk Cepat per Modul</p>
                <div class="grid grid-cols-3 gap-2">
                    <a href="{{ route('quick-login', 'owner') }}"
                        class="text-center py-3 px-2 rounded-xl bg-purple-50 border border-purple-100 hover:bg-purple-100 hover:border-purple-300 hover:shadow-sm transition cursor-pointer group">
                        <i class="fa-solid fa-gauge-high text-purple-500 text-base mb-1.5 block group-hover:scale-110 transition-transform"></i>
                        <span class="text-[11px] font-semibold text-purple-700 leading-tight block">Dashboard</span>
                        <span class="text-[9px] text-purple-400 block mt-0.5">Owner</span>
                    </a>
                    <a href="{{ route('quick-login', 'sales') }}"
                        class="text-center py-3 px-2 rounded-xl bg-blue-50 border border-blue-100 hover:bg-blue-100 hover:border-blue-300 hover:shadow-sm transition cursor-pointer group">
                        <i class="fa-solid fa-basket-shopping text-blue-500 text-base mb-1.5 block group-hover:scale-110 transition-transform"></i>
                        <span class="text-[11px] font-semibold text-blue-700 leading-tight block">Penjualan</span>
                        <span class="text-[9px] text-blue-400 block mt-0.5">Sales</span>
                    </a>
                    <a href="{{ route('quick-login', 'warehouse') }}"
                        class="text-center py-3 px-2 rounded-xl bg-emerald-50 border border-emerald-100 hover:bg-emerald-100 hover:border-emerald-300 hover:shadow-sm transition cursor-pointer group">
                        <i class="fa-solid fa-boxes-stacked text-emerald-500 text-base mb-1.5 block group-hover:scale-110 transition-transform"></i>
                        <span class="text-[11px] font-semibold text-emerald-700 leading-tight block">Persediaan</span>
                        <span class="text-[9px] text-emerald-400 block mt-0.5">Warehouse</span>
                    </a>
                    <a href="{{ route('quick-login', 'procurement') }}"
                        class="text-center py-3 px-2 rounded-xl bg-amber-50 border border-amber-100 hover:bg-amber-100 hover:border-amber-300 hover:shadow-sm transition cursor-pointer group">
                        <i class="fa-solid fa-cart-flatbed text-amber-500 text-base mb-1.5 block group-hover:scale-110 transition-transform"></i>
                        <span class="text-[11px] font-semibold text-amber-700 leading-tight block">Pembelian</span>
                        <span class="text-[9px] text-amber-400 block mt-0.5">Procurement</span>
                    </a>
                    <a href="{{ route('quick-login', 'cashier') }}"
                        class="text-center py-3 px-2 rounded-xl bg-rose-50 border border-rose-100 hover:bg-rose-100 hover:border-rose-300 hover:shadow-sm transition cursor-pointer group">
                        <i class="fa-solid fa-cash-register text-rose-500 text-base mb-1.5 block group-hover:scale-110 transition-transform"></i>
                        <span class="text-[11px] font-semibold text-rose-700 leading-tight block">POS</span>
                        <span class="text-[9px] text-rose-400 block mt-0.5">Kasir</span>
                    </a>
                    <a href="{{ route('quick-login', 'finance') }}"
                        class="text-center py-3 px-2 rounded-xl bg-indigo-50 border border-indigo-100 hover:bg-indigo-100 hover:border-indigo-300 hover:shadow-sm transition cursor-pointer group">
                        <i class="fa-solid fa-receipt text-indigo-500 text-base mb-1.5 block group-hover:scale-110 transition-transform"></i>
                        <span class="text-[11px] font-semibold text-indigo-700 leading-tight block">Akuntansi</span>
                        <span class="text-[9px] text-indigo-400 block mt-0.5">Finance</span>
                    </a>
                </div>
                <p class="text-center text-[10px] text-gray-300 mt-4 tracking-wider">&copy; {{ date('Y') }} PT Rona Busana Nusantara</p>
            </div>

        </div>
    </div>

    <script>
        function togglePassword() {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                pwd.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>
</html>

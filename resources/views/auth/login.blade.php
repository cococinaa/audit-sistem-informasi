<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Rona Studio ERP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center p-4">

    <!-- Card Container Matching Mockup Screen 1 -->
    <div class="bg-white rounded-2xl shadow-2xl overflow-hidden flex flex-col md:flex-row w-full max-w-4xl min-h-[580px] border border-gray-100">

        <!-- Left Image Pane (Apparel / Fashion Studio branding) -->
        <div class="relative w-full md:w-1/2 bg-gradient-to-br from-[#2B1A3B] via-[#3F2358] to-[#1D0D33] p-8 flex flex-col justify-between text-white overflow-hidden">
            <!-- Background Image overlay -->
            <div class="absolute inset-0 opacity-40 bg-cover bg-center mix-blend-overlay" style="background-image: url('https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?auto=format&fit=crop&w=800&q=80');"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#2B1A3B] via-transparent to-black/30"></div>

            <div class="relative z-10">
                <span class="text-xs uppercase tracking-widest text-purple-300 font-bold bg-white/10 px-3 py-1 rounded-full">ERP System v17.0</span>
            </div>

            <!-- Centered Logo matching screenshot -->
            <div class="relative z-10 text-center my-auto py-12">
                <div class="w-16 h-16 rounded-2xl bg-white/15 backdrop-blur-md mx-auto flex items-center justify-center font-serif text-4xl font-bold tracking-wider text-white shadow-xl border border-white/20 mb-4">
                    R
                </div>
                <h2 class="text-2xl font-extrabold tracking-widest text-white">RONA STUDIO</h2>
                <p class="text-sm text-purple-200 mt-1 font-medium tracking-wide">Fashion for a Better You</p>
                <div class="mt-4 text-[11px] text-purple-300/80">PT Rona Busana Nusantara · Fashion & Apparel</div>
            </div>

            <div class="relative z-10 text-xs text-purple-300 text-center">
                &copy; {{ date('Y') }} PT Rona Busana Nusantara. All rights reserved.
            </div>
        </div>

        <!-- Right Login Form Pane -->
        <div class="w-full md:w-1/2 p-8 md:p-12 flex flex-col justify-center bg-white">
            <div class="mb-6">
                <h3 class="text-2xl font-bold text-gray-900 tracking-tight">Welcome to Rona Studio</h3>
                <p class="text-xs md:text-sm text-gray-500 mt-1">Login untuk melanjutkan ke sistem ERP</p>
            </div>

            @if($errors->any())
                <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-xs">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Email</label>
                    <div class="relative">
                        <i class="fa-regular fa-envelope absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <input type="email" name="email" value="{{ old('email', 'owner@ronastudio.id') }}" required
                               placeholder="user@example.com"
                               class="w-full pl-9 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-xs md:text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Password</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <input type="password" id="password" name="password" value="password" required
                               placeholder="Password"
                               class="w-full pl-9 pr-10 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-xs md:text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
                        <button type="button" onclick="togglePassword()" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <i class="fa-regular fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full py-2.5 bg-[#4B2879] hover:bg-[#3D1E64] text-white font-semibold rounded-lg text-sm shadow-md transition transform active:scale-[0.98]">
                        Login
                    </button>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <a href="{{ route('register') }}" class="text-xs text-purple-700 hover:underline font-bold">
                        <i class="fa-solid fa-user-plus mr-1"></i>Belum punya akun? Daftar
                    </a>
                    <a href="#" onclick="alert('Silakan gunakan opsi Masuk Cepat Berdasarkan Peran di bawah ini untuk mengakses sistem secara instan.')" class="text-xs text-gray-500 hover:underline font-medium">Lupa password?</a>
                </div>
            </form>

            <!-- Quick Role Access Pills for Evaluator / Testing -->
            <div class="mt-8 pt-6 border-t border-gray-100">
                <div class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                    <i class="fa-solid fa-bolt text-amber-500"></i> Masuk Cepat Berdasarkan Peran (SR-16):
                </div>
                <div class="grid grid-cols-3 gap-1.5 text-xs">
                    <a href="{{ route('quick-login', 'owner') }}" class="p-2 text-center bg-purple-50 hover:bg-purple-100 text-purple-800 rounded border border-purple-200 font-medium transition">
                        Owner
                    </a>
                    <a href="{{ route('quick-login', 'sales') }}" class="p-2 text-center bg-blue-50 hover:bg-blue-100 text-blue-800 rounded border border-blue-200 font-medium transition">
                        Sales
                    </a>
                    <a href="{{ route('quick-login', 'warehouse') }}" class="p-2 text-center bg-emerald-50 hover:bg-emerald-100 text-emerald-800 rounded border border-emerald-200 font-medium transition">
                        Gudang
                    </a>
                    <a href="{{ route('quick-login', 'procurement') }}" class="p-2 text-center bg-amber-50 hover:bg-amber-100 text-amber-800 rounded border border-amber-200 font-medium transition">
                        Procurement
                    </a>
                    <a href="{{ route('quick-login', 'finance') }}" class="p-2 text-center bg-indigo-50 hover:bg-indigo-100 text-indigo-800 rounded border border-indigo-200 font-medium transition">
                        Finance
                    </a>
                    <a href="{{ route('quick-login', 'cashier') }}" class="p-2 text-center bg-rose-50 hover:bg-rose-100 text-rose-800 rounded border border-rose-200 font-medium transition">
                        Kasir
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                pwd.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>

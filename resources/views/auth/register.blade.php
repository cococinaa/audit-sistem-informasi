<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Akun - Rona Studio ERP</title>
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
    <div class="bg-white rounded-2xl shadow-2xl overflow-hidden flex flex-col md:flex-row w-full max-w-4xl min-h-[620px] border border-gray-100">

        <!-- Left Image Pane (Apparel / Fashion Studio branding) -->
        <div class="relative w-full md:w-5/12 bg-gradient-to-br from-[#2B1A3B] via-[#3F2358] to-[#1D0D33] p-8 flex flex-col justify-between text-white overflow-hidden">
            <!-- Background Image overlay -->
            <div class="absolute inset-0 opacity-40 bg-cover bg-center mix-blend-overlay" style="background-image: url('https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?auto=format&fit=crop&w=800&q=80');"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#2B1A3B] via-transparent to-black/30"></div>

            <div class="relative z-10">
                <span class="text-xs uppercase tracking-widest text-purple-300 font-bold bg-white/10 px-3 py-1 rounded-full">ERP System v17.0</span>
            </div>

            <!-- Centered Logo matching screenshot -->
            <div class="relative z-10 text-center my-auto py-10">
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

        <!-- Right Register Form Pane -->
        <div class="w-full md:w-7/12 p-8 md:p-10 flex flex-col justify-center bg-white">
            <div class="mb-5">
                <h3 class="text-2xl font-bold text-gray-900 tracking-tight">Daftar Akun Baru</h3>
                <p class="text-xs md:text-sm text-gray-500 mt-1">Buat akun untuk mengakses sistem ERP Rona Studio</p>
            </div>

            @if(session('error'))
                <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-xs">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-xs">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.post') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Lengkap</label>
                    <div class="relative">
                        <i class="fa-regular fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <input type="text" name="name" value="{{ old('name') }}" required
                               placeholder="Contoh: Sarah Amanda"
                               class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs md:text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Email</label>
                    <div class="relative">
                        <i class="fa-regular fa-envelope absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <input type="email" name="email" value="{{ old('email') }}" required
                               placeholder="user@ronastudio.id"
                               class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs md:text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Peran / Hak Akses (SR-16)</label>
                    <div class="relative">
                        <i class="fa-solid fa-user-gear absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <select name="role" required class="w-full pl-9 pr-8 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs md:text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
                            <option value="owner" {{ old('role') === 'owner' ? 'selected' : '' }}>Owner / Direksi Eksekutif</option>
                            <option value="sales" {{ old('role') === 'sales' ? 'selected' : '' }}>Sales / Tim Penjualan</option>
                            <option value="warehouse" {{ old('role') === 'warehouse' ? 'selected' : '' }}>Warehouse / Kepala Gudang</option>
                            <option value="procurement" {{ old('role') === 'procurement' ? 'selected' : '' }}>Procurement / Pembelian</option>
                            <option value="finance" {{ old('role') === 'finance' ? 'selected' : '' }}>Finance / Akuntansi</option>
                            <option value="cashier" {{ old('role') === 'cashier' ? 'selected' : '' }}>Cashier / Kasir Butik POS</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Password</label>
                        <div class="relative">
                            <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                            <input type="password" id="password" name="password" required minlength="6"
                                   placeholder="Minimal 6 karakter"
                                   class="w-full pl-9 pr-8 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs md:text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
                            <button type="button" onclick="togglePassword('password', 'eyeIcon1')" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                <i class="fa-regular fa-eye text-xs" id="eyeIcon1"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Konfirmasi Password</label>
                        <div class="relative">
                            <i class="fa-solid fa-shield-halved absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6"
                                   placeholder="Ulangi password"
                                   class="w-full pl-9 pr-8 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs md:text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
                            <button type="button" onclick="togglePassword('password_confirmation', 'eyeIcon2')" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                <i class="fa-regular fa-eye text-xs" id="eyeIcon2"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="pt-3">
                    <button type="submit" class="w-full py-2.5 bg-[#4B2879] hover:bg-[#3D1E64] text-white font-semibold rounded-lg text-sm shadow-md transition transform active:scale-[0.98]">
                        Daftar Akun Baru
                    </button>
                </div>

                <div class="text-center pt-2 text-xs text-gray-600">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="text-purple-700 font-bold hover:underline ml-1">Masuk di sini</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const pwd = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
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

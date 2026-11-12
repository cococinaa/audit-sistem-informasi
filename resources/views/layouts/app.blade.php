<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Rona Studio') - Fashion & Apparel ERP</title>

    <!-- Google Fonts & Tailwind CSS CDN -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        rona: {
                            50: '#FBF8FD',
                            100: '#F4EEFB',
                            200: '#E6DAF5',
                            300: '#D2BEEB',
                            400: '#A880D5',
                            500: '#7E4BBF',
                            600: '#5E3496',
                            700: '#4B2879',
                            800: '#3A1E60',
                            900: '#2A1448',
                            dark: '#1D0D33',
                            sidebar: '#2B1A3B',
                            accent: '#6C4BB4'
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8F9FA;
            color: #2D3748;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #F1F1F1;
        }
        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94A3B8;
        }
        .badge-confirmed { background-color: #D1FAE5; color: #065F46; }
        .badge-proses { background-color: #FEF3C7; color: #92400E; }
        .badge-draft { background-color: #E2E8F0; color: #475569; }
        .badge-shipped { background-color: #DBEAFE; color: #1E40AF; }
        .badge-done { background-color: #D1FAE5; color: #065F46; }
        .badge-locked { background-color: #FEE2E2; color: #991B1B; }
        .nav-item-active {
            background: rgba(255, 255, 255, 0.12);
            color: #FFFFFF;
            border-left: 4px solid #A880D5;
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col md:flex-row antialiased bg-[#F8F9FA]">

    <!-- SIDEBAR (Desktop) -->
    <aside class="hidden md:flex flex-col w-64 bg-[#2B1A3B] text-white flex-shrink-0 min-h-screen border-r border-[#3C2852]">
        <!-- Brand Logo matching UI Screenshot -->
        <div class="p-6 pb-4 border-b border-white/10 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center font-serif text-2xl font-bold tracking-wider text-purple-200 shadow-inner">
                R
            </div>
            <div>
                <h1 class="font-bold tracking-wider text-base text-white">RONA STUDIO</h1>
                <p class="text-[10px] text-purple-300 font-medium tracking-tight">Fashion for a Better You</p>
            </div>
        </div>

        <!-- Navigation Menu items (tampilan dibedakan per peran) -->
        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'nav-item-active' : 'text-purple-200 hover:bg-white/5 hover:text-white' }}">
                <i class="fa-solid fa-gauge-high w-5 text-center text-purple-300"></i>
                <span>Dashboard</span>
            </a>

            {{-- Penjualan: hanya Sales & Finance (bukan Owner) --}}
            @if(in_array(auth()->user()?->role, ['sales', 'finance', 'master_admin']))
            <a href="{{ route('sales.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium transition {{ request()->routeIs('sales.*') ? 'nav-item-active' : 'text-purple-200 hover:bg-white/5 hover:text-white' }}">
                <i class="fa-solid fa-basket-shopping w-5 text-center text-purple-300"></i>
                <span>Penjualan</span>
            </a>
            @endif

            {{-- Pembelian: hanya Procurement & Finance (bukan Owner) --}}
            @if(in_array(auth()->user()?->role, ['procurement', 'finance', 'master_admin']))
            <a href="{{ route('purchase.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium transition {{ request()->routeIs('purchase.*') ? 'nav-item-active' : 'text-purple-200 hover:bg-white/5 hover:text-white' }}">
                <i class="fa-solid fa-cart-flatbed w-5 text-center text-purple-300"></i>
                <span>Pembelian</span>
            </a>
            @endif

            {{-- Persediaan: hanya Warehouse (bukan Owner) --}}
            @if(in_array(auth()->user()?->role, ['warehouse', 'master_admin']))
            <a href="{{ route('inventory.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium transition {{ request()->routeIs('inventory.*') ? 'nav-item-active' : 'text-purple-200 hover:bg-white/5 hover:text-white' }}">
                <i class="fa-solid fa-boxes-stacked w-5 text-center text-purple-300"></i>
                <span>Persediaan</span>
            </a>
            @endif

            {{-- POS: hanya Cashier (bukan Owner) --}}
            @if(in_array(auth()->user()?->role, ['cashier', 'master_admin']))
            <a href="{{ route('pos.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium transition {{ request()->routeIs('pos.*') ? 'nav-item-active' : 'text-purple-200 hover:bg-white/5 hover:text-white' }}">
                <i class="fa-solid fa-cash-register w-5 text-center text-purple-300"></i>
                <span>Point of Sale</span>
            </a>
            @endif

            {{-- Akuntansi: hanya Finance (bukan Owner) --}}
            @if(in_array(auth()->user()?->role, ['finance', 'master_admin']))
            <a href="{{ route('accounting.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium transition {{ request()->routeIs('accounting.*') ? 'nav-item-active' : 'text-purple-200 hover:bg-white/5 hover:text-white' }}">
                <i class="fa-solid fa-receipt w-5 text-center text-purple-300"></i>
                <span>Akuntansi</span>
            </a>
            @endif

            {{-- Audit menus: Master Admin & Auditor --}}
            @if(auth()->user()?->canViewAuditLog() || auth()->user()?->canViewAuditTrail())
            <div class="pt-3 pb-1 px-4 text-[10px] font-semibold text-purple-400 uppercase tracking-wider">Audit & Kepatuhan</div>

            @if(auth()->user()?->canViewAuditLog())
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium text-purple-200 hover:bg-white/5 hover:text-white transition">
                <i class="fa-solid fa-list-check w-5 text-center text-blue-300"></i>
                <span>Audit Log</span>
            </a>
            @endif

            @if(auth()->user()?->canViewAuditTrail())
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium text-purple-200 hover:bg-white/5 hover:text-white transition">
                <i class="fa-solid fa-magnifying-glass-chart w-5 text-center text-amber-300"></i>
                <span>Audit Trail</span>
            </a>
            @endif
            @endif

        </nav>

        <!-- Company & Active Location Footer -->
        <div class="p-4 border-t border-white/10 bg-black/10 text-xs text-purple-300">
            <div class="flex items-center justify-between mb-1">
                <span class="font-semibold text-white">PT Rona Busana</span>
                <span class="bg-emerald-500/20 text-emerald-300 text-[10px] px-1.5 py-0.5 rounded">PKP</span>
            </div>
            <div class="text-[11px] text-purple-400 flex items-center gap-1.5">
                <i class="fa-solid fa-location-dot text-[10px]"></i> WH-JKT & STORE-BDG
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen">

        <!-- TOP BAR -->
        <header class="bg-white border-b border-gray-200 sticky top-0 z-30 px-4 md:px-8 py-3.5 flex items-center justify-between gap-4 shadow-sm">
            <!-- Global Search & Breadcrumb -->
            <div class="flex items-center gap-3 flex-1 max-w-md">
                <div class="relative w-full">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="text"
                           placeholder="Cari menu, dokumen order, SKU, pelanggan..."
                           class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs md:text-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:bg-white transition">
                </div>
            </div>

            <!-- Right Actions: User Profile -->
            <div class="flex items-center gap-3">

                {{-- ── Bell Notification (Role-Based) ──────────── --}}
                @include('layouts.partials.notifications')
                {{-- ── End Bell Notification ──────────────────── --}}

                <!-- Current User Avatar & Dropdown -->
                <div class="relative" id="userMenu">
                    <button type="button" onclick="toggleUserMenu()"
                            class="flex items-center gap-2 pl-2 border-l border-gray-200 hover:opacity-90 transition">
                        <div class="w-8 h-8 rounded-full bg-[#4B2879] text-white flex items-center justify-center font-bold text-xs uppercase shadow-sm">
                            {{ substr(auth()->user()?->name ?? 'RS', 0, 2) }}
                        </div>
                        <div class="hidden sm:block text-left">
                            <div class="text-xs font-semibold text-gray-800 leading-tight">{{ auth()->user()?->name ?? 'Pengguna' }}</div>
                            <div class="text-[10px] text-purple-700 font-bold uppercase tracking-wider">{{ auth()->user()?->role ?? 'Owner' }}</div>
                        </div>
                        <i class="fa-solid fa-chevron-down text-[10px] text-gray-400"></i>
                    </button>
                    <!-- Click Dropdown Menu -->
                    <div id="userMenuPanel"
                         class="hidden absolute right-0 top-full mt-1 w-56 bg-white rounded-xl shadow-2xl border border-gray-100 py-2 z-50">
                        <div class="px-3 py-1.5 border-b border-gray-100 text-[10px] uppercase font-bold text-gray-400 flex items-center gap-1">
                            <i class="fa-solid fa-circle-user text-purple-500"></i> Akun Saya
                        </div>
                        <div class="px-3 py-2 text-xs text-gray-600">
                            <div class="font-semibold text-gray-800">{{ auth()->user()?->name ?? 'Pengguna' }}</div>
                            <div class="text-[10px] text-purple-700 font-bold uppercase">{{ auth()->user()?->role ?? 'Pengguna' }}</div>
                        </div>
                        <div class="border-t border-gray-100 my-1"></div>
                        <form method="POST" action="{{ route('logout') }}" class="block">
                            @csrf
                            <button type="submit" class="w-full text-left px-3 py-1.5 text-xs text-red-600 hover:bg-red-50 flex items-center gap-2">
                                <i class="fa-solid fa-arrow-right-from-bracket"></i> Keluar (Logout)
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- FLASH NOTIFICATIONS -->
        <div class="px-4 md:px-8 pt-4">
            @if(session('success'))
                <div class="flex items-center gap-3 p-3.5 mb-4 text-xs md:text-sm text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg shadow-sm">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-base"></i>
                    <div class="flex-1 font-medium">{{ session('success') }}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="flex items-center gap-3 p-3.5 mb-4 text-xs md:text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg shadow-sm">
                    <i class="fa-solid fa-triangle-exclamation text-red-500 text-base"></i>
                    <div class="flex-1 font-medium">{{ session('error') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div class="p-3.5 mb-4 text-xs md:text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg shadow-sm">
                    <div class="font-semibold mb-1">Terdapat kesalahan input:</div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- MAIN PAGE CONTENT -->
        <main class="flex-1 px-4 md:px-8 py-4 pb-20 md:pb-8">
            @yield('content')
        </main>
    </div>

    <!-- MOBILE BOTTOM NAVIGATION (dibedakan per peran) -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 flex items-center justify-around py-2.5 z-40 shadow-lg text-xs">
        <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-1 {{ request()->routeIs('dashboard') ? 'text-[#4B2879] font-bold' : 'text-gray-500' }}">
            <i class="fa-solid fa-house text-sm"></i>
            <span class="text-[10px]">Home</span>
        </a>
        @if(auth()->user()?->isSales())
        <a href="{{ route('sales.index') }}" class="flex flex-col items-center gap-1 {{ request()->routeIs('sales.*') ? 'text-[#4B2879] font-bold' : 'text-gray-500' }}">
            <i class="fa-solid fa-basket-shopping text-sm"></i>
            <span class="text-[10px]">Penjualan</span>
        </a>
        @endif
        @if(auth()->user()?->isCashier())
        <a href="{{ route('pos.index') }}" class="flex flex-col items-center gap-1 {{ request()->routeIs('pos.*') ? 'text-[#4B2879] font-bold' : 'text-gray-500' }}">
            <i class="fa-solid fa-cash-register text-sm"></i>
            <span class="text-[10px]">Kasir</span>
        </a>
        @endif
        @if(auth()->user()?->isWarehouse())
        <a href="{{ route('inventory.index') }}" class="flex flex-col items-center gap-1 {{ request()->routeIs('inventory.*') ? 'text-[#4B2879] font-bold' : 'text-gray-500' }}">
            <i class="fa-solid fa-boxes-stacked text-sm"></i>
            <span class="text-[10px]">Persediaan</span>
        </a>
        @endif
    </nav>

    @stack('scripts')

    {{-- ── Global JS untuk toggle panel & toast ──────────────────────── --}}
    <script>
    // Toggle notif bell panel
    function toggleNotifPanel() {
        document.getElementById('notifPanel')?.classList.toggle('hidden');
        document.getElementById('userMenuPanel')?.classList.add('hidden');
    }

    // Toggle user menu
    function toggleUserMenu() {
        document.getElementById('userMenuPanel')?.classList.toggle('hidden');
        document.getElementById('notifPanel')?.classList.add('hidden');
    }

    // Buka notif panel dari toast
    function openNotifPanel() {
        dismissToast();
        document.getElementById('notifPanel')?.classList.remove('hidden');
        document.getElementById('userMenuPanel')?.classList.add('hidden');
    }

    // Tutup semua panel saat klik di luar
    document.addEventListener('click', function(e) {
        const bell      = document.getElementById('notifBell');
        const notifP    = document.getElementById('notifPanel');
        const userMenu  = document.getElementById('userMenu');
        const userPanel = document.getElementById('userMenuPanel');
        if (bell && notifP && !bell.contains(e.target))         notifP.classList.add('hidden');
        if (userMenu && userPanel && !userMenu.contains(e.target)) userPanel.classList.add('hidden');
    });

    // Toast: slide in setelah 800ms, auto-dismiss setelah 5s
    const toast = document.getElementById('stockToast');
    if (toast) {
        setTimeout(() => { toast.style.transform = 'translateY(0)'; toast.style.opacity = '1'; }, 800);
        setTimeout(() => dismissToast(), 5000);
    }

    function dismissToast() {
        const t = document.getElementById('stockToast');
        if (t) { t.style.transform = 'translateY(120px)'; t.style.opacity = '0'; setTimeout(() => t.remove(), 500); }
    }
    </script>
</body>
</html>

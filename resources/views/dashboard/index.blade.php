@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">

    {{-- ── Greeting ─────────────────────────────────────────────────── --}}
    <div class="flex items-center justify-between flex-wrap gap-2">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 tracking-tight">Halo, {{ $user?->name ?? 'Pengguna' }}</h2>
            <p class="text-xs md:text-sm text-gray-500 mt-0.5">
                @if($user?->isOwner()) Ringkasan eksekutif bisnis PT Rona Busana Nusantara.
                @elseif($user?->isMasterAdmin()) Ringkasan operasional sistem & aktivitas pengguna.
                @elseif($user?->isAuditor()) Panel investigasi audit & jejak rekam data.
                @else Berikut ringkasan aktivitas bisnis Anda hari ini.
                @endif
            </p>
        </div>
        @php
            $roleColors = [
                'owner'        => 'bg-purple-50 text-purple-700 border-purple-200',
                'master_admin' => 'bg-blue-50 text-blue-700 border-blue-200',
                'auditor'      => 'bg-amber-50 text-amber-700 border-amber-200',
                'sales'        => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'warehouse'    => 'bg-orange-50 text-orange-700 border-orange-200',
                'finance'      => 'bg-rose-50 text-rose-700 border-rose-200',
                'procurement'  => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                'cashier'      => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            ];
            $roleColor = $roleColors[$user?->role ?? 'owner'] ?? 'bg-purple-50 text-purple-700 border-purple-200';
            $roleLabels = [
                'owner'        => 'Owner',
                'master_admin' => 'Master Admin',
                'auditor'      => 'Auditor',
                'sales'        => 'Sales',
                'warehouse'    => 'Warehouse',
                'finance'      => 'Finance',
                'procurement'  => 'Procurement',
                'cashier'      => 'Kasir',
            ];
            $roleLabel = $roleLabels[$user?->role ?? ''] ?? ($user?->role ?? 'Pengguna');
        @endphp
        <span class="inline-flex items-center gap-1.5 text-xs font-bold border px-3 py-1.5 rounded-lg uppercase tracking-wider {{ $roleColor }}">
            <i class="fa-solid fa-user-tag"></i> {{ $roleLabel }}
        </span>
    </div>

    {{-- ════════════════════════════════════════════════════════════════
         OWNER — Executive Dashboard
    ════════════════════════════════════════════════════════════════════ --}}
    @if($user?->isOwner())

    {{-- Profit & Loss Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Total Revenue --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Total Pendapatan</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-arrow-trend-up"></i>
                </div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-emerald-600 font-semibold flex items-center gap-1">
                <i class="fa-solid fa-circle-check text-[10px]"></i> Sales Revenue (Akun 4000)
            </div>
        </div>

        {{-- Total Profit --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Total Profit (Laba)</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-wallet"></i>
                </div>
            </div>
            <div class="mt-3 text-xl font-bold {{ $netProfit >= 0 ? 'text-gray-900' : 'text-red-600' }}">
                Rp {{ number_format(abs($netProfit), 0, ',', '.') }}
            </div>
            <div class="mt-2 text-xs {{ $netProfit >= 0 ? 'text-emerald-600' : 'text-red-600' }} font-semibold flex items-center gap-1">
                <i class="fa-solid fa-{{ $netProfit >= 0 ? 'arrow-up' : 'arrow-down' }} text-[10px]"></i>
                Margin {{ $profitMargin }}% · {{ $netProfit >= 0 ? 'Laba Bersih' : 'Rugi Bersih' }}
            </div>
        </div>

        {{-- Gross Profit --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Laba Kotor</span>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($grossProfit, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-gray-500 font-semibold">Revenue − HPP (COGS)</div>
        </div>

        {{-- Total Losses --}}
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Total Pengeluaran</span>
                <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-money-bill-trend-up"></i>
                </div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($totalLosses, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-rose-600 font-semibold flex items-center gap-1">
                <i class="fa-solid fa-arrow-down text-[10px]"></i>
                HPP Rp {{ number_format($totalCogs, 0, ',', '.') }} + Biaya Rp {{ number_format($totalExpenses, 0, ',', '.') }}
            </div>
        </div>
    </div>

    {{-- Control Baseline (ringkas) --}}
    <div class="bg-gradient-to-r from-purple-900 via-[#3B234A] to-purple-900 text-white p-5 rounded-2xl shadow-sm">
        <div class="mb-3 pb-2 border-b border-white/10">
            <span class="text-[11px] font-bold tracking-wider text-purple-300 uppercase">Control Baseline — Ringkasan Posisi Keuangan & Aset</span>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
            <div class="bg-white/5 p-3 rounded-xl border border-white/10">
                <div class="text-purple-300 text-[11px]">Kas & Bank</div>
                <div class="text-base font-bold mt-0.5 text-emerald-300">Rp {{ number_format($bankBalance, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10">
                <div class="text-purple-300 text-[11px]">Piutang (AR)</div>
                <div class="text-base font-bold mt-0.5 text-blue-300">Rp {{ number_format($arBalance, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10">
                <div class="text-purple-300 text-[11px]">Utang (AP)</div>
                <div class="text-base font-bold mt-0.5 text-rose-300">Rp {{ number_format($apBalance, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10">
                <div class="text-purple-300 text-[11px]">Stok On Hand</div>
                <div class="text-base font-bold mt-0.5">{{ $totalOnHand }} <span class="text-[10px] font-normal text-purple-300">unit</span></div>
            </div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10">
                <div class="text-purple-300 text-[11px]">Valuasi Stok</div>
                <div class="text-base font-bold mt-0.5">Rp {{ number_format($inventoryValuation, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10">
                <div class="text-purple-300 text-[11px]">Profit Margin</div>
                <div class="text-base font-bold mt-0.5 {{ $profitMargin >= 0 ? 'text-emerald-300' : 'text-red-300' }}">{{ $profitMargin }}%</div>
            </div>
        </div>
    </div>

    {{-- Diskon Menunggu Approval (SR-07) --}}
    @php
        $pendingDiscountOrders = \App\Models\SalesOrder::with(['customer', 'lines'])
            ->where('status', 'Draft')
            ->where('discount_approved', false)
            ->whereHas('lines', fn($q) => $q->where('discount_percent', '>', 10))
            ->get();
    @endphp
    @if($pendingDiscountOrders->count() > 0)
    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 space-y-3">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-badge-percent text-amber-600 text-base"></i>
            <div>
                <div class="text-sm font-bold text-amber-800">
                    {{ $pendingDiscountOrders->count() }} Sales Order Menunggu Persetujuan Diskon (SR-07)
                </div>
                <div class="text-[10px] text-amber-700">Diskon &gt;10% — hanya Owner yang dapat menyetujui</div>
            </div>
        </div>
        <div class="space-y-2">
            @foreach($pendingDiscountOrders as $so)
            <div class="flex items-center justify-between bg-white p-3 rounded-xl border border-amber-100 text-xs">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center text-sm flex-shrink-0">
                        <i class="fa-solid fa-tag"></i>
                    </div>
                    <div>
                        <div class="font-bold text-gray-900 font-mono">{{ $so->order_number }}</div>
                        <div class="text-[10px] text-gray-500">
                            {{ $so->customer?->name }} ·
                            Diskon maks <strong class="text-amber-700">{{ $so->lines->max('discount_percent') }}%</strong> ·
                            Total Rp {{ number_format($so->total_amount, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
                <form method="POST" action="{{ route('sales.approve-discount', $so->id) }}">
                    @csrf
                    <button type="submit"
                            class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-[10px] font-bold transition flex-shrink-0">
                        <i class="fa-solid fa-check mr-1"></i> Setujui Diskon
                    </button>
                </form>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Grafik Penjualan 7 Hari --}}
    <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Penjualan 7 Hari Terakhir</h3>
                <p class="text-xs text-gray-500">Tren pendapatan harian butik & B2B</p>
            </div>
            <span class="text-xs bg-purple-50 text-purple-700 px-2.5 py-1 rounded-lg font-semibold border border-purple-200">Oktober 2026</span>
        </div>
        <div class="h-64 relative">
            <canvas id="salesChart"></canvas>
        </div>
    </div>

    @endif {{-- end owner --}}


    {{-- ════════════════════════════════════════════════════════════════
         MASTER ADMIN — Operational + Audit Log
    ════════════════════════════════════════════════════════════════════ --}}
    @if($user?->isMasterAdmin())

    {{-- Operational metric cards (all 4) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Penjualan Hari Ini</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm"><i class="fa-solid fa-chart-line"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($salesToday, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-emerald-600 font-semibold flex items-center gap-1"><i class="fa-solid fa-arrow-up text-[10px]"></i> + 12% dari kemarin</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Pesanan Aktif</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-bag-shopping"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $newOrdersCount }}</div>
            <div class="mt-2 text-xs text-emerald-600 font-semibold flex items-center gap-1"><i class="fa-solid fa-arrow-up text-[10px]"></i> Draft & Confirmed</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Stok Menipis</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm"><i class="fa-solid fa-triangle-exclamation"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $lowStockCount }}</div>
            <div class="mt-2 text-xs text-amber-600 font-semibold flex items-center gap-1"><i class="fa-solid fa-clock-rotate-left text-[10px]"></i> Perlu restock</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Tagihan Tertunda</span>
                <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($pendingInvoicesSum, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-rose-600 font-semibold flex items-center gap-1"><i class="fa-solid fa-receipt text-[10px]"></i> {{ $pendingInvoicesCount }} invoice</div>
        </div>
    </div>

    {{-- Audit Log (ONLY — no trail) --}}
    <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-blue-600"></i> Audit Log — Aktivitas Pengguna
                </h3>
                <p class="text-xs text-gray-500">Riwayat login/logout, akses halaman, dan percobaan login gagal</p>
            </div>
            <span class="text-[10px] bg-blue-50 text-blue-700 border border-blue-200 px-2 py-1 rounded font-bold uppercase">Hanya Audit Log</span>
        </div>
        @include('dashboard.partials.audit-log-table', ['logs' => $recentLogs])
    </div>

    @endif {{-- end master_admin --}}


    {{-- ════════════════════════════════════════════════════════════════
         AUDITOR — Audit Log + Audit Trail (full access)
    ════════════════════════════════════════════════════════════════════ --}}
    @if($user?->isAuditor())

    {{-- Info banner --}}
    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-start gap-3">
        <i class="fa-solid fa-shield-halved text-amber-600 text-xl mt-0.5"></i>
        <div>
            <div class="text-sm font-bold text-amber-800">Mode Investigasi Auditor</div>
            <div class="text-xs text-amber-700 mt-0.5">Anda memiliki akses penuh ke Audit Log (aktivitas dasar) dan Audit Trail (jejak rekam perubahan data krusial). Informasi ini bersifat rahasia.</div>
        </div>
    </div>

    {{-- Stats ringkas --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <div class="text-xs font-semibold text-gray-500 uppercase">Total Audit Log</div>
            <div class="text-2xl font-bold text-gray-900 mt-2">{{ $recentLogs->count() }}</div>
            <div class="text-[10px] text-gray-400 mt-1">Aktivitas terbaru dicatat</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <div class="text-xs font-semibold text-gray-500 uppercase">Total Audit Trail</div>
            <div class="text-2xl font-bold text-amber-600 mt-2">{{ $recentTrails->count() }}</div>
            <div class="text-[10px] text-gray-400 mt-1">Perubahan data krusial</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <div class="text-xs font-semibold text-gray-500 uppercase">Aksi Ditolak</div>
            <div class="text-2xl font-bold text-red-600 mt-2">{{ $recentLogs->filter(fn($l) => str_starts_with($l->action, 'REJECT'))->count() }}</div>
            <div class="text-[10px] text-gray-400 mt-1">Pelanggaran aturan bisnis</div>
        </div>
    </div>

    {{-- Audit Log Table --}}
    <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
        <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
            <div>
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-blue-600"></i> Audit Log — Aktivitas Pengguna
                </h3>
                <p class="text-xs text-gray-500">Login/logout, akses halaman, percobaan login gagal, perubahan status</p>
            </div>
            <form method="GET" action="{{ route('dashboard') }}" class="flex gap-2 items-center">
                @if(request('trail_search'))<input type="hidden" name="trail_search" value="{{ request('trail_search') }}">@endif
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" name="log_search" value="{{ request('log_search') }}"
                           placeholder="Cari nama, aksi, dokumen..."
                           class="pl-8 pr-3 py-2 text-xs border border-gray-200 rounded-xl bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-200 w-52 transition">
                </div>
                <button type="submit" class="px-3 py-2 bg-blue-600 text-white rounded-xl text-xs font-semibold hover:bg-blue-700 transition">Cari</button>
                @if(request('log_search'))<a href="{{ route('dashboard') }}" class="px-3 py-2 bg-gray-100 text-gray-600 rounded-xl text-xs font-semibold hover:bg-gray-200 transition">Reset</a>@endif
            </form>
        </div>
        @if(request('log_search'))
        <div class="mb-3 text-xs text-blue-700 bg-blue-50 border border-blue-200 rounded-xl px-3 py-2 flex items-center gap-2">
            <i class="fa-solid fa-filter"></i> Hasil pencarian: <strong>"{{ request('log_search') }}"</strong> — {{ $recentLogs->count() }} data
        </div>
        @endif
        @include('dashboard.partials.audit-log-table', ['logs' => $recentLogs])
    </div>

    {{-- Audit Trail Table --}}
    <div class="bg-white p-6 rounded-2xl border border-amber-100 shadow-sm border-l-4 border-l-amber-400">
        <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
            <div>
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-magnifying-glass-chart text-amber-600"></i> Audit Trail — Jejak Rekam Data Krusial
                </h3>
                <p class="text-xs text-gray-500">Perubahan harga, penghapusan transaksi, penyesuaian stok manual — lengkap dengan data <span class="font-bold text-red-600">Before</span> & <span class="font-bold text-emerald-600">After</span></p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] bg-amber-50 text-amber-700 border border-amber-200 px-2 py-1 rounded font-bold uppercase">Auditor Only</span>
                <form method="GET" action="{{ route('dashboard') }}" class="flex gap-2 items-center">
                    @if(request('log_search'))<input type="hidden" name="log_search" value="{{ request('log_search') }}">@endif
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <input type="text" name="trail_search" value="{{ request('trail_search') }}"
                               placeholder="Cari aktor, aksi, modul, produk..."
                               class="pl-8 pr-3 py-2 text-xs border border-amber-200 rounded-xl bg-amber-50 focus:outline-none focus:ring-2 focus:ring-amber-200 w-56 transition">
                    </div>
                    <button type="submit" class="px-3 py-2 bg-amber-500 text-white rounded-xl text-xs font-semibold hover:bg-amber-600 transition">Cari</button>
                    @if(request('trail_search'))<a href="{{ route('dashboard') }}" class="px-3 py-2 bg-gray-100 text-gray-600 rounded-xl text-xs font-semibold hover:bg-gray-200 transition">Reset</a>@endif
                </form>
            </div>
        </div>
        @if(request('trail_search'))
        <div class="mb-3 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 flex items-center gap-2">
            <i class="fa-solid fa-filter"></i> Hasil pencarian: <strong>"{{ request('trail_search') }}"</strong> — {{ $recentTrails->count() }} data
        </div>
        @endif
        @if($recentTrails->isEmpty())
            <div class="py-10 text-center text-gray-400 text-sm">
                <i class="fa-solid fa-shield-check text-3xl text-gray-200 mb-2 block"></i>
                Belum ada rekam perubahan data krusial.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-amber-50 text-amber-700 uppercase text-[10px] font-semibold border-y border-amber-100">
                        <tr>
                            <th class="py-2.5 px-3">Waktu</th>
                            <th class="py-2.5 px-3">Aktor</th>
                            <th class="py-2.5 px-3">Aksi</th>
                            <th class="py-2.5 px-3">Modul / Produk</th>
                            <th class="py-2.5 px-3">Field</th>
                            <th class="py-2.5 px-3">Before</th>
                            <th class="py-2.5 px-3">After</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @foreach($recentTrails as $trail)
                        <tr class="hover:bg-amber-50/40 transition">
                            <td class="py-2.5 px-3 font-mono text-[11px] text-gray-500 whitespace-nowrap">{{ $trail->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="py-2.5 px-3">
                                <span class="font-semibold text-gray-800">{{ $trail->actor_name }}</span>
                                <span class="text-[10px] bg-amber-50 text-amber-700 px-1.5 py-0.5 rounded ml-1">{{ $trail->actor_role }}</span>
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded font-mono text-[10px] font-semibold bg-red-50 text-red-700">{{ $trail->action }}</span>
                            </td>
                            <td class="py-2.5 px-3 font-mono text-gray-600">
                                <div class="font-semibold text-gray-700">{{ $trail->module }}</div>
                                <div class="text-[10px] text-gray-400">{{ $trail->record_type }} #{{ $trail->record_id }}</div>
                                @if($trail->details)
                                <div class="text-[10px] text-gray-500 mt-1 leading-relaxed max-w-[180px]">{{ $trail->details }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 font-mono text-purple-700">{{ $trail->field_changed ?? '—' }}</td>
                            <td class="py-2.5 px-3 max-w-[150px]">
                                @if($trail->before_value)
                                    <div class="bg-red-50 border border-red-100 rounded-lg px-2 py-1.5 space-y-0.5">
                                        @php
                                            $keyLabels = [
                                                'on_hand' => 'Stok',
                                                'stock' => 'Stok',
                                                'reserved' => 'Reserved',
                                                'available' => 'Tersedia',
                                                'location' => 'Lokasi',
                                                'status' => 'Status',
                                                'locked' => 'Terkunci',
                                                'stage' => 'Tahap',
                                                'sales_order' => 'SO',
                                                'total' => 'Total',
                                                'vendor' => 'Vendor',
                                                'customer' => 'Pelanggan',
                                                'physical' => 'Fisik',
                                                'accepted' => 'Diterima',
                                                'rejected' => 'Ditolak',
                                                'accepted_value' => 'Nilai',
                                                'residual' => 'Sisa Tagihan',
                                                'payment_attempted' => 'Nominal',
                                                'role' => 'Role',
                                                'variance' => 'Selisih Kas',
                                                'counted_cash' => 'Kas Terhitung',
                                                'qty_moved' => 'Qty Pindah',
                                                'standard_cost' => 'Biaya Std',
                                                'total_value' => 'Total Nilai',
                                                'source' => 'Dari',
                                                'target' => 'Ke',
                                                'source_on_hand_before' => 'Stok Asal Sebelum',
                                                'target_on_hand_before' => 'Stok Tujuan Sebelum',
                                                'source_on_hand_after' => 'Stok Asal Sesudah',
                                                'target_on_hand_after' => 'Stok Tujuan Sesudah',
                                                'do_number' => 'No. DO',
                                                'parent_do' => 'DO Induk',
                                                'is_backorder' => 'Backorder',
                                                'delivered_qty' => 'Qty Terkirim',
                                                'deliverable_qty' => 'Qty Bisa Ditagih',
                                                'discount' => 'Diskon',
                                                'sku' => 'SKU',
                                                'credit_limit' => 'Limit Kredit',
                                                'current_exposure' => 'Exposure Saat Ini',
                                                'would_be_exposure' => 'Exposure Jika Dikonfirmasi',
                                                'requested' => 'Diminta',
                                                'requested_reduction' => 'Pengurangan Diminta',
                                                'payment_number' => 'No. Pembayaran',
                                                'total_debit' => 'Total Debit',
                                                'total_credit' => 'Total Kredit',
                                                'disposition' => 'Disposisi',
                                                'refund_amount' => 'Refund',
                                                'cost_reversal' => 'Reversal HPP',
                                                'origin' => 'Asal Dokumen',
                                                'product_name' => 'Nama Produk',
                                                'product' => 'Produk',
                                                'name' => 'Nama',
                                                'qty' => 'Jumlah',
                                                'quantity' => 'Jumlah',
                                                'invoice_number' => 'No. Invoice',
                                                'order_number' => 'No. Order',
                                                'price' => 'Harga',
                                                'unit_price' => 'Harga Satuan',
                                                'qty_keluar' => 'Qty Keluar',
                                                'qty_masuk' => 'Qty Masuk',
                                                'sisa_stok' => 'Sisa Stok',
                                                'jumlah_item' => 'Jumlah Item',
                                                'produk_terjual' => 'Produk Terjual',
                                                'payment_method' => 'Metode Bayar',
                                                'total' => 'Total',
                                            ];
                                        @endphp
                                        @foreach($trail->before_value as $key => $val)
                                            <div class="flex items-start gap-1.5 text-[10px] leading-4">
                                                <span class="text-red-400 font-semibold shrink-0 whitespace-nowrap">{{ $keyLabels[$key] ?? $key }}:</span>
                                                <span class="text-red-700 font-mono">
                                                    @if(is_bool($val))
                                                        {{ $val ? 'Ya' : 'Tidak' }}
                                                    @elseif(is_array($val))
                                                        {{ json_encode($val, JSON_UNESCAPED_UNICODE) }}
                                                    @else
                                                        {{ $val }}
                                                    @endif
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-gray-300 text-xs">—</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 max-w-[150px]">
                                @if($trail->after_value)
                                    <div class="bg-emerald-50 border border-emerald-100 rounded-lg px-2 py-1.5 space-y-0.5">
                                        @foreach($trail->after_value as $key => $val)
                                            <div class="flex items-start gap-1.5 text-[10px] leading-4">
                                                <span class="text-emerald-500 font-semibold shrink-0 whitespace-nowrap">{{ $keyLabels[$key] ?? $key }}:</span>
                                                <span class="text-emerald-700 font-mono">
                                                    @if(is_bool($val))
                                                        {{ $val ? 'Ya' : 'Tidak' }}
                                                    @elseif(is_array($val))
                                                        {{ json_encode($val, JSON_UNESCAPED_UNICODE) }}
                                                    @else
                                                        {{ $val }}
                                                    @endif
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-gray-300 text-xs">—</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @endif {{-- end auditor --}}


    {{-- ════════════════════════════════════════════════════════════════
         OPERATIONAL ROLES (sales, warehouse, finance, procurement, cashier)
    ════════════════════════════════════════════════════════════════════ --}}
    @if(!$user?->isOwner() && !$user?->isMasterAdmin() && !$user?->isAuditor())

    {{-- ── SALES DASHBOARD ─────────────────────────────────────────── --}}
    @if($user?->role === 'sales')
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Penjualan Hari Ini</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm"><i class="fa-solid fa-chart-line"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($salesToday, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-emerald-600 font-semibold flex items-center gap-1"><i class="fa-solid fa-arrow-up text-[10px]"></i> Revenue hari ini</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Order Aktif</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-bag-shopping"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $newOrdersCount }}</div>
            <div class="mt-2 text-xs text-emerald-600 font-semibold">Draft + Confirmed</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Piutang (AR)</span>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($arBalance, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-purple-600 font-semibold">Invoice belum lunas</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Invoice Pending</span>
                <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm"><i class="fa-solid fa-receipt"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $pendingInvoicesCount }}</div>
            <div class="mt-2 text-xs text-rose-600 font-semibold">Rp {{ number_format($pendingInvoicesSum, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div><h3 class="text-base font-bold text-gray-900">Tren Penjualan 7 Hari</h3><p class="text-xs text-gray-500">Pendapatan harian</p></div>
            </div>
            <div class="h-56 relative"><canvas id="salesChart"></canvas></div>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <h3 class="text-base font-bold text-gray-900 mb-4">Produk Terlaris</h3>
            <div class="space-y-3">
                @foreach(array_slice($topProducts, 0, 4) as $item)
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-700 flex items-center justify-center text-xs flex-shrink-0"><i class="fa-solid fa-shirt"></i></div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-gray-800 truncate">{{ $item['name'] }}</div>
                            <div class="text-[10px] text-gray-400">Rp {{ number_format($item['price'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <span class="text-xs font-bold text-purple-700 bg-purple-50 px-2 py-1 rounded-lg flex-shrink-0">{{ $item['sales'] }}</span>
                </div>
                @endforeach
            </div>
            <a href="{{ route('sales.index') }}" class="mt-5 w-full py-2.5 bg-[#4B2879] text-white rounded-xl text-xs font-semibold flex items-center justify-center gap-2 shadow-sm transition hover:bg-[#3D1E64]">
                <i class="fa-solid fa-basket-shopping"></i> Kelola Penjualan
            </a>
        </div>
    </div>
    @endif

    {{-- ── WAREHOUSE DASHBOARD ──────────────────────────────────────── --}}
    @if($user?->role === 'warehouse')
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Total On Hand</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-boxes-stacked"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $totalOnHand }} unit</div>
            <div class="mt-2 text-xs text-emerald-600 font-semibold">WH-JKT + STORE-BDG</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Reserved</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm"><i class="fa-solid fa-clock"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $totalReserved }} unit</div>
            <div class="mt-2 text-xs text-amber-600 font-semibold">Dipesan, belum kirim</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Tersedia</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm"><i class="fa-solid fa-check-circle"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $totalAvailable }} unit</div>
            <div class="mt-2 text-xs text-blue-600 font-semibold">Siap kirim</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Stok Menipis</span>
                <div class="w-8 h-8 rounded-lg bg-red-50 text-red-600 flex items-center justify-center text-sm"><i class="fa-solid fa-triangle-exclamation"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-red-600">{{ $lowStockCount }}</div>
            <div class="mt-2 text-xs text-red-500 font-semibold">≤ 3 unit di STORE-BDG</div>
        </div>
    </div>
    <div class="bg-gradient-to-r from-purple-900 via-[#3B234A] to-purple-900 text-white p-5 rounded-2xl shadow-sm">
        <div class="mb-3 pb-2 border-b border-white/10">
            <span class="text-[11px] font-bold tracking-wider text-purple-300 uppercase">Valuasi & Lokasi Stok</span>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 text-xs">
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">Valuasi Total</div><div class="text-base font-bold mt-1">Rp {{ number_format($inventoryValuation, 0, ',', '.') }}</div></div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">On Hand (WH-JKT)</div><div class="text-base font-bold mt-1 text-emerald-300">{{ $totalOnHand }} unit</div></div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">Available</div><div class="text-base font-bold mt-1 text-blue-300">{{ $totalAvailable }} unit</div></div>
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <a href="{{ route('inventory.index', ['tab' => 'stocks']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow hover:border-purple-200 transition flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl"><i class="fa-solid fa-boxes-stacked"></i></div>
            <div><div class="font-bold text-gray-800">Cek Stok Lokasi</div><div class="text-xs text-gray-500 mt-0.5">Lihat stok per SKU & lokasi</div></div>
        </a>
        <a href="{{ route('inventory.index', ['tab' => 'transfers']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow hover:border-purple-200 transition flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl"><i class="fa-solid fa-arrows-left-right"></i></div>
            <div><div class="font-bold text-gray-800">Transfer Internal</div><div class="text-xs text-gray-500 mt-0.5">Pindah stok antar lokasi</div></div>
        </a>
        <a href="{{ route('inventory.index', ['tab' => 'deliveries']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow hover:border-purple-200 transition flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl"><i class="fa-solid fa-truck"></i></div>
            <div><div class="font-bold text-gray-800">Pengiriman</div><div class="text-xs text-gray-500 mt-0.5">Proses delivery order</div></div>
        </a>
        <a href="{{ route('inventory.index', ['tab' => 'receipts']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow hover:border-purple-200 transition flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl"><i class="fa-solid fa-dolly"></i></div>
            <div><div class="font-bold text-gray-800">Penerimaan & QC</div><div class="text-xs text-gray-500 mt-0.5">Terima & cek kualitas barang</div></div>
        </a>
    </div>
    @endif

    {{-- ── PROCUREMENT DASHBOARD ────────────────────────────────────── --}}
    @if($user?->role === 'procurement')
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Stok Menipis</span>
                <div class="w-8 h-8 rounded-lg bg-red-50 text-red-600 flex items-center justify-center text-sm"><i class="fa-solid fa-triangle-exclamation"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-red-600">{{ $lowStockCount }}</div>
            <div class="mt-2 text-xs text-red-500 font-semibold">Perlu restock segera</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">On Hand</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-boxes-stacked"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $totalOnHand }} unit</div>
            <div class="mt-2 text-xs text-emerald-600 font-semibold">Total semua lokasi</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Utang Vendor (AP)</span>
                <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm"><i class="fa-solid fa-file-invoice"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($apBalance, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-rose-600 font-semibold">Vendor bill aktif</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Valuasi Stok</span>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm"><i class="fa-solid fa-coins"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($inventoryValuation, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-purple-600 font-semibold">Nilai inventory total</div>
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <a href="{{ route('purchase.index') }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow hover:border-purple-200 transition flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl"><i class="fa-solid fa-cart-flatbed"></i></div>
            <div><div class="font-bold text-gray-800">Purchase Order</div><div class="text-xs text-gray-500 mt-0.5">Buat & kelola RFQ/PO</div></div>
        </a>
        <a href="{{ route('inventory.index', ['tab' => 'stocks']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow hover:border-purple-200 transition flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-red-50 text-red-600 flex items-center justify-center text-xl"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <div><div class="font-bold text-gray-800">Cek Stok Kritis</div><div class="text-xs text-gray-500 mt-0.5">Lihat produk yang hampir habis</div></div>
        </a>
    </div>
    @endif

    {{-- ── FINANCE DASHBOARD ────────────────────────────────────────── --}}
    @if($user?->role === 'finance')
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Kas & Bank</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-landmark"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($bankBalance, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-emerald-600 font-semibold">Akun 1010</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Piutang (AR)</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($arBalance, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-blue-600 font-semibold">{{ $pendingInvoicesCount }} invoice pending</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Utang (AP)</span>
                <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm"><i class="fa-solid fa-receipt"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($apBalance, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-rose-600 font-semibold">Vendor bill aktif</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Invoice Pending</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm"><i class="fa-solid fa-clock"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($pendingInvoicesSum, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-amber-600 font-semibold">Belum dilunasi</div>
        </div>
    </div>
    <div class="bg-gradient-to-r from-purple-900 via-[#3B234A] to-purple-900 text-white p-5 rounded-2xl shadow-sm">
        <div class="mb-3 pb-2 border-b border-white/10">
            <span class="text-[11px] font-bold tracking-wider text-purple-300 uppercase">Ringkasan Laporan Keuangan</span>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">Kas & Bank</div><div class="text-sm font-bold mt-1 text-emerald-300">Rp {{ number_format($bankBalance, 0, ',', '.') }}</div></div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">Piutang (AR)</div><div class="text-sm font-bold mt-1 text-blue-300">Rp {{ number_format($arBalance, 0, ',', '.') }}</div></div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">Utang (AP)</div><div class="text-sm font-bold mt-1 text-rose-300">Rp {{ number_format($apBalance, 0, ',', '.') }}</div></div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">Valuasi Stok</div><div class="text-sm font-bold mt-1">Rp {{ number_format($inventoryValuation, 0, ',', '.') }}</div></div>
        </div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div><h3 class="text-base font-bold text-gray-900">Tren Penjualan 7 Hari</h3><p class="text-xs text-gray-500">Pendapatan harian</p></div>
            </div>
            <div class="h-52 relative"><canvas id="salesChart"></canvas></div>
        </div>
        <div class="grid grid-cols-1 gap-4">
            <a href="{{ route('accounting.index', ['tab' => 'invoices']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow hover:border-purple-200 transition flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                <div><div class="font-bold text-gray-800">Customer Invoices</div><div class="text-xs text-gray-500 mt-0.5">Kelola faktur penjualan</div></div>
            </a>
            <a href="{{ route('accounting.index', ['tab' => 'bills']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow hover:border-purple-200 transition flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl"><i class="fa-solid fa-receipt"></i></div>
                <div><div class="font-bold text-gray-800">Vendor Bills</div><div class="text-xs text-gray-500 mt-0.5">Kelola tagihan vendor</div></div>
            </a>
            <a href="{{ route('accounting.index', ['tab' => 'payments']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow hover:border-purple-200 transition flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl"><i class="fa-solid fa-money-check-dollar"></i></div>
                <div><div class="font-bold text-gray-800">Register Payment</div><div class="text-xs text-gray-500 mt-0.5">Catat pembayaran masuk/keluar</div></div>
            </a>
        </div>
    </div>
    @endif

    {{-- ── CASHIER / POS DASHBOARD ──────────────────────────────────── --}}
    @if($user?->role === 'cashier')
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Penjualan Hari Ini</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-cash-register"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($salesToday, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-emerald-600 font-semibold">Total kasir hari ini</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Transaksi Hari Ini</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm"><i class="fa-solid fa-receipt"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $posOrdersToday }}</div>
            <div class="mt-2 text-xs text-blue-600 font-semibold flex gap-3">
                <span><i class="fa-solid fa-money-bill-wave text-emerald-500"></i> Rp {{ number_format($posCashToday, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Stok Tersedia</span>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm"><i class="fa-solid fa-boxes-stacked"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $totalAvailable }} unit</div>
            <div class="mt-2 text-xs text-purple-600 font-semibold">STORE-BDG</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Status Sesi</span>
                <div class="w-8 h-8 rounded-lg {{ $posSessionActive ? 'bg-emerald-50 text-emerald-600' : 'bg-gray-50 text-gray-400' }} flex items-center justify-center text-sm"><i class="fa-solid fa-circle {{ $posSessionActive ? 'text-emerald-500' : 'text-gray-300' }}"></i></div>
            </div>
            <div class="mt-3 text-base font-bold {{ $posSessionActive ? 'text-emerald-700' : 'text-gray-500' }}">
                {{ $posSessionActive ? 'Sesi Aktif' : 'Tidak Ada Sesi' }}
            </div>
            <div class="mt-2 text-xs text-gray-500">{{ $posSessionActive ? $posSessionActive->session_id : 'Buka sesi baru' }}</div>
        </div>
    </div>

    {{-- POS Quick Actions --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <a href="{{ route('pos.index') }}" class="bg-gradient-to-r from-[#4B2879] to-[#7c3aed] p-6 rounded-2xl shadow-lg hover:shadow-xl transition flex items-center gap-5">
            <div class="w-14 h-14 rounded-2xl bg-white/15 flex items-center justify-center text-white text-2xl"><i class="fa-solid fa-cash-register"></i></div>
            <div>
                <div class="font-black text-white text-lg">Buka POS</div>
                <div class="text-purple-200 text-xs mt-0.5">Mulai transaksi kasir</div>
            </div>
        </a>
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-5">
            <div class="w-14 h-14 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl"><i class="fa-solid fa-credit-card"></i></div>
            <div class="flex-1">
                <div class="font-bold text-gray-800 text-base">Metode Pembayaran Hari Ini</div>
                <div class="mt-2 space-y-1">
                    <div class="flex justify-between text-xs">
                        <span class="text-gray-500">Cash</span>
                        <span class="font-bold text-emerald-700">Rp {{ number_format($posCashToday, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-gray-500">Bank/Transfer</span>
                        <span class="font-bold text-blue-700">Rp {{ number_format($posBankToday, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat Transaksi POS --}}
    <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-purple-600"></i> Riwayat Transaksi POS
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">20 transaksi terakhir dari semua sesi</p>
            </div>
            <a href="{{ route('pos.index') }}" class="text-xs text-purple-700 font-semibold hover:underline">Buka POS →</a>
        </div>
        @if($posOrdersAll->isEmpty())
        <div class="py-10 text-center text-gray-400">
            <i class="fa-solid fa-receipt text-3xl text-gray-200 mb-2 block"></i>
            Belum ada transaksi POS.
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-y border-gray-100">
                    <tr>
                        <th class="py-2.5 px-4">No. Struk</th>
                        <th class="py-2.5 px-4">Waktu</th>
                        <th class="py-2.5 px-4">Item</th>
                        <th class="py-2.5 px-4">Produk</th>
                        <th class="py-2.5 px-4">Pembayaran</th>
                        <th class="py-2.5 px-4 text-right">Total</th>
                        <th class="py-2.5 px-4 text-right">Kembalian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($posOrdersAll as $posOrder)
                    <tr class="hover:bg-purple-50/30 transition">
                        <td class="py-3 px-4 font-mono font-bold text-purple-800 text-[11px]">{{ $posOrder->order_number }}</td>
                        <td class="py-3 px-4 text-gray-500 text-[11px] whitespace-nowrap">
                            {{ $posOrder->created_at->format('d/m/Y') }}<br>
                            <span class="text-gray-400">{{ $posOrder->created_at->format('H:i:s') }}</span>
                        </td>
                        <td class="py-3 px-4 text-center font-bold text-gray-700">{{ $posOrder->lines->count() }}</td>
                        <td class="py-3 px-4 text-gray-600 text-[11px]">
                            @foreach($posOrder->lines->take(2) as $line)
                                <div class="truncate max-w-[160px]">
                                    {{ $line->product?->name ?? $line->variant_sku }}
                                    <span class="text-gray-400">×{{ $line->qty }}</span>
                                </div>
                            @endforeach
                            @if($posOrder->lines->count() > 2)
                                <span class="text-purple-500 text-[10px]">+{{ $posOrder->lines->count() - 2 }} lainnya</span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                                {{ $posOrder->payment_method === 'Cash' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                                {{ $posOrder->payment_method }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right font-bold text-gray-900">Rp {{ number_format($posOrder->total_amount, 0, ',', '.') }}</td>
                        <td class="py-3 px-4 text-right text-emerald-600 font-semibold">Rp {{ number_format($posOrder->change_amount, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-purple-50 border-t-2 border-purple-200">
                    <tr>
                        <td colspan="5" class="py-2.5 px-4 text-xs font-bold text-purple-800">Total Hari Ini ({{ $posOrdersToday }} transaksi)</td>
                        <td class="py-2.5 px-4 text-right text-sm font-black text-purple-900">Rp {{ number_format($salesToday, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @endif
    </div>
    @endif

    @endif {{-- end operational roles --}}

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('salesChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createLinearGradient(0, 0, 0, 250);
    gradient.addColorStop(0, 'rgba(126, 75, 191, 0.35)');
    gradient.addColorStop(1, 'rgba(126, 75, 191, 0.0)');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @json($chartDates),
            datasets: [{
                label: 'Penjualan (Juta Rp)',
                data: @json($chartValues),
                borderColor: '#7E4BBF', borderWidth: 2.5, backgroundColor: gradient,
                fill: true, tension: 0.4,
                pointBackgroundColor: '#5E3496', pointBorderColor: '#FFFFFF',
                pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => 'Rp ' + (ctx.parsed.y * 1000000).toLocaleString('id-ID') } }
            },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 10 }, color: '#94A3B8' } },
                y: { grid: { color: '#F1F5F9' }, ticks: { font: { size: 10 }, color: '#94A3B8', callback: v => v + ' Jt' } }
            }
        }
    });
});
</script>
@endpush

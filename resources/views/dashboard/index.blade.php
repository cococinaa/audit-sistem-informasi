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
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-blue-600"></i> Audit Log — Aktivitas Pengguna
                </h3>
                <p class="text-xs text-gray-500">Login/logout, akses halaman, percobaan login gagal, perubahan status</p>
            </div>
        </div>
        @include('dashboard.partials.audit-log-table', ['logs' => $recentLogs])
    </div>

    {{-- Audit Trail Table --}}
    <div class="bg-white p-6 rounded-2xl border border-amber-100 shadow-sm border-l-4 border-l-amber-400">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-magnifying-glass-chart text-amber-600"></i> Audit Trail — Jejak Rekam Data Krusial
                </h3>
                <p class="text-xs text-gray-500">Perubahan harga, penghapusan transaksi, penyesuaian stok manual — lengkap dengan data <span class="font-bold text-red-600">Before</span> & <span class="font-bold text-emerald-600">After</span></p>
            </div>
            <span class="text-[10px] bg-amber-50 text-amber-700 border border-amber-200 px-2 py-1 rounded font-bold uppercase">Auditor Only</span>
        </div>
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
                            <th class="py-2.5 px-3">Modul / Record</th>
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
                                {{ $trail->module }}<br>
                                <span class="text-[10px] text-gray-400">{{ $trail->record_type }} #{{ $trail->record_id }}</span>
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

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @if($user?->isSales() || $user?->isCashier())
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Penjualan Hari Ini</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm"><i class="fa-solid fa-chart-line"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($salesToday, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-emerald-600 font-semibold flex items-center gap-1"><i class="fa-solid fa-arrow-up text-[10px]"></i> + 12% dari kemarin</div>
        </div>
        @endif

        @if($user?->isSales())
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Pesanan Baru</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-bag-shopping"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $newOrdersCount }}</div>
            <div class="mt-2 text-xs text-emerald-600 font-semibold flex items-center gap-1"><i class="fa-solid fa-arrow-up text-[10px]"></i> + 33% dari kemarin</div>
        </div>
        @endif

        @if(in_array($user?->role, ['warehouse', 'procurement']))
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Stok Menipis</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm"><i class="fa-solid fa-triangle-exclamation"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">{{ $lowStockCount }}</div>
            <div class="mt-2 text-xs text-amber-600 font-semibold flex items-center gap-1"><i class="fa-solid fa-clock-rotate-left text-[10px]"></i> Perlu restock</div>
        </div>
        @endif

        @if($user?->role === 'finance')
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Tagihan Tertunda</span>
                <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            </div>
            <div class="mt-3 text-xl font-bold text-gray-900">Rp {{ number_format($pendingInvoicesSum, 0, ',', '.') }}</div>
            <div class="mt-2 text-xs text-rose-600 font-semibold flex items-center gap-1"><i class="fa-solid fa-receipt text-[10px]"></i> {{ $pendingInvoicesCount }} invoice</div>
        </div>
        @endif
    </div>

    @if(in_array($user?->role, ['warehouse', 'finance', 'procurement']))
    <div class="bg-gradient-to-r from-purple-900 via-[#3B234A] to-purple-900 text-white p-5 rounded-2xl shadow-sm">
        <div class="mb-3 pb-2 border-b border-white/10">
            <span class="text-[11px] font-bold tracking-wider text-purple-300 uppercase">Kontrol Baseline Operasi & Keuangan</span>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3 text-xs">
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">On Hand</div><div class="text-lg font-bold mt-1">{{ $totalOnHand }} <span class="text-[10px] font-normal text-purple-300">unit</span></div></div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">Reserved</div><div class="text-lg font-bold mt-1 text-amber-300">{{ $totalReserved }} <span class="text-[10px] font-normal text-purple-300">unit</span></div></div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">Available</div><div class="text-lg font-bold mt-1 text-emerald-300">{{ $totalAvailable }} <span class="text-[10px] font-normal text-purple-300">unit</span></div></div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">Valuasi Stok</div><div class="text-sm font-bold mt-1">Rp {{ number_format($inventoryValuation, 0, ',', '.') }}</div></div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">Piutang (AR)</div><div class="text-sm font-bold mt-1 text-blue-300">Rp {{ number_format($arBalance, 0, ',', '.') }}</div></div>
            <div class="bg-white/5 p-3 rounded-xl border border-white/10"><div class="text-purple-300 text-[11px]">Utang (AP)</div><div class="text-sm font-bold mt-1 text-rose-300">Rp {{ number_format($apBalance, 0, ',', '.') }}</div></div>
        </div>
    </div>
    @endif

    @if(in_array($user?->role, ['sales', 'finance', 'warehouse', 'procurement']))
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @if(in_array($user?->role, ['sales', 'finance']))
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div><h3 class="text-base font-bold text-gray-900">Penjualan 7 Hari Terakhir</h3><p class="text-xs text-gray-500">Tren pendapatan harian butik & B2B</p></div>
                <span class="text-xs bg-purple-50 text-purple-700 px-2.5 py-1 rounded-lg font-semibold border border-purple-200">Oktober 2026</span>
            </div>
            <div class="h-64 relative"><canvas id="salesChart"></canvas></div>
        </div>
        @endif

        @if(in_array($user?->role, ['sales', 'warehouse', 'procurement']))
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-gray-900">Produk Terlaris</h3>
                    <a href="{{ route('inventory.index') }}" class="text-xs text-purple-700 hover:underline font-semibold">Semua</a>
                </div>
                <div class="divide-y divide-gray-50 space-y-3">
                    @foreach($topProducts as $item)
                    <div class="pt-3 first:pt-0 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-700 flex items-center justify-center font-bold text-xs flex-shrink-0 border border-purple-100"><i class="fa-solid fa-shirt"></i></div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-gray-800 truncate">{{ $item['name'] }}</div>
                                <div class="text-[10px] text-gray-400 font-mono">{{ $item['sku'] }} · Rp {{ number_format($item['price'], 0, ',', '.') }}</div>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-purple-800 bg-purple-50 px-2 py-1 rounded-lg flex-shrink-0">{{ $item['sales'] }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="mt-6 pt-4 border-t border-gray-100">
                <a href="{{ route('pos.index') }}" class="w-full py-2.5 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl text-xs font-semibold flex items-center justify-center gap-2 shadow-sm transition">
                    <i class="fa-solid fa-cash-register"></i> Buka Point of Sale
                </a>
            </div>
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

@extends('layouts.app')

@section('title', 'Persediaan (Inventory)')

@section('content')
<div class="space-y-6">

    <!-- Top Header matching Screen 5 -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 tracking-tight">Persediaan</h2>
            <p class="text-xs text-gray-500">Kelola master varian SKU, saldo stok multi-lokasi, transfer internal, dan karantina</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="document.getElementById('modalTransfer').classList.remove('hidden')" class="px-3.5 py-2 bg-purple-50 text-purple-700 hover:bg-purple-100 border border-purple-200 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-solid fa-arrows-left-right"></i> Transfer Antar Lokasi (S-17)
            </button>
            <button onclick="document.getElementById('modalNewProduct').classList.remove('hidden')" class="px-4 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl text-xs font-semibold flex items-center gap-2 shadow-sm transition">
                <i class="fa-solid fa-plus"></i> Produk Baru
            </button>
        </div>
    </div>

    {{-- Banner stok menipis sudah ditangani oleh notifikasi global (lonceng) di top bar --}}

    <!-- Tabs matching Screen 5 -->
    <div class="border-b border-gray-200">
        <nav class="flex gap-6 -mb-px text-xs font-semibold overflow-x-auto">
            <a href="{{ route('inventory.index', ['tab' => 'products']) }}" class="pb-3 border-b-2 whitespace-nowrap {{ $tab === 'products' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Produk & Varian (S-03)
            </a>
            <a href="{{ route('inventory.index', ['tab' => 'stocks']) }}" class="pb-3 border-b-2 whitespace-nowrap {{ $tab === 'stocks' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Stok Lokasi & Reservasi (S-06)
            </a>
            <a href="{{ route('inventory.index', ['tab' => 'transfers']) }}" class="pb-3 border-b-2 whitespace-nowrap {{ $tab === 'transfers' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Transfer Internal (S-17)
            </a>
            <a href="{{ route('inventory.index', ['tab' => 'deliveries']) }}" class="pb-3 border-b-2 whitespace-nowrap {{ $tab === 'deliveries' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Pengiriman & Backorder (S-07)
            </a>
            <a href="{{ route('inventory.index', ['tab' => 'receipts']) }}" class="pb-3 border-b-2 whitespace-nowrap {{ $tab === 'receipts' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Penerimaan & QC (S-09)
            </a>
        </nav>
    </div>

    @if($tab === 'products')
        <!-- Search and Filter Bar matching Screen 5 -->
        <div class="flex items-center justify-between gap-3 bg-white p-3.5 rounded-xl border border-gray-100 shadow-sm">
            <form method="GET" action="{{ route('inventory.index') }}" class="flex-1 max-w-md relative">
                <input type="hidden" name="tab" value="products">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari SKU, nama produk..."
                       class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-purple-400 focus:bg-white transition">
            </form>
            <div class="flex items-center gap-2">
                <button class="p-2 border border-gray-200 rounded-lg text-gray-500 hover:bg-gray-50 text-xs" title="Filter Kategori">
                    <i class="fa-solid fa-filter"></i>
                </button>
            </div>
        </div>

        <!-- Products Table matching Screen 5 exactly -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-3 px-4">SKU</th>
                            <th class="py-3 px-4">Nama Produk</th>
                            <th class="py-3 px-4">Kategori</th>
                            <th class="py-3 px-4 text-center">Ukuran / Warna</th>
                            <th class="py-3 px-4 text-right">Harga Jual</th>
                            <th class="py-3 px-4 text-right">Standar Biaya</th>
                            <th class="py-3 px-4 text-center">WH-JKT</th>
                            <th class="py-3 px-4 text-center">STORE-BDG</th>
                            <th class="py-3 px-4 text-center font-bold">Total Stok <span class="text-purple-400">↑</span></th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($products as $p)
                            @php $lowStock = $p->total_stock <= 5; @endphp
                            <tr class="hover:bg-purple-50/20 transition {{ $lowStock ? 'bg-red-50/40' : '' }}">
                                <td class="py-3 px-4 font-mono font-bold text-purple-900">{{ $p->variant_sku }}</td>
                                <td class="py-3 px-4 font-semibold text-gray-900">{{ $p->name }}</td>
                                <td class="py-3 px-4"><span class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[10px] font-semibold">{{ $p->category }}</span></td>
                                <td class="py-3 px-4 text-center font-mono text-gray-500">{{ $p->size }} / {{ $p->color }}</td>
                                <td class="py-3 px-4 text-right font-mono font-semibold">Rp {{ number_format($p->sales_price_idr, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-right font-mono text-gray-500">Rp {{ number_format($p->cost_idr, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-center font-mono {{ $p->wh_stock <= 5 ? 'text-red-600 font-bold' : '' }}">{{ $p->wh_stock }}</td>
                                <td class="py-3 px-4 text-center font-mono {{ $p->store_stock <= 5 ? 'text-red-600 font-bold' : '' }}">{{ $p->store_stock }}</td>
                                <td class="py-3 px-4 text-center font-bold font-mono {{ $lowStock ? 'text-red-600 bg-red-100/60' : 'text-purple-800 bg-purple-50/50' }}">
                                    {{ $p->total_stock }}
                                    @if($lowStock)
                                        <span class="ml-1 text-[9px] bg-red-100 text-red-600 px-1 py-0.5 rounded font-bold">LOW</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <button class="p-1 text-gray-400 hover:text-purple-700"><i class="fa-solid fa-ellipsis"></i></button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-8 text-center text-gray-400">Tidak ada produk ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($tab === 'stocks')
        <!-- Stok Lokasi & Reservasi (S-06, F-07) -->
        <div class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- WH-JKT Card -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-800">Gudang Pusat (WH-JKT)</span>
                        <span class="text-[10px] bg-blue-50 text-blue-700 px-2 py-0.5 rounded font-bold">Utama</span>
                    </div>
                    <div class="text-2xl font-black text-gray-900">
                        {{ $stocks->where('location_code', 'WH-JKT')->sum('on_hand') }} <span class="text-xs font-normal text-gray-500">unit On Hand</span>
                    </div>
                    <div class="text-xs text-gray-500 flex justify-between pt-2 border-t border-gray-50">
                        <span>Reserved: <strong class="text-amber-600">{{ $stocks->where('location_code', 'WH-JKT')->sum('reserved') }}</strong></span>
                        <span>Available: <strong class="text-emerald-600">{{ $stocks->where('location_code', 'WH-JKT')->sum(fn($s) => $s->available) }}</strong></span>
                    </div>
                </div>

                <!-- STORE-BDG Card -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-800">Butik Rona (STORE-BDG)</span>
                        <span class="text-[10px] bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded font-bold">POS Kasir</span>
                    </div>
                    <div class="text-2xl font-black text-gray-900">
                        {{ $stocks->where('location_code', 'STORE-BDG')->sum('on_hand') }} <span class="text-xs font-normal text-gray-500">unit On Hand</span>
                    </div>
                    <div class="text-xs text-gray-500 flex justify-between pt-2 border-t border-gray-50">
                        <span>Reserved: <strong class="text-amber-600">0</strong></span>
                        <span>Available: <strong class="text-emerald-600">{{ $stocks->where('location_code', 'STORE-BDG')->sum('on_hand') }}</strong></span>
                    </div>
                </div>

                <!-- QC-HOLD Card -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-800">Area Karantina (QC-HOLD)</span>
                        <span class="text-[10px] bg-red-50 text-red-700 px-2 py-0.5 rounded font-bold">Non-Sellable (SR-18)</span>
                    </div>
                    <div class="text-2xl font-black text-gray-900">
                        {{ $stocks->where('location_code', 'QC-HOLD')->sum('on_hand') }} <span class="text-xs font-normal text-gray-500">unit Cacat/Reject</span>
                    </div>
                    <div class="text-xs text-gray-500 pt-2 border-t border-gray-50">
                        <span class="text-[11px] text-red-600">Tidak menambah kuantitas Available jual</span>
                    </div>
                </div>
            </div>

            <!-- Detail Stock Table -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Rincian Stok per SKU & Lokasi (S-06)</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Diurutkan dari stok terendah. <span class="text-red-500 font-semibold">Merah = stok ≤ 5 unit (perlu restock).</span></p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                            <tr>
                                <th class="py-2.5 px-3">Variant SKU</th>
                                <th class="py-2.5 px-3">Nama Produk</th>
                                <th class="py-2.5 px-3">Lokasi</th>
                                <th class="py-2.5 px-3 text-center">
                                    On Hand
                                    <span class="ml-1 text-purple-500">↑</span>
                                </th>
                                <th class="py-2.5 px-3 text-center">Reserved (SR-10)</th>
                                <th class="py-2.5 px-3 text-center font-bold">Available (SR-04)</th>
                                <th class="py-2.5 px-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($stocks as $stock)
                                @php $lowStock = $stock->on_hand <= 5; @endphp
                                <tr class="{{ $lowStock ? 'bg-red-50/40' : 'hover:bg-purple-50/20' }} transition">
                                    <td class="py-2.5 px-3 font-mono font-bold text-purple-900">{{ $stock->variant_sku }}</td>
                                    <td class="py-2.5 px-3 text-gray-800">{{ $stock->product?->name }}</td>
                                    <td class="py-2.5 px-3 font-mono font-semibold text-gray-600">{{ $stock->location_code }}</td>
                                    <td class="py-2.5 px-3 text-center font-mono font-bold {{ $lowStock ? 'text-red-600' : 'text-gray-800' }}">
                                        {{ $stock->on_hand }}
                                        @if($lowStock)
                                            <span class="ml-1 text-[9px] bg-red-100 text-red-600 px-1 py-0.5 rounded font-bold">LOW</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-mono text-amber-600">{{ $stock->reserved }}</td>
                                    <td class="py-2.5 px-3 text-center font-mono font-bold {{ $stock->available <= 2 ? 'text-red-600' : 'text-emerald-700' }}">
                                        {{ $stock->available }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <button
                                            onclick="openEditStock('{{ $stock->variant_sku }}', '{{ $stock->location_code }}', {{ $stock->on_hand }})"
                                            class="px-2.5 py-1 bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 rounded-lg text-[10px] font-semibold transition">
                                            <i class="fa-solid fa-pen-to-square mr-1"></i>Edit Stok
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    @elseif($tab === 'transfers')
        <!-- Transfer Internal Table (S-17, F-19) -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Riwayat Transfer Antar Lokasi (S-17)</h3>
                    <p class="text-xs text-gray-500">Memindahkan kuantitas & nilai biaya standar; total unit dan valuasi perusahaan tetap konstan (SR-14)</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-2.5 px-3">No. Transfer</th>
                            <th class="py-2.5 px-3">SKU Produk</th>
                            <th class="py-2.5 px-3">Lokasi Asal</th>
                            <th class="py-2.5 px-3">Lokasi Tujuan</th>
                            <th class="py-2.5 px-3 text-center">Kuantitas</th>
                            <th class="py-2.5 px-3 text-right">Biaya Standar</th>
                            <th class="py-2.5 px-3 text-right">Total Nilai</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($transfers as $t)
                            <tr>
                                <td class="py-3 px-3 font-mono font-bold text-purple-900">{{ $t->transfer_number }}</td>
                                <td class="py-3 px-3 font-semibold">{{ $t->variant_sku }}</td>
                                <td class="py-3 px-3 font-mono text-gray-600">{{ $t->source_location_code }}</td>
                                <td class="py-3 px-3 font-mono text-gray-600">{{ $t->target_location_code }}</td>
                                <td class="py-3 px-3 text-center font-bold">{{ $t->qty }} pcs</td>
                                <td class="py-3 px-3 text-right font-mono">Rp {{ number_format($t->standard_cost, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-bold font-mono text-gray-900">Rp {{ number_format($t->total_value, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">{{ $t->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-6 text-center text-gray-400">Belum ada transfer internal.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($tab === 'deliveries')
        <!-- Delivery Orders & Backorders (S-07, F-08, F-14) -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Delivery Orders & Backorders (S-07)</h3>
                <p class="text-xs text-gray-500">Pengiriman parsial membentuk Backorder dan mengakui HPP otomatis (F-08, F-14)</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-2.5 px-3">No. DO</th>
                            <th class="py-2.5 px-3">Sales Order</th>
                            <th class="py-2.5 px-3">Pelanggan</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Tipe</th>
                            <th class="py-2.5 px-3 text-center">Permintaan (Demand)</th>
                            <th class="py-2.5 px-3 text-center">Terkirim (Done)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($deliveryOrders as $do)
                            <tr>
                                <td class="py-3 px-3 font-mono font-bold text-purple-900">{{ $do->do_number }}</td>
                                <td class="py-3 px-3 font-mono text-gray-600">{{ $do->salesOrder?->order_number }}</td>
                                <td class="py-3 px-3 font-semibold">{{ $do->salesOrder?->customer?->name }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $do->status === 'Done' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $do->status }}
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    @if($do->is_backorder)
                                        <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-bold border border-blue-200">
                                            <i class="fa-solid fa-clock-rotate-left mr-1"></i> Backorder
                                        </span>
                                    @else
                                        <span class="text-gray-500 text-[10px]">Normal</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center font-bold">{{ $do->lines->sum('demand_qty') }}</td>
                                <td class="py-3 px-3 text-center font-bold text-emerald-700">{{ $do->lines->sum('done_qty') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-gray-400">Belum ada pengiriman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($tab === 'receipts')
        <!-- Stock Receipts & Quality Acceptance (S-09, F-12, SR-18) -->

        {{-- Panel PO Siap Diterima — hanya untuk Warehouse --}}
        @if($confirmedPos->count() > 0)
        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-5 space-y-3">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-truck-ramp-box text-blue-600 text-base"></i>
                <div>
                    <div class="text-sm font-bold text-blue-900">{{ $confirmedPos->count() }} Purchase Order Menunggu Penerimaan Barang</div>
                    <div class="text-[10px] text-blue-700">PO sudah disetujui Finance — klik "Terima Barang" untuk input QC</div>
                </div>
            </div>
            <div class="space-y-2">
                @foreach($confirmedPos as $po)
                <div class="flex items-center justify-between bg-white p-3 rounded-xl border border-blue-100 text-xs">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center text-sm flex-shrink-0">
                            <i class="fa-solid fa-box-open"></i>
                        </div>
                        <div>
                            <div class="font-bold text-gray-900 font-mono">{{ $po->po_number }}</div>
                            <div class="text-[10px] text-gray-500">
                                {{ $po->vendor?->name }} ·
                                {{ $po->lines->sum('qty') }} item ·
                                Rp {{ number_format($po->total_amount, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                    <button onclick="openReceiveModal({{ $po->id }}, '{{ $po->po_number }}')"
                            class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-[10px] font-bold transition flex-shrink-0">
                        <i class="fa-solid fa-box-open mr-1"></i> Terima Barang & QC
                    </button>
                </div>
                @endforeach
            </div>
        </div>
        @else
        <div class="flex items-center gap-3 p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-xs text-emerald-800">
            <i class="fa-solid fa-check-circle text-emerald-500"></i>
            Tidak ada PO yang menunggu penerimaan barang saat ini.
        </div>
        @endif

        {{-- Riwayat Penerimaan --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Riwayat Penerimaan & QC (S-09)</h3>
                <p class="text-xs text-gray-500">Pemisahan fisik, diterima baik (Accepted), dan cacat ke QC-HOLD (SR-18)</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-2.5 px-3">No. Receipt</th>
                            <th class="py-2.5 px-3">PO Asal</th>
                            <th class="py-2.5 px-3">Pemasok</th>
                            <th class="py-2.5 px-3 text-center">Diterima Fisik</th>
                            <th class="py-2.5 px-3 text-center">Diterima Baik (Accepted)</th>
                            <th class="py-2.5 px-3 text-center">Cacat (Rejected / QC-HOLD)</th>
                            <th class="py-2.5 px-3 text-right">Nilai Diterima Baik</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($receipts as $rc)
                            <tr>
                                <td class="py-3 px-3 font-mono font-bold text-purple-900">{{ $rc->receipt_number }}</td>
                                <td class="py-3 px-3 font-mono text-gray-600">{{ $rc->purchaseOrder?->po_number }}</td>
                                <td class="py-3 px-3 font-semibold">{{ $rc->purchaseOrder?->vendor?->name }}</td>
                                <td class="py-3 px-3 text-center font-bold">{{ $rc->physically_received_total }}</td>
                                <td class="py-3 px-3 text-center font-bold text-emerald-700">{{ $rc->accepted_qty_total }}</td>
                                <td class="py-3 px-3 text-center font-bold text-red-600">{{ $rc->rejected_qty_total }}</td>
                                <td class="py-3 px-3 text-right font-mono font-bold text-gray-900">Rp {{ number_format($rc->accepted_value, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">{{ $rc->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-6 text-center text-gray-400">Belum ada penerimaan barang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<!-- Modal Terima Barang & QC (dipanggil dari tab Penerimaan) -->
<div id="modalReceiveStockInventory" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">
                <i class="fa-solid fa-box-open text-blue-600 mr-2"></i>
                Terima Barang & QC — <span id="modalReceivePoNumber" class="font-mono text-purple-900"></span>
            </h3>
            <button onclick="document.getElementById('modalReceiveStockInventory').classList.add('hidden')"
                    class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="p-3 bg-blue-50 text-blue-900 rounded-xl border border-blue-200 text-xs">
            <strong>SR-18:</strong> Accepted Qty masuk stok WH-JKT. Rejected Qty masuk QC-HOLD (karantina, tidak dijual).
            Accepted + Rejected <strong>tidak boleh melebihi</strong> fisik yang diterima.
        </div>

        <form method="POST" action="{{ route('inventory.receive') }}" class="space-y-4 text-xs" id="formReceiveStock">
            @csrf
            <input type="hidden" name="purchase_order_id" id="receivePoId">
            <div id="receiveLinesContainer" class="space-y-3">
                {{-- Diisi oleh JS --}}
                <div class="text-center text-gray-400 py-4">
                    <i class="fa-solid fa-spinner fa-spin mr-1"></i> Memuat data PO...
                </div>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button"
                        onclick="document.getElementById('modalReceiveStockInventory').classList.add('hidden')"
                        class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold text-xs">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-semibold text-xs shadow">
                    <i class="fa-solid fa-check mr-1"></i> Validasi Penerimaan & QC
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Transfer Antar Lokasi (S-17, SR-14) -->
<div id="modalTransfer" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Transfer Antar Lokasi (S-17)</h3>
            <button onclick="document.getElementById('modalTransfer').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('inventory.transfer') }}" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Produk (Variant SKU)</label>
                <select name="variant_sku" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                    @foreach($products as $p)
                        <option value="{{ $p->variant_sku }}">{{ $p->variant_sku }} - {{ $p->name }} (Cost: Rp {{ number_format($p->cost_idr, 0, ',', '.') }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Lokasi Asal (Source)</label>
                    <select name="source_location_code" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                        <option value="WH-JKT" selected>WH-JKT (Gudang Pusat)</option>
                        <option value="STORE-BDG">STORE-BDG (Butik Rona)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Lokasi Tujuan (Target)</label>
                    <select name="target_location_code" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                        <option value="STORE-BDG" selected>STORE-BDG (Butik Rona)</option>
                        <option value="WH-JKT">WH-JKT (Gudang Pusat)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Kuantitas Transfer (pcs)</label>
                <input type="number" name="qty" value="2" min="1" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                <span class="text-[10px] text-gray-400">Validasi ketat: Stok asal tidak boleh menjadi negatif (SR-04, SR-14).</span>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalTransfer').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl font-semibold shadow">
                    Kirim Transfer
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Create Product (SR-13) -->
<div id="modalNewProduct" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Tambah Varian Produk Baru (S-03)</h3>
            <button onclick="document.getElementById('modalNewProduct').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('inventory.product-store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Variant SKU (Unik - SR-13)</label>
                <input type="text" name="variant_sku" placeholder="Misal: KTS-BLK-XL" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg font-mono">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Nama Produk</label>
                <input type="text" name="name" placeholder="Misal: Kaos Basic" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Ukuran (Size)</label>
                    <input type="text" name="size" placeholder="S / M / L / XL" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Warna (Color)</label>
                    <input type="text" name="color" placeholder="Hitam / Putih / Navy" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Harga Jual (Rp)</label>
                    <input type="number" name="sales_price_idr" placeholder="150000" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Standar Biaya (Rp)</label>
                    <input type="number" name="cost_idr" placeholder="75000" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                </div>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalNewProduct').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl font-semibold shadow">
                    Simpan Produk
                </button>
            </div>
        </form>
    </div>
</div>
<!-- Modal Edit Stok -->
<div id="modalEditStock" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Edit Stok Manual</h3>
            <button onclick="document.getElementById('modalEditStock').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('inventory.stock-update') }}" class="space-y-4 text-xs" id="formEditStock">
            @csrf
            <input type="hidden" name="variant_sku" id="editStockSku">
            <input type="hidden" name="location_code" id="editStockLocation">
            <input type="hidden" name="action" id="editStockAction" value="add">
            <input type="hidden" name="qty" id="editStockQty" value="0">

            <div class="bg-gray-50 rounded-xl p-3 text-xs space-y-1">
                <div class="flex justify-between">
                    <span class="text-gray-500">SKU:</span>
                    <span id="editStockSkuLabel" class="font-mono font-bold text-purple-900"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Lokasi:</span>
                    <span id="editStockLocationLabel" class="font-mono font-semibold"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Stok saat ini:</span>
                    <span id="editStockCurrentLabel" class="font-bold text-gray-800"></span>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Stok Baru</label>
                <input type="number" id="editStockNewQty" min="0" required
                    class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg font-mono text-sm focus:outline-none focus:ring-2 focus:ring-purple-400 transition"
                    oninput="detectStockAction(this.value)">
                <p class="text-[10px] text-gray-400 mt-1">Masukkan jumlah stok yang diinginkan. Sistem otomatis mendeteksi tambah/kurang.</p>
            </div>

            <!-- Preview otomatis -->
            <div id="stockActionPreview" class="hidden rounded-xl p-3 text-xs font-semibold flex items-center gap-2 transition">
                <i id="stockActionIcon" class="fa-solid fa-plus"></i>
                <span id="stockActionText"></span>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Alasan / Keterangan <span class="text-gray-400 font-normal">(opsional)</span></label>
                <input type="text" name="reason" placeholder="Misal: Koreksi stock opname, barang rusak, dll."
                    class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400 transition">
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalEditStock').classList.add('hidden')"
                    class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold text-xs">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl font-semibold shadow text-xs">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let currentStockQty = 0;

// Data PO lines untuk modal penerimaan
const confirmedPoData = {!! json_encode($confirmedPoJson ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

function openReceiveModal(poId, poNumber) {
    // Set header — cast ke Number untuk hindari type mismatch (JSON int vs JS Number)
    const poIdNum = Number(poId);
    document.getElementById('receivePoId').value = poIdNum;
    document.getElementById('modalReceivePoNumber').textContent = poNumber;

    // Find PO data
    const po = confirmedPoData.find(p => Number(p.id) === poIdNum);
    const container = document.getElementById('receiveLinesContainer');

    if (!po) {
        container.innerHTML = '<div class="text-center text-red-400 py-4 text-xs"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Data PO tidak ditemukan. Muat ulang halaman.</div>';
        document.getElementById('modalReceiveStockInventory').classList.remove('hidden');
        return;
    }

    if (!po.lines || po.lines.length === 0) {
        container.innerHTML = '<div class="text-center text-gray-400 py-4 text-xs">Semua baris sudah diterima.</div>';
    } else {
        let html = '';
        po.lines.forEach((line, idx) => {
            const remaining = line.qty - line.received;
            html += `
                <input type="hidden" name="lines[${idx}][purchase_order_line_id]" value="${line.id}">
                <div class="bg-gray-50 p-3.5 rounded-xl border border-gray-200 space-y-3 text-xs">
                    <div class="font-bold text-gray-800">
                        <span class="text-purple-900 font-mono">${line.variant_sku}</span> — ${line.name}
                        <span class="text-gray-400 font-normal ml-1">(Sisa dipesan: ${remaining} pcs)</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-[10px] text-gray-500 font-semibold mb-1">Diterima Fisik</label>
                            <input type="number" name="lines[${idx}][physical_received_qty]"
                                   value="${remaining}" min="1" max="${remaining}" required
                                   class="w-full p-1.5 bg-white border border-gray-200 rounded text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] text-emerald-700 font-semibold mb-1">Accepted (Layak Jual)</label>
                            <input type="number" name="lines[${idx}][accepted_qty]"
                                   value="${remaining}" min="0" max="${remaining}" required
                                   class="w-full p-1.5 bg-white border border-emerald-300 rounded text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] text-red-700 font-semibold mb-1">Rejected (QC-HOLD)</label>
                            <input type="number" name="lines[${idx}][rejected_qty]"
                                   value="0" min="0" max="${remaining}"
                                   class="w-full p-1.5 bg-white border border-red-300 rounded text-xs font-mono">
                        </div>
                    </div>
                </div>
            `;
        });
        container.innerHTML = html;
    }

    document.getElementById('modalReceiveStockInventory').classList.remove('hidden');
}

function openEditStock(sku, location, currentQty) {
    currentStockQty = parseInt(currentQty);
    document.getElementById('editStockSku').value = sku;
    document.getElementById('editStockLocation').value = location;
    document.getElementById('editStockSkuLabel').textContent = sku;
    document.getElementById('editStockLocationLabel').textContent = location;
    document.getElementById('editStockCurrentLabel').textContent = currentQty + ' pcs';
    document.getElementById('editStockNewQty').value = currentQty;
    document.getElementById('stockActionPreview').classList.add('hidden');
    document.getElementById('modalEditStock').classList.remove('hidden');
    setTimeout(() => { document.getElementById('editStockNewQty').select(); }, 100);
}

function detectStockAction(newVal) {
    const newQty = parseInt(newVal);
    const preview = document.getElementById('stockActionPreview');
    const icon = document.getElementById('stockActionIcon');
    const text = document.getElementById('stockActionText');
    const actionInput = document.getElementById('editStockAction');
    const qtyInput = document.getElementById('editStockQty');

    if (isNaN(newQty) || newVal === '') {
        preview.classList.add('hidden');
        return;
    }

    const diff = newQty - currentStockQty;
    preview.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-700', 'bg-red-50', 'text-red-700', 'bg-gray-100', 'text-gray-500');

    if (diff > 0) {
        actionInput.value = 'add';
        qtyInput.value = diff;
        preview.classList.add('bg-emerald-50', 'text-emerald-700');
        icon.className = 'fa-solid fa-circle-plus';
        text.textContent = 'Tambah ' + diff + ' pcs  (' + currentStockQty + ' → ' + newQty + ')';
    } else if (diff < 0) {
        actionInput.value = 'subtract';
        qtyInput.value = Math.abs(diff);
        preview.classList.add('bg-red-50', 'text-red-700');
        icon.className = 'fa-solid fa-circle-minus';
        text.textContent = 'Kurangi ' + Math.abs(diff) + ' pcs  (' + currentStockQty + ' → ' + newQty + ')';
    } else {
        actionInput.value = 'add';
        qtyInput.value = 0;
        preview.classList.add('bg-gray-100', 'text-gray-500');
        icon.className = 'fa-solid fa-equals';
        text.textContent = 'Tidak ada perubahan';
    }
}

document.getElementById('formEditStock').addEventListener('submit', function(e) {
    const qty = parseInt(document.getElementById('editStockQty').value);
    if (qty === 0) {
        e.preventDefault();
        alert('Tidak ada perubahan stok untuk disimpan.');
    }
});
</script>

@endsection

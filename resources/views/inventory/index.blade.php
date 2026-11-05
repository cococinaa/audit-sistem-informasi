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
                            <th class="py-3 px-4 text-center font-bold">Total Stok</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($products as $p)
                            <tr class="hover:bg-purple-50/20 transition">
                                <td class="py-3 px-4 font-mono font-bold text-purple-900">{{ $p->variant_sku }}</td>
                                <td class="py-3 px-4 font-semibold text-gray-900">{{ $p->name }}</td>
                                <td class="py-3 px-4"><span class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[10px] font-semibold">{{ $p->category }}</span></td>
                                <td class="py-3 px-4 text-center font-mono text-gray-500">{{ $p->size }} / {{ $p->color }}</td>
                                <td class="py-3 px-4 text-right font-mono font-semibold">Rp {{ number_format($p->sales_price_idr, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-right font-mono text-gray-500">Rp {{ number_format($p->cost_idr, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-center font-mono">{{ $p->wh_stock }}</td>
                                <td class="py-3 px-4 text-center font-mono">{{ $p->store_stock }}</td>
                                <td class="py-3 px-4 text-center font-bold font-mono text-purple-800 bg-purple-50/50">{{ $p->total_stock }}</td>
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
                <h3 class="text-base font-bold text-gray-900">Rincian Stok per SKU & Lokasi (S-06)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                            <tr>
                                <th class="py-2.5 px-3">Variant SKU</th>
                                <th class="py-2.5 px-3">Nama Produk</th>
                                <th class="py-2.5 px-3">Lokasi</th>
                                <th class="py-2.5 px-3 text-center">On Hand</th>
                                <th class="py-2.5 px-3 text-center">Reserved (SR-10)</th>
                                <th class="py-2.5 px-3 text-center font-bold">Available (SR-04)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($stocks as $stock)
                                <tr>
                                    <td class="py-2.5 px-3 font-mono font-bold text-purple-900">{{ $stock->variant_sku }}</td>
                                    <td class="py-2.5 px-3 text-gray-800">{{ $stock->product?->name }}</td>
                                    <td class="py-2.5 px-3 font-mono font-semibold">{{ $stock->location_code }}</td>
                                    <td class="py-2.5 px-3 text-center font-mono">{{ $stock->on_hand }}</td>
                                    <td class="py-2.5 px-3 text-center font-mono text-amber-600">{{ $stock->reserved }}</td>
                                    <td class="py-2.5 px-3 text-center font-mono font-bold {{ $stock->available <= 2 ? 'text-red-600' : 'text-emerald-700' }}">
                                        {{ $stock->available }}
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
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Penerimaan Barang & Quality Acceptance (S-09)</h3>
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
@endsection

@extends('layouts.app')

@section('title', 'Penjualan')

@section('content')
<div class="space-y-6">

    <!-- Top Header matching Screen 3 -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 tracking-tight">Penjualan</h2>
            @if(auth()->user()?->role === 'finance')
                <p class="text-xs text-gray-500">Konfirmasi pembayaran Sales Order yang sudah dikonfirmasi</p>
            @else
                <p class="text-xs text-gray-500">Kelola alur Order to Cash: Penawaran, Order Penjualan, dan Retur</p>
            @endif
        </div>
        @if(auth()->user()?->role !== 'finance')
        <button onclick="document.getElementById('modalCreateOrder').classList.remove('hidden')" class="px-4 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl text-xs font-semibold flex items-center gap-2 shadow-sm transition">
            <i class="fa-solid fa-plus"></i> Buat Order
        </button>
        @endif
    </div>

    <!-- Tabs Navigation matching UI -->
    <div class="border-b border-gray-200">
        <nav class="flex gap-6 -mb-px text-xs font-semibold">
            <a href="{{ route('sales.index', ['tab' => 'orders']) }}" class="pb-3 border-b-2 {{ $tab === 'orders' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Order Penjualan
            </a>
            @if(auth()->user()?->role !== 'finance')
            <a href="{{ route('sales.index', ['tab' => 'quotations']) }}" class="pb-3 border-b-2 {{ $tab === 'quotations' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Penawaran (Draft/RFQ)
            </a>
            <a href="{{ route('sales.index', ['tab' => 'returns']) }}" class="pb-3 border-b-2 {{ $tab === 'returns' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Retur Penjualan
            </a>
            <a href="{{ route('sales.index', ['tab' => 'crm']) }}" class="pb-3 border-b-2 {{ $tab === 'crm' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                CRM Pipeline
            </a>
            <a href="{{ route('sales.index', ['tab' => 'customers']) }}" class="pb-3 border-b-2 {{ $tab === 'customers' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Kontak Pelanggan & Credit Limit
            </a>
            @endif
        </nav>
    </div>

    @if($tab === 'orders' || $tab === 'quotations')
        <!-- Search and Filters Bar matching Mockup -->
        <div class="flex items-center justify-between gap-3 bg-white p-3.5 rounded-xl border border-gray-100 shadow-sm">
            <form method="GET" action="{{ route('sales.index') }}" class="flex-1 max-w-md relative">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari nomor order, pelanggan..."
                       class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-purple-400 focus:bg-white transition">
            </form>
            <div class="flex items-center gap-2">
                <button class="p-2 border border-gray-200 rounded-lg text-gray-500 hover:bg-gray-50 text-xs" title="Filter">
                    <i class="fa-solid fa-filter"></i>
                </button>
            </div>
        </div>

        <!-- Orders Table matching UI Screenshot 3 -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-3 px-4">No. Order</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Pelanggan</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Total</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($orders->filter(fn($o) => $tab === 'quotations' ? $o->status === 'Draft' : $o->status !== 'Draft') as $order)
                            @php $needsPaymentConfirm = $order->status === 'Confirmed' && !$order->payment_confirmed; @endphp
                            <tr class="hover:bg-purple-50/30 transition {{ $needsPaymentConfirm && auth()->user()?->isFinance() ? 'bg-amber-50/40' : '' }}">
                                <td class="py-3 px-4 font-bold font-mono text-purple-900">
                                    <a href="{{ route('sales.show', $order->id) }}" class="hover:underline">
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td class="py-3 px-4 text-gray-500">{{ $order->order_date ? $order->order_date->format('d/m/Y') : '-' }}</td>
                                <td class="py-3 px-4 font-semibold text-gray-800">
                                    <a href="{{ route('sales.customer-show', $order->customer_id) }}" class="hover:underline text-gray-900">
                                        {{ $order->customer?->name ?? $order->customer_id }}
                                    </a>
                                </td>
                                <td class="py-3 px-4">
                                    @php
                                        $badgeClass = match(strtolower($order->status)) {
                                            'confirmed' => 'badge-confirmed',
                                            'proses', 'waiting' => 'badge-proses',
                                            'shipped' => 'badge-shipped',
                                            'done' => 'badge-done',
                                            default => 'badge-draft'
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold {{ $badgeClass }}">
                                        {{ $order->status }}
                                    </span>
                                    @if($needsPaymentConfirm)
                                        <span class="ml-1 px-1.5 py-0.5 bg-amber-100 text-amber-700 rounded text-[9px] font-bold border border-amber-200">
                                            <i class="fa-solid fa-clock text-[8px] mr-0.5"></i>
                                            {{ auth()->user()?->isFinance() ? 'Perlu Konfirmasi' : 'Menunggu Finance' }}
                                        </span>
                                    @elseif($order->status === 'Confirmed' && $order->payment_confirmed)
                                        <span class="ml-1 px-1.5 py-0.5 bg-emerald-100 text-emerald-700 rounded text-[9px] font-bold border border-emerald-200">
                                            <i class="fa-solid fa-circle-check text-[8px] mr-0.5"></i> Siap Kirim
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-gray-900">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <a href="{{ route('sales.show', $order->id) }}" class="p-1.5 text-gray-400 hover:text-purple-700 rounded transition" title="Lihat Detail">
                                        <i class="fa-solid fa-ellipsis"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-gray-400">
                                    Tidak ada data order penjualan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($tab === 'returns')
        <!-- Retur Penjualan & Credit Note Table (S-16, F-18) -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Daftar Retur Barang & Nota Kredit</h3>
                    <p class="text-xs text-gray-500">Barang layak jual masuk stok toko & balik HPP; barang cacat masuk QC-HOLD</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-2.5 px-3">No. Retur</th>
                            <th class="py-2.5 px-3">Referensi Asal</th>
                            <th class="py-2.5 px-3">SKU</th>
                            <th class="py-2.5 px-3">Qty</th>
                            <th class="py-2.5 px-3">Kondisi</th>
                            <th class="py-2.5 px-3">Lokasi Tujuan</th>
                            <th class="py-2.5 px-3 text-right">Refund</th>
                            <th class="py-2.5 px-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($returns as $ret)
                            <tr>
                                <td class="py-3 px-3 font-mono font-bold text-purple-900">{{ $ret->return_number }}</td>
                                <td class="py-3 px-3 font-mono text-gray-500">{{ $ret->origin_reference }}</td>
                                <td class="py-3 px-3 font-semibold">{{ $ret->variant_sku }}</td>
                                <td class="py-3 px-3">{{ $ret->qty }} pcs</td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $ret->disposition === 'Resellable' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                        {{ $ret->disposition }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 font-mono font-semibold {{ $ret->target_location_code === 'QC-HOLD' ? 'text-amber-600' : 'text-gray-700' }}">
                                    {{ $ret->target_location_code }}
                                </td>
                                <td class="py-3 px-3 text-right font-bold text-gray-900">Rp {{ number_format($ret->refund_amount, 0, ',', '.') }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">{{ $ret->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-6 text-center text-gray-400">Belum ada transaksi retur.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($tab === 'crm')
        <!-- CRM Pipeline Kanban Board (S-04, F-04) -->
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Pipeline Peluang Penjualan (CRM Kanban)</h3>
                    <p class="text-xs text-gray-500">Konversi Lead ke Quotation dengan idempotensi (F-04, SR-16)</p>
                </div>
                <button onclick="document.getElementById('modalNewLead').classList.remove('hidden')"
                        class="px-4 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl text-xs font-semibold flex items-center gap-2 shadow-sm transition">
                    <i class="fa-solid fa-plus"></i> Tambah Lead Baru
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Stage 1: New -->
                <div class="bg-gray-100/70 p-3.5 rounded-2xl border border-gray-200">
                    <div class="flex items-center justify-between pb-2 mb-3 border-b border-gray-200">
                        <span class="text-xs font-bold text-gray-700 uppercase">New</span>
                        <span class="text-[10px] bg-gray-200 px-2 py-0.5 rounded-full font-bold">{{ $leads->where('stage', 'New')->count() }}</span>
                    </div>
                    <div class="space-y-3">
                        @forelse($leads->where('stage', 'New') as $lead)
                            <div class="bg-white p-3.5 rounded-xl border border-gray-200 shadow-sm space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-mono text-purple-700 font-bold bg-purple-50 px-1.5 py-0.5 rounded">{{ $lead->lead_code }}</span>
                                    <span class="text-[10px] text-gray-400">{{ $lead->customer?->city }}</span>
                                </div>
                                <div class="text-xs font-bold text-gray-800">{{ $lead->name }}</div>
                                <div class="text-[11px] text-gray-500">Pelanggan: {{ $lead->customer?->name }}</div>
                                <div class="text-xs font-bold text-emerald-700">Rp {{ number_format($lead->expected_revenue, 0, ',', '.') }}</div>
                                <form method="POST" action="{{ route('sales.convert-lead', $lead->lead_code) }}">
                                    @csrf
                                    <button type="submit" class="w-full mt-2 py-1.5 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded text-[11px] font-semibold transition">
                                        <i class="fa-solid fa-arrow-right mr-1"></i> Buat Quotation (T-07)
                                    </button>
                                </form>
                            </div>
                        @empty
                            <div class="text-center py-6 text-xs text-gray-400">Kosong</div>
                        @endforelse
                    </div>
                </div>

                <!-- Stage 2: Qualified -->
                <div class="bg-gray-100/70 p-3.5 rounded-2xl border border-gray-200">
                    <div class="flex items-center justify-between pb-2 mb-3 border-b border-gray-200">
                        <span class="text-xs font-bold text-gray-700 uppercase">Qualified</span>
                        <span class="text-[10px] bg-gray-200 px-2 py-0.5 rounded-full font-bold">{{ $leads->where('stage', 'Qualified')->count() }}</span>
                    </div>
                    <div class="text-center py-8 text-xs text-gray-400">Tarik lead ke sini</div>
                </div>

                <!-- Stage 3: Proposal / Quotation -->
                <div class="bg-gray-100/70 p-3.5 rounded-2xl border border-gray-200">
                    <div class="flex items-center justify-between pb-2 mb-3 border-b border-gray-200">
                        <span class="text-xs font-bold text-gray-700 uppercase">Proposal / Quotation</span>
                        <span class="text-[10px] bg-gray-200 px-2 py-0.5 rounded-full font-bold">{{ $leads->where('stage', 'Proposal')->count() }}</span>
                    </div>
                    <div class="space-y-3">
                        @forelse($leads->where('stage', 'Proposal') as $lead)
                            <div class="bg-white p-3.5 rounded-xl border border-purple-200 shadow-sm space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-mono text-purple-700 font-bold bg-purple-50 px-1.5 py-0.5 rounded">{{ $lead->lead_code }}</span>
                                    <span class="text-[10px] bg-emerald-50 text-emerald-700 px-1.5 py-0.5 rounded font-bold">Quotation Ready</span>
                                </div>
                                <div class="text-xs font-bold text-gray-800">{{ $lead->name }}</div>
                                <div class="text-xs font-bold text-emerald-700">Rp {{ number_format($lead->expected_revenue, 0, ',', '.') }}</div>
                                @if($lead->salesOrder)
                                    <a href="{{ route('sales.show', $lead->salesOrder->id) }}" class="block text-center mt-2 py-1.5 bg-purple-50 text-purple-700 hover:bg-purple-100 rounded text-[11px] font-semibold border border-purple-200 transition">
                                        Buka Order {{ $lead->salesOrder->order_number }}
                                    </a>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-6 text-xs text-gray-400">Kosong</div>
                        @endforelse
                    </div>
                </div>

                <!-- Stage 4: Won -->
                <div class="bg-gray-100/70 p-3.5 rounded-2xl border border-gray-200">
                    <div class="flex items-center justify-between pb-2 mb-3 border-b border-gray-200">
                        <span class="text-xs font-bold text-gray-700 uppercase">Won</span>
                        <span class="text-[10px] bg-gray-200 px-2 py-0.5 rounded-full font-bold">{{ $leads->where('stage', 'Won')->count() }}</span>
                    </div>
                    <div class="text-center py-8 text-xs text-gray-400">Order ditutup berhasil</div>
                </div>
            </div>
        </div>

    @elseif($tab === 'customers')
        <!-- Kontak Pelanggan & Credit Exposure Matrix (S-02, F-02, F-10, SR-09) -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <div>
                <h3 class="text-base font-bold text-gray-900">Kontak Pelanggan & Kontrol Batas Kredit</h3>
                <p class="text-xs text-gray-500">Credit Exposure = Saldo Piutang Terbuka + Pesanan Terkonfirmasi Belum Ditagih</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-2.5 px-3">Kode</th>
                            <th class="py-2.5 px-3">Nama Pelanggan</th>
                            <th class="py-2.5 px-3">Tipe</th>
                            <th class="py-2.5 px-3">Kota</th>
                            <th class="py-2.5 px-3">Syarat Bayar</th>
                            <th class="py-2.5 px-3 text-right">Credit Limit</th>
                            <th class="py-2.5 px-3 text-right">Credit Exposure</th>
                            <th class="py-2.5 px-3 text-right">Sisa Ruang Kredit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($customers as $c)
                            <tr class="hover:bg-purple-50/20 transition">
                                <td class="py-3 px-3 font-mono font-bold text-purple-900">
                                    <a href="{{ route('sales.customer-show', $c->id) }}" class="hover:underline">{{ $c->id }}</a>
                                </td>
                                <td class="py-3 px-3 font-semibold text-gray-800">{{ $c->name }}</td>
                                <td class="py-3 px-3"><span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 text-[10px] font-semibold">{{ $c->customer_type ?? 'Individual' }}</span></td>
                                <td class="py-3 px-3 text-gray-500">{{ $c->city }}</td>
                                <td class="py-3 px-3 font-mono">{{ $c->payment_terms }}</td>
                                <td class="py-3 px-3 text-right font-bold text-gray-900">Rp {{ number_format($c->credit_limit_idr, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-mono font-bold text-purple-800">Rp {{ number_format($c->credit_exposure, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-bold {{ $c->remaining_credit <= 0 ? 'text-red-600' : 'text-emerald-700' }}">
                                    Rp {{ number_format($c->remaining_credit, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<!-- Modal Create Order -->
<div id="modalCreateOrder" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Buat Sales Order / Quotation Baru</h3>
            <button onclick="document.getElementById('modalCreateOrder').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('sales.store') }}" class="space-y-4 text-xs">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Pelanggan</label>
                    <select name="customer_id" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->id }} - {{ $c->name }} (Limit: Rp {{ number_format($c->credit_limit_idr, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Tanggal Order</label>
                    <input type="date" name="order_date" value="{{ date('Y-m-d') }}" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Syarat Bayar</label>
                    <select name="payment_terms" class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                        <option value="Net 7">Net 7</option>
                        <option value="Net 14" selected>Net 14</option>
                        <option value="Net 30">Net 30</option>
                        <option value="Cash">Cash</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Gudang Asal</label>
                    <select name="warehouse_code" class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                        <option value="WH-JKT" selected>WH-JKT (Gudang Pusat Jakarta)</option>
                        <option value="STORE-BDG">STORE-BDG (Butik Rona Bandung)</option>
                    </select>
                </div>
            </div>

            <div class="pt-2 border-t border-gray-100">
                <label class="block font-semibold text-gray-800 mb-2">Item Produk:</label>
                <div class="grid grid-cols-12 gap-2 bg-gray-50 p-2.5 rounded-lg border border-gray-200">
                    <div class="col-span-6">
                        <label class="text-[10px] text-gray-500 font-semibold">Produk (Variant SKU)</label>
                        <select name="items[0][variant_sku]" id="soProductSelect" required class="w-full p-1.5 bg-white border border-gray-200 rounded text-xs">
                            @foreach($products as $p)
                                @php
                                    $whStock = $p->stocks->where('location_code', 'WH-JKT')->first()?->on_hand ?? 0;
                                    $storeStock = $p->stocks->where('location_code', 'STORE-BDG')->first()?->on_hand ?? 0;
                                    $totalAvail = $whStock + $storeStock;
                                @endphp
                                <option value="{{ $p->variant_sku }}"
                                    data-wh="{{ $whStock }}"
                                    data-store="{{ $storeStock }}"
                                    data-total="{{ $totalAvail }}">
                                    {{ $p->variant_sku }} - {{ $p->name }} | Rp {{ number_format($p->sales_price_idr, 0, ',', '.') }} | Stok: {{ $totalAvail }} pcs{{ $totalAvail <= 5 ? ' ⚠' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="text-[10px] text-gray-500 font-semibold">Qty</label>
                        <input type="number" name="items[0][qty]" value="2" min="1" required class="w-full p-1.5 bg-white border border-gray-200 rounded text-xs">
                    </div>
                    <div class="col-span-4">
                        <label class="text-[10px] text-gray-500 font-semibold">Diskon % (SR-07: &gt;10% butuh Owner)</label>
                        <input type="number" name="items[0][discount_percent]" value="0" min="0" max="100" class="w-full p-1.5 bg-white border border-gray-200 rounded text-xs">
                    </div>
                </div>
                {{-- Stock info preview --}}
                <div id="soStockPreview" class="mt-2 hidden text-[10px] px-3 py-2 rounded-lg font-semibold"></div>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalCreateOrder').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl hover:bg-gray-200 transition font-semibold">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl font-semibold shadow transition">
                    Simpan Order
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Lead Baru -->
<div id="modalNewLead" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-star text-purple-500"></i> Tambah Lead Baru
            </h3>
            <button onclick="document.getElementById('modalNewLead').classList.add('hidden')"
                    class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('sales.lead-store') }}" class="space-y-3 text-xs">
            @csrf

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Pelanggan <span class="text-red-500">*</span></label>
                <select name="customer_id" required
                        class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
                    <option value="">-- Pilih Pelanggan --</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->id }} — {{ $c->name }} ({{ $c->city }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Nama / Deskripsi Lead <span class="text-red-500">*</span></label>
                <input type="text" name="name" required
                       placeholder="Contoh: Pengadaan Seragam PT Pasar Lokal"
                       class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Estimasi Pendapatan (Rp)</label>
                <input type="number" name="expected_revenue" value="0" min="0"
                       class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400 font-mono">
            </div>

            <div class="bg-purple-50 border border-purple-200 rounded-xl p-3 text-[10px] text-purple-700">
                <i class="fa-solid fa-info-circle mr-1"></i>
                Lead akan masuk ke stage <strong>New</strong>. Setelah dibuat, klik
                <strong>"Konversi ke Quotation"</strong> untuk membuat Sales Order.
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button"
                        onclick="document.getElementById('modalNewLead').classList.add('hidden')"
                        class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold hover:bg-gray-200 transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl font-semibold shadow transition">
                    <i class="fa-solid fa-plus mr-1"></i> Simpan Lead
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

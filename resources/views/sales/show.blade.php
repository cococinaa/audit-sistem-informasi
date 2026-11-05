@extends('layouts.app')

@section('title', 'Detail Order ' . $order->order_number)

@section('content')
<div class="space-y-6 max-w-6xl mx-auto">

    <!-- Top Action & Status Bar matching Screen 4 -->
    <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <!-- Back and Order Title -->
        <div class="flex items-center gap-3">
            <a href="{{ route('sales.index') }}" class="p-2 text-gray-400 hover:text-purple-700 hover:bg-purple-50 rounded-lg transition" title="Kembali ke Daftar Penjualan">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-bold font-mono text-gray-900">{{ $order->order_number }}</h2>
                    @if($order->locked)
                        <span class="text-[10px] bg-red-50 text-red-700 px-2 py-0.5 rounded-full font-bold border border-red-200" title="SR-08: Dokumen Terkunci">
                            <i class="fa-solid fa-lock text-[9px] mr-0.5"></i> Terkunci (SR-08)
                        </span>
                    @endif
                </div>
                <p class="text-xs text-gray-500">Sales Order · PT Rona Busana Nusantara</p>
            </div>
        </div>

        <!-- Odoo-style Status Pipeline Pills & Action Buttons -->
        <div class="flex flex-wrap items-center gap-2 w-full md:w-auto justify-between md:justify-end">
            <!-- Action buttons -->
            <div class="flex items-center gap-2">
                @if($order->status === 'Draft')
                    <form method="POST" action="{{ route('sales.confirm', $order->id) }}">
                        @csrf
                        <button type="submit" class="px-4 py-1.5 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-lg text-xs font-semibold shadow-sm transition">
                            <i class="fa-solid fa-check mr-1"></i> Konfirmasi Order (SR-07/09/10)
                        </button>
                    </form>
                @endif

                @if($order->status === 'Confirmed' || $order->status === 'Waiting')
                    <form method="POST" action="{{ route('sales.deliver', $order->id) }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                            <i class="fa-solid fa-truck-fast mr-1"></i> Kirim (Delivery)
                        </button>
                    </form>
                @endif

                @if($order->status === 'Shipped' || $order->lines->sum('delivered_qty') > 0)
                    <form method="POST" action="{{ route('sales.invoice', $order->id) }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                            <i class="fa-solid fa-file-invoice mr-1"></i> Create Invoice (SR-02)
                        </button>
                    </form>
                @endif
            </div>

            <!-- Status Indicator -->
            <div class="flex items-center text-xs font-semibold bg-gray-100 rounded-lg p-1 border border-gray-200">
                <span class="px-3 py-1 rounded {{ $order->status === 'Draft' ? 'bg-purple-700 text-white font-bold' : 'text-gray-500' }}">Draft</span>
                <i class="fa-solid fa-angle-right text-gray-400 text-[10px] mx-1"></i>
                <span class="px-3 py-1 rounded {{ $order->status === 'Confirmed' ? 'bg-purple-700 text-white font-bold' : 'text-gray-500' }}">Confirmed</span>
                <i class="fa-solid fa-angle-right text-gray-400 text-[10px] mx-1"></i>
                <span class="px-3 py-1 rounded {{ in_array($order->status, ['Shipped', 'Done']) ? 'bg-purple-700 text-white font-bold' : 'text-gray-500' }}">Shipped</span>
            </div>
        </div>
    </div>

    <!-- Related Docs Smart Buttons Bar -->
    <div class="flex items-center gap-3">
        @if($order->deliveryOrders->count() > 0)
            <div class="bg-white px-3.5 py-2 rounded-xl border border-gray-200 shadow-sm flex items-center gap-2.5 text-xs">
                <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xs">
                    <i class="fa-solid fa-truck"></i>
                </div>
                <div>
                    <div class="text-[10px] text-gray-400 font-semibold uppercase">Delivery Order</div>
                    <div class="font-mono font-bold text-gray-800">
                        {{ $order->deliveryOrders->pluck('do_number')->join(', ') }}
                    </div>
                </div>
            </div>
        @endif

        @if($order->invoices->count() > 0)
            <div class="bg-white px-3.5 py-2 rounded-xl border border-gray-200 shadow-sm flex items-center gap-2.5 text-xs">
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xs">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                </div>
                <div>
                    <div class="text-[10px] text-gray-400 font-semibold uppercase">Customer Invoice</div>
                    <div class="font-mono font-bold text-gray-800">
                        {{ $order->invoices->pluck('invoice_number')->join(', ') }}
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Main Order Details Card matching Screen 4 -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6">

        <!-- Two Column Meta Info -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b border-gray-100 text-xs">
            <!-- Left: Informasi Order -->
            <div class="space-y-3">
                <h4 class="font-bold text-gray-900 text-sm mb-2 flex items-center gap-2">
                    <i class="fa-solid fa-circle-info text-purple-600"></i> Informasi Order
                </h4>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-500">Pelanggan:</span>
                    <span class="col-span-2 font-bold text-gray-800">
                        <a href="{{ route('sales.customer-show', $order->customer_id) }}" class="text-purple-700 hover:underline">
                            {{ $order->customer?->name }} ({{ $order->customer_id }})
                        </a>
                    </span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-500">Tanggal Order:</span>
                    <span class="col-span-2 font-semibold text-gray-800">{{ $order->order_date ? $order->order_date->format('d/m/Y') : '-' }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-500">Jatuh Tempo:</span>
                    <span class="col-span-2 font-mono font-semibold text-gray-800">{{ $order->payment_terms }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-500">Salesperson:</span>
                    <span class="col-span-2 font-semibold text-gray-800">{{ $order->salesperson ?? 'Nadia Putri' }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-500">Gudang Pengirim:</span>
                    <span class="col-span-2 font-mono font-semibold text-purple-800">{{ $order->warehouse_code }}</span>
                </div>
            </div>

            <!-- Right: Alamat Pengiriman & Limit Check -->
            <div class="space-y-3">
                <h4 class="font-bold text-gray-900 text-sm mb-2 flex items-center gap-2">
                    <i class="fa-solid fa-location-dot text-purple-600"></i> Alamat Pengiriman
                </h4>
                <div class="bg-gray-50 p-3.5 rounded-xl border border-gray-200 text-gray-700 leading-relaxed text-xs">
                    <div class="font-bold text-gray-800">{{ $order->customer?->name }}</div>
                    <div>Jl. Melati No. 12</div>
                    <div>{{ $order->customer?->city ?? 'Bandung' }}, Jawa Barat 40123</div>
                    <div>Indonesia</div>
                </div>

                <!-- Credit limit status box (SR-09) -->
                @if($order->customer)
                    <div class="p-3 bg-purple-50/70 rounded-xl border border-purple-200 text-xs space-y-1">
                        <div class="flex items-center justify-between text-purple-900 font-bold">
                            <span>Status Credit Limit (SR-09):</span>
                            <span>Rp {{ number_format($order->customer->credit_limit_idr, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-gray-600">
                            <span>Total Credit Exposure Saat Ini:</span>
                            <span class="font-mono font-bold text-purple-700">Rp {{ number_format($order->customer->credit_exposure, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-gray-600">
                            <span>Sisa Ruang Kredit:</span>
                            <span class="font-bold text-emerald-700">Rp {{ number_format($order->customer->remaining_credit, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Products Line Items Table matching Screen 4 -->
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                    <tr>
                        <th class="py-3 px-4">Produk</th>
                        <th class="py-3 px-4 text-center">Qty Dipesan</th>
                        <th class="py-3 px-4 text-center">Terkirim</th>
                        <th class="py-3 px-4 text-center">Tertagih</th>
                        <th class="py-3 px-4 text-right">Harga Satuan</th>
                        <th class="py-3 px-4 text-center">Diskon</th>
                        <th class="py-3 px-4 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-800">
                    @foreach($order->lines as $line)
                        <tr>
                            <td class="py-3.5 px-4 font-semibold">
                                <div class="font-bold text-gray-900">{{ $line->product?->name ?? $line->variant_sku }}</div>
                                <div class="text-[10px] text-gray-400 font-mono">{{ $line->variant_sku }} (Size: {{ $line->product?->size }}, Warna: {{ $line->product?->color }})</div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold">{{ $line->qty }}</td>
                            <td class="py-3.5 px-4 text-center font-semibold text-blue-700">{{ $line->delivered_qty }}</td>
                            <td class="py-3.5 px-4 text-center font-semibold text-emerald-700">{{ $line->invoiced_qty }}</td>
                            <td class="py-3.5 px-4 text-right font-mono">Rp {{ number_format($line->unit_price, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $line->discount_percent > 10 ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $line->discount_percent }}%
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold font-mono">Rp {{ number_format($line->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Totals Calculation Block matching Mockup -->
        <div class="flex justify-end pt-4 border-t border-gray-100">
            <div class="w-full sm:w-72 space-y-2 text-xs">
                <div class="flex justify-between text-gray-500">
                    <span>Subtotal</span>
                    <span class="font-mono font-semibold text-gray-800">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-gray-500">
                    <span>PPN 11% (SR-17)</span>
                    <span class="font-mono font-semibold text-gray-800">Rp {{ number_format($order->tax_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-base font-bold text-purple-900 pt-2 border-t border-gray-200">
                    <span>Total</span>
                    <span class="font-mono">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Audit Log / History Notes -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-3">
        <h4 class="font-bold text-gray-900 text-xs uppercase tracking-wider flex items-center gap-1.5">
            <i class="fa-solid fa-clock-rotate-left text-purple-600"></i> Log Notes & Jejak Audit (SR-16)
        </h4>
        <div class="space-y-2">
            @forelse($logs as $log)
                <div class="p-3 bg-gray-50 rounded-xl border border-gray-100 flex items-start justify-between text-xs">
                    <div>
                        <span class="font-semibold text-gray-800">{{ $log->actor_name }}</span>
                        <span class="text-[10px] bg-purple-50 text-purple-700 px-1 rounded ml-1">{{ $log->actor_role }}</span>
                        <span class="text-gray-400 mx-1">·</span>
                        <span class="font-mono text-purple-800 font-bold text-[11px]">{{ $log->action }}</span>
                        <div class="text-gray-600 text-xs mt-0.5">{{ $log->details }}</div>
                    </div>
                    <span class="text-[10px] text-gray-400 font-mono">{{ $log->created_at->format('d/m/Y H:i:s') }}</span>
                </div>
            @empty
                <div class="text-center py-4 text-gray-400 text-xs">Belum ada catatan aktivitas tambahan.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

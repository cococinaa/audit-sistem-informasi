@extends('layouts.app')

@section('title', 'Kontak Pelanggan - ' . $customer->name)

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">

    <!-- Top Bar -->
    <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('sales.index', ['tab' => 'customers']) }}" class="p-2 text-gray-400 hover:text-purple-700 hover:bg-purple-50 rounded-lg transition">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <h2 class="text-xl font-bold font-mono text-gray-900">{{ $customer->id }} · {{ $customer->name }}</h2>
                <p class="text-xs text-gray-500">Master Kontak Pelanggan & Analisis Kredit (S-02, SR-09)</p>
            </div>
        </div>
        <span class="px-3 py-1 bg-purple-50 text-purple-700 rounded-lg text-xs font-semibold border border-purple-200">
            {{ $customer->customer_type ?? 'Individual' }}
        </span>
    </div>

    <!-- S-02 Layout Wireframe Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <!-- Customer Basic Info -->
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4 text-xs">
            <h4 class="font-bold text-gray-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-address-card text-purple-600"></i> Profil Pelanggan
            </h4>
            <div class="space-y-2">
                <div class="flex justify-between py-1 border-b border-gray-100">
                    <span class="text-gray-500">ID Kontak:</span>
                    <span class="font-mono font-bold text-gray-800">{{ $customer->id }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-gray-100">
                    <span class="text-gray-500">Nama:</span>
                    <span class="font-bold text-gray-800">{{ $customer->name }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-gray-100">
                    <span class="text-gray-500">Kota:</span>
                    <span class="font-semibold text-gray-800">{{ $customer->city }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-gray-100">
                    <span class="text-gray-500">Syarat Bayar:</span>
                    <span class="font-mono font-semibold text-purple-800">{{ $customer->payment_terms }}</span>
                </div>
            </div>
        </div>

        <!-- SR-09 Credit Limit & Exposure Breakdown -->
        <div class="md:col-span-2 bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4 text-xs">
            <h4 class="font-bold text-gray-900 text-sm flex items-center justify-between">
                <span class="flex items-center gap-2"><i class="fa-solid fa-shield-halved text-purple-600"></i> Analisis Batas Kredit (SR-09)</span>
                <span class="text-xs font-bold text-purple-800 bg-purple-50 px-2.5 py-1 rounded-lg border border-purple-200">
                    Limit: Rp {{ number_format($customer->credit_limit_idr, 0, ',', '.') }}
                </span>
            </h4>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                <div class="bg-gray-50 p-3 rounded-xl border border-gray-200">
                    <div class="text-[10px] text-gray-500 uppercase font-semibold">Saldo Piutang Terbuka</div>
                    <div class="text-base font-bold text-gray-900 mt-1">Rp {{ number_format($customer->open_ar, 0, ',', '.') }}</div>
                    <div class="text-[10px] text-gray-400 mt-0.5">Faktur posted belum lunas</div>
                </div>
                <div class="bg-gray-50 p-3 rounded-xl border border-gray-200">
                    <div class="text-[10px] text-gray-500 uppercase font-semibold">Pesanan Belum Ditagih</div>
                    <div class="text-base font-bold text-gray-900 mt-1">Rp {{ number_format($customer->confirmed_unbilled_orders_untaxed, 0, ',', '.') }}</div>
                    <div class="text-[10px] text-gray-400 mt-0.5">Nilai sebelum PPN (SR-09)</div>
                </div>
                <div class="bg-purple-50 p-3 rounded-xl border border-purple-200">
                    <div class="text-[10px] text-purple-700 uppercase font-bold">Total Credit Exposure</div>
                    <div class="text-base font-extrabold text-purple-900 mt-1">Rp {{ number_format($customer->credit_exposure, 0, ',', '.') }}</div>
                    <div class="text-[10px] text-purple-600 mt-0.5">Sisa Ruang: Rp {{ number_format($customer->remaining_credit, 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="p-3 bg-blue-50/50 rounded-xl border border-blue-200 text-blue-900 text-[11px] leading-relaxed">
                <strong>Aturan Bisnis SR-09:</strong> Credit Exposure = saldo piutang terbuka + nilai sebelum PPN pesanan terkonfirmasi yang belum ditagih + calon pesanan; blok jika melebihi Credit Limit.
            </div>
        </div>
    </div>

    <!-- Customer's Sales Orders Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
        <h4 class="font-bold text-gray-900 text-sm flex items-center gap-2">
            <i class="fa-solid fa-list-check text-purple-600"></i> Riwayat Pesanan Penjualan
        </h4>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                    <tr>
                        <th class="py-2.5 px-3">No. Order</th>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3 text-right">Subtotal</th>
                        <th class="py-2.5 px-3 text-right">PPN 11%</th>
                        <th class="py-2.5 px-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($openOrders as $so)
                        <tr>
                            <td class="py-3 px-3 font-mono font-bold text-purple-900">
                                <a href="{{ route('sales.show', $so->id) }}" class="hover:underline">{{ $so->order_number }}</a>
                            </td>
                            <td class="py-3 px-3 text-gray-500">{{ $so->order_date ? $so->order_date->format('d/m/Y') : '-' }}</td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-purple-50 text-purple-700">{{ $so->status }}</span>
                            </td>
                            <td class="py-3 px-3 text-right font-mono">Rp {{ number_format($so->subtotal, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-mono">Rp {{ number_format($so->tax_amount, 0, ',', '.') }}</td>
                            <td class="py-3 px-3 text-right font-bold text-gray-900 font-mono">Rp {{ number_format($so->total_amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-gray-400">Belum ada pesanan penjualan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

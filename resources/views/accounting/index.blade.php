@extends('layouts.app')

@section('title', 'Akuntansi (Accounting)')

@section('content')
<div class="space-y-6">

    <!-- Top Header matching Screen 8 -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 tracking-tight">Akuntansi & Keuangan</h2>
            <p class="text-xs text-gray-500">Buku Besar Umum (General Ledger), Faktur Penjualan, Tagihan Vendor, dan Pembayaran</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="document.getElementById('modalPayment').classList.remove('hidden')" class="px-3.5 py-2 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-solid fa-money-check-dollar"></i> Register Payment
            </button>
            <button onclick="document.getElementById('modalManualJournal').classList.remove('hidden')" class="px-4 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl text-xs font-semibold flex items-center gap-2 shadow-sm transition">
                <i class="fa-solid fa-plus"></i> Buat Jurnal
            </button>
        </div>
    </div>

    <!-- Tabs matching Screen 8 -->
    <div class="border-b border-gray-200">
        <nav class="flex gap-6 -mb-px text-xs font-semibold overflow-x-auto">
            <a href="{{ route('accounting.index', ['tab' => 'journal']) }}" class="pb-3 border-b-2 whitespace-nowrap {{ $tab === 'journal' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Jurnal Umum (General Ledger)
            </a>
            <a href="{{ route('accounting.index', ['tab' => 'invoices']) }}" class="pb-3 border-b-2 whitespace-nowrap {{ $tab === 'invoices' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Faktur Penjualan / Invoices
            </a>
            <a href="{{ route('accounting.index', ['tab' => 'bills']) }}" class="pb-3 border-b-2 whitespace-nowrap {{ $tab === 'bills' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Tagihan Vendor / Bills
            </a>
            <a href="{{ route('accounting.index', ['tab' => 'payments']) }}" class="pb-3 border-b-2 whitespace-nowrap {{ $tab === 'payments' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Pembayaran / Payments
            </a>
            <a href="{{ route('accounting.index', ['tab' => 'coa']) }}" class="pb-3 border-b-2 whitespace-nowrap {{ $tab === 'coa' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Chart of Accounts (Bagan Akun)
            </a>
            <a href="{{ route('accounting.index', ['tab' => 'customers']) }}" class="pb-3 border-b-2 whitespace-nowrap {{ $tab === 'customers' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Kontak Pelanggan
            </a>
        </nav>
    </div>

    @if($tab === 'journal')
        <!-- Search and Balance verification -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-3.5 rounded-xl border border-gray-100 shadow-sm">
            <form method="GET" action="{{ route('accounting.index') }}" class="flex-1 max-w-md relative">
                <input type="hidden" name="tab" value="journal">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari nomor jurnal, referensi..."
                       class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-purple-400 focus:bg-white transition">
            </form>
            <div class="flex items-center gap-2">
                <span class="text-xs bg-emerald-50 text-emerald-700 px-3 py-1.5 rounded-lg border border-emerald-200 font-semibold flex items-center gap-1.5">
                    <i class="fa-solid fa-scale-balanced text-emerald-600"></i>
                    Semua Jurnal Seimbang (Debit = Kredit) · SR-17
                </span>
            </div>
        </div>

        <!-- Journal Entries Table matching Screen 8 exactly -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">No. Jurnal</th>
                            <th class="py-3 px-4">Referensi</th>
                            <th class="py-3 px-4">Deskripsi</th>
                            <th class="py-3 px-4 text-right">Debit</th>
                            <th class="py-3 px-4 text-right">Kredit</th>
                            <th class="py-3 px-4 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($entries as $entry)
                            <tr class="hover:bg-purple-50/20 transition">
                                <td class="py-3 px-4 text-gray-500">{{ date('d/m/Y', strtotime($entry->posting_date)) }}</td>
                                <td class="py-3 px-4 font-mono font-bold text-purple-900">{{ $entry->entry_number }}</td>
                                <td class="py-3 px-4 font-mono font-semibold text-gray-800">{{ $entry->source_document ?? '-' }}</td>
                                <td class="py-3 px-4 text-gray-800 max-w-xs truncate">{{ $entry->description }}</td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-gray-900">
                                    Rp {{ number_format($entry->total_debit, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-gray-900">
                                    Rp {{ number_format($entry->total_credit, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        {{ ucfirst($entry->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-gray-400">Tidak ada entri jurnal.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($tab === 'invoices')
        <!-- Customer Invoices -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <h3 class="text-base font-bold text-gray-900">Faktur Penjualan Pelanggan (Customer Invoices · S-10)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-2.5 px-3">No. Faktur</th>
                            <th class="py-2.5 px-3">Order Terkait</th>
                            <th class="py-2.5 px-3">Pelanggan</th>
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-3 text-right">Subtotal</th>
                            <th class="py-2.5 px-3 text-right">PPN 11%</th>
                            <th class="py-2.5 px-3 text-right">Total Faktur</th>
                            <th class="py-2.5 px-3 text-right">Sisa Tagihan (Residual)</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($invoices as $inv)
                            <tr>
                                <td class="py-3 px-3 font-mono font-bold text-purple-900">{{ $inv->invoice_number }}</td>
                                <td class="py-3 px-3 font-mono text-gray-600">{{ $inv->salesOrder?->order_number ?? '-' }}</td>
                                <td class="py-3 px-3 font-semibold">{{ $inv->customer?->name }}</td>
                                <td class="py-3 px-3 text-gray-500">{{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '-' }}</td>
                                <td class="py-3 px-3 text-right font-mono">Rp {{ number_format($inv->subtotal, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-mono">Rp {{ number_format($inv->tax_amount, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-bold font-mono">Rp {{ number_format($inv->total_amount, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-mono font-bold {{ $inv->residual_amount > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                    Rp {{ number_format($inv->residual_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $inv->status === 'Paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                        {{ $inv->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="py-6 text-center text-gray-400">Belum ada faktur penjualan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($tab === 'bills')
        <!-- Vendor Bills -->

        {{-- Banner vendor bill baru dari gudang --}}
        @php $newBills = $bills->where('status', 'Posted')->where('residual_amount', '>', 0)->filter(fn($b) => $b->created_at >= now()->subDay()); @endphp
        @if($newBills->count() > 0)
        <div class="flex items-start gap-3 p-4 bg-red-50 border border-red-200 rounded-2xl">
            <i class="fa-solid fa-bell text-red-500 text-base mt-0.5 animate-pulse"></i>
            <div class="flex-1">
                <div class="text-sm font-bold text-red-800">
                    {{ $newBills->count() }} Vendor Bill Baru dari Gudang — Perlu Dibayar!
                </div>
                <div class="text-xs text-red-700 mt-0.5">
                    Gudang telah memvalidasi penerimaan barang. Tagihan vendor telah otomatis dibuat dan menunggu pembayaran Anda.
                    Total: <strong>Rp {{ number_format($newBills->sum('residual_amount'), 0, ',', '.') }}</strong>
                </div>
            </div>
            <span class="text-[10px] bg-red-100 text-red-700 font-bold px-2 py-1 rounded flex-shrink-0">BARU</span>
        </div>
        @endif

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <h3 class="text-base font-bold text-gray-900">Tagihan Pemasok (Vendor Bills · S-11)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-2.5 px-3">No. Bill</th>
                            <th class="py-2.5 px-3">PO Terkait</th>
                            <th class="py-2.5 px-3">Pemasok</th>
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-3 text-right">Subtotal</th>
                            <th class="py-2.5 px-3 text-right">PPN 11%</th>
                            <th class="py-2.5 px-3 text-right">Total Tagihan</th>
                            <th class="py-2.5 px-3 text-right">Sisa Tagihan (Residual)</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            <th class="py-2.5 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($bills as $bill)
                            @php $isNewBill = $bill->status === 'Posted' && $bill->residual_amount > 0 && $bill->created_at >= now()->subDay(); @endphp
                            <tr class="{{ $isNewBill ? 'bg-red-50/40' : '' }} hover:bg-purple-50/20 transition">
                                <td class="py-3 px-3 font-mono font-bold text-purple-900">
                                    {{ $bill->bill_number }}
                                    @if($isNewBill)
                                        <span class="ml-1 px-1.5 py-0.5 bg-red-100 text-red-700 rounded text-[9px] font-bold border border-red-200">BARU</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 font-mono text-gray-600">{{ $bill->purchaseOrder?->po_number ?? '-' }}</td>
                                <td class="py-3 px-3 font-semibold">{{ $bill->vendor?->name }}</td>
                                <td class="py-3 px-3 text-gray-500">{{ $bill->bill_date ? $bill->bill_date->format('d/m/Y') : '-' }}</td>
                                <td class="py-3 px-3 text-right font-mono">Rp {{ number_format($bill->subtotal, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-mono">Rp {{ number_format($bill->tax_amount, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-bold font-mono">Rp {{ number_format($bill->total_amount, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right font-mono font-bold {{ $bill->residual_amount > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                    Rp {{ number_format($bill->residual_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $bill->status === 'Paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-purple-100 text-purple-800' }}">
                                        {{ $bill->status }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <a href="{{ route('accounting.bill.print', $bill->id) }}"
                                       target="_blank"
                                       class="px-2.5 py-1 bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 rounded-lg text-[10px] font-semibold transition">
                                        <i class="fa-solid fa-print mr-1"></i>Print
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="py-6 text-center text-gray-400">Belum ada tagihan vendor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($tab === 'payments')
        <!-- Payments Register -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <h3 class="text-base font-bold text-gray-900">Daftar Pembayaran (Register Payments · S-12)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-2.5 px-3">No. Bukti Bayar</th>
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-3">Jenis Pembayaran</th>
                            <th class="py-2.5 px-3">Dokumen Terkait</th>
                            <th class="py-2.5 px-3">Metode</th>
                            <th class="py-2.5 px-3 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($payments as $pay)
                            <tr>
                                <td class="py-3 px-3 font-mono font-bold text-purple-900">{{ $pay->payment_number }}</td>
                                <td class="py-3 px-3 text-gray-500">{{ $pay->payment_date ? $pay->payment_date->format('d/m/Y') : '-' }}</td>
                                <td class="py-3 px-3 capitalize">{{ str_replace('_', ' ', $pay->payment_type) }}</td>
                                <td class="py-3 px-3 font-mono">{{ $pay->invoice?->invoice_number ?? $pay->bill?->bill_number ?? '-' }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-100 text-gray-700">{{ $pay->payment_method }}</span>
                                </td>
                                <td class="py-3 px-3 text-right font-bold text-gray-900 font-mono">Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-gray-400">Belum ada pembayaran dicatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($tab === 'coa')
        <!-- Chart of Accounts -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <h3 class="text-base font-bold text-gray-900">Bagan Akun Standar (Chart of Accounts)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-2.5 px-3">Kode Akun</th>
                            <th class="py-2.5 px-3">Nama Akun</th>
                            <th class="py-2.5 px-3">Klasifikasi</th>
                            <th class="py-2.5 px-3 text-right">Saldo Saat Ini</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($accounts as $acc)
                            <tr>
                                <td class="py-3 px-3 font-mono font-bold text-purple-900">{{ $acc->account_code }}</td>
                                <td class="py-3 px-3 font-semibold text-gray-800">{{ $acc->account_name }}</td>
                                <td class="py-3 px-3"><span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-100 text-gray-700">{{ $acc->type }}</span></td>
                                <td class="py-3 px-3 text-right font-bold font-mono text-gray-900">Rp {{ number_format($acc->balance, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($tab === 'customers')
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Kontak Pelanggan</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Kelola data pelanggan, limit kredit, dan syarat pembayaran</p>
                </div>
                <button onclick="document.getElementById('modalAddCustomer').classList.remove('hidden')"
                    class="px-3.5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
                    <i class="fa-solid fa-plus"></i> Tambah Pelanggan
                </button>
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
                            <th class="py-2.5 px-3 text-right">Limit Kredit</th>
                            <th class="py-2.5 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($customers as $c)
                        <tr class="hover:bg-purple-50/20 transition">
                            <td class="py-3 px-3 font-mono font-bold text-purple-900">{{ $c->id }}</td>
                            <td class="py-3 px-3 font-semibold text-gray-800">{{ $c->name }}</td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $c->customer_type === 'B2B' ? 'bg-blue-50 text-blue-700' : 'bg-purple-50 text-purple-700' }}">
                                    {{ $c->customer_type ?? '—' }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-gray-500">{{ $c->city ?? '—' }}</td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 bg-gray-100 text-gray-700 rounded font-mono text-[10px] font-semibold">{{ $c->payment_terms }}</span>
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-semibold {{ $c->credit_limit_idr > 0 ? 'text-emerald-700' : 'text-gray-400' }}">
                                {{ $c->credit_limit_idr > 0 ? 'Rp ' . number_format($c->credit_limit_idr, 0, ',', '.') : '—' }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button onclick="openEditCustomer('{{ $c->id }}', '{{ addslashes($c->name) }}', '{{ $c->customer_type }}', '{{ $c->city }}', '{{ $c->payment_terms }}', {{ $c->credit_limit_idr }})"
                                        class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-[10px] font-semibold transition">
                                        <i class="fa-solid fa-pen-to-square mr-1"></i>Edit
                                    </button>
                                    <button onclick="confirmDeleteCustomer('{{ $c->id }}', '{{ addslashes($c->name) }}')"
                                        class="px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg text-[10px] font-semibold transition">
                                        <i class="fa-solid fa-trash mr-1"></i>Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-gray-400">Belum ada data pelanggan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<!-- Modal Register Payment (S-12, SR-12) -->
<div id="modalPayment" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Register Payment</h3>
            <button onclick="document.getElementById('modalPayment').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('accounting.payment') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Jenis Dokumen</label>
                <select name="payment_type" id="paymentTypeSelect" onchange="togglePaymentTarget()" class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                    <option value="customer_invoice" selected>Pelunasan Faktur Pelanggan (Customer Invoice)</option>
                    <option value="vendor_bill">Pembayaran Tagihan Pemasok (Vendor Bill)</option>
                </select>
            </div>

            <div id="boxCustomerInvoice">
                <label class="block font-semibold text-gray-700 mb-1">Pilih Faktur Pelanggan</label>
                <select name="customer_invoice_id" class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                    @foreach($invoices->where('status', 'Posted') as $inv)
                        <option value="{{ $inv->id }}">{{ $inv->invoice_number }} - {{ $inv->customer?->name }} (Sisa: Rp {{ number_format($inv->residual_amount, 0, ',', '.') }})</option>
                    @endforeach
                </select>
            </div>

            <div id="boxVendorBill" class="hidden">
                <label class="block font-semibold text-gray-700 mb-1">Pilih Tagihan Vendor</label>
                <select name="vendor_bill_id" class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                    @foreach($bills->where('status', 'Posted') as $b)
                        <option value="{{ $b->id }}">{{ $b->bill_number }} - {{ $b->vendor?->name }} (Sisa: Rp {{ number_format($b->residual_amount, 0, ',', '.') }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Nominal Pembayaran (Rp)</label>
                    <input type="number" name="amount" placeholder="200000" required class="w-full p-2 bg-white border border-gray-200 rounded-lg font-mono font-bold">
                    <span class="text-[10px] text-gray-400">SR-12: Menolak bayar lebih</span>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Metode Bayar</label>
                    <select name="payment_method" class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                        <option value="Bank" selected>Bank</option>
                        <option value="Cash">Cash (Kas)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Tanggal Pembayaran</label>
                <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalPayment').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-semibold shadow">
                    Catat Pembayaran
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Manual Journal Entry -->
<div id="modalManualJournal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Buat Jurnal Umum Manual</h3>
            <button onclick="document.getElementById('modalManualJournal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('accounting.manual-journal') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Tanggal Posting</label>
                <input type="date" name="posting_date" value="{{ date('Y-m-d') }}" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Keterangan / Deskripsi</label>
                <input type="text" name="description" placeholder="Misal: Penyesuaian Kas / Biaya Toko" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
            </div>

            <div class="space-y-2 pt-2 border-t border-gray-100">
                <label class="block font-semibold text-gray-800">Baris 1 (Debit):</label>
                <div class="grid grid-cols-12 gap-2">
                    <div class="col-span-7">
                        <select name="lines[0][account_code]" class="w-full p-1.5 bg-gray-50 border border-gray-200 rounded text-xs">
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->account_code }}">{{ $acc->account_code }} - {{ $acc->account_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-5">
                        <input type="number" name="lines[0][debit]" placeholder="Nominal Debit" required class="w-full p-1.5 bg-white border border-gray-200 rounded text-xs font-mono">
                    </div>
                </div>
            </div>

            <div class="space-y-2">
                <label class="block font-semibold text-gray-800">Baris 2 (Kredit):</label>
                <div class="grid grid-cols-12 gap-2">
                    <div class="col-span-7">
                        <select name="lines[1][account_code]" class="w-full p-1.5 bg-gray-50 border border-gray-200 rounded text-xs">
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->account_code }}" {{ $acc->account_code === '1010' ? 'selected' : '' }}>{{ $acc->account_code }} - {{ $acc->account_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-5">
                        <input type="number" name="lines[1][credit]" placeholder="Nominal Kredit" required class="w-full p-1.5 bg-white border border-gray-200 rounded text-xs font-mono">
                    </div>
                </div>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalManualJournal').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl font-semibold shadow">
                    Simpan Jurnal
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function togglePaymentTarget() {
        const type = document.getElementById('paymentTypeSelect').value;
        const boxCust = document.getElementById('boxCustomerInvoice');
        const boxVend = document.getElementById('boxVendorBill');
        if (type === 'customer_invoice') {
            boxCust.classList.remove('hidden');
            boxVend.classList.add('hidden');
        } else {
            boxCust.classList.add('hidden');
            boxVend.classList.remove('hidden');
        }
    }
</script>

{{-- ===== TAB KONTAK PELANGGAN ===== --}}
@if(isset($tab) && $tab === 'customers')
@endif

{{-- Modal Tambah Pelanggan --}}
<div id="modalAddCustomer" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Tambah Pelanggan Baru</h3>
            <button onclick="document.getElementById('modalAddCustomer').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('accounting.customer-store') }}" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Kode Pelanggan <span class="text-gray-400 font-normal">(unik)</span></label>
                    <input type="text" name="id" placeholder="Contoh: C007" required maxlength="10"
                        class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg font-mono uppercase focus:outline-none focus:ring-2 focus:ring-purple-400">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Tipe Pelanggan</label>
                    <select name="customer_type" class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
                        <option value="B2B">B2B</option>
                        <option value="Individual">Individual</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Nama Pelanggan</label>
                <input type="text" name="name" placeholder="Contoh: PT Maju Jaya" required
                    class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Kota</label>
                <input type="text" name="city" placeholder="Contoh: Jakarta"
                    class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Syarat Pembayaran</label>
                    <select name="payment_terms" class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
                        <option value="Cash">Cash</option>
                        <option value="Net 7">Net 7</option>
                        <option value="Net 14" selected>Net 14</option>
                        <option value="Net 30">Net 30</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Limit Kredit (Rp)</label>
                    <input type="number" name="credit_limit_idr" value="0" min="0"
                        class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg font-mono focus:outline-none focus:ring-2 focus:ring-purple-400">
                </div>
            </div>
            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalAddCustomer').classList.add('hidden')"
                    class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold text-xs">Batal</button>
                <button type="submit" class="px-5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl font-semibold shadow text-xs">
                    Simpan Pelanggan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Pelanggan --}}
<div id="modalEditCustomer" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Edit Pelanggan</h3>
            <button onclick="document.getElementById('modalEditCustomer').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="formEditCustomer" method="POST" action="" class="space-y-3 text-xs">
            @csrf
            <div class="bg-gray-50 rounded-lg px-3 py-2 text-xs text-gray-500">
                Kode Pelanggan: <span id="editCustomerIdLabel" class="font-mono font-bold text-purple-900"></span>
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Nama Pelanggan</label>
                <input type="text" name="name" id="editCustomerName" required
                    class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Tipe</label>
                    <select name="customer_type" id="editCustomerType" class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
                        <option value="B2B">B2B</option>
                        <option value="Individual">Individual</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Kota</label>
                    <input type="text" name="city" id="editCustomerCity"
                        class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Syarat Pembayaran</label>
                    <select name="payment_terms" id="editCustomerTerms" class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
                        <option value="Cash">Cash</option>
                        <option value="Net 7">Net 7</option>
                        <option value="Net 14">Net 14</option>
                        <option value="Net 30">Net 30</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Limit Kredit (Rp)</label>
                    <input type="number" name="credit_limit_idr" id="editCustomerCredit" min="0"
                        class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg font-mono focus:outline-none focus:ring-2 focus:ring-purple-400">
                </div>
            </div>
            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalEditCustomer').classList.add('hidden')"
                    class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold text-xs">Batal</button>
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-semibold shadow text-xs">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Hidden form untuk delete --}}
<form id="formDeleteCustomer" method="POST" action="" class="hidden">@csrf</form>

{{-- Modal Print Vendor Bill --}}
<div id="modalPrintBill" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
        {{-- Print area --}}
        <div id="printBillArea" class="p-6 font-mono text-xs text-gray-800">
            <div class="text-center border-b border-dashed border-gray-300 pb-4 mb-4">
                <div class="font-serif font-black text-xl tracking-wider text-purple-900">RONA STUDIO</div>
                <div class="text-[10px] text-gray-500 font-sans">PT Rona Busana Nusantara</div>
                <div class="text-[11px] font-bold text-gray-700 mt-1">VENDOR BILL / TAGIHAN PEMASOK</div>
            </div>

            <div class="space-y-1 text-[11px] mb-4">
                <div class="flex justify-between">
                    <span class="text-gray-500">No. Bill:</span>
                    <span class="font-bold" id="pbBillNumber">-</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">PO Terkait:</span>
                    <span id="pbPoNumber">-</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Pemasok:</span>
                    <span class="font-bold" id="pbVendor">-</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Tanggal:</span>
                    <span id="pbDate">-</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Status:</span>
                    <span class="font-bold" id="pbStatus">-</span>
                </div>
            </div>

            <div class="border-t border-dashed border-gray-300 pt-3 space-y-1 text-[11px]">
                <div class="flex justify-between">
                    <span>Subtotal (DPP):</span>
                    <span id="pbSubtotal">-</span>
                </div>
                <div class="flex justify-between">
                    <span>PPN 11%:</span>
                    <span id="pbTax">-</span>
                </div>
                <div class="flex justify-between font-bold text-xs border-t border-gray-300 pt-1 mt-1">
                    <span>TOTAL TAGIHAN:</span>
                    <span id="pbTotal">-</span>
                </div>
                <div class="flex justify-between text-amber-700">
                    <span>Sisa Belum Dibayar:</span>
                    <span id="pbResidual">-</span>
                </div>
            </div>

            <div class="text-center text-[9px] text-gray-400 font-sans mt-4 pt-3 border-t border-dashed border-gray-200">
                Dokumen ini diterbitkan otomatis oleh sistem ERP Rona Studio
            </div>
        </div>

        {{-- Buttons (tidak ikut print) --}}
        <div class="flex gap-2 p-4 bg-gray-50 border-t border-gray-100 no-print">
            <button onclick="window.print()"
                    class="flex-1 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-xs font-bold flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-print"></i> Cetak
            </button>
            <button onclick="document.getElementById('modalPrintBill').classList.add('hidden')"
                    class="flex-1 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function togglePaymentTarget() {
        const type = document.getElementById('paymentTypeSelect').value;
        const boxCust = document.getElementById('boxCustomerInvoice');
        const boxVend = document.getElementById('boxVendorBill');
        if (type === 'customer_invoice') {
            boxCust.classList.remove('hidden');
            boxVend.classList.add('hidden');
        } else {
            boxCust.classList.add('hidden');
            boxVend.classList.remove('hidden');
        }
    }

    function openEditCustomer(id, name, type, city, terms, credit) {
        document.getElementById('editCustomerIdLabel').textContent = id;
        document.getElementById('editCustomerName').value = name;
        document.getElementById('editCustomerType').value = type || 'B2B';
        document.getElementById('editCustomerCity').value = city || '';
        document.getElementById('editCustomerTerms').value = terms || 'Net 14';
        document.getElementById('editCustomerCredit').value = credit || 0;
        document.getElementById('formEditCustomer').action = '/accounting/customer/' + id + '/update';
        document.getElementById('modalEditCustomer').classList.remove('hidden');
    }

    function confirmDeleteCustomer(id, name) {
        if (confirm('Hapus pelanggan "' + name + '" (' + id + ')?\n\nPelanggan yang masih memiliki invoice aktif tidak dapat dihapus.')) {
            const form = document.getElementById('formDeleteCustomer');
            form.action = '/accounting/customer/' + id + '/delete';
            form.submit();
        }
    }
</script>
@endsection

<style>
@media print {
    body * { visibility: hidden; }
    #printBillArea, #printBillArea * { visibility: visible; }
    #printBillArea { position: fixed; left: 0; top: 0; width: 100%; }
    .no-print { display: none !important; }
}
</style>
<script>
function printBill(id, billNumber, vendor, date, subtotal, tax, total, residual, status, poNumber) {
    document.getElementById('pbBillNumber').textContent = billNumber;
    document.getElementById('pbPoNumber').textContent = poNumber || '-';
    document.getElementById('pbVendor').textContent = vendor;
    document.getElementById('pbDate').textContent = date;
    document.getElementById('pbStatus').textContent = status;
    document.getElementById('pbSubtotal').textContent = 'Rp ' + Number(subtotal).toLocaleString('id-ID');
    document.getElementById('pbTax').textContent = 'Rp ' + Number(tax).toLocaleString('id-ID');
    document.getElementById('pbTotal').textContent = 'Rp ' + Number(total).toLocaleString('id-ID');
    document.getElementById('pbResidual').textContent = 'Rp ' + Number(residual).toLocaleString('id-ID');
    document.getElementById('modalPrintBill').classList.remove('hidden');
}
</script>

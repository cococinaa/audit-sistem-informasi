@extends('layouts.app')

@section('title', 'Pembelian (Purchase)')

@section('content')
<div class="space-y-6">

    <!-- Top Header matching Screen 6 -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 tracking-tight">Pembelian</h2>
            @if(auth()->user()?->isProcurement() && !auth()->user()?->isOwner() && !auth()->user()?->isMasterAdmin())
                <p class="text-xs text-gray-500">Buat dan kelola RFQ/PO — persetujuan oleh Finance/Owner</p>
            @elseif(auth()->user()?->isFinance() && !auth()->user()?->isOwner())
                <p class="text-xs text-gray-500">Setujui Purchase Order dan kelola Vendor Bill & Pembayaran</p>
            @else
                <p class="text-xs text-gray-500">Kelola alur Procure to Pay: RFQ, Purchase Order, Penerimaan Barang, dan Vendor Bill</p>
            @endif
        </div>

        {{-- Hanya Procurement (bukan Finance murni) yang bisa buat PO baru --}}
        @if(auth()->user()?->role === 'procurement' || auth()->user()?->isOwner() || auth()->user()?->isMasterAdmin())
        <button onclick="document.getElementById('modalCreatePo').classList.remove('hidden')"
                class="px-4 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl text-xs font-semibold flex items-center gap-2 shadow-sm transition">
            <i class="fa-solid fa-plus"></i> Buat PO/RFQ
        </button>
        @else
        {{-- Finance: tampilkan badge info role --}}
        <div class="flex items-center gap-2 px-3 py-2 bg-blue-50 border border-blue-200 rounded-xl text-xs text-blue-800 font-semibold">
            <i class="fa-solid fa-check-circle text-blue-500"></i>
            Mode Approval & Pembayaran
        </div>
        @endif
    </div>

    {{-- Banner untuk Finance: PO menunggu persetujuan --}}
    @if(auth()->user()?->role === 'finance')
    @php $pendingPos = $orders->where('status', 'RFQ')->count(); @endphp
    @if($pendingPos > 0)
    <div class="flex items-center gap-3 p-3.5 bg-amber-50 border border-amber-200 rounded-xl text-xs">
        <i class="fa-solid fa-triangle-exclamation text-amber-500 text-base"></i>
        <div class="flex-1">
            <strong class="text-amber-800">{{ $pendingPos }} Purchase Order menunggu persetujuan Anda.</strong>
            <span class="text-amber-700"> Klik nomor PO untuk menyetujui anggaran pembelian.</span>
        </div>
    </div>
    @endif
    @endif

    <!-- Tabs matching Screen 6 -->
    <div class="border-b border-gray-200">
        <nav class="flex gap-6 -mb-px text-xs font-semibold">
            <a href="{{ route('purchase.index', ['tab' => 'orders']) }}" class="pb-3 border-b-2 {{ $tab === 'orders' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Order Pembelian (PO)
            </a>
            <a href="{{ route('purchase.index', ['tab' => 'receipts']) }}" class="pb-3 border-b-2 {{ $tab === 'receipts' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Penerimaan Barang
            </a>
            <a href="{{ route('purchase.index', ['tab' => 'vendors']) }}" class="pb-3 border-b-2 {{ $tab === 'vendors' ? 'border-[#4B2879] text-[#4B2879]' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Pemasok & Pricelist
            </a>
        </nav>
    </div>

    @if($tab === 'orders')
        <!-- Search and Filter Bar matching Screen 6 -->
        <div class="flex items-center justify-between gap-3 bg-white p-3.5 rounded-xl border border-gray-100 shadow-sm">
            <form method="GET" action="{{ route('purchase.index') }}" class="flex-1 max-w-md relative">
                <input type="hidden" name="tab" value="orders">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari PO, vendor..."
                       class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-purple-400 focus:bg-white transition">
            </form>
            <div class="flex items-center gap-2">
                <button class="p-2 border border-gray-200 rounded-lg text-gray-500 hover:bg-gray-50 text-xs" title="Filter">
                    <i class="fa-solid fa-filter"></i>
                </button>
            </div>
        </div>

        <!-- Purchase Orders Table matching Screen 6 -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-3 px-4">No. PO</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Vendor</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Total</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse($orders as $po)
                            @php $needsApproval = $po->status === 'RFQ' && (auth()->user()?->role === 'finance' || auth()->user()?->isOwner()); @endphp
                            <tr class="hover:bg-purple-50/20 transition {{ $needsApproval ? 'bg-amber-50/40' : '' }}">
                                <td class="py-3 px-4 font-mono font-bold text-purple-900">
                                    <a href="{{ route('purchase.show', $po->id) }}" class="hover:underline">
                                        {{ $po->po_number }}
                                    </a>
                                </td>
                                <td class="py-3 px-4 text-gray-500">{{ $po->order_date ? $po->order_date->format('d/m/Y') : '-' }}</td>
                                <td class="py-3 px-4 font-semibold text-gray-800">{{ $po->vendor?->name }}</td>
                                <td class="py-3 px-4">
                                    @php
                                        $badgeClass = match(strtolower($po->status)) {
                                            'confirmed' => 'badge-confirmed',
                                            'proses'    => 'badge-proses',
                                            'received', 'done' => 'badge-done',
                                            default     => 'badge-draft'
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold {{ $badgeClass }}">
                                        {{ $po->status }}
                                    </span>
                                    @if($needsApproval)
                                        <span class="ml-1 px-1.5 py-0.5 bg-amber-100 text-amber-700 rounded text-[9px] font-bold border border-amber-200">
                                            <i class="fa-solid fa-clock text-[8px] mr-0.5"></i> Perlu Approval
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-gray-900">
                                    Rp {{ number_format($po->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($needsApproval)
                                        <a href="{{ route('purchase.show', $po->id) }}"
                                           class="px-2.5 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-[10px] font-bold transition">
                                            <i class="fa-solid fa-check mr-1"></i> Setujui
                                        </a>
                                    @else
                                        <a href="{{ route('purchase.show', $po->id) }}" class="p-1.5 text-gray-400 hover:text-purple-700 rounded transition">
                                            <i class="fa-solid fa-ellipsis"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-gray-400">Belum ada Purchase Order.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($tab === 'receipts')
        <!-- Receipts List -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <h3 class="text-base font-bold text-gray-900">Daftar Penerimaan Barang</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-2.5 px-3">No. Receipt</th>
                            <th class="py-2.5 px-3">PO</th>
                            <th class="py-2.5 px-3">Vendor</th>
                            <th class="py-2.5 px-3 text-center">Fisik</th>
                            <th class="py-2.5 px-3 text-center">Accepted</th>
                            <th class="py-2.5 px-3 text-center">Rejected (QC-HOLD)</th>
                            <th class="py-2.5 px-3 text-right">Nilai Accepted</th>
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
                                <td class="py-3 px-3 text-right font-bold">Rp {{ number_format($rc->accepted_value, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-6 text-center text-gray-400">Belum ada penerimaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($tab === 'vendors')
        <!-- Vendors & Pricelist -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Daftar Pemasok Resmi & Syarat Pembayaran</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Kelola data vendor yang terdaftar di sistem</p>
                </div>
                @if(auth()->user()?->role === 'procurement' || auth()->user()?->isOwner() || auth()->user()?->isMasterAdmin())
                <button onclick="document.getElementById('modalAddVendor').classList.remove('hidden')"
                    class="px-3.5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
                    <i class="fa-solid fa-plus"></i> Tambah Vendor
                </button>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                        <tr>
                            <th class="py-2.5 px-3">Kode Vendor</th>
                            <th class="py-2.5 px-3">Nama Vendor</th>
                            <th class="py-2.5 px-3">Kota</th>
                            <th class="py-2.5 px-3">Syarat Bayar</th>
                            @if(auth()->user()?->role === 'procurement' || auth()->user()?->isOwner() || auth()->user()?->isMasterAdmin())
                            <th class="py-2.5 px-3 text-center">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($vendors as $v)
                            <tr class="hover:bg-purple-50/20 transition">
                                <td class="py-3 px-3 font-mono font-bold text-purple-900">{{ $v->id }}</td>
                                <td class="py-3 px-3 font-semibold text-gray-800">{{ $v->name }}</td>
                                <td class="py-3 px-3 text-gray-500">{{ $v->city ?? '—' }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 bg-purple-50 text-purple-700 rounded font-mono font-semibold text-[10px]">{{ $v->payment_terms }}</span>
                                </td>
                                @if(auth()->user()?->role === 'procurement' || auth()->user()?->isOwner() || auth()->user()?->isMasterAdmin())
                                <td class="py-3 px-3 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button onclick="openEditVendor('{{ $v->id }}', '{{ addslashes($v->name) }}', '{{ $v->city }}', '{{ $v->payment_terms }}')"
                                            class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-[10px] font-semibold transition">
                                            <i class="fa-solid fa-pen-to-square mr-1"></i>Edit
                                        </button>
                                        <button onclick="confirmDeleteVendor('{{ $v->id }}', '{{ addslashes($v->name) }}')"
                                            class="px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg text-[10px] font-semibold transition">
                                            <i class="fa-solid fa-trash mr-1"></i>Hapus
                                        </button>
                                    </div>
                                </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

{{-- Modal Tambah Vendor --}}
<div id="modalAddVendor" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Tambah Vendor Baru</h3>
            <button onclick="document.getElementById('modalAddVendor').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('purchase.vendor-store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Kode Vendor <span class="text-gray-400 font-normal">(unik, maks 10 karakter)</span></label>
                <input type="text" name="id" placeholder="Contoh: V05" required maxlength="10"
                    class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg font-mono uppercase focus:outline-none focus:ring-2 focus:ring-purple-400">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Nama Vendor</label>
                <input type="text" name="name" placeholder="Contoh: PT Kain Nusantara" required
                    class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Kota</label>
                <input type="text" name="city" placeholder="Contoh: Bandung"
                    class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Syarat Pembayaran</label>
                <select name="payment_terms" required class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
                    <option value="Cash">Cash</option>
                    <option value="Net 7">Net 7</option>
                    <option value="Net 14" selected>Net 14</option>
                    <option value="Net 30">Net 30</option>
                </select>
            </div>
            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalAddVendor').classList.add('hidden')"
                    class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold text-xs">Batal</button>
                <button type="submit" class="px-5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl font-semibold shadow text-xs">
                    Simpan Vendor
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Vendor --}}
<div id="modalEditVendor" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Edit Vendor</h3>
            <button onclick="document.getElementById('modalEditVendor').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="formEditVendor" method="POST" action="" class="space-y-3 text-xs">
            @csrf
            <div class="bg-gray-50 rounded-lg px-3 py-2 text-xs text-gray-500">
                Kode Vendor: <span id="editVendorIdLabel" class="font-mono font-bold text-purple-900"></span>
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Nama Vendor</label>
                <input type="text" name="name" id="editVendorName" required
                    class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Kota</label>
                <input type="text" name="city" id="editVendorCity"
                    class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Syarat Pembayaran</label>
                <select name="payment_terms" id="editVendorTerms" required class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-400">
                    <option value="Cash">Cash</option>
                    <option value="Net 7">Net 7</option>
                    <option value="Net 14">Net 14</option>
                    <option value="Net 30">Net 30</option>
                </select>
            </div>
            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalEditVendor').classList.add('hidden')"
                    class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold text-xs">Batal</button>
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-semibold shadow text-xs">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Hidden form untuk delete --}}
<form id="formDeleteVendor" method="POST" action="" class="hidden">
    @csrf
</form>

<script>
function openEditVendor(id, name, city, terms) {
    document.getElementById('editVendorIdLabel').textContent = id;
    document.getElementById('editVendorName').value = name;
    document.getElementById('editVendorCity').value = city || '';
    document.getElementById('editVendorTerms').value = terms;
    document.getElementById('formEditVendor').action = '/purchase/vendor/' + id + '/update';
    document.getElementById('modalEditVendor').classList.remove('hidden');
}

function confirmDeleteVendor(id, name) {
    if (confirm('Hapus vendor "' + name + '" (' + id + ')?\n\nVendor yang masih memiliki Purchase Order tidak dapat dihapus.')) {
        const form = document.getElementById('formDeleteVendor');
        form.action = '/purchase/vendor/' + id + '/delete';
        form.submit();
    }
}

// Stock preview on PO modal product change
document.addEventListener('DOMContentLoaded', function() {
    const poSelect = document.querySelector('select[name="items[0][variant_sku]"]');
    const preview = document.getElementById('poStockPreview');
    if (poSelect && preview) {
        function updatePoStockPreview() {
            const opt = poSelect.options[poSelect.selectedIndex];
            const stock = parseInt(opt?.dataset?.stock ?? 0);
            preview.classList.remove('hidden', 'bg-red-50', 'text-red-700', 'bg-amber-50', 'text-amber-700', 'bg-emerald-50', 'text-emerald-700');
            if (stock <= 5) {
                preview.classList.add('bg-red-50', 'text-red-700');
                preview.innerHTML = '<i class="fa-solid fa-triangle-exclamation mr-1"></i> Stok WH-JKT saat ini: <strong>' + stock + ' pcs</strong> — Stok rendah, perlu restock!';
            } else if (stock <= 15) {
                preview.classList.add('bg-amber-50', 'text-amber-700');
                preview.innerHTML = '<i class="fa-solid fa-box mr-1"></i> Stok WH-JKT saat ini: <strong>' + stock + ' pcs</strong>';
            } else {
                preview.classList.add('bg-emerald-50', 'text-emerald-700');
                preview.innerHTML = '<i class="fa-solid fa-check mr-1"></i> Stok WH-JKT saat ini: <strong>' + stock + ' pcs</strong>';
            }
            preview.classList.remove('hidden');
        }
        poSelect.addEventListener('change', updatePoStockPreview);
        updatePoStockPreview();
    }
});
</script>

<!-- Modal Create PO -->
<div id="modalCreatePo" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Buat Purchase Order Baru</h3>
            <button onclick="document.getElementById('modalCreatePo').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('purchase.store') }}" class="space-y-4 text-xs">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Vendor (Pemasok)</label>
                    <select name="vendor_id" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                        @foreach($vendors as $v)
                            <option value="{{ $v->id }}">{{ $v->id }} - {{ $v->name }} ({{ $v->city }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Tanggal Order</label>
                    <input type="date" name="order_date" value="{{ date('Y-m-d') }}" required class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Gudang Penerima</label>
                    <select name="receipt_location_code" class="w-full p-2 bg-gray-50 border border-gray-200 rounded-lg">
                        <option value="WH-JKT" selected>WH-JKT (Gudang Pusat Jakarta)</option>
                        <option value="STORE-BDG">STORE-BDG (Butik Rona Bandung)</option>
                    </select>
                </div>
            </div>

            <div class="pt-2 border-t border-gray-100">
                <label class="block font-semibold text-gray-800 mb-2">Item Pembelian:</label>
                <div class="grid grid-cols-12 gap-2 bg-gray-50 p-2.5 rounded-lg border border-gray-200">
                    <div class="col-span-8">
                        <label class="text-[10px] text-gray-500 font-semibold">Produk (SKU)</label>
                        <select name="items[0][variant_sku]" required class="w-full p-1.5 bg-white border border-gray-200 rounded text-xs">
                            @foreach($products as $p)
                                @php
                                    $whStock = $p->stocks->first()?->on_hand ?? 0;
                                    $stockLabel = $whStock <= 5 ? '⚠ Stok: ' . $whStock : 'Stok: ' . $whStock;
                                @endphp
                                <option value="{{ $p->variant_sku }}" data-stock="{{ $whStock }}">
                                    {{ $p->variant_sku }} - {{ $p->name }} | Cost: Rp {{ number_format($p->cost_idr, 0, ',', '.') }} | {{ $stockLabel }} pcs
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-4">
                        <label class="text-[10px] text-gray-500 font-semibold">Kuantitas (pcs)</label>
                        <input type="number" name="items[0][qty]" value="4" min="1" required class="w-full p-1.5 bg-white border border-gray-200 rounded text-xs">
                    </div>
                </div>
                {{-- Stock info preview --}}
                <div id="poStockPreview" class="mt-2 hidden text-[10px] px-3 py-2 rounded-lg font-semibold"></div>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalCreatePo').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl font-semibold shadow">
                    Simpan Purchase Order
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

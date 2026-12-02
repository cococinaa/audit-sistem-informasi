@extends('layouts.app')

@section('title', 'Detail Purchase Order ' . $order->po_number)

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">

    <!-- Top Action & Status Bar -->
    <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('purchase.index') }}" class="p-2 text-gray-400 hover:text-purple-700 hover:bg-purple-50 rounded-lg transition">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-bold font-mono text-gray-900">{{ $order->po_number }}</h2>
                    @if($order->locked)
                        <span class="text-[10px] bg-red-50 text-red-700 px-2 py-0.5 rounded-full font-bold border border-red-200">
                            <i class="fa-solid fa-lock text-[9px] mr-0.5"></i> Terkunci
                        </span>
                    @endif
                </div>
                <p class="text-xs text-gray-500">Purchase Order · PT Rona Busana Nusantara</p>
            </div>
        </div>

        <!-- Buttons & Status -->
        <div class="flex flex-wrap items-center gap-2">

            {{-- Konfirmasi PO: HANYA Finance atau Owner --}}
            @if($order->status === 'RFQ')
                @if(auth()->user()?->isFinance() || auth()->user()?->isOwner())
                    <form method="POST" action="{{ route('purchase.confirm', $order->id) }}">
                        @csrf
                        <button type="submit" class="px-4 py-1.5 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-lg text-xs font-semibold shadow-sm transition">
                            <i class="fa-solid fa-check-circle mr-1"></i> Setujui & Konfirmasi PO
                        </button>
                    </form>
                @else
                    {{-- Procurement & role lain: tampilkan status menunggu --}}
                    <div class="flex items-center gap-2 px-3 py-1.5 bg-amber-50 border border-amber-200 rounded-lg text-xs font-semibold text-amber-800">
                        <i class="fa-solid fa-clock text-amber-500"></i>
                        Menunggu Persetujuan Finance / Owner
                    </div>
                @endif
            @endif

            {{-- Terima Barang: HANYA Warehouse (setelah PO Confirmed) --}}
            @if($order->status === 'Confirmed')
                @if(auth()->user()?->isWarehouse())
                    <button onclick="document.getElementById('modalReceiveStock').classList.remove('hidden')" class="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                        <i class="fa-solid fa-box-open mr-1"></i> Terima Barang & QC
                    </button>
                @else
                    <div class="flex items-center gap-2 px-3 py-1.5 bg-blue-50 border border-blue-200 rounded-lg text-xs font-semibold text-blue-800">
                        <i class="fa-solid fa-clock text-blue-500"></i>
                        Menunggu Penerimaan Gudang
                    </div>
                @endif

                {{-- Buat Vendor Bill: HANYA Finance atau Owner --}}
                @if(auth()->user()?->isFinance() || auth()->user()?->isOwner())
                    @php $hasReceipt = $order->receipts->where('status','Done')->count() > 0; @endphp
                    @if($hasReceipt)
                        <form method="POST" action="{{ route('purchase.create-bill', $order->id) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                                <i class="fa-solid fa-file-invoice mr-1"></i> Buat Vendor Bill
                            </button>
                        </form>
                    @else
                        <div class="flex items-center gap-2 px-3 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs text-gray-500">
                            <i class="fa-solid fa-clock"></i> Vendor Bill tersedia setelah barang diterima
                        </div>
                    @endif
                @endif
            @endif

            <div class="flex items-center text-xs font-semibold bg-gray-100 rounded-lg p-1 border border-gray-200 flex-wrap gap-1">
                <span class="px-3 py-1 rounded {{ $order->status === 'RFQ' ? 'bg-amber-500 text-white font-bold' : 'text-gray-500' }}">
                    <i class="fa-solid fa-file-pen mr-1 text-[9px]"></i> RFQ/Draft
                </span>
                <i class="fa-solid fa-angle-right text-gray-400 text-[10px] mx-0.5"></i>
                <span class="px-3 py-1 rounded {{ in_array($order->status, ['Confirmed','Locked']) ? 'bg-purple-700 text-white font-bold' : 'text-gray-500' }}">
                    <i class="fa-solid fa-check-circle mr-1 text-[9px]"></i> Disetujui Finance
                </span>
                <i class="fa-solid fa-angle-right text-gray-400 text-[10px] mx-0.5"></i>
                <span class="px-3 py-1 rounded {{ $order->receipts->count() > 0 ? 'bg-blue-600 text-white font-bold' : 'text-gray-500' }}">
                    <i class="fa-solid fa-box-open mr-1 text-[9px]"></i> Barang Diterima
                </span>
                <i class="fa-solid fa-angle-right text-gray-400 text-[10px] mx-0.5"></i>
                <span class="px-3 py-1 rounded {{ $order->bills->count() > 0 ? 'bg-emerald-600 text-white font-bold' : 'text-gray-500' }}">
                    <i class="fa-solid fa-receipt mr-1 text-[9px]"></i> Vendor Bill
                </span>
                <i class="fa-solid fa-angle-right text-gray-400 text-[10px] mx-0.5"></i>
                <span class="px-3 py-1 rounded {{ $order->bills->where('status','Paid')->count() > 0 ? 'bg-emerald-700 text-white font-bold' : 'text-gray-500' }}">
                    <i class="fa-solid fa-money-bill-wave mr-1 text-[9px]"></i> Dibayar
                </span>
            </div>
        </div>
    </div>

    <!-- Related Docs Bar -->
    <div class="flex items-center gap-3">
        @if($order->receipts->count() > 0)
            <div class="bg-white px-3.5 py-2 rounded-xl border border-gray-200 shadow-sm flex items-center gap-2.5 text-xs">
                <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xs">
                    <i class="fa-solid fa-box"></i>
                </div>
                <div>
                    <div class="text-[10px] text-gray-400 font-semibold uppercase">Penerimaan (Receipt)</div>
                    <div class="font-mono font-bold text-gray-800">{{ $order->receipts->pluck('receipt_number')->join(', ') }}</div>
                </div>
            </div>
        @endif

        @if($order->bills->count() > 0)
            @foreach($order->bills as $bill)
            <div class="bg-white px-3.5 py-2 rounded-xl border border-emerald-200 shadow-sm flex items-center gap-2.5 text-xs">
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xs flex-shrink-0">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-[10px] text-gray-400 font-semibold uppercase">Vendor Bill</div>
                    <div class="font-mono font-bold text-gray-800">{{ $bill->bill_number }}</div>
                    <div class="text-[10px] text-gray-500">
                        Total: Rp {{ number_format($bill->total_amount, 0, ',', '.') }} ·
                        <span class="{{ $bill->status === 'Paid' ? 'text-emerald-600' : 'text-amber-600' }} font-semibold">{{ $bill->status }}</span>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 flex-shrink-0">
                    {{-- Procurement & Finance & Owner bisa lihat & print bill --}}
                    <a href="{{ route('accounting.bill.print', $bill->id) }}"
                       target="_blank"
                       class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-[10px] font-semibold transition">
                        <i class="fa-solid fa-print mr-1"></i>Lihat & Print
                    </a>
                    {{-- Hanya Finance/Owner yang bisa proses pembayaran --}}
                    @if(auth()->user()?->isFinance() || auth()->user()?->isOwner())
                    <a href="{{ route('accounting.index', ['tab' => 'bills']) }}"
                       class="px-2.5 py-1 bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 rounded-lg text-[10px] font-semibold transition">
                        <i class="fa-solid fa-money-bill-wave mr-1"></i>Bayar
                    </a>
                    @endif
                </div>
            </div>
            @endforeach
        @endif
    </div>

    <!-- PO Details Card -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pb-6 border-b border-gray-100 text-xs">
            <div class="space-y-3">
                <h4 class="font-bold text-gray-900 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-building text-purple-600"></i> Informasi Pemasok
                </h4>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-500">Vendor:</span>
                    <span class="col-span-2 font-bold text-gray-800">{{ $order->vendor?->name }} ({{ $order->vendor_id }})</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-500">Kota Pemasok:</span>
                    <span class="col-span-2 text-gray-700">{{ $order->vendor?->city }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-500">Syarat Bayar:</span>
                    <span class="col-span-2 font-mono font-semibold text-purple-800">{{ $order->vendor?->payment_terms }}</span>
                </div>
            </div>
            <div class="space-y-3">
                <h4 class="font-bold text-gray-900 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-warehouse text-purple-600"></i> Informasi Pengiriman
                </h4>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-500">Sumber Dokumen:</span>
                    <span class="col-span-2 font-mono font-semibold text-gray-800">{{ $order->source_rfq ?? 'Manual' }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-500">Gudang Penerima:</span>
                    <span class="col-span-2 font-mono font-semibold text-purple-800">{{ $order->receipt_location_code }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-500">Tanggal PO:</span>
                    <span class="col-span-2 text-gray-800">{{ $order->order_date ? $order->order_date->format('d/m/Y') : '-' }}</span>
                </div>
            </div>
        </div>

        <!-- PO Lines Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-semibold border-b border-gray-100">
                    <tr>
                        <th class="py-3 px-4">Produk</th>
                        <th class="py-3 px-4 text-center">Qty Dipesan</th>
                        <th class="py-3 px-4 text-center">Diterima Baik (Accepted)</th>
                        <th class="py-3 px-4 text-center">Ditolak (Rejected)</th>
                        <th class="py-3 px-4 text-center">Tertagih (Billed)</th>
                        <th class="py-3 px-4 text-right">Harga Satuan</th>
                        <th class="py-3 px-4 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-800">
                    @foreach($order->lines as $line)
                        <tr>
                            <td class="py-3.5 px-4 font-semibold">
                                <div class="font-bold text-gray-900">{{ $line->product?->name ?? $line->variant_sku }}</div>
                                <div class="text-[10px] text-gray-400 font-mono">{{ $line->variant_sku }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold">{{ $line->qty }}</td>
                            <td class="py-3.5 px-4 text-center font-semibold text-emerald-700">{{ $line->received_accepted_qty }}</td>
                            <td class="py-3.5 px-4 text-center font-semibold text-red-600">{{ $line->received_rejected_qty }}</td>
                            <td class="py-3.5 px-4 text-center font-semibold text-purple-800">{{ $line->billed_qty }}</td>
                            <td class="py-3.5 px-4 text-right font-mono">Rp {{ number_format($line->unit_price, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-4 text-right font-bold font-mono">Rp {{ number_format($line->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex justify-end pt-4 border-t border-gray-100">
            <div class="w-full sm:w-72 space-y-2 text-xs">
                <div class="flex justify-between text-gray-500">
                    <span>Subtotal</span>
                    <span class="font-mono font-semibold text-gray-800">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-gray-500">
                    <span>PPN 11%</span>
                    <span class="font-mono font-semibold text-gray-800">Rp {{ number_format($order->tax_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-base font-bold text-purple-900 pt-2 border-t border-gray-200">
                    <span>Total</span>
                    <span class="font-mono">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Receive Stock & QC (S-09, SR-18) — hanya Warehouse yang dapat akses -->
@if(auth()->user()?->isWarehouse())
<div id="modalReceiveStock" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Penerimaan Barang & Quality Acceptance</h3>
            <button onclick="document.getElementById('modalReceiveStock').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('inventory.receive') }}" class="space-y-4 text-xs">
            @csrf
            <input type="hidden" name="purchase_order_id" value="{{ $order->id }}">

            <div class="p-3 bg-purple-50 text-purple-900 rounded-xl border border-purple-200 text-xs">
                <strong>Aturan Bisnis SR-18:</strong> Accepted Qty + Rejected Qty tidak boleh melebihi diterima fisik; hanya Accepted Qty masuk ke stok Available gudang dan menjadi basis tagihan vendor.
            </div>

            @foreach($order->lines as $idx => $line)
                <input type="hidden" name="lines[{{ $idx }}][purchase_order_line_id]" value="{{ $line->id }}">
                <div class="bg-gray-50 p-3.5 rounded-xl border border-gray-200 space-y-3">
                    <div class="font-bold text-gray-800">{{ $line->variant_sku }} - {{ $line->product?->name }} (Demand: {{ $line->qty }} pcs)</div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-[10px] text-gray-500 font-semibold mb-1">Diterima Fisik</label>
                            <input type="number" name="lines[{{ $idx }}][physical_received_qty]" value="{{ $line->qty }}" min="1" required class="w-full p-1.5 bg-white border border-gray-200 rounded text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] text-emerald-700 font-semibold mb-1">Accepted (Layak Jual)</label>
                            <input type="number" name="lines[{{ $idx }}][accepted_qty]" value="{{ $line->qty }}" min="0" required class="w-full p-1.5 bg-white border border-emerald-300 rounded text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] text-red-700 font-semibold mb-1">Rejected (QC-HOLD)</label>
                            <input type="number" name="lines[{{ $idx }}][rejected_qty]" value="0" min="0" class="w-full p-1.5 bg-white border border-red-300 rounded text-xs font-mono">
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalReceiveStock').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl font-semibold shadow">
                    Validasi Penerimaan & QC
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

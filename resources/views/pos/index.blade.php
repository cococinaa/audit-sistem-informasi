@extends('layouts.app')

@section('title', 'Point of Sale (POS)')

@section('content')
<div class="h-[calc(100vh-130px)] flex flex-col lg:flex-row gap-6">

    <!-- LEFT COLUMN: Product Catalog Grid matching Screen 7 -->
    <div class="flex-1 flex flex-col bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-5 space-y-4">

        <!-- Top Header & Search Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-gray-900 tracking-tight">Point of Sale</h2>
                <p class="text-xs text-gray-500">Kasir Butik Rona (STORE-BDG) · Pengurangan stok & HPP seketika</p>
            </div>
            <!-- Product Search -->
            <div class="relative w-full sm:w-64">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                <input type="text" id="posSearch" placeholder="Cari produk di butik..."
                       class="w-full pl-8 pr-3 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-purple-400 focus:bg-white transition">
            </div>
        </div>

        {{-- Banner stok menipis sudah ditangani oleh notifikasi global (lonceng) di top bar --}}

        <!-- Category Filter Pills matching mockup -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
            @foreach(['Semua', 'Kaos', 'Hoodie', 'Kemeja', 'Celana', 'Dress', 'Jaket'] as $cat)
                <button type="button" onclick="filterCategory('{{ $cat }}')"
                        class="category-btn px-3 py-1.5 rounded-lg font-medium whitespace-nowrap transition {{ $cat === 'Semua' ? 'bg-[#4B2879] text-white font-semibold' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                        data-category="{{ $cat }}">
                    {{ $cat }}
                </button>
            @endforeach
        </div>

        <!-- Product Cards Grid matching UI Mockup 7 -->
        <div class="flex-1 overflow-y-auto pr-1">
            <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3.5" id="productGrid">
                @foreach($products as $p)
                    @php
                        $storeStock = $p->store_stock;
                        $isLowStock = $storeStock > 0 && $storeStock <= 5;
                        $isOutOfStock = $storeStock <= 0;

                        // Icon per nama produk
                        $productNameLower = strtolower($p->name);
                        $iconClass = match(true) {
                            str_contains($productNameLower, 'hoodie')  => 'fa-solid fa-user-tie',
                            str_contains($productNameLower, 'dress')   => 'fa-solid fa-person-dress',
                            str_contains($productNameLower, 'kemeja')  => 'fa-solid fa-shirt',
                            str_contains($productNameLower, 'celana')  => 'fa-solid fa-angles-down',
                            str_contains($productNameLower, 'jaket')   => 'fa-solid fa-vest',
                            str_contains($productNameLower, 'kaos')    => 'fa-solid fa-shirt',
                            default                                     => 'fa-solid fa-shirt',
                        };

                        // Warna background icon per tipe produk
                        $iconBg = match(true) {
                            str_contains($productNameLower, 'hoodie')  => 'bg-blue-50',
                            str_contains($productNameLower, 'dress')   => 'bg-pink-50',
                            str_contains($productNameLower, 'kemeja')  => 'bg-sky-50',
                            str_contains($productNameLower, 'celana')  => 'bg-slate-50',
                            str_contains($productNameLower, 'jaket')   => 'bg-orange-50',
                            str_contains($productNameLower, 'kaos')    => 'bg-purple-50',
                            default                                     => 'bg-gray-50',
                        };

                        // Warna icon dari warna produk
                        $colorHex = match($p->color) {
                            'Hitam' => '#2D3436',
                            'Putih' => '#636E72',
                            'Abu'   => '#95A5A6',
                            'Navy'  => '#0984E3',
                            'Biru'  => '#74B9FF',
                            'Sage'  => '#00B894',
                            'Cream' => '#FDCB6E',
                            default => '#6C5CE7',
                        };
                    @endphp
                    <div class="product-card group p-3.5 rounded-xl border transition cursor-pointer flex flex-col justify-between
                            {{ $isOutOfStock
                                ? 'bg-gray-100 border-gray-200 opacity-50 cursor-not-allowed'
                                : ($isLowStock
                                    ? 'bg-red-50/60 hover:bg-red-50 border-red-200 hover:border-red-400 hover:shadow-md'
                                    : 'bg-gray-50/70 hover:bg-white border-gray-200 hover:border-purple-300 hover:shadow-md') }}"
                         data-sku="{{ $p->variant_sku }}"
                         data-name="{{ $p->name }}"
                         data-size="{{ $p->size }}"
                         data-color="{{ $p->color }}"
                         data-price="{{ $p->sales_price_idr }}"
                         data-stock="{{ $storeStock }}"
                         data-category="{{ $p->category }}"
                         onclick="{{ $isOutOfStock ? '' : "addToCart('{$p->variant_sku}', '".addslashes($p->name)."', '{$p->size}', '{$p->color}', {$p->sales_price_idr}, {$storeStock})" }}">

                        <div>
                            <!-- Product Icon / Image Box -->
                            <div class="h-28 rounded-lg {{ $isOutOfStock ? 'bg-gray-100' : $iconBg }} border border-gray-100 flex items-center justify-center relative overflow-hidden mb-2.5 shadow-inner">

                                {{-- Main icon --}}
                                <i class="{{ $iconClass }} text-4xl {{ $isOutOfStock ? 'text-gray-300' : '' }}"
                                   style="{{ $isOutOfStock ? '' : 'color:'.$colorHex }}"></i>

                                {{-- Color swatch dot --}}
                                @if(!$isOutOfStock)
                                <span class="absolute bottom-2 left-2 w-3 h-3 rounded-full border-2 border-white shadow-sm"
                                      style="background-color: {{ $colorHex }}"></span>
                                @endif

                                {{-- Stock badge --}}
                                <span class="absolute top-2 right-2 text-[10px] font-mono font-bold px-1.5 py-0.5 rounded
                                    {{ $isOutOfStock ? 'bg-gray-200 text-gray-500' : ($isLowStock ? 'bg-red-100 text-red-700 border border-red-300' : 'bg-emerald-50 text-emerald-700') }}">
                                    Stok: {{ $storeStock }}
                                </span>

                                {{-- Low stock warning badge --}}
                                @if($isLowStock)
                                <span class="absolute bottom-2 left-2 text-[9px] font-bold px-1.5 py-0.5 rounded bg-red-500 text-white animate-pulse">
                                    <i class="fa-solid fa-triangle-exclamation mr-0.5"></i> RESTOCK
                                </span>
                                @endif

                                {{-- Out of stock overlay --}}
                                @if($isOutOfStock)
                                <div class="absolute inset-0 bg-gray-100/80 flex items-center justify-center rounded-lg">
                                    <span class="text-[10px] font-bold text-gray-500 bg-white px-2 py-1 rounded shadow">HABIS</span>
                                </div>
                                @endif
                            </div>

                            <div class="text-xs font-bold line-clamp-1 transition
                                {{ $isOutOfStock ? 'text-gray-400' : ($isLowStock ? 'text-red-900' : 'text-gray-900 group-hover:text-purple-900') }}">
                                {{ $p->name }}
                            </div>
                            <div class="text-[10px] font-mono {{ $isOutOfStock ? 'text-gray-300' : 'text-gray-400' }}">
                                {{ $p->variant_sku }} · {{ $p->size }}
                            </div>

                            {{-- Low stock text warning --}}
                            @if($isLowStock)
                            <div class="text-[10px] text-red-600 font-semibold mt-1 flex items-center gap-1">
                                <i class="fa-solid fa-circle-exclamation text-[9px]"></i> Perlu Restock Segera
                            </div>
                            @endif
                        </div>

                        <div class="mt-2.5 pt-2 border-t {{ $isLowStock ? 'border-red-200/60' : 'border-gray-200/60' }} flex items-center justify-between">
                            <span class="text-xs font-extrabold font-mono {{ $isOutOfStock ? 'text-gray-400' : 'text-gray-900' }}">
                                Rp {{ number_format($p->sales_price_idr, 0, ',', '.') }}
                            </span>
                            @if(!$isOutOfStock)
                            <span class="w-6 h-6 rounded-full flex items-center justify-center text-[11px] transition
                                {{ $isLowStock
                                    ? 'bg-red-100 text-red-700 group-hover:bg-red-500 group-hover:text-white'
                                    : 'bg-purple-100 text-purple-700 group-hover:bg-[#4B2879] group-hover:text-white' }}">
                                <i class="fa-solid fa-plus"></i>
                            </span>
                            @else
                            <span class="w-6 h-6 rounded-full bg-gray-100 text-gray-400 flex items-center justify-center text-[11px]">
                                <i class="fa-solid fa-ban"></i>
                            </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- RIGHT COLUMN: Cart Panel matching Screen 7 -->
    <div class="w-full lg:w-96 flex flex-col bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-5 space-y-4 flex-shrink-0">

        <!-- Cart Header & Active Session Info -->
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <div>
                <h3 class="text-base font-bold text-gray-900">Keranjang Kasir</h3>
                <div class="text-[10px] text-gray-400 flex items-center gap-1.5 font-mono">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span>
                    {{ $session->session_id }} · Kasir: {{ $session->cashier }}
                </div>
            </div>
            <button onclick="document.getElementById('modalCloseSession').classList.remove('hidden')" class="px-2.5 py-1 text-[11px] text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg font-semibold transition" title="Tutup Kasir / Session">
                <i class="fa-solid fa-lock text-[10px] mr-1"></i> Tutup Sesi
            </button>
        </div>

        <!-- Cart Items List Container -->
        <div class="flex-1 overflow-y-auto space-y-2.5 pr-1 min-h-[220px]" id="cartContainer">
            <div id="emptyCartNotice" class="h-full flex flex-col items-center justify-center text-gray-400 text-xs py-12">
                <i class="fa-solid fa-basket-shopping text-3xl text-gray-200 mb-2"></i>
                <div>Keranjang belanja masih kosong.</div>
                <div class="text-[10px] text-gray-400 mt-1">Klik produk di katalog untuk menambahkan.</div>
            </div>
        </div>

        <!-- Calculation & Checkout Buttons matching Screen 7 -->
        <div class="pt-3 border-t border-gray-100 space-y-3">
            <div class="space-y-1.5 text-xs">
                <div class="flex justify-between text-gray-500">
                    <span>Subtotal</span>
                    <span class="font-mono font-semibold text-gray-800" id="subtotalDisplay">Rp 0</span>
                </div>
                <div class="flex justify-between text-gray-500">
                    <span>PPN 11% (SR-17)</span>
                    <span class="font-mono font-semibold text-gray-800" id="taxDisplay">Rp 0</span>
                </div>
                <div class="flex justify-between text-base font-black text-gray-900 pt-2 border-t border-gray-100">
                    <span>Total</span>
                    <span class="font-mono text-purple-900 text-lg" id="totalDisplay">Rp 0</span>
                </div>
            </div>

            <!-- Action Buttons: Simpan & Bayar matching Mockup -->
            <div class="grid grid-cols-3 gap-2 pt-1">
                <button type="button" onclick="saveDraftCart()" class="py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition flex items-center justify-center gap-1.5" title="Simpan keranjang sementara">
                    <i class="fa-regular fa-bookmark"></i> Simpan
                </button>
                <button type="button" onclick="openPaymentModal()" id="btnBayar" class="col-span-2 py-2.5 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl text-xs font-bold shadow-md transition disabled:opacity-50 flex items-center justify-center gap-2" disabled>
                    <i class="fa-solid fa-money-bill-wave"></i> Bayar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pembayaran (Cash / Bank) -->
<div id="modalPayment" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Pembayaran Kasir POS</h3>
            <button onclick="document.getElementById('modalPayment').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="bg-purple-50 p-4 rounded-xl border border-purple-200 text-center space-y-1">
            <div class="text-xs text-purple-700 font-semibold uppercase">Total Tagihan Belanja</div>
            <div class="text-2xl font-black text-purple-900 font-mono" id="modalTotalTagihan">Rp 0</div>
        </div>

        <div class="space-y-3 text-xs">
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Metode Pembayaran</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="setPaymentMethod('Cash')" id="btnMethodCash" class="p-2.5 border-2 border-purple-600 bg-purple-50 text-purple-900 rounded-xl font-bold flex items-center justify-center gap-2">
                        <i class="fa-solid fa-money-bill-wave"></i> Tunai (Cash)
                    </button>
                    <button type="button" onclick="setPaymentMethod('Bank')" id="btnMethodBank" class="p-2.5 border-2 border-gray-200 text-gray-600 rounded-xl font-bold flex items-center justify-center gap-2">
                        <i class="fa-solid fa-building-columns"></i> Transfer Bank
                    </button>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Uang Diterima (Rp)</label>
                <input type="number" id="inputAmountPaid" class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-xl text-base font-bold font-mono focus:outline-none focus:ring-2 focus:ring-purple-400" oninput="calculateChange()">
                <div class="flex gap-1.5 mt-2 overflow-x-auto pb-1" id="quickCashButtons">
                    <!-- populated by js -->
                </div>
            </div>

            <div class="bg-gray-50 p-3 rounded-xl border border-gray-200 flex items-center justify-between">
                <span class="text-gray-600 font-semibold">Kembalian:</span>
                <span class="text-base font-bold text-gray-900 font-mono" id="displayChange">Rp 0</span>
            </div>
        </div>

        <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
            <button type="button" onclick="document.getElementById('modalPayment').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold">
                Batal
            </button>
            <button type="button" onclick="submitCheckout()" id="btnSubmitPayment" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow transition">
                Selesaikan Transaksi & Cetak
            </button>
        </div>
    </div>
</div>

<!-- Modal Cetak Struk Kasir (POS Receipt) -->
<div id="modalReceipt" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4 font-mono text-xs text-gray-800">
        <div class="text-center border-b border-dashed border-gray-300 pb-3">
            <div class="font-serif font-black text-xl tracking-wider text-purple-900">RONA STUDIO</div>
            <div class="text-[10px] text-gray-500 font-sans">PT Rona Busana Nusantara · Butik Bandung</div>
            <div class="text-[9px] text-gray-400 font-sans">Jl. Riau No. 45, Bandung · NPWP: 01.234.567.8-428.000</div>
        </div>

        <div class="space-y-1 text-[11px] border-b border-dashed border-gray-300 pb-2">
            <div class="flex justify-between">
                <span>No. Struk:</span>
                <span class="font-bold" id="receiptNumber">-</span>
            </div>
            <div class="flex justify-between">
                <span>Waktu:</span>
                <span id="receiptDate">-</span>
            </div>
            <div class="flex justify-between">
                <span>Kasir:</span>
                <span id="receiptCashier">-</span>
            </div>
            <div class="flex justify-between">
                <span>Metode:</span>
                <span class="font-bold uppercase" id="receiptPaymentMethod">-</span>
            </div>
        </div>

        <div class="space-y-1.5 border-b border-dashed border-gray-300 pb-2.5 max-h-48 overflow-y-auto" id="receiptItems">
            <!-- Populated by JS -->
        </div>

        <div class="space-y-1 text-[11px] border-b border-dashed border-gray-300 pb-2.5">
            <div class="flex justify-between">
                <span>Subtotal (DPP):</span>
                <span id="receiptSubtotal">Rp 0</span>
            </div>
            <div class="flex justify-between">
                <span>PPN Efektif 11%:</span>
                <span id="receiptTax">Rp 0</span>
            </div>
            <div class="flex justify-between text-xs font-bold text-gray-900 pt-1 border-t border-gray-200">
                <span>TOTAL AKHIR:</span>
                <span id="receiptTotal">Rp 0</span>
            </div>
            <div class="flex justify-between text-gray-600">
                <span>Bayar:</span>
                <span id="receiptPaid">Rp 0</span>
            </div>
            <div class="flex justify-between text-gray-600">
                <span>Kembalian:</span>
                <span id="receiptChange">Rp 0</span>
            </div>
        </div>

        <div class="text-center text-[10px] text-gray-400 font-sans pt-1">
            Terima kasih telah berbelanja di Rona Studio!<br>
            Barang yang dibeli dapat ditukar maksimal 7 hari kerja.
        </div>

        <div class="pt-2 flex gap-2 font-sans">
            <button type="button" onclick="window.print()" class="flex-1 py-2 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 transition">
                <i class="fa-solid fa-print"></i> Cetak
            </button>
            <button type="button" onclick="finishTransaction()" class="flex-1 py-2 bg-[#4B2879] hover:bg-[#3D1E64] text-white rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 shadow transition">
                <i class="fa-solid fa-check"></i> Selesai
            </button>
        </div>
    </div>
</div>

<!-- Modal Pop-up Error: Strict Inventory Checkout -->
<div id="modalStockError" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl text-center space-y-4">
        <div class="w-14 h-14 mx-auto rounded-full bg-red-100 text-red-600 flex items-center justify-center text-2xl font-bold">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <div>
            <h3 class="text-base font-bold text-gray-900">Peringatan Stok Kasir</h3>
            <p class="text-sm text-red-600 font-semibold mt-2" id="modalStockErrorMessage">Transaksi ditolak: Stok tidak mencukupi</p>
        </div>
        <button type="button" onclick="closeStockErrorModal()"
                class="w-full py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow transition">
            Tutup & Sesuaikan Keranjang
        </button>
    </div>
</div>
<div id="modalCloseSession" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900">Rekonsiliasi & Tutup Sesi POS (S-15)</h3>
            <button onclick="document.getElementById('modalCloseSession').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-sm">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('pos.close-session') }}" class="space-y-3 text-xs">
            @csrf
            <input type="hidden" name="session_id" value="{{ $session->session_id }}">

            <div class="bg-gray-50 p-3.5 rounded-xl border border-gray-200 space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-gray-500">Sesi ID:</span>
                    <span class="font-mono font-bold text-purple-900">{{ $session->session_id }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Total Transaksi Kasir:</span>
                    <span class="font-bold">{{ $session->sales_count }} transaksi</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Kas Tercatat Sistem:</span>
                    <span class="font-mono font-bold text-gray-900" id="recordedCashSession">Rp {{ number_format($session->recorded_cash_idr, 0, ',', '.') }}</span>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Kas Fisik yang Dihitung (Counted Cash)</label>
                <input type="number" name="counted_cash" id="inputCountedCash" value="{{ $session->recorded_cash_idr }}" required
                       class="w-full p-2.5 bg-white border border-gray-200 rounded-xl font-mono text-sm font-bold"
                       oninput="calculateSessionVariance({{ $session->recorded_cash_idr }})">
            </div>

            <div id="varianceAlertBox" class="p-3 bg-emerald-50 text-emerald-800 rounded-xl border border-emerald-200 text-xs font-semibold flex items-center justify-between">
                <span>Selisih Kas (Variance):</span>
                <span class="font-mono font-bold" id="varianceDisplay">Rp 0 (Cocok)</span>
            </div>

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Catatan Penjelasan Selisih (SR-15)</label>
                <textarea name="closing_notes" rows="2" placeholder="Jelaskan bila terdapat selisih uang fisik vs jurnal sistem..." class="w-full p-2 bg-gray-50 border border-gray-200 rounded-xl text-xs"></textarea>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="button" onclick="document.getElementById('modalCloseSession').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl font-semibold">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-purple-900 hover:bg-purple-950 text-white rounded-xl font-bold shadow">
                    Tutup Sesi & Posting Jurnal
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    let cart = [];
    let paymentMethod = 'Cash';

    function addToCart(sku, name, size, color, price, stock) {
        // SR-04 check before adding to cart
        const existing = cart.find(i => i.sku === sku);
        const currentQtyInCart = existing ? existing.qty : 0;

        if (currentQtyInCart + 1 > stock) {
            alert(`Stok tersedia di butik hanya ${stock} unit. Permintaan melebihi stok ditolak (SR-04).`);
            return;
        }

        if (existing) {
            existing.qty += 1;
        } else {
            cart.push({ sku, name, size, color, price, qty: 1, stock });
        }
        renderCart();
    }

    function updateQty(sku, delta) {
        const item = cart.find(i => i.sku === sku);
        if (!item) return;

        if (delta > 0 && item.qty + delta > item.stock) {
            alert(`Stok tersedia di butik hanya ${item.stock} unit (SR-04).`);
            return;
        }

        item.qty += delta;
        if (item.qty <= 0) {
            cart = cart.filter(i => i.sku !== sku);
        }
        renderCart();
    }

    function clearCart() {
        cart = [];
        renderCart();
    }

    function renderCart() {
        const container = document.getElementById('cartContainer');
        const emptyNotice = document.getElementById('emptyCartNotice');
        const btnBayar = document.getElementById('btnBayar');

        if (cart.length === 0) {
            container.innerHTML = `
                <div id="emptyCartNotice" class="h-full flex flex-col items-center justify-center text-gray-400 text-xs py-12">
                    <i class="fa-solid fa-basket-shopping text-3xl text-gray-200 mb-2"></i>
                    <div>Keranjang belanja masih kosong.</div>
                    <div class="text-[10px] text-gray-400 mt-1">Klik produk di katalog untuk menambahkan.</div>
                </div>
            `;
            document.getElementById('subtotalDisplay').innerText = 'Rp 0';
            document.getElementById('taxDisplay').innerText = 'Rp 0';
            document.getElementById('totalDisplay').innerText = 'Rp 0';
            btnBayar.disabled = true;
            return;
        }

        let html = '';
        let subtotal = 0;
        let tax = 0;

        cart.forEach(item => {
            const lineSubtotal = item.qty * item.price;
            const lineTax = Math.round(lineSubtotal * 0.11);
            subtotal += lineSubtotal;
            tax += lineTax;

            html += `
                <div class="p-2.5 bg-gray-50/80 rounded-xl border border-gray-200 flex items-center justify-between text-xs">
                    <div class="min-w-0 flex-1 pr-2">
                        <div class="font-bold text-gray-800 truncate">${item.name}</div>
                        <div class="text-[10px] text-gray-400 font-mono">${item.sku} · Rp ${item.price.toLocaleString('id-ID')}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="flex items-center border border-gray-300 rounded-lg bg-white overflow-hidden">
                            <button type="button" onclick="updateQty('${item.sku}', -1)" class="px-2 py-0.5 text-gray-500 hover:bg-gray-100 font-bold">-</button>
                            <span class="px-2 py-0.5 font-bold font-mono text-gray-800 text-[11px]">${item.qty}</span>
                            <button type="button" onclick="updateQty('${item.sku}', 1)" class="px-2 py-0.5 text-gray-500 hover:bg-gray-100 font-bold">+</button>
                        </div>
                        <div class="text-right font-mono font-bold text-gray-800 w-20">
                            Rp ${(lineSubtotal + lineTax).toLocaleString('id-ID')}
                        </div>
                    </div>
                </div>
            `;
        });

        const total = subtotal + tax;
        container.innerHTML = html;
        document.getElementById('subtotalDisplay').innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
        document.getElementById('taxDisplay').innerText = 'Rp ' + tax.toLocaleString('id-ID');
        document.getElementById('totalDisplay').innerText = 'Rp ' + total.toLocaleString('id-ID');
        btnBayar.disabled = false;
    }

    function openPaymentModal() {
        if (cart.length === 0) return;
        let subtotal = 0;
        cart.forEach(i => subtotal += (i.qty * i.price));
        const tax = Math.round(subtotal * 0.11);
        const total = subtotal + tax;

        document.getElementById('modalTotalTagihan').innerText = 'Rp ' + total.toLocaleString('id-ID');
        const inputPaid = document.getElementById('inputAmountPaid');
        inputPaid.value = total;

        // Quick cash suggestion chips
        const quickBox = document.getElementById('quickCashButtons');
        const round1 = Math.ceil(total / 50000) * 50000;
        const round2 = Math.ceil(total / 100000) * 100000;
        quickBox.innerHTML = `
            <button type="button" onclick="setCashAmount(${total})" class="px-2.5 py-1 bg-purple-50 text-purple-700 rounded-lg border border-purple-200 text-[11px] font-bold whitespace-nowrap">Uang Pas (Rp ${total.toLocaleString('id-ID')})</button>
            ${round1 > total ? `<button type="button" onclick="setCashAmount(${round1})" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-[11px] font-mono whitespace-nowrap">Rp ${round1.toLocaleString('id-ID')}</button>` : ''}
            ${round2 > round1 ? `<button type="button" onclick="setCashAmount(${round2})" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-[11px] font-mono whitespace-nowrap">Rp ${round2.toLocaleString('id-ID')}</button>` : ''}
        `;

        calculateChange();
        document.getElementById('modalPayment').classList.remove('hidden');
    }

    function setCashAmount(amt) {
        document.getElementById('inputAmountPaid').value = amt;
        calculateChange();
    }

    function setPaymentMethod(method) {
        paymentMethod = method;
        const btnCash = document.getElementById('btnMethodCash');
        const btnBank = document.getElementById('btnMethodBank');
        if (method === 'Cash') {
            btnCash.className = 'p-2.5 border-2 border-purple-600 bg-purple-50 text-purple-900 rounded-xl font-bold flex items-center justify-center gap-2';
            btnBank.className = 'p-2.5 border-2 border-gray-200 text-gray-600 rounded-xl font-bold flex items-center justify-center gap-2';
        } else {
            btnBank.className = 'p-2.5 border-2 border-purple-600 bg-purple-50 text-purple-900 rounded-xl font-bold flex items-center justify-center gap-2';
            btnCash.className = 'p-2.5 border-2 border-gray-200 text-gray-600 rounded-xl font-bold flex items-center justify-center gap-2';
        }
    }

    function saveDraftCart() {
        if (cart.length === 0) {
            alert('Keranjang belanja kosong. Tambahkan item sebelum menyimpan draft.');
            return;
        }
        localStorage.setItem('pos_draft_cart', JSON.stringify(cart));
        alert('Draft pesanan kasir berhasil disimpan (' + cart.length + ' item).');
    }

    function calculateChange() {
        let subtotal = 0;
        cart.forEach(i => subtotal += (i.qty * i.price));
        const total = subtotal + Math.round(subtotal * 0.11);
        const paid = parseFloat(document.getElementById('inputAmountPaid').value) || 0;
        const change = Math.max(0, paid - total);
        document.getElementById('displayChange').innerText = 'Rp ' + change.toLocaleString('id-ID');
    }

    function submitCheckout() {
        const paid = parseFloat(document.getElementById('inputAmountPaid').value) || 0;
        const items = cart.map(i => ({ variant_sku: i.sku, qty: i.qty, unit_price: i.price }));

        let subtotal = 0;
        cart.forEach(i => subtotal += (i.qty * i.price));
        const total = subtotal + Math.round(subtotal * 0.11);

        if (paymentMethod === 'Cash' && paid < total) {
            alert(`Nominal pembayaran (Rp ${paid.toLocaleString('id-ID')}) kurang dari total tagihan (Rp ${total.toLocaleString('id-ID')}).`);
            return;
        }

        const btnSubmit = document.getElementById('btnSubmitPayment');
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Memproses...';

        fetch('{{ route('pos.checkout') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                items: items,
                payment_method: paymentMethod,
                amount_paid: paid
            })
        })
        .then(async res => {
            const data = await res.json().catch(() => null);
            if (!res.ok) {
                const errorMsg = data && data.message ? data.message : `Terjadi kesalahan (Kode: ${res.status})`;
                throw new Error(errorMsg);
            }
            return data;
        })
        .then(data => {
            if (data && data.success) {
                document.getElementById('modalPayment').classList.add('hidden');
                showReceiptModal(data.order);
            } else {
                showErrorPopup(data ? data.message : 'Transaksi ditolak: Stok tidak mencukupi');
            }
        })
        .catch(err => {
            showErrorPopup(err.message || 'Transaksi ditolak: Stok tidak mencukupi');
        })
        .finally(() => {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = 'Selesaikan Transaksi & Cetak';
        });
    }

    function showErrorPopup(msg) {
        const errorModal = document.getElementById('modalStockError');
        const errorText = document.getElementById('modalStockErrorMessage');
        if (errorModal && errorText) {
            errorText.innerText = msg;
            errorModal.classList.remove('hidden');
        }
        alert(msg);
    }

    function closeStockErrorModal() {
        const modal = document.getElementById('modalStockError');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function showReceiptModal(order) {
        document.getElementById('receiptNumber').innerText = order.order_number;
        const now = new Date();
        document.getElementById('receiptDate').innerText = now.toLocaleDateString('id-ID') + ' ' + now.toLocaleTimeString('id-ID');
        document.getElementById('receiptCashier').innerText = '{{ auth()->user()?->name ?? "Ayu" }}';
        document.getElementById('receiptPaymentMethod').innerText = order.payment_method;

        let itemsHtml = '';
        if (order.lines && order.lines.length > 0) {
            order.lines.forEach(l => {
                const prodName = l.product ? l.product.name : l.variant_sku;
                itemsHtml += `
                    <div class="flex justify-between items-start text-[10px]">
                        <div>
                            <div class="font-bold text-gray-900">${prodName}</div>
                            <div class="text-gray-400 font-mono">${l.variant_sku} · ${l.qty}x @ Rp ${parseFloat(l.unit_price).toLocaleString('id-ID')}</div>
                        </div>
                        <div class="font-bold text-gray-900">
                            Rp ${parseFloat(l.subtotal).toLocaleString('id-ID')}
                        </div>
                    </div>
                `;
            });
        }
        document.getElementById('receiptItems').innerHTML = itemsHtml;

        document.getElementById('receiptSubtotal').innerText = 'Rp ' + parseFloat(order.subtotal).toLocaleString('id-ID');
        document.getElementById('receiptTax').innerText = 'Rp ' + parseFloat(order.tax_amount).toLocaleString('id-ID');
        document.getElementById('receiptTotal').innerText = 'Rp ' + parseFloat(order.total_amount).toLocaleString('id-ID');
        document.getElementById('receiptPaid').innerText = 'Rp ' + parseFloat(order.amount_paid).toLocaleString('id-ID');
        document.getElementById('receiptChange').innerText = 'Rp ' + parseFloat(order.change_amount).toLocaleString('id-ID');

        document.getElementById('modalReceipt').classList.remove('hidden');
        clearCart();
        localStorage.removeItem('pos_draft_cart');
    }

    function finishTransaction() {
        document.getElementById('modalReceipt').classList.add('hidden');
        window.location.reload();
    }

    function calculateSessionVariance(recorded) {
        const counted = parseFloat(document.getElementById('inputCountedCash').value) || 0;
        const diff = counted - recorded;
        const box = document.getElementById('varianceAlertBox');
        const disp = document.getElementById('varianceDisplay');

        if (diff === 0) {
            box.className = 'p-3 bg-emerald-50 text-emerald-800 rounded-xl border border-emerald-200 text-xs font-semibold flex items-center justify-between';
            disp.innerText = 'Rp 0 (Cocok)';
        } else if (diff < 0) {
            box.className = 'p-3 bg-red-50 text-red-800 rounded-xl border border-red-200 text-xs font-semibold flex items-center justify-between';
            disp.innerText = '- Rp ' + Math.abs(diff).toLocaleString('id-ID') + ' (Kurang - Masuk Akun 6100)';
        } else {
            box.className = 'p-3 bg-amber-50 text-amber-800 rounded-xl border border-amber-200 text-xs font-semibold flex items-center justify-between';
            disp.innerText = '+ Rp ' + diff.toLocaleString('id-ID') + ' (Lebih - Masuk Akun 6100)';
        }
    }

    // Category Filter
    function filterCategory(cat) {
        document.querySelectorAll('.category-btn').forEach(btn => {
            if (btn.getAttribute('data-category') === cat) {
                btn.className = 'category-btn px-3 py-1.5 rounded-lg font-medium whitespace-nowrap transition bg-[#4B2879] text-white font-semibold';
            } else {
                btn.className = 'category-btn px-3 py-1.5 rounded-lg font-medium whitespace-nowrap transition bg-gray-100 text-gray-600 hover:bg-gray-200';
            }
        });

        const cards = document.querySelectorAll('.product-card');
        cards.forEach(card => {
            const cardCat = card.getAttribute('data-category');
            const cardName = card.getAttribute('data-name');
            if (cat === 'Semua' || cardCat.includes(cat) || cardName.includes(cat)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Live Search
    document.getElementById('posSearch').addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase();
        document.querySelectorAll('.product-card').forEach(card => {
            const sku = card.getAttribute('data-sku').toLowerCase();
            const name = card.getAttribute('data-name').toLowerCase();
            if (sku.includes(query) || name.includes(query)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    });
</script>
@endpush
@endsection

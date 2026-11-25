{{-- ══════════════════════════════════════════════════════════════════
     ROLE-BASED NOTIFICATION BELL
     Setiap role mendapat notifikasi yang berbeda sesuai tanggung jawabnya.
     Dipanggil dari layouts/app.blade.php di dalam top bar.
══════════════════════════════════════════════════════════════════ --}}
@php
    $role        = auth()->user()?->role ?? '';
    $notifItems  = [];   // ['type'=>'danger|warning|info|success', 'icon'=>'...', 'title'=>'...', 'subtitle'=>'...', 'link'=>'...']
    $notifCount  = 0;

    // ── OWNER ────────────────────────────────────────────────────────────
    if ($role === 'owner') {
        // Stok kritis (gabungan semua lokasi)
        $criticalStock = \App\Models\InventoryStock::with('product')
            ->where('location_code', '!=', 'QC-HOLD')
            ->where('on_hand', '<=', 5)->get()
            ->groupBy('variant_sku');
        foreach ($criticalStock as $sku => $items) {
            $name = $items->first()->product?->name ?? $sku;
            $total = $items->sum('on_hand');
            $notifItems[] = [
                'type'     => $total == 0 ? 'danger' : 'warning',
                'icon'     => $total == 0 ? 'fa-box-open' : 'fa-triangle-exclamation',
                'title'    => $name . ' — Stok ' . ($total == 0 ? 'Habis' : 'Menipis'),
                'subtitle' => $items->map(fn($s)=>$s->location_code.': '.$s->on_hand.' unit')->join(' | '),
                'link'     => route('inventory.index', ['tab'=>'stocks']),
            ];
        }

        // Invoice posted belum lunas
        $unpaidInvoices = \App\Models\CustomerInvoice::where('status', 'Posted')
            ->where('residual_amount', '>', 0)->count();
        if ($unpaidInvoices > 0) {
            $notifItems[] = [
                'type'     => 'warning',
                'icon'     => 'fa-file-invoice-dollar',
                'title'    => "{$unpaidInvoices} Invoice Belum Dibayar",
                'subtitle' => 'Customer invoice menunggu pelunasan',
                'link'     => route('accounting.index', ['tab'=>'invoices']),
            ];
        }

        // SO Draft menunggu approval diskon
        $pendingDiscount = \App\Models\SalesOrder::where('status', 'Draft')
            ->where('discount_approved', false)
            ->whereHas('lines', fn($q) => $q->where('discount_percent', '>', 10))
            ->count();
        if ($pendingDiscount > 0) {
            $notifItems[] = [
                'type'     => 'danger',
                'icon'     => 'fa-badge-percent',
                'title'    => "{$pendingDiscount} SO Menunggu Persetujuan Diskon",
                'subtitle' => 'Diskon >10% perlu disetujui Owner sebelum bisa dikonfirmasi (SR-07)',
                'link'     => route('dashboard'),
            ];
        }

        // Vendor bill posted belum lunas
        $unpaidBills = \App\Models\VendorBill::where('status', 'Posted')
            ->where('residual_amount', '>', 0)->count();
        if ($unpaidBills > 0) {
            $notifItems[] = [
                'type'     => 'info',
                'icon'     => 'fa-receipt',
                'title'    => "{$unpaidBills} Vendor Bill Menunggu Pembayaran",
                'subtitle' => 'Utang usaha perlu dilunasi',
                'link'     => route('accounting.index', ['tab'=>'bills']),
            ];
        }
    }

    // ── MASTER ADMIN ─────────────────────────────────────────────────────
    elseif ($role === 'master_admin') {
        // Login gagal terbaru
        $failedLogins = \App\Models\AuditLog::where('action', 'LIKE', '%FAIL%')
            ->orWhere('action', 'LIKE', '%REJECT%')
            ->latest()->take(5)->get();
        if ($failedLogins->count() > 0) {
            $notifItems[] = [
                'type'     => 'warning',
                'icon'     => 'fa-shield-halved',
                'title'    => $failedLogins->count() . ' Aktivitas Ditolak/Gagal',
                'subtitle' => 'Cek audit log untuk detail investigasi',
                'link'     => route('dashboard'),
            ];
        }

        // User terbaru
        $newUsers = \App\Models\User::latest()->take(3)->get();
        if ($newUsers->count() > 0) {
            $notifItems[] = [
                'type'     => 'info',
                'icon'     => 'fa-users',
                'title'    => 'Pengguna Sistem: ' . \App\Models\User::count() . ' Akun Aktif',
                'subtitle' => 'Terakhir: ' . $newUsers->first()->name . ' (' . $newUsers->first()->role . ')',
                'link'     => route('dashboard'),
            ];
        }

        // Stok kritis (sama seperti owner)
        $criticalStock = \App\Models\InventoryStock::with('product')
            ->where('location_code', '!=', 'QC-HOLD')
            ->where('on_hand', '<=', 5)->get()
            ->groupBy('variant_sku');
        foreach ($criticalStock->take(3) as $sku => $items) {
            $name  = $items->first()->product?->name ?? $sku;
            $total = $items->sum('on_hand');
            $notifItems[] = [
                'type'     => $total == 0 ? 'danger' : 'warning',
                'icon'     => 'fa-box',
                'title'    => $name . ' — Stok ' . ($total == 0 ? 'Habis' : 'Menipis'),
                'subtitle' => $items->map(fn($s)=>$s->location_code.': '.$s->on_hand.' unit')->join(' | '),
                'link'     => route('inventory.index', ['tab'=>'stocks']),
            ];
        }
    }

    // ── WAREHOUSE ────────────────────────────────────────────────────────
    elseif ($role === 'warehouse') {
        // SO payment confirmed — siap dikirim Warehouse
        $readyToShip = \App\Models\SalesOrder::where('status', 'Confirmed')
            ->where('payment_confirmed', true)
            ->whereHas('deliveryOrders', fn($q) => $q->where('status', 'Ready'))
            ->count();
        if ($readyToShip > 0) {
            $notifItems[] = [
                'type'     => 'danger',
                'icon'     => 'fa-truck-fast',
                'title'    => "{$readyToShip} SO Siap Dikirim — Pembayaran Dikonfirmasi Finance",
                'subtitle' => 'Proses pengiriman & validasi DO segera',
                'link'     => route('sales.index'),
            ];
        }
        // Stok habis di WH-JKT
        $outWh = \App\Models\InventoryStock::with('product')
            ->where('location_code', 'WH-JKT')
            ->where('on_hand', 0)->get();
        foreach ($outWh as $s) {
            $notifItems[] = [
                'type'     => 'danger',
                'icon'     => 'fa-box-open',
                'title'    => ($s->product?->name ?? $s->variant_sku) . ' — HABIS di Gudang',
                'subtitle' => 'WH-JKT: 0 unit — segera restock',
                'link'     => route('inventory.index', ['tab'=>'stocks']),
            ];
        }

        // Stok menipis di WH-JKT
        $lowWh = \App\Models\InventoryStock::with('product')
            ->where('location_code', 'WH-JKT')
            ->where('on_hand', '>', 0)
            ->where('on_hand', '<=', 5)->get();
        foreach ($lowWh as $s) {
            $notifItems[] = [
                'type'     => 'warning',
                'icon'     => 'fa-triangle-exclamation',
                'title'    => ($s->product?->name ?? $s->variant_sku) . ' — Stok Menipis',
                'subtitle' => 'WH-JKT: ' . $s->on_hand . ' unit tersisa',
                'link'     => route('inventory.index', ['tab'=>'stocks']),
            ];
        }

        // Delivery order siap kirim (status Ready)
        $readyDo = \App\Models\DeliveryOrder::where('status', 'Ready')->count();
        if ($readyDo > 0) {
            $notifItems[] = [
                'type'     => 'info',
                'icon'     => 'fa-truck',
                'title'    => "{$readyDo} Delivery Order Siap Dikirim",
                'subtitle' => 'Validasi pengiriman & akui HPP',
                'link'     => route('inventory.index', ['tab'=>'deliveries']),
            ];
        }

        // PO konfirmasi menunggu penerimaan
        $pendingReceipt = \App\Models\PurchaseOrder::where('status', 'Confirmed')->count();
        if ($pendingReceipt > 0) {
            $notifItems[] = [
                'type'     => 'info',
                'icon'     => 'fa-clock-rotate-left',
                'title'    => "{$pendingReceipt} PO Menunggu Penerimaan Barang",
                'subtitle' => 'Input received & QC acceptance',
                'link'     => route('inventory.index', ['tab'=>'receipts']),
            ];
        }
    }

    // ── PROCUREMENT ──────────────────────────────────────────────────────
    elseif ($role === 'procurement') {
        // Stok habis (butuh PO)
        $outStock = \App\Models\InventoryStock::with('product')
            ->where('location_code', '!=', 'QC-HOLD')
            ->where('on_hand', 0)->get()
            ->groupBy('variant_sku');
        foreach ($outStock as $sku => $items) {
            $notifItems[] = [
                'type'     => 'danger',
                'icon'     => 'fa-cart-plus',
                'title'    => ($items->first()->product?->name ?? $sku) . ' — Perlu PO Baru',
                'subtitle' => 'Stok habis di ' . $items->map(fn($s)=>$s->location_code)->join(', '),
                'link'     => route('purchase.index'),
            ];
        }

        // Stok menipis (perlu reorder)
        $lowStock = \App\Models\InventoryStock::with('product')
            ->where('location_code', '!=', 'QC-HOLD')
            ->where('on_hand', '>', 0)
            ->where('on_hand', '<=', 5)->get()
            ->groupBy('variant_sku');
        foreach ($lowStock as $sku => $items) {
            $notifItems[] = [
                'type'     => 'warning',
                'icon'     => 'fa-triangle-exclamation',
                'title'    => ($items->first()->product?->name ?? $sku) . ' — Pertimbangkan Reorder',
                'subtitle' => $items->map(fn($s)=>$s->location_code.': '.$s->on_hand.' unit')->join(' | '),
                'link'     => route('purchase.index'),
            ];
        }

        // PO draft (belum dikonfirmasi)
        $draftPo = \App\Models\PurchaseOrder::where('status', 'RFQ')->count();
        if ($draftPo > 0) {
            $notifItems[] = [
                'type'     => 'info',
                'icon'     => 'fa-file-pen',
                'title'    => "{$draftPo} RFQ/PO Draft Belum Dikonfirmasi",
                'subtitle' => 'Konfirmasi PO untuk proses pengiriman',
                'link'     => route('purchase.index'),
            ];
        }
    }

    // ── SALES ────────────────────────────────────────────────────────────
    elseif ($role === 'sales') {
        // Lead baru belum dikonversi
        $newLeads = \App\Models\CrmLead::where('stage', 'New')
            ->whereNull('sales_order_id')->count();
        if ($newLeads > 0) {
            $notifItems[] = [
                'type'     => 'info',
                'icon'     => 'fa-star',
                'title'    => "{$newLeads} Lead Baru Menunggu Konversi",
                'subtitle' => 'Konversi lead menjadi Quotation',
                'link'     => route('sales.index', ['tab'=>'leads']),
            ];
        }

        // SO draft belum dikonfirmasi
        $draftSo = \App\Models\SalesOrder::where('status', 'Draft')->count();
        if ($draftSo > 0) {
            $notifItems[] = [
                'type'     => 'warning',
                'icon'     => 'fa-file-pen',
                'title'    => "{$draftSo} Sales Order Draft Belum Dikonfirmasi",
                'subtitle' => 'Konfirmasi SO untuk reservasi stok',
                'link'     => route('sales.index'),
            ];
        }

        // SO Confirmed menunggu konfirmasi pembayaran dari Finance
        $waitingPayment = \App\Models\SalesOrder::where('status', 'Confirmed')
            ->where('payment_confirmed', false)->count();
        if ($waitingPayment > 0) {
            $notifItems[] = [
                'type'     => 'warning',
                'icon'     => 'fa-clock',
                'title'    => "{$waitingPayment} SO Menunggu Konfirmasi Pembayaran Finance",
                'subtitle' => 'Finance belum menyetujui — pengiriman belum bisa diproses',
                'link'     => route('sales.index'),
            ];
        }

        // SO yang sudah disetujui Finance — siap dikirim Warehouse
        $readyToShip = \App\Models\SalesOrder::where('status', 'Confirmed')
            ->where('payment_confirmed', true)->count();
        if ($readyToShip > 0) {
            $notifItems[] = [
                'type'     => 'success',
                'icon'     => 'fa-truck-fast',
                'title'    => "{$readyToShip} SO Siap Dikirim",
                'subtitle' => 'Pembayaran sudah dikonfirmasi Finance — proses pengiriman',
                'link'     => route('sales.index'),
            ];
        }

        // SO confirmed, delivery sudah done, belum diinvoice
        $pendingInvoice = \App\Models\SalesOrder::whereIn('status', ['Confirmed', 'Shipped'])
            ->whereDoesntHave('invoices', fn($q) => $q->whereIn('status', ['Posted', 'Paid']))
            ->whereHas('lines', fn($q) => $q->whereRaw('delivered_qty > invoiced_qty'))
            ->count();
        if ($pendingInvoice > 0) {
            $notifItems[] = [
                'type'     => 'warning',
                'icon'     => 'fa-file-invoice',
                'title'    => "{$pendingInvoice} SO Siap Diinvoice",
                'subtitle' => 'Barang sudah terkirim, buat faktur sekarang',
                'link'     => route('sales.index'),
            ];
        }
    }

    // ── FINANCE ──────────────────────────────────────────────────────────
    elseif ($role === 'finance') {

        // SO Confirmed menunggu konfirmasi pembayaran Finance
        $pendingPaymentSo = \App\Models\SalesOrder::where('status', 'Confirmed')
            ->where('payment_confirmed', false)->count();
        if ($pendingPaymentSo > 0) {
            $notifItems[] = [
                'type'     => 'danger',
                'icon'     => 'fa-circle-check',
                'title'    => "{$pendingPaymentSo} Sales Order Menunggu Konfirmasi Pembayaran",
                'subtitle' => 'Finance wajib konfirmasi sebelum Warehouse bisa kirim barang',
                'link'     => route('sales.index'),
            ];
        }
        // Invoice posted belum lunas
        $unpaidInv = \App\Models\CustomerInvoice::where('status', 'Posted')
            ->where('residual_amount', '>', 0)->get();
        if ($unpaidInv->count() > 0) {
            $totalAr = $unpaidInv->sum('residual_amount');
            $notifItems[] = [
                'type'     => 'warning',
                'icon'     => 'fa-file-invoice-dollar',
                'title'    => $unpaidInv->count() . ' Invoice Belum Dibayar',
                'subtitle' => 'Total AR: Rp ' . number_format($totalAr, 0, ',', '.'),
                'link'     => route('accounting.index', ['tab'=>'invoices']),
            ];
        }

        // Vendor bill baru dari gudang (dibuat dalam 24 jam terakhir, belum dibayar)
        $newBills = \App\Models\VendorBill::where('status', 'Posted')
            ->where('residual_amount', '>', 0)
            ->where('created_at', '>=', now()->subDay())
            ->get();
        if ($newBills->count() > 0) {
            $notifItems[] = [
                'type'     => 'danger',
                'icon'     => 'fa-bell',
                'title'    => $newBills->count() . ' Vendor Bill Baru dari Gudang!',
                'subtitle' => 'Total: Rp ' . number_format($newBills->sum('residual_amount'), 0, ',', '.') . ' — segera proses pembayaran',
                'link'     => route('accounting.index', ['tab'=>'bills']),
            ];
        }

        // Vendor bill posted belum lunas (semua)
        $unpaidBill = \App\Models\VendorBill::where('status', 'Posted')
            ->where('residual_amount', '>', 0)->get();
        if ($unpaidBill->count() > 0) {
            $totalAp = $unpaidBill->sum('residual_amount');
            $notifItems[] = [
                'type'     => 'info',
                'icon'     => 'fa-receipt',
                'title'    => $unpaidBill->count() . ' Total Vendor Bill Menunggu Pembayaran',
                'subtitle' => 'Total AP: Rp ' . number_format($totalAp, 0, ',', '.'),
                'link'     => route('accounting.index', ['tab'=>'bills']),
            ];
        }
    }

    // ── CASHIER ──────────────────────────────────────────────────────────
    elseif ($role === 'cashier') {
        // Stok menipis di STORE-BDG saja
        $lowStore = \App\Models\InventoryStock::with('product')
            ->where('location_code', 'STORE-BDG')
            ->where('on_hand', '<=', 5)
            ->where('on_hand', '>', 0)->get();
        foreach ($lowStore as $s) {
            $notifItems[] = [
                'type'     => 'warning',
                'icon'     => 'fa-triangle-exclamation',
                'title'    => ($s->product?->name ?? $s->variant_sku) . ' — Sisa ' . $s->on_hand . ' unit di Toko',
                'subtitle' => 'Minta transfer stok dari gudang',
                'link'     => route('pos.index'),
            ];
        }

        // Stok habis di STORE-BDG
        $outStore = \App\Models\InventoryStock::with('product')
            ->where('location_code', 'STORE-BDG')
            ->where('on_hand', 0)->get();
        foreach ($outStore as $s) {
            $notifItems[] = [
                'type'     => 'danger',
                'icon'     => 'fa-box-open',
                'title'    => ($s->product?->name ?? $s->variant_sku) . ' — HABIS di Toko',
                'subtitle' => 'Tidak dapat dijual — minta restock',
                'link'     => route('pos.index'),
            ];
        }

        // Sesi POS aktif
        $activeSession = \App\Models\PosSession::where('status', 'Opened')
            ->where('location_code', 'STORE-BDG')->first();
        if ($activeSession) {
            $notifItems[] = [
                'type'     => 'success',
                'icon'     => 'fa-cash-register',
                'title'    => 'Sesi POS Aktif: ' . $activeSession->session_id,
                'subtitle' => $activeSession->sales_count . ' transaksi · Kas: Rp ' . number_format($activeSession->recorded_cash_idr, 0, ',', '.'),
                'link'     => route('pos.index'),
            ];
        }
    }

    // ── AUDITOR ──────────────────────────────────────────────────────────
    elseif ($role === 'auditor') {
        // Trail krusial terbaru
        $recentTrails = \App\Models\AuditTrail::latest()->take(5)->get();
        if ($recentTrails->count() > 0) {
            $notifItems[] = [
                'type'     => 'warning',
                'icon'     => 'fa-magnifying-glass-chart',
                'title'    => $recentTrails->count() . ' Perubahan Data Krusial Terbaru',
                'subtitle' => 'Aksi: ' . $recentTrails->pluck('action')->unique()->take(3)->join(', '),
                'link'     => route('dashboard'),
            ];
        }

        // Aksi REJECT di audit log
        $rejectLogs = \App\Models\AuditLog::where('action', 'LIKE', 'REJECT%')->count();
        if ($rejectLogs > 0) {
            $notifItems[] = [
                'type'     => 'danger',
                'icon'     => 'fa-shield-halved',
                'title'    => "{$rejectLogs} Aktivitas Ditolak Tercatat",
                'subtitle' => 'Pelanggaran aturan bisnis — perlu investigasi',
                'link'     => route('dashboard'),
            ];
        }
    }

    $notifCount = count($notifItems);

    // Warna per type
    $typeStyles = [
        'danger'  => ['bg' => 'bg-red-50',    'icon_bg' => 'bg-red-100',    'icon_color' => 'text-red-600',    'badge' => 'bg-red-100 text-red-700',    'border' => 'border-red-200'],
        'warning' => ['bg' => 'bg-amber-50',   'icon_bg' => 'bg-amber-100',  'icon_color' => 'text-amber-600',  'badge' => 'bg-amber-100 text-amber-700', 'border' => 'border-amber-200'],
        'info'    => ['bg' => 'bg-blue-50',    'icon_bg' => 'bg-blue-100',   'icon_color' => 'text-blue-600',   'badge' => 'bg-blue-100 text-blue-700',   'border' => 'border-blue-200'],
        'success' => ['bg' => 'bg-emerald-50', 'icon_bg' => 'bg-emerald-100','icon_color' => 'text-emerald-600','badge' => 'bg-emerald-100 text-emerald-700','border'=>'border-emerald-200'],
    ];
@endphp

{{-- ── Tombol lonceng ─────────────────────────────────────────────── --}}
<div class="relative" id="notifBell">
    <button onclick="toggleNotifPanel()"
            class="relative w-9 h-9 flex items-center justify-center rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 transition">
        <i class="fa-solid fa-bell text-sm"></i>
        @if($notifCount > 0)
        <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 flex items-center justify-center
                     rounded-full bg-red-500 text-white text-[10px] font-bold leading-none
                     ring-2 ring-white {{ $notifCount > 0 ? 'animate-pulse' : '' }}">
            {{ $notifCount > 9 ? '9+' : $notifCount }}
        </span>
        @endif
    </button>

    {{-- ── Panel dropdown ──────────────────────────────────────────── --}}
    <div id="notifPanel"
         class="hidden absolute right-0 top-full mt-2 w-80 bg-white rounded-2xl shadow-2xl border border-gray-100 z-50 overflow-hidden">

        {{-- Header --}}
        <div class="flex items-center justify-between px-4 py-3 bg-gray-50 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-bell text-purple-600 text-sm"></i>
                <span class="text-sm font-bold text-gray-900">Notifikasi</span>
                @if($notifCount > 0)
                <span class="px-1.5 py-0.5 bg-red-100 text-red-700 rounded-full text-[10px] font-bold">
                    {{ $notifCount }}
                </span>
                @endif
            </div>
            <span class="text-[10px] text-gray-400 font-semibold uppercase">
                {{ auth()->user()?->role }}
            </span>
        </div>

        {{-- List --}}
        <div class="max-h-96 overflow-y-auto divide-y divide-gray-50">
            @if($notifCount === 0)
                <div class="px-4 py-10 text-center text-gray-400 text-xs">
                    <i class="fa-solid fa-check-circle text-2xl text-emerald-300 mb-2 block"></i>
                    Semua berjalan normal. Tidak ada notifikasi.
                </div>
            @else
                @foreach($notifItems as $notif)
                @php $s = $typeStyles[$notif['type']] ?? $typeStyles['info']; @endphp
                <a href="{{ $notif['link'] }}" onclick="toggleNotifPanel()"
                   class="flex items-start gap-3 px-4 py-3 hover:{{ $s['bg'] }} transition">
                    <div class="w-8 h-8 rounded-lg {{ $s['icon_bg'] }} {{ $s['icon_color'] }} flex items-center justify-center flex-shrink-0 text-sm mt-0.5">
                        <i class="fa-solid {{ $notif['icon'] }}"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-xs font-bold text-gray-900 leading-snug">{{ $notif['title'] }}</div>
                        <div class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">{{ $notif['subtitle'] }}</div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-[9px] text-gray-300 flex-shrink-0 mt-1"></i>
                </a>
                @endforeach
            @endif
        </div>

        {{-- Footer --}}
        <div class="px-4 py-2.5 bg-gray-50 border-t border-gray-100 text-[10px] text-gray-400 text-center">
            Notifikasi disesuaikan untuk peran <strong class="text-gray-600 uppercase">{{ auth()->user()?->role }}</strong>
        </div>
    </div>
</div>

{{-- ── Toast muncul sesaat saat page load ─────────────────────────── --}}
@if($notifCount > 0)
@php
    $toastDangers  = collect($notifItems)->where('type', 'danger');
    $toastWarnings = collect($notifItems)->where('type', 'warning');
@endphp
<div id="stockToast"
     class="fixed bottom-6 right-6 z-[99] flex flex-col gap-2 max-w-xs w-full"
     style="transform: translateY(120px); opacity: 0; transition: all 0.5s cubic-bezier(.21,1.02,.73,1);">

    @if($toastDangers->count() > 0)
    <div class="flex items-start gap-3 p-3.5 bg-red-600 text-white rounded-xl shadow-2xl">
        <i class="fa-solid fa-circle-xmark text-lg flex-shrink-0 mt-0.5"></i>
        <div class="flex-1 min-w-0">
            <div class="text-xs font-bold">{{ $toastDangers->count() }} Notifikasi Kritis!</div>
            <div class="text-[10px] mt-0.5 opacity-90 truncate">{{ $toastDangers->first()['title'] }}</div>
        </div>
        <button onclick="dismissToast()" class="text-white/70 hover:text-white text-xs flex-shrink-0 mt-0.5">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    @if($toastWarnings->count() > 0)
    <div class="flex items-start gap-3 p-3.5 bg-amber-500 text-white rounded-xl shadow-2xl">
        <i class="fa-solid fa-triangle-exclamation text-lg flex-shrink-0 mt-0.5"></i>
        <div class="flex-1 min-w-0">
            <div class="text-xs font-bold">{{ $toastWarnings->count() }} Peringatan</div>
            <div class="text-[10px] mt-0.5 opacity-90 truncate">{{ $toastWarnings->first()['title'] }}</div>
        </div>
        <button onclick="dismissToast()" class="text-white/70 hover:text-white text-xs flex-shrink-0 mt-0.5">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    <div class="flex gap-2">
        <button onclick="openNotifPanel()"
                class="flex-1 py-1.5 bg-white text-gray-800 rounded-lg text-[10px] font-bold shadow hover:bg-gray-50 transition">
            <i class="fa-solid fa-bell mr-1 text-purple-600"></i> Lihat Detail
        </button>
        <button onclick="dismissToast()"
                class="flex-1 py-1.5 bg-black/20 text-white rounded-lg text-[10px] font-bold hover:bg-black/30 transition">
            Tutup
        </button>
    </div>
</div>
@endif

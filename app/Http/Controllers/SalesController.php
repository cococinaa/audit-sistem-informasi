<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\CrmLead;
use App\Models\CustomerInvoice;
use App\Models\DeliveryOrder;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\SalesOrder;
use App\Services\AuditService;
use App\Services\InventoryService;
use App\Services\SalesService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'orders');
        $search = $request->get('search');

        // Finance hanya boleh lihat tab orders
        if (Auth::user()->role === 'finance' && $tab !== 'orders') {
            return redirect()->route('sales.index', ['tab' => 'orders'])
                ->with('error', 'Akses ditolak: Finance hanya dapat melihat daftar order untuk konfirmasi pembayaran.');
        }

        $ordersQuery = SalesOrder::with(['customer', 'lines.product'])->latest();
        if ($search) {
            $ordersQuery->where('order_number', 'like', "%{$search}%")
                ->orWhereHas('customer', fn($q) => $q->where('name', 'like', "%{$search}%"));
        }

        $orders = $ordersQuery->get();
        $leads = CrmLead::with('customer')->get();
        $returns = ProductReturn::with('product')->latest()->get();
        $customers = Contact::where('type', 'customer')->get();
        $products = Product::with(['stocks' => fn($q) => $q->whereIn('location_code', ['WH-JKT', 'STORE-BDG'])])->get();

        return view('sales.index', compact('orders', 'leads', 'returns', 'customers', 'products', 'tab', 'search'));
    }

    public function show(int $id)
    {
        $order = SalesOrder::with(['customer', 'lines.product', 'deliveryOrders.lines', 'invoices.lines'])->findOrFail($id);
        $logs = AuditLog::where('document_number', $order->order_number)->latest()->get();

        return view('sales.show', compact('order', 'logs'));
    }

    public function store(Request $request)
    {
        if (Auth::user()->role === 'finance') {
            return back()->with('error', 'Akses ditolak: Finance tidak dapat membuat Sales Order.');
        }

        $data = $request->validate([
            'customer_id' => 'required|exists:contacts,id',
            'order_date' => 'required|date',
            'payment_terms' => 'required|string',
            'warehouse_code' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.variant_sku' => 'required|exists:products,variant_sku',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        try {
            $so = SalesService::createQuotation($data, $data['items'], Auth::user());
            return redirect()->route('sales.show', $so->id)->with('success', "Order {$so->order_number} berhasil dibuat.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function confirm(int $id)
    {
        if (Auth::user()->role === 'finance') {
            return back()->with('error', 'Akses ditolak: Finance tidak dapat mengkonfirmasi Sales Order.');
        }

        try {
            $order = SalesService::confirmSalesOrder($id, Auth::user());
            return redirect()->route('sales.show', $order->id)->with('success', "Pesanan {$order->order_number} berhasil disahkan! Dokumen terkunci dan stok di-reservasi.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Owner menyetujui diskon >10% pada Sales Order (SR-07)
     */
    public function approveDiscount(int $id)
    {
        if (!Auth::user()->isOwner()) {
            return back()->with('error', 'Akses ditolak: Hanya Owner yang dapat menyetujui diskon lebih dari 10%.');
        }

        $order = SalesOrder::with('lines')->findOrFail($id);

        if ($order->status !== 'Draft') {
            return back()->with('error', 'Hanya SO berstatus Draft yang dapat disetujui diskonnya.');
        }

        $maxDiscount = $order->lines->max('discount_percent');
        if ($maxDiscount <= 10) {
            return back()->with('error', 'SO ini tidak memiliki diskon lebih dari 10%, tidak perlu approval.');
        }

        $order->update([
            'discount_approved'    => true,
            'discount_approved_by' => Auth::user()->name,
            'discount_approved_at' => now(),
        ]);

        $order->lines()->update(['discount_approved' => true]);

        AuditService::log(
            'DISCOUNT_APPROVED',
            'SalesOrder',
            $order->order_number,
            "Diskon maks {$maxDiscount}% pada SO {$order->order_number} disetujui oleh Owner " . Auth::user()->name . " (SR-07).",
            Auth::user()
        );

        AuditService::trail(
            'SO_DISCOUNT_APPROVED', 'Sales', 'SalesOrder',
            $order->order_number, 'discount_approved',
            ['discount_approved' => false],
            ['discount_approved' => true, 'approved_by' => Auth::user()->name, 'max_discount' => $maxDiscount],
            "Owner menyetujui diskon {$maxDiscount}% pada SO {$order->order_number}",
            Auth::user()
        );

        return redirect()->route('sales.show', $order->id)
            ->with('success', "Diskon pada SO {$order->order_number} berhasil disetujui! Sales sekarang dapat mengkonfirmasi order.");
    }

    /**
     * Finance konfirmasi pembayaran SO — wajib sebelum Warehouse bisa kirim barang
     */
    public function confirmPayment(Request $request, int $id)
    {
        // Hanya Finance atau Owner yang bisa konfirmasi pembayaran
        if (!Auth::user()->hasRole(['owner', 'finance'])) {
            return back()->with('error', 'Akses ditolak: Hanya Finance atau Owner yang dapat mengkonfirmasi pembayaran.');
        }

        $order = SalesOrder::findOrFail($id);

        if (!in_array($order->status, ['Confirmed', 'Shipped'])) {
            return back()->with('error', 'Hanya SO berstatus Confirmed yang dapat dikonfirmasi pembayarannya.');
        }

        $data = $request->validate([
            'payment_note' => 'nullable|string|max:255',
        ]);

        $order->update([
            'payment_confirmed'    => true,
            'payment_confirmed_by' => Auth::user()->name . ' (' . Auth::user()->role . ')',
            'payment_confirmed_at' => now(),
            'payment_note'         => $data['payment_note'] ?? 'Pembayaran dikonfirmasi oleh Finance.',
        ]);

        AuditService::log(
            'PAYMENT_CONFIRMED_BY_FINANCE',
            'SalesOrder',
            $order->order_number,
            "Pembayaran SO {$order->order_number} dikonfirmasi oleh " . Auth::user()->name . ". Warehouse kini dapat memproses pengiriman.",
            Auth::user()
        );

        AuditService::trail(
            'SO_PAYMENT_CONFIRMED',
            'Sales',
            'SalesOrder',
            $order->order_number,
            'payment_confirmed',
            ['payment_confirmed' => false],
            ['payment_confirmed' => true, 'confirmed_by' => Auth::user()->name, 'note' => $data['payment_note'] ?? null],
            "Finance mengkonfirmasi pembayaran SO {$order->order_number}",
            Auth::user()
        );

        return redirect()->route('sales.show', $order->id)
            ->with('success', "Pembayaran SO {$order->order_number} berhasil dikonfirmasi! Warehouse kini dapat memproses pengiriman.");
    }

    public function deliver(Request $request, int $id)
    {
        $order = SalesOrder::findOrFail($id);
        $do = $order->deliveryOrders()->where('status', 'Ready')->first();
        if (!$do) {
            return back()->with('error', 'Tidak ada Delivery Order yang siap dikirim.');
        }

        // Blokir pengiriman jika Finance belum konfirmasi pembayaran
        if (!$order->payment_confirmed) {
            AuditService::log(
                'REJECT_DELIVERY_PAYMENT_NOT_CONFIRMED',
                'SalesOrder',
                $order->order_number,
                "Pengiriman ditolak: Finance belum mengkonfirmasi pembayaran SO {$order->order_number}.",
                Auth::user()
            );
            return back()->with('error', 'Pengiriman ditolak: Finance belum mengkonfirmasi pembayaran untuk order ini. Hubungi tim Finance.');
        }

        $doneQtys = $request->input('done_qtys', []);
        if (empty($doneQtys)) {
            foreach ($do->lines as $line) {
                $doneQtys[$line->variant_sku] = $line->demand_qty;
            }
        }

        try {
            SalesService::executeDelivery($do->id, $doneQtys, Auth::user());
            return redirect()->route('sales.show', $order->id)->with('success', "Pengiriman {$do->do_number} berhasil divalidasi! HPP telah diakui.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function invoice(int $id)
    {
        if (Auth::user()->role === 'finance') {
            return back()->with('error', 'Akses ditolak: Finance tidak dapat membuat invoice. Hanya Sales yang dapat membuat invoice.');
        }

        $order = SalesOrder::with('lines')->findOrFail($id);

        // Validasi ketat di level controller dengan query database MySQL
        $totalDelivered = (int) DB::table('sales_order_lines')
            ->where('sales_order_id', $order->id)
            ->sum('delivered_qty');

        if ($totalDelivered <= 0) {
            AuditService::trail('REJECT_INVOICE_BEFORE_DELIVERY', 'Sales', 'CustomerInvoice', $order->order_number, null, ['delivered_qty' => 0], null, "Faktur gagal dibuat: Barang belum dikeluarkan dari gudang.", Auth::user());
            return back()->with('error', 'Faktur gagal dibuat: Barang belum dikeluarkan dari gudang');
        }

        try {
            $inv = SalesService::createCustomerInvoiceFromOrder($order, Auth::user());
            return redirect()->route('sales.invoice.print', $inv->id)->with('success', "Faktur {$inv->invoice_number} berhasil dibuat.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function printInvoice(int $invoiceId)
    {
        $invoice = CustomerInvoice::with(['lines', 'salesOrder.customer', 'salesOrder.lines.product'])->findOrFail($invoiceId);
        return view('sales.invoice-print', compact('invoice'));
    }

    public function convertLead(Request $request, string $leadCode)
    {
        try {
            $so = SalesService::convertLeadToQuotation($leadCode, Auth::user());
            return redirect()->route('sales.show', $so->id)->with('success', "Lead {$leadCode} berhasil dikonversi menjadi Quotation {$so->order_number}.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Buat Lead baru di CRM Pipeline
     */
    public function storeLead(Request $request)
    {
        $data = $request->validate([
            'customer_id'       => 'required|exists:contacts,id',
            'name'              => 'required|string|max:255',
            'expected_revenue'  => 'nullable|numeric|min:0',
        ]);

        $leadCode = 'LEAD' . str_pad(\App\Models\CrmLead::count() + 1, 4, '0', STR_PAD_LEFT);

        // Pastikan lead code unik
        while (\App\Models\CrmLead::where('lead_code', $leadCode)->exists()) {
            $leadCode = 'LEAD' . str_pad(\App\Models\CrmLead::max('id') + 2, 4, '0', STR_PAD_LEFT);
        }

        \App\Models\CrmLead::create([
            'lead_code'        => $leadCode,
            'customer_id'      => $data['customer_id'],
            'name'             => $data['name'],
            'expected_revenue' => $data['expected_revenue'] ?? 0,
            'stage'            => 'New',
        ]);

        AuditService::log(
            'LEAD_CREATED',
            'CrmLead',
            $leadCode,
            "Lead baru {$leadCode} dibuat untuk pelanggan {$data['customer_id']}: {$data['name']}",
            Auth::user()
        );

        return redirect()->route('sales.index', ['tab' => 'crm'])
            ->with('success', "Lead {$leadCode} berhasil dibuat. Klik 'Konversi ke Quotation' untuk melanjutkan.");
    }

    /**
     * Sales selesaikan pesanan setelah invoice dibuat dan dicetak
     */
    public function complete(int $id)
    {
        if (Auth::user()->role !== 'sales' && !Auth::user()->isOwner()) {
            return back()->with('error', 'Hanya Sales yang dapat menyelesaikan pesanan.');
        }

        $order = SalesOrder::with('invoices', 'lines')->findOrFail($id);

        if ($order->invoices->where('status', '!=', 'Cancelled')->count() === 0) {
            return back()->with('error', 'Invoice belum dibuat. Buat invoice terlebih dahulu sebelum menyelesaikan pesanan.');
        }

        if ($order->status === 'Done') {
            return back()->with('error', 'Pesanan sudah berstatus Done.');
        }

        $order->update(['status' => 'Done']);

        AuditService::log(
            'ORDER_COMPLETED',
            'SalesOrder',
            $order->order_number,
            "Pesanan {$order->order_number} diselesaikan oleh " . Auth::user()->name . ". Invoice sudah dibuat dan pesanan ditutup.",
            Auth::user()
        );

        AuditService::trail(
            'SO_STATUS_CHANGED',
            'Sales',
            'SalesOrder',
            $order->order_number,
            'status',
            ['status' => $order->getOriginal('status')],
            ['status' => 'Done'],
            "Pesanan {$order->order_number} diselesaikan oleh Sales",
            Auth::user()
        );

        return redirect()->route('sales.show', $order->id)
            ->with('success', "Pesanan {$order->order_number} berhasil diselesaikan!");
    }

    public function customerShow(string $id)
    {
        $customer = Contact::findOrFail($id);
        $openOrders = SalesOrder::where('customer_id', $customer->id)->latest()->get();
        $invoices = CustomerInvoice::where('customer_id', $customer->id)->latest()->get();

        return view('sales.customer_show', compact('customer', 'openOrders', 'invoices'));
    }

    /**
     * Alur 4 — Return: Return Inspection → Stock Move / QC-HOLD → Credit Note → Cash Adjustment
     */
    public function storeReturn(Request $request)
    {
        $data = $request->validate([
            'origin_reference' => 'required|string|max:50',
            'pos_order_id'     => 'nullable|exists:pos_orders,id',
            'variant_sku'      => 'required|exists:products,variant_sku',
            'qty'              => 'required|integer|min:1',
            'disposition'      => 'required|in:Resellable,Damaged / Defective',
        ]);

        try {
            $return = InventoryService::processReturn($data, Auth::user());

            $msg = $data['disposition'] === 'Resellable'
                ? "Retur {$return->return_number} berhasil: {$data['qty']} unit kembali ke STORE-BDG. HPP dan Pendapatan dibalik."
                : "Retur {$return->return_number} berhasil: {$data['qty']} unit masuk QC-HOLD (karantina). Pendapatan dibalik, HPP tidak dibalik.";

            return redirect()->route('sales.index', ['tab' => 'returns'])->with('success', $msg);
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Cancel a Sales Order — releases stock reservations
     */
    public function cancel(int $id)
    {
        $order = SalesOrder::with('lines')->findOrFail($id);

        if (!in_array($order->status, ['Draft', 'Confirmed'])) {
            return back()->with('error', 'Hanya pesanan Draft atau Confirmed yang dapat dibatalkan.');
        }

        try {
            DB::transaction(function () use ($order) {
                // Release stock reservations for confirmed orders
                if ($order->status === 'Confirmed') {
                    foreach ($order->lines as $line) {
                        InventoryService::releaseReservation(
                            $line->variant_sku,
                            $order->warehouse_code,
                            $line->qty,
                            Auth::user()
                        );
                    }
                    // Cancel pending delivery orders
                    $order->deliveryOrders()->whereIn('status', ['Waiting', 'Ready'])->update(['status' => 'Cancelled']);
                }

                $order->update(['status' => 'Cancelled', 'locked' => false]);

                AuditService::trail(
                    'ORDER_CANCELLED',
                    'Sales',
                    'SalesOrder',
                    $order->order_number,
                    'status',
                    ['status' => $order->status, 'locked' => true],
                    ['status' => 'Cancelled', 'locked' => false],
                    "Pesanan {$order->order_number} dibatalkan. Reservasi stok dibebaskan.",
                    Auth::user()
                );
            });

            return redirect()->route('sales.show', $order->id)->with('success', "Pesanan {$order->order_number} berhasil dibatalkan dan reservasi stok dibebaskan.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockReceipt;
use App\Models\VendorBill;
use App\Services\AuditService;
use App\Services\PurchaseService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'orders');
        $search = $request->get('search');

        $ordersQuery = PurchaseOrder::with(['vendor', 'lines.product'])->latest();
        if ($search) {
            $ordersQuery->where('po_number', 'like', "%{$search}%")
                ->orWhereHas('vendor', fn($q) => $q->where('name', 'like', "%{$search}%"));
        }

        $orders = $ordersQuery->get();
        $receipts = StockReceipt::with(['purchaseOrder.vendor', 'lines.product'])->latest()->get();
        $vendors = Contact::where('type', 'vendor')->get();
        $products = Product::with(['stocks' => fn($q) => $q->where('location_code', 'WH-JKT')])->get();

        return view('purchase.index', compact('orders', 'receipts', 'vendors', 'products', 'tab', 'search'));
    }

    public function show(int $id)
    {
        $order = PurchaseOrder::with(['vendor', 'lines.product', 'receipts.lines', 'bills.lines'])->findOrFail($id);
        $logs = AuditLog::where('document_number', $order->po_number)->latest()->get();

        return view('purchase.show', compact('order', 'logs'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'vendor_id' => 'required|exists:contacts,id',
            'order_date' => 'required|date',
            'receipt_location_code' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.variant_sku' => 'required|exists:products,variant_sku',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
        ]);

        try {
            $po = PurchaseService::createPurchaseOrder($data, $data['items'], Auth::user());
            return redirect()->route('purchase.show', $po->id)->with('success', "Purchase Order {$po->po_number} berhasil dibuat.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function confirm(int $id)
    {
        // Hanya Finance atau Owner yang dapat menyetujui PO
        if (!Auth::user()->hasRole(['owner', 'finance'])) {
            AuditService::log('REJECT_PO_CONFIRM_UNAUTHORIZED', 'PurchaseOrder', '', "Role " . Auth::user()->role . " mencoba mengkonfirmasi PO tanpa izin.", Auth::user());
            return back()->with('error', 'Akses ditolak: Hanya Finance atau Owner yang dapat menyetujui Purchase Order. Procurement hanya membuat RFQ/PO Draft.');
        }

        try {
            $po = PurchaseService::confirmPurchaseOrder($id, Auth::user());
            return redirect()->route('purchase.show', $po->id)->with('success', "PO {$po->po_number} berhasil disetujui & dikunci oleh " . Auth::user()->name . " (" . Auth::user()->role . ").");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeVendor(Request $request)
    {
        $data = $request->validate([
            'id'            => 'required|string|max:10|unique:contacts,id',
            'name'          => 'required|string|max:100',
            'city'          => 'nullable|string|max:50',
            'payment_terms' => 'required|string|max:20',
        ]);

        try {
            Contact::create([
                'id'            => strtoupper($data['id']),
                'name'          => $data['name'],
                'type'          => 'vendor',
                'city'          => $data['city'] ?? null,
                'payment_terms' => $data['payment_terms'],
                'credit_limit_idr' => 0,
            ]);

            AuditService::trail('VENDOR_CREATED', 'Purchase', 'Contact', strtoupper($data['id']), null, null,
                ['id' => strtoupper($data['id']), 'name' => $data['name'], 'city' => $data['city'], 'payment_terms' => $data['payment_terms']],
                "Vendor baru {$data['name']} berhasil ditambahkan.", Auth::user()
            );

            return redirect()->route('purchase.index', ['tab' => 'vendors'])->with('success', "Vendor {$data['name']} berhasil ditambahkan.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function updateVendor(Request $request, string $id)
    {
        $vendor = Contact::where('id', $id)->where('type', 'vendor')->firstOrFail();

        $data = $request->validate([
            'name'          => 'required|string|max:100',
            'city'          => 'nullable|string|max:50',
            'payment_terms' => 'required|string|max:20',
        ]);

        $before = ['name' => $vendor->name, 'city' => $vendor->city, 'payment_terms' => $vendor->payment_terms];

        $vendor->update($data);

        AuditService::trail('VENDOR_UPDATED', 'Purchase', 'Contact', $id, null,
            $before,
            ['name' => $data['name'], 'city' => $data['city'], 'payment_terms' => $data['payment_terms']],
            "Data vendor {$id} diperbarui.", Auth::user()
        );

        return redirect()->route('purchase.index', ['tab' => 'vendors'])->with('success', "Vendor {$vendor->name} berhasil diperbarui.");
    }

    public function deleteVendor(string $id)
    {
        $vendor = Contact::where('id', $id)->where('type', 'vendor')->firstOrFail();

        // Cek apakah vendor masih dipakai di PO
        $usedInPo = PurchaseOrder::where('vendor_id', $id)->exists();
        if ($usedInPo) {
            return back()->with('error', "Vendor {$vendor->name} tidak dapat dihapus karena masih memiliki Purchase Order terkait.");
        }

        $name = $vendor->name;
        AuditService::trail('VENDOR_DELETED', 'Purchase', 'Contact', $id, null,
            ['id' => $id, 'name' => $name, 'city' => $vendor->city, 'payment_terms' => $vendor->payment_terms],
            null,
            "Vendor {$name} dihapus dari sistem.", Auth::user()
        );

        $vendor->delete();

        return redirect()->route('purchase.index', ['tab' => 'vendors'])->with('success', "Vendor {$name} berhasil dihapus.");
    }

    public function createBill(int $id)
    {
        $order = PurchaseOrder::with('lines')->findOrFail($id);

        // Validasi ketat di level controller dengan query database MySQL
        $hasValidatedReceipt = DB::table('stock_receipts')
            ->where('purchase_order_id', $order->id)
            ->where('status', 'Done')
            ->exists();

        if (!$hasValidatedReceipt) {
            AuditService::trail('REJECT_VENDOR_BILL_NO_ACCEPTED_STOCK', 'Purchase', 'VendorBill', $order->po_number, null, null, null, "Vendor Bill gagal: Tidak ada barang yang diterima.", Auth::user());
            return back()->with('error', 'Vendor Bill gagal: Tidak ada barang yang diterima');
        }

        $totalAccepted = (int) DB::table('purchase_order_lines')
            ->where('purchase_order_id', $order->id)
            ->sum('received_accepted_qty');

        if ($totalAccepted <= 0) {
            AuditService::trail('REJECT_VENDOR_BILL_NO_ACCEPTED_STOCK', 'Purchase', 'VendorBill', $order->po_number, null, null, null, "Vendor Bill gagal: Tidak ada barang yang diterima.", Auth::user());
            return back()->with('error', 'Vendor Bill gagal: Tidak ada barang yang diterima');
        }

        try {
            $bill = PurchaseService::createVendorBillFromOrder($order, null, Auth::user());
            return redirect()->route('purchase.show', $id)->with('success', "Vendor Bill {$bill->bill_number} berhasil diterbitkan berdasarkan Accepted Qty (Three-Way Match SR-06).");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

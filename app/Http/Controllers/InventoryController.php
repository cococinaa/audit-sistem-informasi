<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DeliveryOrder;
use App\Models\InternalTransfer;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockReceipt;
use App\Models\WarehouseLocation;
use App\Services\InventoryService;
use App\Services\PurchaseService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'products');
        $search = $request->get('search');
        $category = $request->get('category');
        $location = $request->get('location');

        $productsQuery = Product::with(['stocks.location', 'defaultVendor']);
        if ($search) {
            $productsQuery->where(function ($q) use ($search) {
                $q->where('variant_sku', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }
        if ($category && $category !== 'Semua') {
            $productsQuery->where('category', $category);
        }
        $products = $productsQuery->get();

        $locations = WarehouseLocation::all();
        $stocks = InventoryStock::with(['product', 'location'])->get();
        $deliveryOrders = DeliveryOrder::with(['salesOrder.customer', 'lines.product'])->latest()->get();
        $receipts = StockReceipt::with(['purchaseOrder.vendor', 'lines.product'])->latest()->get();
        $transfers = InternalTransfer::with('product')->latest()->get();
        $confirmedPos = PurchaseOrder::where('status', 'Confirmed')->get();

        return view('inventory.index', compact(
            'products', 'locations', 'stocks', 'deliveryOrders', 'receipts', 'transfers', 'confirmedPos', 'tab', 'search', 'category', 'location'
        ));
    }

    public function storeProduct(Request $request)
    {
        $data = $request->validate([
            'variant_sku' => 'required|string|max:30|unique:products,variant_sku',
            'name' => 'required|string|max:100',
            'size' => 'required|string|max:10',
            'color' => 'required|string|max:20',
            'sales_price_idr' => 'required|numeric|min:0',
            'cost_idr' => 'required|numeric|min:0',
            'category' => 'nullable|string',
            'default_vendor_id' => 'nullable|exists:contacts,id',
        ]);

        try {
            $product = Product::create($data);

            // Create initial 0 stocks
            InventoryStock::create(['variant_sku' => $product->variant_sku, 'location_code' => 'WH-JKT', 'on_hand' => 0, 'reserved' => 0]);
            InventoryStock::create(['variant_sku' => $product->variant_sku, 'location_code' => 'STORE-BDG', 'on_hand' => 0, 'reserved' => 0]);
            InventoryStock::create(['variant_sku' => $product->variant_sku, 'location_code' => 'QC-HOLD', 'on_hand' => 0, 'reserved' => 0]);

            return redirect()->route('inventory.index', ['tab' => 'products'])->with('success', "Produk {$product->variant_sku} berhasil ditambahkan.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function transfer(Request $request)
    {
        $data = $request->validate([
            'source_location_code' => 'required|string|different:target_location_code',
            'target_location_code' => 'required|string',
            'variant_sku' => 'required|exists:products,variant_sku',
            'qty' => 'required|integer|min:1',
        ]);

        try {
            $transfer = InventoryService::executeInternalTransfer(
                $data['source_location_code'],
                $data['target_location_code'],
                $data['variant_sku'],
                $data['qty'],
                Auth::user()
            );

            return redirect()->route('inventory.index', ['tab' => 'transfers'])->with('success', "Transfer {$transfer->transfer_number} berhasil diproses.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function receive(Request $request)
    {
        $data = $request->validate([
            'purchase_order_id' => 'required|exists:purchase_orders,id',
            'lines' => 'required|array|min:1',
            'lines.*.purchase_order_line_id' => 'required|exists:purchase_order_lines,id',
            'lines.*.physical_received_qty' => 'required|integer|min:1',
            'lines.*.accepted_qty' => 'required|integer|min:0',
            'lines.*.rejected_qty' => 'nullable|integer|min:0',
        ]);

        try {
            $receipt = PurchaseService::receiveAndInspectStock($data['purchase_order_id'], $data['lines'], Auth::user());
            return redirect()->route('inventory.index', ['tab' => 'receipts'])->with('success', "Penerimaan {$receipt->receipt_number} berhasil divalidasi.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}

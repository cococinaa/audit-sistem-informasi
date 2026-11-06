<?php

namespace App\Http\Controllers;

use App\Models\PosOrder;
use App\Models\PosSession;
use App\Models\Product;
use App\Services\AuditService;
use App\Services\PosService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    public function index(Request $request)
    {
        $session = PosService::getActiveSession('STORE-BDG', Auth::user());
        $category = $request->get('category', 'Semua');
        $search = $request->get('search');

        $productsQuery = Product::with(['stocks' => fn($q) => $q->where('location_code', 'STORE-BDG')]);
        if ($category !== 'Semua') {
            $productsQuery->where('category', $category);
        }
        if ($search) {
            $productsQuery->where(function ($q) use ($search) {
                $q->where('variant_sku', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }
        $products = $productsQuery->get();

        $categories = ['Semua', 'Pakaian', 'Kaos', 'Hoodie', 'Kemeja', 'Celana', 'Dress', 'Jaket'];
        $recentOrders = PosOrder::where('pos_session_id', $session->id)->latest()->take(10)->get();

        return view('pos.index', compact('session', 'products', 'categories', 'category', 'search', 'recentOrders'));
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.variant_sku' => 'required|exists:products,variant_sku',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'payment_method' => 'required|string|in:Cash,Bank',
            'amount_paid' => 'required|numeric|min:0',
        ]);

        $session = PosService::getActiveSession('STORE-BDG', Auth::user());
        $locationCode = $session->location_code ?? 'STORE-BDG';

        // Validasi ketat di level controller: Query ke MySQL untuk memeriksa Available Qty secara real-time di toko
        foreach ($data['items'] as $item) {
            $sku = $item['variant_sku'];
            $qty = (int)$item['qty'];

            $stock = DB::table('inventory_stocks')
                ->where('variant_sku', $sku)
                ->where('location_code', $locationCode)
                ->first();

            $available = $stock ? max(0, (int)$stock->on_hand - (int)$stock->reserved) : 0;

            if ($qty > $available) {
                AuditService::trail('REJECT_POS_OUT_OF_STOCK', 'POS', 'PosOrder', $sku, 'on_hand', ['available' => $available, 'location' => $locationCode], ['requested' => $qty], "Transaksi ditolak: Stok tidak mencukupi di {$locationCode}.", Auth::user());
                return response()->json([
                    'success' => false,
                    'message' => 'Transaksi ditolak: Stok tidak mencukupi',
                    'error' => 'Transaksi ditolak: Stok tidak mencukupi',
                    'sku' => $sku,
                    'available_qty' => $available,
                    'requested_qty' => $qty,
                ], 422);
            }
        }

        try {
            $order = PosService::checkout(
                $data['items'],
                $data['payment_method'],
                (float)$data['amount_paid'],
                $session->id,
                Auth::user()
            );

            return response()->json([
                'success' => true,
                'message' => "Pembayaran berhasil! No. Struk: {$order->order_number}",
                'order' => $order->load('lines.product'),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    public function closeSession(Request $request)
    {
        $data = $request->validate([
            'session_id' => 'required|exists:pos_sessions,session_id',
            'counted_cash' => 'required|numeric|min:0',
            'closing_notes' => 'nullable|string',
        ]);

        try {
            $session = PosService::closeSession(
                $data['session_id'],
                (float)$data['counted_cash'],
                $data['closing_notes'] ?? '',
                Auth::user()
            );

            $diffMsg = $session->cash_difference_idr != 0
                ? " Dicatat selisih kas Rp " . number_format($session->cash_difference_idr, 0, ',', '.') . " ke Akun 6100 (SR-15)."
                : " Kas cocok Rp 0.";

            return redirect()->route('pos.index')->with('success', "Sesi POS {$session->session_id} berhasil ditutup.{$diffMsg}");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

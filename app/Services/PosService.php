<?php

namespace App\Services;

use App\Models\InventoryStock;
use App\Models\PosOrder;
use App\Models\PosOrderLine;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class PosService
{
    /**
     * Get or create active session — cashier dari user yang login
     */
    public static function getActiveSession(string $locationCode = 'STORE-BDG', ?User $actor = null): PosSession
    {
        $session = PosSession::where('location_code', $locationCode)
            ->where('status', 'Opened')
            ->latest()
            ->first();

        if (!$session) {
            // Gunakan nama & id user yang sedang login sebagai kasir
            $cashierName = $actor?->name ?? auth()->user()?->name ?? 'Kasir';
            $cashierUserId = $actor?->id ?? auth()->id();
            $sessionId = 'POS/' . date('Y') . '/' . str_pad(PosSession::count() + 1, 3, '0', STR_PAD_LEFT);
            $session = PosSession::create([
                'session_id'         => $sessionId,
                'location_code'      => $locationCode,
                'cashier'            => $cashierName,
                'cashier_user_id'    => $cashierUserId,
                'status'             => 'Opened',
                'opening_float_idr'  => 0,
                'recorded_cash_idr'  => 0,
                'counted_cash_idr'   => 0,
                'cash_difference_idr'=> 0,
                'sales_count'        => 0,
            ]);
        }

        return $session;
    }

    /**
     * Checkout POS Cart (F-16, SR-03 vs SR-04, SR-15, T-27, T-28)
     */
    public static function checkout(array $cartItems, string $paymentMethod = 'Cash', ?float $amountPaid = null, ?int $sessionId = null, ?User $actor = null): PosOrder
    {
        $session = $sessionId ? PosSession::findOrFail($sessionId) : self::getActiveSession('STORE-BDG', $actor);
        $locationCode = $session->location_code;

        if ($session->status === 'Closed') {
            throw new Exception("Sesi POS {$session->session_id} sudah ditutup. Buka sesi baru untuk bertransaksi.");
        }

        // 1. Strict inventory rule (SR-04): Jalankan query ke MySQL untuk memeriksa Available Qty secara real-time di toko
        foreach ($cartItems as $item) {
            $sku = $item['variant_sku'];
            $qty = (int)$item['qty'];

            $stock = DB::table('inventory_stocks')
                ->where('variant_sku', $sku)
                ->where('location_code', $locationCode)
                ->first();

            $available = $stock ? max(0, (int)$stock->on_hand - (int)$stock->reserved) : 0;

            if ($qty > $available) {
                AuditService::trail('REJECT_POS_OUT_OF_STOCK', 'POS', 'PosOrder', $sku, 'on_hand', ['available' => $available, 'location' => $locationCode], ['requested' => $qty], "Transaksi ditolak: Stok tidak mencukupi di {$locationCode}.", $actor);
                throw new Exception("Transaksi ditolak: Stok tidak mencukupi");
            }
        }

        return DB::transaction(function () use ($cartItems, $paymentMethod, $amountPaid, $session, $locationCode, $actor) {
            $subtotal = 0;
            $taxTotal = 0;
            $totalCogs = 0;
            $processedLines = [];

            foreach ($cartItems as $item) {
                $product = Product::findOrFail($item['variant_sku']);
                $qty = (int)$item['qty'];
                $price = (float)($item['unit_price'] ?? $product->sales_price_idr);
                $cost = (float)$product->cost_idr;

                $lineSubtotal = $qty * $price;
                $lineTax = AccountingService::calculateTax($lineSubtotal);
                $lineTotal = $lineSubtotal + $lineTax;

                $subtotal += $lineSubtotal;
                $taxTotal += $lineTax;
                $totalCogs += ($qty * $cost);

                $processedLines[] = [
                    'variant_sku'  => $product->variant_sku,
                    'product_name' => $product->name,
                    'qty'          => $qty,
                    'unit_price'   => $price,
                    'tax_amount'   => $lineTax,
                    'subtotal'     => $lineSubtotal,
                    'total'        => $lineTotal,
                ];

                // Deduct stock from STORE-BDG immediately (SR-04, SR-15)
                InventoryService::reduceStock($product->variant_sku, $locationCode, $qty, false, $actor);
            }

            $totalAmount = $subtotal + $taxTotal;
            $paid = $amountPaid ?? $totalAmount;
            $change = max(0, $paid - $totalAmount);

            $orderNumber = 'POS/REC/' . date('Y') . '/' . str_pad(PosOrder::count() + 1, 4, '0', STR_PAD_LEFT);

            $order = PosOrder::create([
                'order_number' => $orderNumber,
                'pos_session_id' => $session->id,
                'location_code' => $locationCode,
                'subtotal' => $subtotal,
                'tax_amount' => $taxTotal,
                'total_amount' => $totalAmount,
                'amount_paid' => $paid,
                'change_amount' => $change,
                'payment_method' => $paymentMethod,
                'status' => 'paid',
            ]);

            foreach ($processedLines as $pl) {
                PosOrderLine::create([
                    'pos_order_id' => $order->id,
                    'variant_sku'  => $pl['variant_sku'],
                    'qty'          => $pl['qty'],
                    'unit_price'   => $pl['unit_price'],
                    'tax_amount'   => $pl['tax_amount'],
                    'subtotal'     => $pl['subtotal'],
                    'total'        => $pl['total'],
                ]);
            }

            // Post Accounting Entry & COGS Entry (F-14, F-16, T-27)
            AccountingService::postPosOrderJournal($order, $totalCogs, $actor);

            // Update POS Session
            $session->increment('sales_count', 1);
            if ($paymentMethod === 'Cash') {
                $session->increment('recorded_cash_idr', $totalAmount);
            }

            AuditService::trail(
                'POS_ORDER_COMPLETED',
                'POS',
                'PosOrder',
                $orderNumber,
                'status',
                null,
                [
                    'status'         => 'paid',
                    'total'          => $totalAmount,
                    'location'       => $locationCode,
                    'payment_method' => $paymentMethod,
                    'jumlah_item'    => count($processedLines),
                    'produk_terjual' => collect($processedLines)->map(fn($l) =>
                        ($l['product_name'] ?? $l['variant_sku']) . ' x' . $l['qty'] . ' → sisa ' . (InventoryService::getAvailableStock($l['variant_sku'], $locationCode)) . ' unit'
                    )->join(' | '),
                ],
                "Transaksi POS {$orderNumber} selesai di {$locationCode}. Total: Rp " . number_format($totalAmount, 0, ',', '.') . ". Produk: " . collect($processedLines)->map(fn($l) => ($l['product_name'] ?? $l['variant_sku']) . ' x' . $l['qty'])->join(', ') . ".",
                $actor
            );

            return $order;
        });
    }

    /**
     * Close POS Session (F-17, SR-15, T-29, T-30)
     */
    public static function closeSession(int|string $sessionIdOrNumber, float $countedCash, string $notes = '', ?User $actor = null): PosSession
    {
        $session = is_numeric($sessionIdOrNumber)
            ? PosSession::findOrFail($sessionIdOrNumber)
            : PosSession::where('session_id', $sessionIdOrNumber)->firstOrFail();

        AccountingService::postPosSessionClosingJournal($session, $countedCash, $notes, $actor);

        return $session;
    }
}

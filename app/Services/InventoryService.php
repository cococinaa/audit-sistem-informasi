<?php

namespace App\Services;

use App\Models\InternalTransfer;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\User;
use App\Models\WarehouseLocation;
use Exception;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Get or create stock record for a sku at a location
     */
    public static function getOrCreateStock(string $variantSku, string $locationCode): InventoryStock
    {
        return InventoryStock::firstOrCreate(
            ['variant_sku' => $variantSku, 'location_code' => $locationCode],
            ['on_hand' => 0, 'reserved' => 0]
        );
    }

    /**
     * Check available stock (SR-04, SR-10)
     * Available = On Hand - Reserved
     */
    public static function getAvailableStock(string $variantSku, string $locationCode): int
    {
        $stock = InventoryStock::where('variant_sku', $variantSku)
            ->where('location_code', $locationCode)
            ->first();
        return $stock ? (int)$stock->available : 0;
    }

    /**
     * SR-10: Reserve stock when Sales Order is confirmed.
     * Prevents over-reservation.
     */
    public static function reserveStock(string $variantSku, string $locationCode, int $qty, ?User $actor = null): bool
    {
        $stock = self::getOrCreateStock($variantSku, $locationCode);
        $available = $stock->available;

        if ($qty > $available) {
            AuditService::trail('REJECT_RESERVATION', 'Inventory', 'InventoryStock', $variantSku, 'reserved', ['available' => $available, 'location' => $locationCode], ['requested' => $qty], "Gagal reservasi: Permintaan {$qty} unit melebihi stok tersedia ({$available} unit) di {$locationCode} (SR-04, SR-10).", $actor);
            throw new Exception("Stok tidak mencukupi untuk reservasi: Tersedia {$available} unit, diminta {$qty} unit di {$locationCode}.");
        }

        $stock->increment('reserved', $qty);
        AuditService::trail('STOCK_RESERVED', 'Inventory', 'InventoryStock', $variantSku, 'reserved', ['reserved' => $stock->reserved - $qty, 'location' => $locationCode], ['reserved' => $stock->reserved, 'stock' => $stock->on_hand, 'available' => $stock->available], "Reservasi {$qty} unit di {$locationCode}.", $actor);
        return true;
    }

    /**
     * Release reservation (e.g. order cancelled)
     */
    public static function releaseReservation(string $variantSku, string $locationCode, int $qty, ?User $actor = null): void
    {
        $stock = self::getOrCreateStock($variantSku, $locationCode);
        $newReserved = max(0, $stock->reserved - $qty);
        $stock->update(['reserved' => $newReserved]);
        AuditService::trail('STOCK_RESERVATION_RELEASED', 'Inventory', 'InventoryStock', $variantSku, 'reserved', ['reserved' => $stock->reserved + $qty, 'location' => $locationCode], ['reserved' => $newReserved], "Pelepasan reservasi {$qty} unit di {$locationCode}.", $actor);
    }

    /**
     * Reduce stock upon shipment or sale (SR-04: No negative stock)
     * Database dan query tidak boleh membiarkan kalkulasi stok menjadi negatif.
     */
    public static function reduceStock(string $variantSku, string $locationCode, int $qty, bool $wasReserved = true, ?User $actor = null): void
    {
        $stock = self::getOrCreateStock($variantSku, $locationCode);

        // Kunci baris pada database MySQL untuk mencegah race condition
        $current = DB::table('inventory_stocks')
            ->where('variant_sku', $variantSku)
            ->where('location_code', $locationCode)
            ->lockForUpdate()
            ->first();

        $currentOnHand = $current ? (int)$current->on_hand : 0;
        if ($currentOnHand < $qty) {
            AuditService::trail('REJECT_NEGATIVE_STOCK', 'Inventory', 'InventoryStock', $variantSku, 'stock', ['stock' => $currentOnHand, 'location' => $locationCode], ['requested_reduction' => $qty], "Pengurangan {$qty} unit ditolak: Stok On Hand hanya {$currentOnHand} di {$locationCode} (SR-04).", $actor);
            throw new Exception("Transaksi ditolak: Stok tidak mencukupi");
        }

        // Query database atomik dengan kondisi penjaga on_hand >= qty agar stok tidak pernah negatif
        $affected = DB::table('inventory_stocks')
            ->where('variant_sku', $variantSku)
            ->where('location_code', $locationCode)
            ->where('on_hand', '>=', $qty)
            ->decrement('on_hand', $qty);

        if ($affected === 0) {
            throw new Exception("Transaksi ditolak: Stok tidak mencukupi");
        }

        if ($wasReserved && $current && $current->reserved > 0) {
            DB::table('inventory_stocks')
                ->where('variant_sku', $variantSku)
                ->where('location_code', $locationCode)
                ->update([
                    'reserved' => DB::raw("CASE WHEN reserved >= {$qty} THEN reserved - {$qty} ELSE 0 END"),
                    'updated_at' => now(),
                ]);
        }

        $stock->refresh();
        AuditService::trail(
            'STOCK_REDUCED',
            'Inventory',
            'InventoryStock',
            $variantSku,
            'on_hand',
            [
                'on_hand'      => $currentOnHand,
                'location'     => $locationCode,
                'product_name' => Product::find($variantSku)?->name ?? $variantSku,
            ],
            [
                'on_hand'      => $stock->on_hand,
                'location'     => $locationCode,
                'qty_keluar'   => $qty,
                'product_name' => Product::find($variantSku)?->name ?? $variantSku,
                'sisa_stok'    => $stock->on_hand,
            ],
            "Stok keluar {$qty} unit [{$variantSku}] " . (Product::find($variantSku)?->name ?? '') . " di {$locationCode}. Sisa: {$stock->on_hand} unit.",
            $actor
        );
    }

    /**
     * Add stock (receipt, transfer destination, or resellable return)
     */
    public static function addStock(string $variantSku, string $locationCode, int $qty, ?User $actor = null): void
    {
        $stock = self::getOrCreateStock($variantSku, $locationCode);
        $stock->increment('on_hand', $qty);
        AuditService::trail(
            'STOCK_ADDED',
            'Inventory',
            'InventoryStock',
            $variantSku,
            'on_hand',
            [
                'on_hand'      => $stock->on_hand - $qty,
                'location'     => $locationCode,
                'product_name' => Product::find($variantSku)?->name ?? $variantSku,
            ],
            [
                'on_hand'      => $stock->on_hand,
                'location'     => $locationCode,
                'qty_masuk'    => $qty,
                'product_name' => Product::find($variantSku)?->name ?? $variantSku,
                'sisa_stok'    => $stock->on_hand,
            ],
            "Stok masuk {$qty} unit [{$variantSku}] " . (Product::find($variantSku)?->name ?? '') . " di {$locationCode}. Total: {$stock->on_hand} unit.",
            $actor
        );
    }

    /**
     * SR-04 & SR-14: Internal Transfer between locations (F-19, T-33, T-34)
     * Keeps total company units and standard value invariant!
     * Blocks if source has insufficient stock.
     */
    public static function executeInternalTransfer(string $sourceLocation, string $targetLocation, string $variantSku, int $qty, ?User $actor = null): InternalTransfer
    {
        $product = Product::findOrFail($variantSku);
        $sourceStock = self::getOrCreateStock($variantSku, $sourceLocation);

        if ($sourceStock->on_hand < $qty) {
            AuditService::trail('REJECT_TRANSFER', 'Inventory', 'InternalTransfer', $variantSku, 'on_hand', ['on_hand' => $sourceStock->on_hand, 'location' => $sourceLocation], ['requested' => $qty], "Transfer {$qty} unit {$variantSku} dari {$sourceLocation} ditolak: On Hand hanya {$sourceStock->on_hand} (SR-04, SR-14).", $actor);
            throw new Exception("Transfer ditolak: Lokasi asal {$sourceLocation} hanya memiliki On Hand {$sourceStock->on_hand} unit, diminta {$qty} unit (SR-04, SR-14).");
        }

        return DB::transaction(function () use ($sourceLocation, $targetLocation, $variantSku, $qty, $product, $actor) {
            // Capture before state
            $srcBefore = self::getOrCreateStock($variantSku, $sourceLocation);
            $tgtBefore = self::getOrCreateStock($variantSku, $targetLocation);
            $srcOnHandBefore = (int)$srcBefore->on_hand;
            $tgtOnHandBefore = (int)$tgtBefore->on_hand;

            // Deduct source
            self::reduceStock($variantSku, $sourceLocation, $qty, false, $actor);
            // Add target
            self::addStock($variantSku, $targetLocation, $qty, $actor);

            $transferNumber = 'WH/INT/' . str_pad(InternalTransfer::count() + 1, 4, '0', STR_PAD_LEFT);
            $standardCost   = (float) $product->cost_idr;
            $totalValue     = $qty * $standardCost;

            $transfer = InternalTransfer::create([
                'transfer_number'      => $transferNumber,
                'source_location_code' => $sourceLocation,
                'target_location_code' => $targetLocation,
                'variant_sku'          => $variantSku,
                'qty'                  => $qty,
                'standard_cost'        => $standardCost,
                'total_value'          => $totalValue,
                'status'               => 'Done',
            ]);

            AuditService::trail('INTERNAL_TRANSFER_DONE', 'Inventory', 'InternalTransfer', $transferNumber, 'on_hand',
                ['source' => $sourceLocation, 'source_on_hand_before' => $srcOnHandBefore, 'target' => $targetLocation, 'target_on_hand_before' => $tgtOnHandBefore],
                ['source' => $sourceLocation, 'source_on_hand_after' => $srcOnHandBefore - $qty, 'target' => $targetLocation, 'target_on_hand_after' => $tgtOnHandBefore + $qty, 'qty_moved' => $qty, 'standard_cost' => $standardCost, 'total_value' => $totalValue],
                "Transfer {$qty} unit {$variantSku} senilai Rp " . number_format($totalValue, 0, ',', '.') . " dari {$sourceLocation} ke {$targetLocation}",
                $actor
            );

            return $transfer;
        });
    }

    /**
     * SR-11: Process Return and Credit Note (F-18, T-31, T-32)
     * Resellable: enters STORE-BDG, increases Available, reverses COGS
     * Damaged/Defective: enters QC-HOLD quarantine, does NOT increase sellable Available!
     */
    public static function processReturn(array $data, ?User $actor = null): ProductReturn
    {
        $variantSku = $data['variant_sku'];
        $qty = (int) $data['qty'];
        $disposition = $data['disposition']; // 'Resellable' or 'Damaged / Defective'
        $originReference = $data['origin_reference'];
        $posOrderId = $data['pos_order_id'] ?? null;

        $product = Product::findOrFail($variantSku);
        $unitPrice = (float) $product->sales_price_idr;
        $standardCost = (float) $product->cost_idr;

        $untaxed = $qty * $unitPrice;
        $vat = AccountingService::calculateTax($untaxed);
        $refund = $untaxed + $vat;
        $costReversal = ($disposition === 'Resellable') ? ($qty * $standardCost) : 0;

        $targetLocation = ($disposition === 'Resellable') ? 'STORE-BDG' : 'QC-HOLD';

        return DB::transaction(function () use ($originReference, $posOrderId, $variantSku, $qty, $disposition, $untaxed, $vat, $refund, $costReversal, $targetLocation, $actor) {
            // Add stock to target location
            self::addStock($variantSku, $targetLocation, $qty, $actor);

            $returnNumber = 'RETURN/' . str_pad(ProductReturn::count() + 1, 4, '0', STR_PAD_LEFT);

            $return = ProductReturn::create([
                'return_number'       => $returnNumber,
                'origin_reference'    => $originReference,
                'pos_order_id'        => $posOrderId,
                'variant_sku'         => $variantSku,
                'qty'                 => $qty,
                'disposition'         => $disposition,
                'untaxed_amount'      => $untaxed,
                'vat_amount'          => $vat,
                'refund_amount'       => $refund,
                'cost_reversal'       => $costReversal,
                'target_location_code'=> $targetLocation,
                'status'              => 'Approved',
            ]);

            // Post Accounting Journal
            AccountingService::postReturnJournal($return, $actor);

            // Audit Trail: catat retur
            AuditService::trail('PRODUCT_RETURN_PROCESSED', 'Sales', 'ProductReturn', $returnNumber, 'disposition',
                ['stock_before' => 0, 'location' => $targetLocation],
                ['stock_after' => $qty, 'location' => $targetLocation, 'disposition' => $disposition, 'refund_amount' => $refund, 'cost_reversal' => $costReversal, 'origin' => $originReference],
                "Retur {$qty} unit {$variantSku} ({$disposition}). Masuk {$targetLocation}. Refund Rp " . number_format($refund, 0, ',', '.'),
                $actor
            );

            return $return;
        });
    }
}

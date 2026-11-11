<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\StockReceipt;
use App\Models\StockReceiptLine;
use App\Models\User;
use App\Models\VendorBill;
use App\Models\VendorBillLine;
use Exception;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    /**
     * Create RFQ / Purchase Order (F-11, T-15)
     */
    public static function createPurchaseOrder(array $data, array $lines, ?User $actor = null): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $lines, $actor) {
            $vendor = Contact::findOrFail($data['vendor_id']);
            $poNumber = $data['po_number'] ?? ('PO' . str_pad(PurchaseOrder::count() + 10, 4, '0', STR_PAD_LEFT));
            $rfqNumber = $data['source_rfq'] ?? ('RFQ' . str_pad(PurchaseOrder::count() + 10, 4, '0', STR_PAD_LEFT));

            $subtotal = 0;
            $taxTotal = 0;
            $processedLines = [];

            foreach ($lines as $line) {
                $product = Product::findOrFail($line['variant_sku']);
                $qty = (int)$line['qty'];
                // Pricelist purchase price (or default cost)
                $unitPrice = (float)($line['unit_price'] ?? $product->cost_idr);

                $lineSubtotal = $qty * $unitPrice;
                $lineTax = AccountingService::calculateTax($lineSubtotal);
                $lineTotal = $lineSubtotal + $lineTax;

                $subtotal += $lineSubtotal;
                $taxTotal += $lineTax;

                $processedLines[] = [
                    'variant_sku' => $product->variant_sku,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'tax_rate' => 11.00,
                    'tax_amount' => $lineTax,
                    'subtotal' => $lineSubtotal,
                    'total' => $lineTotal,
                ];
            }

            $totalAmount = $subtotal + $taxTotal;

            $po = PurchaseOrder::create([
                'po_number' => $poNumber,
                'source_rfq' => $rfqNumber,
                'vendor_id' => $vendor->id,
                'order_date' => $data['order_date'] ?? date('Y-m-d'),
                'receipt_location_code' => $data['receipt_location_code'] ?? 'WH-JKT',
                'status' => $data['status'] ?? 'RFQ',
                'locked' => false,
                'subtotal' => $subtotal,
                'tax_amount' => $taxTotal,
                'total_amount' => $totalAmount,
            ]);

            foreach ($processedLines as $pl) {
                $pl['purchase_order_id'] = $po->id;
                PurchaseOrderLine::create($pl);
            }

            AuditService::trail('PO_CREATED', 'Purchase', 'PurchaseOrder', $poNumber, 'status', null, ['status' => 'RFQ', 'vendor' => $vendor->name, 'total' => $totalAmount], "Purchase Order {$poNumber} dibuat untuk pemasok {$vendor->name}. Nilai: Rp " . number_format($totalAmount, 0, ',', '.'), $actor);

            return $po;
        });
    }

    /**
     * Confirm Purchase Order (F-11, SR-08, T-15, T-16)
     * Hanya Finance atau Owner yang berhak menyetujui PO — bukan Procurement.
     * Ini memastikan ada persetujuan anggaran sebelum komitmen pembelian ke vendor.
     */
    public static function confirmPurchaseOrder(int|string $poIdOrNumber, ?User $actor = null): PurchaseOrder
    {
        $po = is_numeric($poIdOrNumber)
            ? PurchaseOrder::findOrFail($poIdOrNumber)
            : PurchaseOrder::where('po_number', $poIdOrNumber)->firstOrFail();

        if ($po->locked && $po->status === 'Confirmed') {
            return $po;
        }

        // Hanya Finance atau Owner yang dapat menyetujui komitmen pembelian
        if ($actor && !$actor->hasRole(['owner', 'finance'])) {
            AuditService::trail(
                'REJECT_PO_CONFIRM_UNAUTHORIZED',
                'Purchase',
                'PurchaseOrder',
                $po->po_number,
                'status',
                ['status' => $po->status],
                null,
                "Konfirmasi PO ditolak: Role {$actor->role} tidak memiliki wewenang. Hanya Finance/Owner yang dapat menyetujui anggaran pembelian.",
                $actor
            );
            AuditService::log(
                'REJECT_PO_CONFIRM_UNAUTHORIZED',
                'PurchaseOrder',
                $po->po_number,
                "Konfirmasi PO ditolak: Role {$actor->role} tidak memiliki wewenang menyetujui anggaran pembelian.",
                $actor
            );
            throw new Exception("Akses ditolak: Hanya Finance atau Owner yang dapat menyetujui Purchase Order. Procurement hanya membuat RFQ/PO Draft.");
        }

        $po->update([
            'status' => 'Confirmed',
            'locked' => true, // SR-08: Locked upon confirm
        ]);

        AuditService::trail(
            'PO_CONFIRMED',
            'Purchase',
            'PurchaseOrder',
            $po->po_number,
            'status',
            ['status' => 'RFQ', 'locked' => false],
            ['status' => 'Confirmed', 'locked' => true, 'approved_by' => $actor?->name],
            "Purchase Order {$po->po_number} disetujui oleh {$actor?->name} ({$actor?->role}) dan dikunci (SR-08).",
            $actor
        );

        return $po;
    }

    /**
     * Receive Stock and perform Quality Acceptance (F-12, SR-18, T-17)
     * Separates Accepted Qty (enters sellable stock) and Rejected Qty (enters QC-HOLD quarantine).
     */
    public static function receiveAndInspectStock(int|string $poIdOrNumber, array $receiptLinesData, ?User $actor = null): StockReceipt
    {
        $po = is_numeric($poIdOrNumber)
            ? PurchaseOrder::findOrFail($poIdOrNumber)
            : PurchaseOrder::where('po_number', $poIdOrNumber)->firstOrFail();

        return DB::transaction(function () use ($po, $receiptLinesData, $actor) {
            $receiptNumber = 'WH/IN/' . str_pad(StockReceipt::count() + 9, 4, '0', STR_PAD_LEFT);
            $totalPhysical = 0;
            $totalAccepted = 0;
            $totalRejected = 0;
            $totalAcceptedValue = 0;

            $receipt = StockReceipt::create([
                'receipt_number' => $receiptNumber,
                'purchase_order_id' => $po->id,
                'location_code' => $po->receipt_location_code,
                'status' => 'Draft',
            ]);

            foreach ($receiptLinesData as $lineData) {
                $poLineId = $lineData['purchase_order_line_id'];
                $poLine = PurchaseOrderLine::findOrFail($poLineId);

                $physical = (int)$lineData['physical_received_qty'];
                $accepted = (int)$lineData['accepted_qty'];
                $rejected = (int)($lineData['rejected_qty'] ?? 0);

                // SR-18 Validation: Accepted + Rejected <= Physical
                if ($accepted + $rejected > $physical) {
                    AuditService::trail('REJECT_INVALID_RECEIPT_QTY', 'Purchase', 'StockReceipt', $receiptNumber, null, ['physical' => $physical], ['accepted' => $accepted, 'rejected' => $rejected], "Penerimaan ditolak: Accepted+Rejected > Fisik (SR-18).", $actor);
                    throw new Exception("Penerimaan tidak valid: Jumlah barang diterima baik ({$accepted}) dan ditolak ({$rejected}) tidak boleh melebihi fisik yang diterima ({$physical}) (SR-18).");
                }

                $unitCost = (float)$poLine->unit_price;
                $acceptedValue = $accepted * $unitCost;

                $totalPhysical += $physical;
                $totalAccepted += $accepted;
                $totalRejected += $rejected;
                $totalAcceptedValue += $acceptedValue;

                StockReceiptLine::create([
                    'stock_receipt_id' => $receipt->id,
                    'purchase_order_line_id' => $poLine->id,
                    'variant_sku' => $poLine->variant_sku,
                    'physical_received_qty' => $physical,
                    'accepted_qty' => $accepted,
                    'rejected_qty' => $rejected,
                    'unit_cost' => $unitCost,
                    'total_cost' => $acceptedValue,
                ]);

                // Update PO line received counts
                $poLine->increment('received_accepted_qty', $accepted);
                $poLine->increment('received_rejected_qty', $rejected);

                // Audit Trail: catat perubahan stock krusial (before & after)
                $stockBefore = \App\Models\InventoryStock::where('variant_sku', $poLine->variant_sku)
                    ->where('location_code', $po->receipt_location_code)->first();
                $beforeOnHand = $stockBefore ? (int)$stockBefore->on_hand : 0;

                // SR-18: Accepted goes to WH-JKT sellable stock
                if ($accepted > 0) {
                    InventoryService::addStock($poLine->variant_sku, $po->receipt_location_code, $accepted, $actor);
                    AuditService::trail(
                        'STOCK_RECEIVED_ACCEPTED',
                        'Inventory',
                        'InventoryStock',
                        "{$poLine->variant_sku}@{$po->receipt_location_code}",
                        'on_hand',
                        ['on_hand' => $beforeOnHand, 'location' => $po->receipt_location_code],
                        ['on_hand' => $beforeOnHand + $accepted, 'location' => $po->receipt_location_code],
                        "Receipt {$receiptNumber}: +{$accepted} unit {$poLine->variant_sku} diterima & lolos QC",
                        $actor
                    );
                }

                // SR-18: Rejected goes to QC-HOLD quarantine (non-sellable tracking)
                if ($rejected > 0) {
                    InventoryService::addStock($poLine->variant_sku, 'QC-HOLD', $rejected, $actor);
                    AuditService::trail('STOCK_QUARANTINED', 'Inventory', 'InventoryStock', "{$poLine->variant_sku}@QC-HOLD", 'on_hand', ['on_hand' => 0], ['on_hand' => $rejected], "Barang cacat/reject {$rejected} unit SKU {$poLine->variant_sku} → karantina QC-HOLD (SR-18).", $actor);
                }
            }

            $receipt->update([
                'status' => 'Done',
                'physically_received_total' => $totalPhysical,
                'accepted_qty_total' => $totalAccepted,
                'rejected_qty_total' => $totalRejected,
                'accepted_value' => $totalAcceptedValue,
            ]);

            // Post GRNI clearing journal
            AccountingService::postStockReceipt($receipt, $actor);

            AuditService::trail('STOCK_RECEIPT_COMPLETED', 'Purchase', 'StockReceipt', $receiptNumber, 'status', ['status' => 'Draft'], ['status' => 'Done', 'physical' => $totalPhysical, 'accepted' => $totalAccepted, 'rejected' => $totalRejected, 'accepted_value' => $totalAcceptedValue], "Penerimaan & QC selesai. Fisik: {$totalPhysical}, Layak: {$totalAccepted}, Cacat: {$totalRejected}.", $actor);

            // ── Auto-create Vendor Bill setelah barang diterima (Three-Way Match SR-06) ──
            // Finance tidak perlu buat manual — bill langsung muncul di Akuntansi untuk dibayar
            // Pass null sebagai actor agar bypass RBAC check (ini system action, bukan user manual)
            if ($totalAccepted > 0) {
                try {
                    $bill = self::createVendorBillFromOrder($po, $receipt->id, null);
                    AuditService::log(
                        'VENDOR_BILL_AUTO_CREATED',
                        'VendorBill',
                        $bill->bill_number,
                        "Vendor Bill {$bill->bill_number} otomatis dibuat setelah penerimaan barang {$receiptNumber} (Accepted: {$totalAccepted} unit). Menunggu pembayaran Finance.",
                        $actor
                    );
                } catch (\Throwable $e) {
                    AuditService::log(
                        'VENDOR_BILL_AUTO_SKIP',
                        'StockReceipt',
                        $receiptNumber,
                        "Vendor Bill tidak dibuat otomatis: " . $e->getMessage(),
                        $actor
                    );
                }
            }

            return $receipt;
        });
    }

    /**
     * Create Vendor Bill with Three-Way Matching (F-13, SR-05 vs SR-06, T-18, T-21, T-22)
     * Kuantitas tagihan (Billed Qty) wajib merujuk pada Accepted Qty (barang lolos QC dari dokumen Receipt), bukan Ordered Qty awal.
     * Jika belum ada Receipt yang divalidasi, blokir pembuatan bill dengan error: 'Vendor Bill gagal: Tidak ada barang yang diterima'.
     */
    public static function createVendorBillFromOrder(int|string|PurchaseOrder $poIdOrNumber, ?int $receiptId = null, ?User $actor = null): VendorBill
    {
        $po = $poIdOrNumber instanceof PurchaseOrder
            ? $poIdOrNumber
            : (is_numeric($poIdOrNumber)
                ? PurchaseOrder::findOrFail($poIdOrNumber)
                : PurchaseOrder::where('po_number', $poIdOrNumber)->firstOrFail());

        // Validasi ketat di level database MySQL: Cek dokumen Receipt yang sudah divalidasi (status Done)
        $receiptQuery = DB::table('stock_receipts')
            ->where('purchase_order_id', $po->id)
            ->where('status', 'Done');

        if ($receiptId) {
            $receiptQuery->where('id', $receiptId);
        }

        $receiptRecord = $receiptQuery->latest('id')->first();

        if (!$receiptRecord) {
            AuditService::trail('REJECT_VENDOR_BILL_NO_ACCEPTED_STOCK', 'Purchase', 'VendorBill', $po->po_number, null, null, null, "Vendor Bill gagal: Tidak ada barang yang diterima.", $actor);
            throw new Exception("Vendor Bill gagal: Tidak ada barang yang diterima");
        }

        $receipt = StockReceipt::find($receiptRecord->id);

        // Three-Way Match Check (SR-06):
        // Kuantitas tagihan (Billed Qty) wajib merujuk pada Accepted Qty, bukan Ordered Qty awal
        $billableTotal = 0;
        $billLinesData = [];
        $subtotal = 0;
        $taxTotal = 0;

        foreach ($po->lines as $line) {
            // Ambil data fresh dari database MySQL
            $lineDb = DB::table('purchase_order_lines')->where('id', $line->id)->first();
            $acceptedQty = $lineDb ? (int)$lineDb->received_accepted_qty : (int)$line->received_accepted_qty;
            $billedQty = $lineDb ? (int)$lineDb->billed_qty : (int)$line->billed_qty;
            $billableQty = max(0, $acceptedQty - $billedQty); // Merujuk pada Accepted Qty lolos QC

            if ($billableQty > 0) {
                $billableTotal += $billableQty;
                $lineSubtotal = $billableQty * (float)$line->unit_price;
                $lineTax = AccountingService::calculateTax($lineSubtotal);
                $lineTotal = $lineSubtotal + $lineTax;

                $subtotal += $lineSubtotal;
                $taxTotal += $lineTax;

                $billLinesData[] = [
                    'line_model' => $line,
                    'variant_sku' => $line->variant_sku,
                    'quantity' => $billableQty, // Wajib merujuk pada Accepted Qty, bukan Ordered Qty
                    'unit_price' => $line->unit_price,
                    'tax_amount' => $lineTax,
                    'subtotal' => $lineSubtotal,
                    'total' => $lineTotal,
                ];
            }
        }

        if ($billableTotal <= 0) {
            AuditService::trail('REJECT_VENDOR_BILL_NO_ACCEPTED_STOCK', 'Purchase', 'VendorBill', $po->po_number, null, null, null, "Vendor Bill gagal: Tidak ada barang yang diterima.", $actor);
            throw new Exception("Vendor Bill gagal: Tidak ada barang yang diterima");
        }

        return DB::transaction(function () use ($po, $receipt, $billLinesData, $subtotal, $taxTotal, $actor) {
            $totalAmount = $subtotal + $taxTotal;
            $billNumber = 'BILL/' . date('Y') . '/' . str_pad(VendorBill::count() + 11, 4, '0', STR_PAD_LEFT);

            $bill = VendorBill::create([
                'bill_number' => $billNumber,
                'purchase_order_id' => $po->id,
                'stock_receipt_id' => $receipt ? $receipt->id : null,
                'vendor_id' => $po->vendor_id,
                'bill_date' => date('Y-m-d'),
                'status' => 'Draft',
                'subtotal' => $subtotal,
                'tax_amount' => $taxTotal,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'residual_amount' => $totalAmount,
                'is_posted' => false,
            ]);

            foreach ($billLinesData as $bld) {
                VendorBillLine::create([
                    'vendor_bill_id' => $bill->id,
                    'variant_sku' => $bld['variant_sku'],
                    'quantity' => $bld['quantity'], // Merujuk pada Accepted Qty
                    'unit_price' => $bld['unit_price'],
                    'tax_amount' => $bld['tax_amount'],
                    'subtotal' => $bld['subtotal'],
                    'total' => $bld['total'],
                ]);

                // Update PO line billed_qty di database MySQL
                DB::table('purchase_order_lines')
                    ->where('id', $bld['line_model']->id)
                    ->increment('billed_qty', $bld['quantity']);
            }

            // Post Vendor Bill immediately
            AccountingService::postVendorBill($bill, $actor);

            AuditService::trail('VENDOR_BILL_POSTED', 'Purchase', 'VendorBill', $billNumber, 'status', ['status' => 'Draft'], ['status' => 'Posted', 'vendor' => $po->vendor->name, 'total' => $totalAmount], "Vendor Bill {$billNumber} diterbitkan untuk {$po->vendor->name} (SR-06). Total: Rp " . number_format($totalAmount, 0, ',', '.'), $actor);

            return $bill;
        });
    }
}

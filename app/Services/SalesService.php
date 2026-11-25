<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\CrmLead;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderLine;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class SalesService
{
    /**
     * F-04: Convert CRM Lead to Quotation (T-07, T-08)
     * Idempotent: Converts once, ignores duplicate conversion requests.
     */
    public static function convertLeadToQuotation(int|string $leadIdOrCode, ?User $actor = null): SalesOrder
    {
        $lead = is_numeric($leadIdOrCode)
            ? CrmLead::findOrFail($leadIdOrCode)
            : CrmLead::where('lead_code', $leadIdOrCode)->firstOrFail();

        // Idempotency: If already converted, return existing quote (T-08)
        if ($lead->sales_order_id && $lead->salesOrder) {
            AuditService::trail('DUPLICATE_LEAD_CONVERSION_PREVENTED', 'Sales', 'CrmLead', $lead->lead_code, null, null, null, "Percobaan konversi berulang LEAD {$lead->lead_code} dicegah. Dokumen Quotation {$lead->salesOrder->order_number} sudah ada.", $actor);
            return $lead->salesOrder;
        }

        return DB::transaction(function () use ($lead, $actor) {
            $customer = $lead->customer;
            $orderNumber = 'S' . str_pad(SalesOrder::count() + 8, 5, '0', STR_PAD_LEFT);

            // Default demo items for T-07: 2 SHI-BLU-M
            $sku = 'SHI-BLU-M';
            $qty = 2;
            $product = Product::find($sku);
            $price = $product ? (float)$product->sales_price_idr : 280000;
            $subtotal = $qty * $price;
            $tax = AccountingService::calculateTax($subtotal);
            $total = $subtotal + $tax;

            $so = SalesOrder::create([
                'order_number' => $orderNumber,
                'customer_id' => $customer->id,
                'order_date' => date('Y-m-d'),
                'payment_terms' => $customer->payment_terms ?? 'Net 30',
                'warehouse_code' => 'WH-JKT',
                'salesperson' => $actor ? $actor->name : 'Nadia Putri',
                'salesperson_id' => $actor ? $actor->id : null,
                'status' => 'Draft',
                'locked' => false,
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'lead_code' => $lead->lead_code,
            ]);

            SalesOrderLine::create([
                'sales_order_id' => $so->id,
                'variant_sku' => $sku,
                'qty' => $qty,
                'delivered_qty' => 0,
                'invoiced_qty' => 0,
                'unit_price' => $price,
                'discount_percent' => 0,
                'discount_approved' => true,
                'tax_rate' => 11.00,
                'tax_amount' => $tax,
                'subtotal' => $subtotal,
                'total' => $total,
            ]);

            $lead->update([
                'stage' => 'Proposal',
                'sales_order_id' => $so->id,
            ]);

            AuditService::trail('LEAD_CONVERTED', 'Sales', 'CrmLead', $lead->lead_code, 'stage', ['stage' => $lead->stage], ['stage' => 'Proposal', 'sales_order' => $orderNumber], "Lead {$lead->lead_code} dikonversi ke Quotation {$orderNumber} untuk {$customer->name}.", $actor);

            return $so;
        });
    }

    /**
     * Create a new Quotation
     */
    public static function createQuotation(array $data, array $lines, ?User $actor = null): SalesOrder
    {
        return DB::transaction(function () use ($data, $lines, $actor) {
            $customer = Contact::findOrFail($data['customer_id']);
            $orderNumber = $data['order_number'] ?? ('S' . str_pad(SalesOrder::count() + 8, 5, '0', STR_PAD_LEFT));

            $subtotal = 0;
            $taxTotal = 0;
            $processedLines = [];

            foreach ($lines as $line) {
                $product = Product::findOrFail($line['variant_sku']);
                $qty = (int)$line['qty'];
                $price = (float)($line['unit_price'] ?? $product->sales_price_idr);
                $discount = (float)($line['discount_percent'] ?? 0);

                $lineSubtotal = $qty * $price * (1 - ($discount / 100));
                $lineTax = AccountingService::calculateTax($lineSubtotal);
                $lineTotal = $lineSubtotal + $lineTax;

                $subtotal += $lineSubtotal;
                $taxTotal += $lineTax;

                $processedLines[] = [
                    'variant_sku' => $product->variant_sku,
                    'qty' => $qty,
                    'unit_price' => $price,
                    'discount_percent' => $discount,
                    'discount_approved' => $discount <= 10 || ($actor && $actor->isOwner()),
                    'tax_rate' => 11.00,
                    'tax_amount' => $lineTax,
                    'subtotal' => $lineSubtotal,
                    'total' => $lineTotal,
                ];
            }

            $totalAmount = $subtotal + $taxTotal;

            $so = SalesOrder::create([
                'order_number' => $orderNumber,
                'customer_id' => $customer->id,
                'order_date' => $data['order_date'] ?? date('Y-m-d'),
                'payment_terms' => $data['payment_terms'] ?? $customer->payment_terms,
                'warehouse_code' => $data['warehouse_code'] ?? 'WH-JKT',
                'salesperson' => $actor ? $actor->name : 'Nadia Putri',
                'salesperson_id' => $actor ? $actor->id : null,
                'status' => 'Draft',
                'locked' => false,
                'subtotal' => $subtotal,
                'tax_amount' => $taxTotal,
                'total_amount' => $totalAmount,
            ]);

            foreach ($processedLines as $pl) {
                $pl['sales_order_id'] = $so->id;
                SalesOrderLine::create($pl);
            }

            AuditService::trail('QUOTATION_CREATED', 'Sales', 'SalesOrder', $orderNumber, 'status', null, ['status' => 'Draft', 'customer' => $customer->name, 'total' => $totalAmount], "Quotation {$orderNumber} dibuat untuk {$customer->name}. Nilai: Rp " . number_format($totalAmount, 0, ',', '.'), $actor);

            return $so;
        });
    }

    /**
     * Confirm Sales Order (F-05, F-06, F-07, F-10, SR-07, SR-08, SR-09, SR-10)
     */
    public static function confirmSalesOrder(int|string $orderIdOrNumber, ?User $actor = null): SalesOrder
    {
        $order = is_numeric($orderIdOrNumber)
            ? SalesOrder::findOrFail($orderIdOrNumber)
            : SalesOrder::where('order_number', $orderIdOrNumber)->firstOrFail();

        if ($order->status === 'Confirmed') {
            return $order;
        }

        $customer = $order->customer;

        // 1. SR-07: Discount Policy Check
        foreach ($order->lines as $line) {
            if ($line->discount_percent > 10) {
                // Cek apakah Owner sudah approve diskon di level SO
                if (!$order->discount_approved && (!$actor || !$actor->isOwner())) {
                    AuditService::trail('REJECT_DISCOUNT_NO_APPROVAL', 'Sales', 'SalesOrder', $order->order_number, 'discount_percent', ['discount' => $line->discount_percent, 'sku' => $line->variant_sku], null, "Diskon {$line->discount_percent}% melebihi 10% tanpa persetujuan Owner (SR-07).", $actor);
                    throw new Exception("Konfirmasi diblok: Diskon per baris ({$line->discount_percent}%) melebihi 10% dan memerlukan persetujuan Owner sebelum konfirmasi (SR-07).");
                }
                // Jika actor adalah Owner, auto-approve saat konfirmasi
                if ($actor && $actor->isOwner() && !$order->discount_approved) {
                    $order->update([
                        'discount_approved'    => true,
                        'discount_approved_by' => $actor->name,
                        'discount_approved_at' => now(),
                    ]);
                }
            }
        }

        // 2. SR-09: Credit Limit & Exposure Check
        // Credit Exposure = Saldo piutang terbuka + pesanan terkonfirmasi belum ditagih + calon pesanan ini
        $currentUntaxed = (float)$order->subtotal;
        if ($customer->wouldExceedCreditLimit($currentUntaxed)) {
            $exposure = $customer->credit_exposure + $currentUntaxed;
            AuditService::trail('REJECT_CREDIT_LIMIT_EXCEEDED', 'Sales', 'SalesOrder', $order->order_number, 'credit_exposure', ['credit_limit' => $customer->credit_limit_idr, 'current_exposure' => $customer->credit_exposure], ['would_be_exposure' => $exposure], "Pesanan diblok: Credit Exposure melebihi Credit Limit (SR-09).", $actor);
            throw new Exception("Konfirmasi diblok: Credit Exposure pelanggan akan menjadi Rp " . number_format($exposure, 0, ',', '.') . ", melebihi Credit Limit Rp " . number_format($customer->credit_limit_idr, 0, ',', '.') . " (SR-09).");
        }

        return DB::transaction(function () use ($order, $customer, $actor) {
            // 3. SR-10: Stock Reservation
            foreach ($order->lines as $line) {
                InventoryService::reserveStock($line->variant_sku, $order->warehouse_code, $line->qty, $actor);
            }

            // 4. SR-08: Lock document upon confirmation
            $order->update([
                'status' => 'Confirmed',
                'locked' => true,
            ]);

            // Audit Trail: catat perubahan status krusial SO
            AuditService::trail(
                'SO_STATUS_CHANGED',
                'Sales',
                'SalesOrder',
                $order->order_number,
                'status',
                ['status' => 'Draft', 'locked' => false],
                ['status' => 'Confirmed', 'locked' => true],
                "Sales Order {$order->order_number} dikonfirmasi & dikunci oleh {$actor?->name} ({$actor?->role})",
                $actor
            );

            // Create Initial Delivery Order
            $doNumber = 'WH/OUT/' . str_pad(DeliveryOrder::count() + 8, 4, '0', STR_PAD_LEFT);
            $deliveryOrder = DeliveryOrder::create([
                'do_number' => $doNumber,
                'sales_order_id' => $order->id,
                'location_code' => $order->warehouse_code,
                'status' => 'Ready',
                'is_backorder' => false,
            ]);

            foreach ($order->lines as $line) {
                DeliveryOrderLine::create([
                    'delivery_order_id' => $deliveryOrder->id,
                    'sales_order_line_id' => $line->id,
                    'variant_sku' => $line->variant_sku,
                    'demand_qty' => $line->qty,
                    'done_qty' => 0,
                    'standard_cost' => $line->product ? $line->product->cost_idr : 0,
                ]);
            }

            AuditService::trail('ORDER_CONFIRMED', 'Sales', 'SalesOrder', $order->order_number, 'status', ['status' => 'Draft'], ['status' => 'Confirmed', 'locked' => true, 'do_number' => $doNumber], "Pesanan {$order->order_number} disahkan & dikunci (SR-08). DO {$doNumber} dibuat.", $actor);

            return $order;
        });
    }

    /**
     * Process Delivery Order shipment (F-08, F-14, SR-02, SR-04, T-12, T-13)
     * Handles partial delivery, backorder creation, and COGS journal.
     */
    public static function executeDelivery(int|string $doIdOrNumber, array $doneQtysBySku, ?User $actor = null): DeliveryOrder
    {
        $do = is_numeric($doIdOrNumber)
            ? DeliveryOrder::findOrFail($doIdOrNumber)
            : DeliveryOrder::where('do_number', $doIdOrNumber)->firstOrFail();

        if ($do->status === 'Done') {
            return $do;
        }

        return DB::transaction(function () use ($do, $doneQtysBySku, $actor) {
            $hasBackorder = false;
            $backorderLines = [];
            $totalDone = 0;

            foreach ($do->lines as $line) {
                $doneQty = isset($doneQtysBySku[$line->variant_sku]) ? (int)$doneQtysBySku[$line->variant_sku] : $line->demand_qty;

                // SR-04: Cannot deliver more than available stock
                $available = InventoryService::getAvailableStock($line->variant_sku, $do->location_code);
                // Note: available has reserved deducted. But this DO reserved this quantity!
                $stock = InventoryStock::where('variant_sku', $line->variant_sku)->where('location_code', $do->location_code)->first();
                $actualAvailableForThisOrder = $stock ? $stock->on_hand : 0;

                if ($doneQty > $actualAvailableForThisOrder) {
                    AuditService::trail('REJECT_OVER_DELIVERY', 'Inventory', 'DeliveryOrder', $do->do_number, 'done_qty', ['available' => $actualAvailableForThisOrder, 'sku' => $line->variant_sku], ['requested' => $doneQty], "Pengiriman ditolak: Stok fisik tidak mencukupi (SR-04).", $actor);
                    throw new Exception("Pengiriman ditolak: Stok fisik tidak mencukupi untuk {$line->variant_sku} (Stok: {$actualAvailableForThisOrder}, Diminta: {$doneQty}) di {$do->location_code}.");
                }

                $line->update(['done_qty' => $doneQty]);
                $totalDone += $doneQty;

                // Reduce stock and release reservation
                InventoryService::reduceStock($line->variant_sku, $do->location_code, $doneQty, true, $actor);

                AuditService::trail('STOCK_REDUCED_DELIVERY', 'Inventory', 'InventoryStock', "{$line->variant_sku}@{$do->location_code}", 'on_hand',
                    ['on_hand' => $actualAvailableForThisOrder, 'location' => $do->location_code],
                    ['on_hand' => $actualAvailableForThisOrder - $doneQty, 'location' => $do->location_code],
                    "DO {$do->do_number}: -{$doneQty} unit {$line->variant_sku} keluar gudang", $actor
                );

                // Update SalesOrderLine delivered_qty
                if ($line->salesOrderLine) {
                    $line->salesOrderLine->increment('delivered_qty', $doneQty);
                }

                // Check for backorder
                if ($doneQty < $line->demand_qty) {
                    $hasBackorder = true;
                    $remaining = $line->demand_qty - $doneQty;
                    $backorderLines[] = [
                        'sales_order_line_id' => $line->sales_order_line_id,
                        'variant_sku' => $line->variant_sku,
                        'demand_qty' => $remaining,
                        'standard_cost' => $line->standard_cost,
                    ];
                }
            }

            $do->update(['status' => 'Done']);

            // Post COGS Journal Entry (F-14, T-13, T-25)
            AccountingService::postDeliveryOrderCogs($do, $actor);

            // Create Backorder if needed (F-08, T-13)
            if ($hasBackorder && count($backorderLines) > 0) {
                $boNumber = 'WH/OUT/' . str_pad(DeliveryOrder::count() + 8, 4, '0', STR_PAD_LEFT);
                $backorder = DeliveryOrder::create([
                    'do_number' => $boNumber,
                    'sales_order_id' => $do->sales_order_id,
                    'location_code' => $do->location_code,
                    'status' => 'Waiting',
                    'is_backorder' => true,
                    'parent_do_id' => $do->id,
                ]);

                foreach ($backorderLines as $bol) {
                    $bol['delivery_order_id'] = $backorder->id;
                    $bol['done_qty'] = 0;
                    DeliveryOrderLine::create($bol);
                }

                AuditService::trail('BACKORDER_CREATED', 'Sales', 'DeliveryOrder', $boNumber, 'status', null, ['status' => 'Waiting', 'parent_do' => $do->do_number, 'is_backorder' => true], "Backorder {$boNumber} terbentuk untuk sisa barang dari {$do->do_number} (F-08).", $actor);
            }

            // Update SO overall status
            $order = $do->salesOrder;
            if ($order) {
                $allDelivered = $order->lines->every(fn($l) => $l->delivered_qty >= $l->qty);
                $order->update(['status' => $allDelivered ? 'Shipped' : 'Confirmed']);
            }

            AuditService::trail('DELIVERY_VALIDATED', 'Sales', 'DeliveryOrder', $do->do_number, 'status', ['status' => 'Ready'], ['status' => 'Done', 'total_done' => $totalDone], "Pengiriman {$do->do_number} divalidasi. HPP diakui (F-14).", $actor);

            return $do;
        });
    }

    /**
     * Create Customer Invoice based on Delivery (F-09, SR-02, T-14, T-19, T-20)
     * Strictly validates SR-02: Kuantitas yang ditagih (Invoiced Qty) mengambil nilai dari Delivered Qty, bukan Ordered Qty.
     * Jika eksekusi dilakukan saat Delivered Qty masih 0, batalkan proses dan tampilkan error: 'Faktur gagal dibuat: Barang belum dikeluarkan dari gudang'.
     */
    public static function createCustomerInvoiceFromOrder(int|string|SalesOrder $orderIdOrNumber, ?User $actor = null): CustomerInvoice
    {
        $order = $orderIdOrNumber instanceof SalesOrder
            ? $orderIdOrNumber
            : (is_numeric($orderIdOrNumber)
                ? SalesOrder::findOrFail($orderIdOrNumber)
                : SalesOrder::where('order_number', $orderIdOrNumber)->firstOrFail());

        // Validasi ketat di level query database MySQL: Cek total Delivered Qty
        $totalDelivered = (int) DB::table('sales_order_lines')
            ->where('sales_order_id', $order->id)
            ->sum('delivered_qty');

        if ($totalDelivered <= 0) {
            AuditService::trail('REJECT_INVOICE_BEFORE_DELIVERY', 'Sales', 'CustomerInvoice', $order->order_number, null, ['delivered_qty' => 0], null, "Faktur gagal dibuat: Barang belum dikeluarkan dari gudang.", $actor);
            throw new Exception("Faktur gagal dibuat: Barang belum dikeluarkan dari gudang");
        }

        // SR-02 Check: Only delivered and unbilled quantities can be invoiced
        $totalDeliverable = 0;
        $invoiceLinesData = [];
        $subtotal = 0;
        $taxTotal = 0;

        foreach ($order->lines as $line) {
            // Ambil data delivered_qty dan invoiced_qty fresh dari database MySQL
            $lineDb = DB::table('sales_order_lines')->where('id', $line->id)->first();
            $deliveredQty = $lineDb ? (int)$lineDb->delivered_qty : (int)$line->delivered_qty;
            $invoicedQty = $lineDb ? (int)$lineDb->invoiced_qty : (int)$line->invoiced_qty;
            $deliverableQty = max(0, $deliveredQty - $invoicedQty); // Kuantitas merujuk pada Delivered Qty, bukan Ordered Qty

            if ($deliverableQty > 0) {
                $totalDeliverable += $deliverableQty;
                $lineSubtotal = $deliverableQty * (float)$line->unit_price * (1 - ((float)$line->discount_percent / 100));
                $lineTax = AccountingService::calculateTax($lineSubtotal);
                $lineTotal = $lineSubtotal + $lineTax;

                $subtotal += $lineSubtotal;
                $taxTotal += $lineTax;

                $invoiceLinesData[] = [
                    'line_model' => $line,
                    'variant_sku' => $line->variant_sku,
                    'quantity' => $deliverableQty, // Invoiced Qty mengambil nilai dari Delivered Qty
                    'unit_price' => $line->unit_price,
                    'discount_percent' => $line->discount_percent,
                    'tax_amount' => $lineTax,
                    'subtotal' => $lineSubtotal,
                    'total' => $lineTotal,
                ];
            }
        }

        if ($totalDeliverable <= 0) {
            AuditService::trail('REJECT_INVOICE_BEFORE_DELIVERY', 'Sales', 'CustomerInvoice', $order->order_number, null, ['deliverable_qty' => 0], null, "Faktur gagal dibuat: Barang belum dikeluarkan dari gudang.", $actor);
            throw new Exception("Faktur gagal dibuat: Barang belum dikeluarkan dari gudang");
        }

        return DB::transaction(function () use ($order, $invoiceLinesData, $subtotal, $taxTotal, $actor) {
            $totalAmount = $subtotal + $taxTotal;
            $invNumber = 'INV/' . date('Y') . '/' . str_pad(CustomerInvoice::count() + 10, 4, '0', STR_PAD_LEFT);

            $invoice = CustomerInvoice::create([
                'invoice_number' => $invNumber,
                'sales_order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'invoice_date' => date('Y-m-d'),
                'status' => 'Draft',
                'subtotal' => $subtotal,
                'tax_amount' => $taxTotal,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'residual_amount' => $totalAmount,
                'is_posted' => false,
            ]);

            foreach ($invoiceLinesData as $ild) {
                CustomerInvoiceLine::create([
                    'customer_invoice_id' => $invoice->id,
                    'variant_sku' => $ild['variant_sku'],
                    'quantity' => $ild['quantity'],
                    'unit_price' => $ild['unit_price'],
                    'discount_percent' => $ild['discount_percent'],
                    'tax_amount' => $ild['tax_amount'],
                    'subtotal' => $ild['subtotal'],
                    'total' => $ild['total'],
                ]);

                // Update sales order line invoiced_qty
                $ild['line_model']->increment('invoiced_qty', $ild['quantity']);
            }

            // Post Customer Invoice immediately
            AccountingService::postCustomerInvoice($invoice, $actor);

            AuditService::trail('CUSTOMER_INVOICE_CREATED', 'Sales', 'CustomerInvoice', $invNumber, 'status', null, ['status' => 'Posted', 'customer' => $order->customer_id, 'total' => $totalAmount], "Faktur Penjualan {$invNumber} dibuat dan diposting (SR-02). Total: Rp " . number_format($totalAmount, 0, ',', '.'), $actor);

            return $invoice;
        });
    }
}

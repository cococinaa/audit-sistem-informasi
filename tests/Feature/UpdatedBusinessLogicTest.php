<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CustomerInvoice;
use App\Models\DeliveryOrder;
use App\Models\InventoryStock;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockReceipt;
use App\Models\User;
use App\Models\VendorBill;
use App\Services\InventoryService;
use App\Services\PosService;
use App\Services\PurchaseService;
use App\Services\SalesService;
use Database\Seeders\DatabaseSeeder;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UpdatedBusinessLogicTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * MODUL 1: Order-to-Cash (Penagihan)
     * - Kuantitas yang ditagih (Invoiced Qty) mengambil nilai dari Delivered Qty, bukan Ordered Qty.
     * - Jika Delivered Qty masih 0, batalkan proses dan tampilkan error:
     *   'Faktur gagal dibuat: Barang belum dikeluarkan dari gudang'.
     */
    public function test_sales_invoice_blocked_when_delivered_qty_is_zero(): void
    {
        $salesUser = User::where('role', 'sales')->first();
        $financeUser = User::where('role', 'finance')->first();

        // 1. Buat Sales Order (Ordered Qty = 3)
        $so = SalesService::createQuotation([
            'order_number' => 'SO-TEST-ZERO',
            'customer_id' => 'C001',
            'payment_terms' => 'Net 30',
            'warehouse_code' => 'WH-JKT',
        ], [
            ['variant_sku' => 'KTS-BLK-S', 'qty' => 3, 'unit_price' => 150000, 'discount_percent' => 0]
        ], $salesUser);

        SalesService::confirmSalesOrder($so->id, $salesUser);

        // Belum ada pengiriman (Delivered Qty = 0)
        $this->assertEquals(0, $so->lines()->first()->delivered_qty);

        // A. Test Controller Level
        $response = $this->actingAs($financeUser)->post(route('sales.invoice', $so->id));
        $response->assertSessionHas('error', 'Faktur gagal dibuat: Barang belum dikeluarkan dari gudang');

        // B. Test Service Level
        $exceptionThrown = false;
        try {
            SalesService::createCustomerInvoiceFromOrder($so->id, $financeUser);
        } catch (Exception $e) {
            $exceptionThrown = true;
            $this->assertEquals('Faktur gagal dibuat: Barang belum dikeluarkan dari gudang', $e->getMessage());
        }

        $this->assertTrue($exceptionThrown, 'Pembuatan faktur harus melempar exception saat Delivered Qty = 0');

        // Pastikan tidak ada faktur yang dibuat di database
        $this->assertEquals(0, CustomerInvoice::where('sales_order_id', $so->id)->count());
    }

    public function test_sales_invoice_takes_delivered_qty_not_ordered_qty(): void
    {
        $salesUser = User::where('role', 'sales')->first();
        $warehouseUser = User::where('role', 'warehouse')->first();
        $financeUser = User::where('role', 'finance')->first();

        // Buat Sales Order untuk 5 unit
        $so = SalesService::createQuotation([
            'order_number' => 'SO-TEST-PARTIAL',
            'customer_id' => 'C001',
            'payment_terms' => 'Net 30',
            'warehouse_code' => 'WH-JKT',
        ], [
            ['variant_sku' => 'KTS-BLK-S', 'qty' => 5, 'unit_price' => 150000, 'discount_percent' => 0]
        ], $salesUser);

        SalesService::confirmSalesOrder($so->id, $salesUser);

        // Kirim hanya 2 unit (Delivered Qty = 2, Ordered Qty = 5)
        $do = $so->deliveryOrders()->first();
        SalesService::executeDelivery($do->id, ['KTS-BLK-S' => 2], $warehouseUser);

        $so->refresh();
        $line = $so->lines()->first();
        $this->assertEquals(5, $line->qty);
        $this->assertEquals(2, $line->delivered_qty);

        // Buat faktur melalui Service / Controller
        $invoice = SalesService::createCustomerInvoiceFromOrder($so->id, $financeUser);

        // Invoiced Qty wajib mengambil nilai dari Delivered Qty (2), bukan Ordered Qty (5)
        $invoiceLine = $invoice->lines()->first();
        $this->assertEquals(2, $invoiceLine->quantity);
        $this->assertEquals(2, $so->fresh()->lines()->first()->invoiced_qty);
        $this->assertEquals(300000, $invoice->subtotal); // 2 * 150.000
    }

    /**
     * MODUL 2: Point of Sale (POS)
     * - Query real-time ke MySQL untuk memeriksa Available Qty.
     * - Jika kuantitas melebihi stok, blokir transaksi dan munculkan pop-up error:
     *   'Transaksi ditolak: Stok tidak mencukupi'.
     * - Database tidak boleh membiarkan kalkulasi stok menjadi negatif.
     */
    public function test_pos_checkout_blocked_when_qty_exceeds_available_stock(): void
    {
        $cashierUser = User::where('role', 'cashier')->first();

        // Ambil stok awal STORE-BDG untuk SKU JKT-CRM-M (tersedia 1 unit di seeder)
        $stock = InventoryStock::where('variant_sku', 'JKT-CRM-M')
            ->where('location_code', 'STORE-BDG')
            ->first();

        $initialOnHand = $stock->on_hand;

        // A. Test Controller Level: Request 2 unit saat stok hanya 1 unit
        $response = $this->actingAs($cashierUser)->postJson(route('pos.checkout'), [
            'items' => [
                ['variant_sku' => 'JKT-CRM-M', 'qty' => $initialOnHand + 1, 'unit_price' => 510000]
            ],
            'payment_method' => 'Cash',
            'amount_paid' => 1000000,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Transaksi ditolak: Stok tidak mencukupi'
        ]);

        // B. Test Service Level
        $exceptionThrown = false;
        try {
            PosService::checkout([
                ['variant_sku' => 'JKT-CRM-M', 'qty' => $initialOnHand + 1, 'unit_price' => 510000]
            ], 'Cash', 1000000, null, $cashierUser);
        } catch (Exception $e) {
            $exceptionThrown = true;
            $this->assertEquals('Transaksi ditolak: Stok tidak mencukupi', $e->getMessage());
        }

        $this->assertTrue($exceptionThrown);

        // Verifikasi stok tidak berkurang dan tidak menjadi negatif
        $stock->refresh();
        $this->assertEquals($initialOnHand, $stock->on_hand);
        $this->assertGreaterThanOrEqual(0, $stock->on_hand);
    }

    public function test_database_forbids_negative_stock_calculation(): void
    {
        $this->expectException(Exception::class);

        // Cobalah memaksa pengurangan melebihi On Hand
        InventoryService::reduceStock('JKT-CRM-M', 'STORE-BDG', 999, false);
    }

    /**
     * MODUL 3: Procure-to-Pay (Pembelian)
     * - Kuantitas tagihan (Billed Qty) wajib merujuk pada Accepted Qty (lolos QC), bukan Ordered Qty awal.
     * - Jika belum ada Receipt yang divalidasi, blokir pembuatan bill dengan error:
     *   'Vendor Bill gagal: Tidak ada barang yang diterima'.
     */
    public function test_vendor_bill_blocked_when_no_validated_receipt(): void
    {
        $procurementUser = User::where('role', 'procurement')->first();
        $financeUser = User::where('role', 'finance')->first();

        // 1. Buat PO tanpa membuat receipt
        $po = PurchaseService::createPurchaseOrder([
            'vendor_id' => 'V01',
            'order_date' => date('Y-m-d'),
            'receipt_location_code' => 'WH-JKT',
        ], [
            ['variant_sku' => 'KTS-BLK-M', 'qty' => 4, 'unit_price' => 75000]
        ], $procurementUser);

        PurchaseService::confirmPurchaseOrder($po->id, $procurementUser);

        // A. Test Controller Level
        $response = $this->actingAs($financeUser)->post(route('purchase.create-bill', $po->id));
        $response->assertSessionHas('error', 'Vendor Bill gagal: Tidak ada barang yang diterima');

        // B. Test Service Level
        $exceptionThrown = false;
        try {
            PurchaseService::createVendorBillFromOrder($po->id, null, $financeUser);
        } catch (Exception $e) {
            $exceptionThrown = true;
            $this->assertEquals('Vendor Bill gagal: Tidak ada barang yang diterima', $e->getMessage());
        }

        $this->assertTrue($exceptionThrown);
        $this->assertEquals(0, VendorBill::where('purchase_order_id', $po->id)->count());
    }

    public function test_vendor_bill_billed_qty_refers_to_accepted_qty_not_ordered_qty(): void
    {
        $procurementUser = User::where('role', 'procurement')->first();
        $warehouseUser = User::where('role', 'warehouse')->first();
        $financeUser = User::where('role', 'finance')->first();

        // Buat PO untuk 4 unit
        $po = PurchaseService::createPurchaseOrder([
            'vendor_id' => 'V01',
            'order_date' => date('Y-m-d'),
            'receipt_location_code' => 'WH-JKT',
        ], [
            ['variant_sku' => 'KTS-BLK-M', 'qty' => 4, 'unit_price' => 75000]
        ], $procurementUser);

        PurchaseService::confirmPurchaseOrder($po->id, $procurementUser);

        // Lakukan penerimaan barang dan QC: Fisik 4, Accepted 3, Rejected 1
        $poLine = $po->lines()->first();
        PurchaseService::receiveAndInspectStock($po->id, [
            [
                'purchase_order_line_id' => $poLine->id,
                'physical_received_qty' => 4,
                'accepted_qty' => 3, // Lolos QC
                'rejected_qty' => 1, // Ditolak QC
            ]
        ], $warehouseUser);

        $po->refresh();
        $poLine->refresh();
        $this->assertEquals(4, $poLine->qty);
        $this->assertEquals(3, $poLine->received_accepted_qty);
        $this->assertEquals(1, $poLine->received_rejected_qty);

        // Buat Vendor Bill
        $bill = PurchaseService::createVendorBillFromOrder($po->id, null, $financeUser);

        // Billed Qty wajib merujuk pada Accepted Qty (3), bukan Ordered Qty (4)
        $billLine = $bill->lines()->first();
        $this->assertEquals(3, $billLine->quantity);
        $this->assertEquals(3, $po->fresh()->lines()->first()->billed_qty);
        $this->assertEquals(225000, $bill->subtotal); // 3 * 75.000
    }
}


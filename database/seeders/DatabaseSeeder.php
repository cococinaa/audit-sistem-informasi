<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with exact baseline seed.
     */
    public function run(): void
    {
        $driver = DB::getDriverName();

        // Truncate all tables (skip if table doesn't exist)
        $tables = [
            'audit_logs', 'audit_trails', 'internal_transfers', 'product_returns', 'pos_order_lines',
            'pos_orders', 'pos_sessions', 'payments', 'vendor_bill_lines',
            'vendor_bills', 'customer_invoice_lines', 'customer_invoices',
            'stock_receipt_lines', 'stock_receipts', 'purchase_order_lines',
            'purchase_orders', 'delivery_order_lines', 'delivery_orders',
            'sales_order_lines', 'sales_orders', 'crm_leads', 'journal_items',
            'journal_entries', 'chart_of_accounts', 'inventory_stocks',
            'products', 'warehouses_locations', 'contacts', 'users',
            'existing_documents', 'payment_terms', 'tax_rates', 'opening_stock',
            'vendor_pricelist', 'contacts_vendors', 'contacts_customers'
        ];

        if ($driver === 'pgsql') {
            $existingTables = array_filter($tables, fn ($t) => \Illuminate\Support\Facades\Schema::hasTable($t));
            if (!empty($existingTables)) {
                $quoted = implode(', ', array_map(fn ($t) => "\"{$t}\"", $existingTables));
                DB::statement("TRUNCATE TABLE {$quoted} RESTART IDENTITY CASCADE");
            }
        } elseif ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0;');
            foreach ($tables as $table) {
                if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                    DB::table($table)->truncate();
                }
            }
            DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
        } else {
            \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
            foreach ($tables as $table) {
                if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                    DB::table($table)->truncate();
                }
            }
            \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();
        }

        // 1. Users (Roles: Owner, Sales, Warehouse, Procurement, Finance, Cashier)
        $users = [
            [
                'name' => 'Arman Setiawan',
                'email' => 'owner@ronastudio.id',
                'password' => Hash::make('password'),
                'role' => 'owner',
                'employee_code' => 'EMP-001',
                'department' => 'Executive & General Management'
            ],
            [
                'name' => 'Nadia Putri',
                'email' => 'sales@ronastudio.id',
                'password' => Hash::make('password'),
                'role' => 'sales',
                'employee_code' => 'EMP-002',
                'department' => 'Sales'
            ],
            [
                'name' => 'Rizal Pratama',
                'email' => 'warehouse@ronastudio.id',
                'password' => Hash::make('password'),
                'role' => 'warehouse',
                'employee_code' => 'EMP-003',
                'department' => 'Warehouse'
            ],
            [
                'name' => 'Hendra Wijaya',
                'email' => 'procurement@ronastudio.id',
                'password' => Hash::make('password'),
                'role' => 'procurement',
                'employee_code' => 'EMP-004',
                'department' => 'Procurement'
            ],
            [
                'name' => 'Dewi Kartika',
                'email' => 'finance@ronastudio.id',
                'password' => Hash::make('password'),
                'role' => 'finance',
                'employee_code' => 'EMP-005',
                'department' => 'Finance'
            ],
            [
                'name' => 'Farah Azizah (Ayu)',
                'email' => 'cashier@ronastudio.id',
                'password' => Hash::make('password'),
                'role' => 'cashier',
                'employee_code' => 'EMP-006',
                'department' => 'Store POS'
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'masteradmin@ronastudio.id',
                'password' => Hash::make('password'),
                'role' => 'master_admin',
                'employee_code' => 'EMP-007',
                'department' => 'IT & System Administration'
            ],
            [
                'name' => 'Sari Indah',
                'email' => 'auditor@ronastudio.id',
                'password' => Hash::make('password'),
                'role' => 'auditor',
                'employee_code' => 'EMP-008',
                'department' => 'Internal Audit & Compliance'
            ],
        ];
        foreach ($users as $u) {
            DB::table('users')->insert(array_merge($u, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        // 2. Contacts Customers (PDF Section 4: contacts_customers)
        $customers = [
            ['id' => 'C001', 'name' => 'PT Aksara Kreasi', 'type' => 'customer', 'customer_type' => 'B2B', 'city' => 'Bandung', 'credit_limit_idr' => 3000000, 'payment_terms' => 'Net 14'],
            ['id' => 'C002', 'name' => 'CV Gaya Kota', 'type' => 'customer', 'customer_type' => 'B2B', 'city' => 'Jakarta', 'credit_limit_idr' => 1500000, 'payment_terms' => 'Net 7'],
            ['id' => 'C003', 'name' => 'Lestari Wati', 'type' => 'customer', 'customer_type' => 'Individual', 'city' => 'Bandung', 'credit_limit_idr' => 0, 'payment_terms' => 'Cash'],
            ['id' => 'C004', 'name' => 'Bintang Ayu', 'type' => 'customer', 'customer_type' => 'Individual', 'city' => 'Bandung', 'credit_limit_idr' => 1000000, 'payment_terms' => 'Net 7'],
            ['id' => 'C005', 'name' => 'PT Pasar Lokal', 'type' => 'customer', 'customer_type' => 'B2B', 'city' => 'Jakarta', 'credit_limit_idr' => 5000000, 'payment_terms' => 'Net 30'],
            ['id' => 'C006', 'name' => 'Raka Aditya', 'type' => 'customer', 'customer_type' => 'Individual', 'city' => 'Jakarta', 'credit_limit_idr' => 800000, 'payment_terms' => 'Net 7'],
        ];
        foreach ($customers as $c) {
            DB::table('contacts')->insert(array_merge($c, ['created_at' => now(), 'updated_at' => now()]));
            DB::table('contacts_customers')->insert([
                'id' => $c['id'],
                'name' => $c['name'],
                'type' => $c['customer_type'],
                'city' => $c['city'],
                'credit_limit_idr' => $c['credit_limit_idr'],
                'payment_terms' => $c['payment_terms'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. Contacts Vendors (PDF Section 4: contacts_vendors)
        $vendors = [
            ['id' => 'V01', 'name' => 'PT Benang Prima', 'type' => 'vendor', 'customer_type' => null, 'city' => 'Bandung', 'credit_limit_idr' => 0, 'payment_terms' => 'Net 14'],
            ['id' => 'V02', 'name' => 'CV Rajut Selaras', 'type' => 'vendor', 'customer_type' => null, 'city' => 'Bogor', 'credit_limit_idr' => 0, 'payment_terms' => 'Net 14'],
            ['id' => 'V03', 'name' => 'PT Kain Lestari', 'type' => 'vendor', 'customer_type' => null, 'city' => 'Jakarta', 'credit_limit_idr' => 0, 'payment_terms' => 'Net 30'],
            ['id' => 'V04', 'name' => 'CV Mode Hijau', 'type' => 'vendor', 'customer_type' => null, 'city' => 'Bandung', 'credit_limit_idr' => 0, 'payment_terms' => 'Net 7'],
        ];
        foreach ($vendors as $v) {
            DB::table('contacts')->insert(array_merge($v, ['created_at' => now(), 'updated_at' => now()]));
            DB::table('contacts_vendors')->insert([
                'id' => $v['id'],
                'name' => $v['name'],
                'city' => $v['city'],
                'payment_terms' => $v['payment_terms'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 4. Warehouses & Locations
        $locations = [
            ['location_code' => 'WH-JKT', 'name' => 'Gudang pusat', 'city' => 'Jakarta', 'usage' => 'Internal', 'sellable' => true],
            ['location_code' => 'STORE-BDG', 'name' => 'Butik Rona', 'city' => 'Bandung', 'usage' => 'Internal / POS', 'sellable' => true],
            ['location_code' => 'QC-HOLD', 'name' => 'Karantina retur dan reject', 'city' => 'Bandung/Jakarta', 'usage' => 'Non-sellable tracking', 'sellable' => false],
        ];
        foreach ($locations as $l) {
            $l['sellable'] = $l['sellable'] ? 'Yes' : 'No';
            $l['usage_type'] = $l['usage'];
            DB::table('warehouses_locations')->insert(array_merge($l, ['created_at' => now(), 'updated_at' => now()]));
        }

        // 5. Products & Variants (15 variant SKUs)
        $products = [
            ['variant_sku' => 'KTS-BLK-S', 'name' => 'Kaos Basic', 'size' => 'S', 'color' => 'Hitam', 'unit' => 'pcs', 'sales_price_idr' => 150000, 'cost_idr' => 75000, 'default_vendor_id' => 'V01', 'category' => 'Pakaian'],
            ['variant_sku' => 'KTS-BLK-M', 'name' => 'Kaos Basic', 'size' => 'M', 'color' => 'Hitam', 'unit' => 'pcs', 'sales_price_idr' => 150000, 'cost_idr' => 75000, 'default_vendor_id' => 'V01', 'category' => 'Pakaian'],
            ['variant_sku' => 'KTS-BLK-L', 'name' => 'Kaos Basic', 'size' => 'L', 'color' => 'Hitam', 'unit' => 'pcs', 'sales_price_idr' => 150000, 'cost_idr' => 75000, 'default_vendor_id' => 'V01', 'category' => 'Pakaian'],
            ['variant_sku' => 'KTS-WHT-M', 'name' => 'Kaos Basic', 'size' => 'M', 'color' => 'Putih', 'unit' => 'pcs', 'sales_price_idr' => 150000, 'cost_idr' => 75000, 'default_vendor_id' => 'V01', 'category' => 'Pakaian'],
            ['variant_sku' => 'KTS-WHT-L', 'name' => 'Kaos Basic', 'size' => 'L', 'color' => 'Putih', 'unit' => 'pcs', 'sales_price_idr' => 150000, 'cost_idr' => 75000, 'default_vendor_id' => 'V01', 'category' => 'Pakaian'],
            ['variant_sku' => 'HOD-GRY-M', 'name' => 'Hoodie Urban', 'size' => 'M', 'color' => 'Abu', 'unit' => 'pcs', 'sales_price_idr' => 360000, 'cost_idr' => 190000, 'default_vendor_id' => 'V02', 'category' => 'Pakaian'],
            ['variant_sku' => 'HOD-GRY-L', 'name' => 'Hoodie Urban', 'size' => 'L', 'color' => 'Abu', 'unit' => 'pcs', 'sales_price_idr' => 360000, 'cost_idr' => 190000, 'default_vendor_id' => 'V02', 'category' => 'Pakaian'],
            ['variant_sku' => 'HOD-NVY-M', 'name' => 'Hoodie Urban', 'size' => 'M', 'color' => 'Navy', 'unit' => 'pcs', 'sales_price_idr' => 360000, 'cost_idr' => 190000, 'default_vendor_id' => 'V02', 'category' => 'Pakaian'],
            ['variant_sku' => 'SHI-BLU-M', 'name' => 'Kemeja Linen', 'size' => 'M', 'color' => 'Biru', 'unit' => 'pcs', 'sales_price_idr' => 280000, 'cost_idr' => 140000, 'default_vendor_id' => 'V03', 'category' => 'Pakaian'],
            ['variant_sku' => 'SHI-BLU-L', 'name' => 'Kemeja Linen', 'size' => 'L', 'color' => 'Biru', 'unit' => 'pcs', 'sales_price_idr' => 280000, 'cost_idr' => 140000, 'default_vendor_id' => 'V03', 'category' => 'Pakaian'],
            ['variant_sku' => 'PNT-BLK-M', 'name' => 'Celana Twill', 'size' => 'M', 'color' => 'Hitam', 'unit' => 'pcs', 'sales_price_idr' => 320000, 'cost_idr' => 170000, 'default_vendor_id' => 'V03', 'category' => 'Pakaian'],
            ['variant_sku' => 'PNT-BLK-L', 'name' => 'Celana Twill', 'size' => 'L', 'color' => 'Hitam', 'unit' => 'pcs', 'sales_price_idr' => 320000, 'cost_idr' => 170000, 'default_vendor_id' => 'V03', 'category' => 'Pakaian'],
            ['variant_sku' => 'DRS-SGE-M', 'name' => 'Dress Midi', 'size' => 'M', 'color' => 'Sage', 'unit' => 'pcs', 'sales_price_idr' => 420000, 'cost_idr' => 220000, 'default_vendor_id' => 'V04', 'category' => 'Pakaian'],
            ['variant_sku' => 'DRS-SGE-L', 'name' => 'Dress Midi', 'size' => 'L', 'color' => 'Sage', 'unit' => 'pcs', 'sales_price_idr' => 420000, 'cost_idr' => 220000, 'default_vendor_id' => 'V04', 'category' => 'Pakaian'],
            ['variant_sku' => 'JKT-CRM-M', 'name' => 'Jaket Canvas', 'size' => 'M', 'color' => 'Cream', 'unit' => 'pcs', 'sales_price_idr' => 510000, 'cost_idr' => 290000, 'default_vendor_id' => 'V04', 'category' => 'Pakaian'],
        ];
        foreach ($products as $p) {
            $p['default_vendor'] = $p['default_vendor_id'];
            DB::table('products')->insert(array_merge($p, ['created_at' => now(), 'updated_at' => now()]));
        }

        // 6. Opening Stocks (Baseline: WH-JKT 86, STORE-BDG 45 = 131 Total, Val: Rp16.725.000)
        // Notice S00007 reserves 2 units of KTS-BLK-S at WH-JKT!
        $stockQuantities = [
            'KTS-BLK-S' => ['wh' => 12, 'store' => 6, 'reserved_wh' => 2],
            'KTS-BLK-M' => ['wh' => 8, 'store' => 4, 'reserved_wh' => 0],
            'KTS-BLK-L' => ['wh' => 6, 'store' => 5, 'reserved_wh' => 0],
            'KTS-WHT-M' => ['wh' => 10, 'store' => 4, 'reserved_wh' => 0],
            'KTS-WHT-L' => ['wh' => 7, 'store' => 3, 'reserved_wh' => 0],
            'HOD-GRY-M' => ['wh' => 4, 'store' => 2, 'reserved_wh' => 0],
            'HOD-GRY-L' => ['wh' => 5, 'store' => 2, 'reserved_wh' => 0],
            'HOD-NVY-M' => ['wh' => 5, 'store' => 3, 'reserved_wh' => 0],
            'SHI-BLU-M' => ['wh' => 7, 'store' => 4, 'reserved_wh' => 0],
            'SHI-BLU-L' => ['wh' => 6, 'store' => 3, 'reserved_wh' => 0],
            'PNT-BLK-M' => ['wh' => 4, 'store' => 3, 'reserved_wh' => 0],
            'PNT-BLK-L' => ['wh' => 4, 'store' => 2, 'reserved_wh' => 0],
            'DRS-SGE-M' => ['wh' => 3, 'store' => 2, 'reserved_wh' => 0],
            'DRS-SGE-L' => ['wh' => 3, 'store' => 1, 'reserved_wh' => 0],
            'JKT-CRM-M' => ['wh' => 2, 'store' => 1, 'reserved_wh' => 0],
        ];

        foreach ($stockQuantities as $sku => $qty) {
            // WH-JKT
            DB::table('inventory_stocks')->insert([
                'variant_sku' => $sku,
                'location_code' => 'WH-JKT',
                'on_hand' => $qty['wh'],
                'reserved' => $qty['reserved_wh'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // STORE-BDG
            DB::table('inventory_stocks')->insert([
                'variant_sku' => $sku,
                'location_code' => 'STORE-BDG',
                'on_hand' => $qty['store'],
                'reserved' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // QC-HOLD (initial 0)
            DB::table('inventory_stocks')->insert([
                'variant_sku' => $sku,
                'location_code' => 'QC-HOLD',
                'on_hand' => 0,
                'reserved' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 7. Chart of Accounts
        $coa = [
            ['account_code' => '1000', 'account_name' => 'Cash on Hand', 'type' => 'Asset'],
            ['account_code' => '1010', 'account_name' => 'Bank', 'type' => 'Asset'],
            ['account_code' => '1100', 'account_name' => 'Accounts Receivable', 'type' => 'Asset'],
            ['account_code' => '1200', 'account_name' => 'Inventory / Stock Valuation', 'type' => 'Asset'],
            ['account_code' => '1290', 'account_name' => 'GRNI / Stock Interim', 'type' => 'Liability / Clearing'],
            ['account_code' => '2000', 'account_name' => 'Accounts Payable', 'type' => 'Liability'],
            ['account_code' => '2100', 'account_name' => 'VAT Output', 'type' => 'Liability'],
            ['account_code' => '2110', 'account_name' => 'VAT Input', 'type' => 'Asset'],
            ['account_code' => '3000', 'account_name' => 'Owner Equity', 'type' => 'Equity'],
            ['account_code' => '4000', 'account_name' => 'Sales Revenue', 'type' => 'Income'],
            ['account_code' => '4010', 'account_name' => 'Sales Returns', 'type' => 'Contra Revenue'],
            ['account_code' => '5000', 'account_name' => 'Cost of Goods Sold', 'type' => 'Expense'],
            ['account_code' => '6000', 'account_name' => 'Store Expenses', 'type' => 'Expense'],
            ['account_code' => '6100', 'account_name' => 'Cash Variance', 'type' => 'Expense'],
            ['account_code' => '6200', 'account_name' => 'Other Expenses', 'type' => 'Expense'],
        ];
        foreach ($coa as $account) {
            DB::table('chart_of_accounts')->insert(array_merge($account, ['created_at' => now(), 'updated_at' => now()]));
        }

        // 8. Opening Journal OPEN/2026/001
        // Debit: Bank Rp25.000.000 + AR Rp1.250.000 + Inventory Rp16.725.000 = Rp42.975.000
        // Credit: AP Rp2.400.000 + Owner Equity Rp40.575.000 = Rp42.975.000
        $openJeId = DB::table('journal_entries')->insertGetId([
            'journal_id' => 'OPEN/2026/001',
            'journal_date' => '2026-10-01',
            'entry_number' => 'OPEN/2026/001',
            'posting_date' => '2026-10-01',
            'source_document' => 'OPENING',
            'reference_type' => 'OPENING',
            'description' => 'Saldo Pembuka PT Rona Busana Nusantara',
            'total_debit' => 42975000,
            'total_credit' => 42975000,
            'status' => 'posted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $openingItems = [
            ['account_code' => '1010', 'description' => 'Saldo Awal Bank', 'debit' => 25000000, 'credit' => 0],
            ['account_code' => '1100', 'description' => 'Piutang Awal CV Gaya Kota (C002)', 'debit' => 1250000, 'credit' => 0],
            ['account_code' => '1200', 'description' => 'Persediaan Awal Barang Jadi (131 unit)', 'debit' => 16725000, 'credit' => 0],
            ['account_code' => '2000', 'description' => 'Utang Usaha Awal PT Benang Prima (V01)', 'debit' => 0, 'credit' => 2400000],
            ['account_code' => '3000', 'description' => 'Modal Pemilik / Owner Equity', 'debit' => 0, 'credit' => 40575000],
        ];
        foreach ($openingItems as $item) {
            DB::table('journal_items')->insert(array_merge($item, [
                'journal_entry_id' => $openJeId,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        // 9. Existing Documents
        // LEAD0003: Lead C005 (PT Pasar Lokal)
        DB::table('crm_leads')->insert([
            'lead_code' => 'LEAD0003',
            'customer_id' => 'C005',
            'name' => 'Pengadaan Seragam PT Pasar Lokal',
            'expected_revenue' => 560000,
            'stage' => 'New',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // S00007: Sales Order C001 (4 KTS-BLK-S @ Rp150.000 = Rp600.000 untaxed)
        // Confirmed; Reserved 2 WH-JKT; Delivered 0; Invoiced 0; Tax 11% = Rp66.000; Total = Rp666.000
        $soId = DB::table('sales_orders')->insertGetId([
            'order_number' => 'S00007',
            'customer_id' => 'C001',
            'order_date' => '2026-10-15',
            'payment_terms' => 'Net 14',
            'warehouse_code' => 'WH-JKT',
            'salesperson' => 'Nadia Putri',
            'status' => 'Confirmed',
            'locked' => true,
            'subtotal' => 600000,
            'tax_amount' => 66000,
            'total_amount' => 666000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('sales_order_lines')->insert([
            'sales_order_id' => $soId,
            'variant_sku' => 'KTS-BLK-S',
            'qty' => 4,
            'delivered_qty' => 0,
            'invoiced_qty' => 0,
            'unit_price' => 150000,
            'discount_percent' => 0,
            'discount_approved' => true,
            'tax_rate' => 11.00,
            'tax_amount' => 66000,
            'subtotal' => 600000,
            'total' => 666000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // PO0009: Purchase Order V01 (4 KTS-BLK-M @ Rp75.000 = Rp300.000 untaxed)
        // Confirmed; Received 0; Billed 0; Tax 11% = Rp33.000; Total = Rp333.000
        $poId = DB::table('purchase_orders')->insertGetId([
            'po_number' => 'PO0009',
            'source_rfq' => 'RFQ0009',
            'vendor_id' => 'V01',
            'order_date' => '2026-10-18',
            'receipt_location_code' => 'WH-JKT',
            'status' => 'Confirmed',
            'locked' => true,
            'subtotal' => 300000,
            'tax_amount' => 33000,
            'total_amount' => 333000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('purchase_order_lines')->insert([
            'purchase_order_id' => $poId,
            'variant_sku' => 'KTS-BLK-M',
            'qty' => 4,
            'received_accepted_qty' => 0,
            'received_rejected_qty' => 0,
            'billed_qty' => 0,
            'unit_price' => 75000,
            'tax_rate' => 11.00,
            'tax_amount' => 33000,
            'subtotal' => 300000,
            'total' => 333000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // POS Session POS/2026/001: STORE-BDG, Ayu, Opened, float 0, sales 0, balance 0
        DB::table('pos_sessions')->insert([
            'session_id' => 'POS/2026/001',
            'location_code' => 'STORE-BDG',
            'cashier' => 'Ayu',
            'status' => 'Opened',
            'opening_float_idr' => 0,
            'recorded_cash_idr' => 0,
            'counted_cash_idr' => 0,
            'cash_difference_idr' => 0,
            'sales_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 13. PDF Section 4 Exact Tables: vendor_pricelist
        $vendorPricelist = [
            ['vendor_id' => 'V01', 'variant_sku' => 'KTS-BLK-S', 'min_qty' => 1, 'purchase_price_idr' => 75000],
            ['vendor_id' => 'V01', 'variant_sku' => 'KTS-BLK-M', 'min_qty' => 1, 'purchase_price_idr' => 75000],
            ['vendor_id' => 'V01', 'variant_sku' => 'KTS-BLK-L', 'min_qty' => 1, 'purchase_price_idr' => 75000],
            ['vendor_id' => 'V01', 'variant_sku' => 'KTS-WHT-M', 'min_qty' => 1, 'purchase_price_idr' => 75000],
            ['vendor_id' => 'V01', 'variant_sku' => 'KTS-WHT-L', 'min_qty' => 1, 'purchase_price_idr' => 75000],
            ['vendor_id' => 'V02', 'variant_sku' => 'HOD-GRY-M', 'min_qty' => 1, 'purchase_price_idr' => 190000],
            ['vendor_id' => 'V02', 'variant_sku' => 'HOD-GRY-L', 'min_qty' => 1, 'purchase_price_idr' => 190000],
            ['vendor_id' => 'V02', 'variant_sku' => 'HOD-NVY-M', 'min_qty' => 1, 'purchase_price_idr' => 190000],
            ['vendor_id' => 'V03', 'variant_sku' => 'SHI-BLU-M', 'min_qty' => 1, 'purchase_price_idr' => 140000],
            ['vendor_id' => 'V03', 'variant_sku' => 'SHI-BLU-L', 'min_qty' => 1, 'purchase_price_idr' => 140000],
            ['vendor_id' => 'V03', 'variant_sku' => 'PNT-BLK-M', 'min_qty' => 1, 'purchase_price_idr' => 170000],
            ['vendor_id' => 'V03', 'variant_sku' => 'PNT-BLK-L', 'min_qty' => 1, 'purchase_price_idr' => 170000],
            ['vendor_id' => 'V04', 'variant_sku' => 'DRS-SGE-M', 'min_qty' => 1, 'purchase_price_idr' => 220000],
            ['vendor_id' => 'V04', 'variant_sku' => 'DRS-SGE-L', 'min_qty' => 1, 'purchase_price_idr' => 220000],
            ['vendor_id' => 'V04', 'variant_sku' => 'JKT-CRM-M', 'min_qty' => 1, 'purchase_price_idr' => 290000],
        ];
        foreach ($vendorPricelist as $vp) {
            DB::table('vendor_pricelist')->insert(array_merge($vp, ['created_at' => now(), 'updated_at' => now()]));
        }

        // 14. PDF Section 4 Exact Tables: opening_stock
        $openingStock = [
            ['variant_sku' => 'KTS-BLK-S', 'wh_jkt_qty' => 12, 'store_bdg_qty' => 6, 'company_qty' => 18, 'standard_cost_idr' => 75000, 'company_standard_value_idr' => 1350000],
            ['variant_sku' => 'KTS-BLK-M', 'wh_jkt_qty' => 8, 'store_bdg_qty' => 4, 'company_qty' => 12, 'standard_cost_idr' => 75000, 'company_standard_value_idr' => 900000],
            ['variant_sku' => 'KTS-BLK-L', 'wh_jkt_qty' => 6, 'store_bdg_qty' => 5, 'company_qty' => 11, 'standard_cost_idr' => 75000, 'company_standard_value_idr' => 825000],
            ['variant_sku' => 'KTS-WHT-M', 'wh_jkt_qty' => 10, 'store_bdg_qty' => 4, 'company_qty' => 14, 'standard_cost_idr' => 75000, 'company_standard_value_idr' => 1050000],
            ['variant_sku' => 'KTS-WHT-L', 'wh_jkt_qty' => 7, 'store_bdg_qty' => 3, 'company_qty' => 10, 'standard_cost_idr' => 75000, 'company_standard_value_idr' => 750000],
            ['variant_sku' => 'HOD-GRY-M', 'wh_jkt_qty' => 4, 'store_bdg_qty' => 2, 'company_qty' => 6, 'standard_cost_idr' => 190000, 'company_standard_value_idr' => 1140000],
            ['variant_sku' => 'HOD-GRY-L', 'wh_jkt_qty' => 5, 'store_bdg_qty' => 2, 'company_qty' => 7, 'standard_cost_idr' => 190000, 'company_standard_value_idr' => 1330000],
            ['variant_sku' => 'HOD-NVY-M', 'wh_jkt_qty' => 5, 'store_bdg_qty' => 3, 'company_qty' => 8, 'standard_cost_idr' => 190000, 'company_standard_value_idr' => 1520000],
            ['variant_sku' => 'SHI-BLU-M', 'wh_jkt_qty' => 7, 'store_bdg_qty' => 4, 'company_qty' => 11, 'standard_cost_idr' => 140000, 'company_standard_value_idr' => 1540000],
            ['variant_sku' => 'SHI-BLU-L', 'wh_jkt_qty' => 6, 'store_bdg_qty' => 3, 'company_qty' => 9, 'standard_cost_idr' => 140000, 'company_standard_value_idr' => 1260000],
            ['variant_sku' => 'PNT-BLK-M', 'wh_jkt_qty' => 4, 'store_bdg_qty' => 3, 'company_qty' => 7, 'standard_cost_idr' => 170000, 'company_standard_value_idr' => 1190000],
            ['variant_sku' => 'PNT-BLK-L', 'wh_jkt_qty' => 4, 'store_bdg_qty' => 2, 'company_qty' => 6, 'standard_cost_idr' => 170000, 'company_standard_value_idr' => 1020000],
            ['variant_sku' => 'DRS-SGE-M', 'wh_jkt_qty' => 3, 'store_bdg_qty' => 2, 'company_qty' => 5, 'standard_cost_idr' => 220000, 'company_standard_value_idr' => 1100000],
            ['variant_sku' => 'DRS-SGE-L', 'wh_jkt_qty' => 3, 'store_bdg_qty' => 1, 'company_qty' => 4, 'standard_cost_idr' => 220000, 'company_standard_value_idr' => 880000],
            ['variant_sku' => 'JKT-CRM-M', 'wh_jkt_qty' => 2, 'store_bdg_qty' => 1, 'company_qty' => 3, 'standard_cost_idr' => 290000, 'company_standard_value_idr' => 870000],
        ];
        foreach ($openingStock as $os) {
            DB::table('opening_stock')->insert(array_merge($os, ['created_at' => now(), 'updated_at' => now()]));
        }

        // 15. PDF Section 4 Exact Tables: tax_rates
        DB::table('tax_rates')->insert([
            'tax_id' => 'PPN-NM',
            'tax_name' => 'PPN barang non-mewah',
            'formal_rate' => '12%',
            'tax_base_factor' => '11/12',
            'effective_rate' => '11%',
            'rounding' => 'Per line; nearest IDR',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 16. PDF Section 4 Exact Tables: payment_terms
        $paymentTerms = [
            ['term_id' => 'Cash', 'description' => 'Tunai saat transaksi', 'days_after_invoice' => 0],
            ['term_id' => 'Net 7', 'description' => 'Jatuh tempo 7 hari', 'days_after_invoice' => 7],
            ['term_id' => 'Net 14', 'description' => 'Jatuh tempo 14 hari', 'days_after_invoice' => 14],
            ['term_id' => 'Net 30', 'description' => 'Jatuh tempo 30 hari', 'days_after_invoice' => 30],
        ];
        foreach ($paymentTerms as $pt) {
            DB::table('payment_terms')->insert(array_merge($pt, ['created_at' => now(), 'updated_at' => now()]));
        }

        // 17. PDF Section 4 Exact Tables: existing_documents
        $existingDocuments = [
            [
                'document_id' => 'LEAD0003',
                'document_type' => 'Lead',
                'party_and_lines' => 'C005 · PT Pasar Lokal',
                'status' => 'New',
                'stock_financial_state' => 'Belum ada stock move atau jurnal'
            ],
            [
                'document_id' => 'S00007',
                'document_type' => 'Sales Order',
                'party_and_lines' => 'C001 · 4 KTS-BLK-S × Rp150.000',
                'status' => 'Confirmed',
                'stock_financial_state' => 'Nilai untaxed Rp600.000; Reserved 2 WH-JKT; Delivered 0; Invoiced 0'
            ],
            [
                'document_id' => 'PO0009',
                'document_type' => 'Purchase Order',
                'party_and_lines' => 'V01 · 4 KTS-BLK-M × Rp75.000',
                'status' => 'Confirmed',
                'stock_financial_state' => 'Nilai untaxed Rp300.000; Received 0; Billed 0'
            ],
        ];
        foreach ($existingDocuments as $ed) {
            DB::table('existing_documents')->insert(array_merge($ed, ['created_at' => now(), 'updated_at' => now()]));
        }

        // Audit Log Entry for initial seed
        DB::table('audit_logs')->insert([
            'actor_name' => 'System',
            'actor_role' => 'System',
            'action' => 'SEED_BASELINE',
            'document_type' => 'System',
            'document_number' => 'BASELINE-2026',
            'details' => 'Baseline seed data successfully loaded into system.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

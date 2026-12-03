<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * This migration adapts the dosen's existing MySQL database (erp_fashion_apparel)
     * to work with the Laravel ERP application. It ALTERs existing tables to add
     * missing columns and CREATEs new operational tables that don't exist yet.
     */
    public function up(): void
    {
        // Helper: safely add a column only if it doesn't exist
        $addColIfMissing = function (string $table, string $column, string $definition) {
            if (!Schema::hasColumn($table, $column)) {
                if (DB::getDriverName() === 'pgsql') {
                    $pgDef = preg_replace('/\s+AFTER\s+[`"]?\w+[`"]?/i', '', $definition);
                    DB::statement("ALTER TABLE \"{$table}\" ADD COLUMN \"{$column}\" {$pgDef}");
                } else {
                    DB::statement("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
                }
            }
        };

        // ──────────────────────────────────────────────────────────────
        // 1. ALTER users — add role columns (users table from default migration)
        // ──────────────────────────────────────────────────────────────
        $addColIfMissing('users', 'role', "VARCHAR(255) DEFAULT 'owner' AFTER `email`");
        $addColIfMissing('users', 'employee_code', "VARCHAR(255) NULL AFTER `role`");
        $addColIfMissing('users', 'department', "VARCHAR(255) NULL AFTER `employee_code`");

        // ──────────────────────────────────────────────────────────────
        // 2. CREATE contacts — unified table for FK references from operational tables
        // ──────────────────────────────────────────────────────────────
        if (!Schema::hasTable('contacts')) {
            Schema::create('contacts', function (Blueprint $table) {
                $table->string('id', 10)->primary();
                $table->string('name');
                $table->enum('type', ['customer', 'vendor']);
                $table->string('customer_type')->nullable();
                $table->string('city')->nullable();
                $table->decimal('credit_limit_idr', 15, 2)->default(0);
                $table->string('payment_terms')->nullable();
                $table->timestamps();
            });
        }

        // ──────────────────────────────────────────────────────────────
        // 3. CREATE products — create if not exists, otherwise ALTER
        // ──────────────────────────────────────────────────────────────
        if (!Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->string('variant_sku', 30)->primary();
                $table->string('name');
                $table->string('size')->nullable();
                $table->string('color')->nullable();
                $table->string('unit')->default('pcs');
                $table->decimal('sales_price_idr', 15, 2)->default(0);
                $table->decimal('cost_idr', 15, 2)->default(0);
                $table->string('default_vendor', 10)->nullable();
                $table->string('default_vendor_id', 10)->nullable();
                $table->string('category', 100)->default('Pakaian');
                $table->string('image_url', 255)->nullable();
                $table->timestamps();
            });
        } else {
            $addColIfMissing('products', 'default_vendor_id', "VARCHAR(10) NULL");
            $addColIfMissing('products', 'category', "VARCHAR(100) DEFAULT 'Pakaian'");
            $addColIfMissing('products', 'image_url', "VARCHAR(255) NULL");
            $addColIfMissing('products', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('products', 'updated_at', "TIMESTAMP NULL");

            if (Schema::hasColumn('products', 'default_vendor')) {
                DB::statement('UPDATE products SET default_vendor_id = default_vendor WHERE default_vendor_id IS NULL AND default_vendor IS NOT NULL');
            }

            try {
                DB::statement('ALTER TABLE products ADD CONSTRAINT products_default_vendor_id_fk FOREIGN KEY (default_vendor_id) REFERENCES contacts(id) ON DELETE SET NULL');
            } catch (\Throwable $e) {}
        }

        // ──────────────────────────────────────────────────────────────
        // 4. CREATE warehouses_locations — create if not exists, otherwise ALTER
        // ──────────────────────────────────────────────────────────────
        if (!Schema::hasTable('warehouses_locations')) {
            Schema::create('warehouses_locations', function (Blueprint $table) {
                $table->string('location_code', 20)->primary();
                $table->string('name');
                $table->string('city')->nullable();
                $table->string('usage_type', 50)->nullable();
                $table->string('usage', 50)->nullable();
                $table->string('sellable', 5)->default('Yes');
                $table->timestamps();
            });
        } else {
            $addColIfMissing('warehouses_locations', 'usage', "VARCHAR(50) NULL");
            $addColIfMissing('warehouses_locations', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('warehouses_locations', 'updated_at', "TIMESTAMP NULL");
            if (Schema::hasColumn('warehouses_locations', 'usage_type')) {
                if (DB::getDriverName() === 'pgsql') {
                    DB::statement('UPDATE warehouses_locations SET "usage" = usage_type WHERE "usage" IS NULL');
                } else {
                    DB::statement('UPDATE warehouses_locations SET `usage` = usage_type WHERE `usage` IS NULL');
                }
            }
        }

        // ──────────────────────────────────────────────────────────────
        // 5. CREATE inventory_stocks — per SKU per location stock tracking
        // ──────────────────────────────────────────────────────────────
        if (!Schema::hasTable('inventory_stocks')) {
            Schema::create('inventory_stocks', function (Blueprint $table) {
                $table->id();
                $table->string('variant_sku', 30);
                $table->string('location_code', 20);
                $table->integer('on_hand')->default(0);
                $table->integer('reserved')->default(0);
                $table->timestamps();

                $table->unique(['variant_sku', 'location_code']);
                $table->foreign('variant_sku')->references('variant_sku')->on('products')->cascadeOnDelete();
                $table->foreign('location_code')->references('location_code')->on('warehouses_locations')->cascadeOnDelete();
            });
        }

        // ──────────────────────────────────────────────────────────────
        // 6. CREATE chart_of_accounts — create if not exists
        // ──────────────────────────────────────────────────────────────
        if (!Schema::hasTable('chart_of_accounts')) {
            Schema::create('chart_of_accounts', function (Blueprint $table) {
                $table->string('account_code', 10)->primary();
                $table->string('account_name');
                $table->string('type')->default('other');
                $table->timestamps();
            });
        } else {
            $addColIfMissing('chart_of_accounts', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('chart_of_accounts', 'updated_at', "TIMESTAMP NULL");
        }

        // ──────────────────────────────────────────────────────────────
        // 7. CREATE journal_entries — create if not exists
        // ──────────────────────────────────────────────────────────────
        if (!Schema::hasTable('journal_entries')) {
            Schema::create('journal_entries', function (Blueprint $table) {
                $table->id();
                $table->string('journal_id', 50)->nullable()->unique();
                $table->string('entry_number', 50)->nullable();
                $table->date('journal_date')->nullable();
                $table->date('posting_date')->nullable();
                $table->string('description')->nullable();
                $table->string('source_document', 255)->nullable();
                $table->string('reference_type', 50)->nullable();
                $table->decimal('total_debit', 15, 2)->default(0);
                $table->decimal('total_credit', 15, 2)->default(0);
                $table->string('status', 20)->default('posted');
                $table->timestamps();
            });
        } else {
            // Drop FK from journal_entry_lines if exists
            try {
                DB::statement('ALTER TABLE journal_entry_lines DROP FOREIGN KEY journal_entry_lines_ibfk_1');
            } catch (\Throwable $e) {}

            if (!Schema::hasColumn('journal_entries', 'id')) {
                DB::statement('ALTER TABLE journal_entries DROP PRIMARY KEY');
                DB::statement('ALTER TABLE journal_entries ADD COLUMN id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY FIRST');
                DB::statement('ALTER TABLE journal_entries ADD UNIQUE KEY uk_journal_id (journal_id)');
            }
            $addColIfMissing('journal_entries', 'entry_number', "VARCHAR(50) NULL");
            $addColIfMissing('journal_entries', 'posting_date', "DATE NULL");
            $addColIfMissing('journal_entries', 'source_document', "VARCHAR(255) NULL");
            $addColIfMissing('journal_entries', 'reference_type', "VARCHAR(50) NULL");
            $addColIfMissing('journal_entries', 'total_debit', "DECIMAL(15,2) DEFAULT 0");
            $addColIfMissing('journal_entries', 'total_credit', "DECIMAL(15,2) DEFAULT 0");
            $addColIfMissing('journal_entries', 'status', "VARCHAR(20) DEFAULT 'posted'");
            $addColIfMissing('journal_entries', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('journal_entries', 'updated_at', "TIMESTAMP NULL");

            if (Schema::hasColumn('journal_entries', 'journal_id')) {
                DB::statement("UPDATE journal_entries SET entry_number = journal_id WHERE entry_number IS NULL");
            }
            if (Schema::hasColumn('journal_entries', 'journal_date')) {
                DB::statement("UPDATE journal_entries SET posting_date = journal_date WHERE posting_date IS NULL");
            }
            DB::statement("UPDATE journal_entries SET source_document = 'OPENING' WHERE source_document IS NULL");
            DB::statement("UPDATE journal_entries SET reference_type = 'OPENING' WHERE reference_type IS NULL");
            DB::statement("UPDATE journal_entries SET status = 'posted' WHERE status IS NULL");
        }

        // ──────────────────────────────────────────────────────────────
        // 8. CREATE journal_items — new table (separate from dosen's journal_entry_lines)
        // ──────────────────────────────────────────────────────────────
        if (!Schema::hasTable('journal_items')) {
            Schema::create('journal_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
                $table->string('account_code', 10);
                $table->string('description')->nullable();
                $table->decimal('debit', 15, 2)->default(0);
                $table->decimal('credit', 15, 2)->default(0);
                $table->timestamps();

                $table->foreign('account_code')->references('account_code')->on('chart_of_accounts');
            });
        }

        // ──────────────────────────────────────────────────────────────
        // 10. CREATE reference tables — create if not exists (previously dosen-only tables)
        // ──────────────────────────────────────────────────────────────
        if (!Schema::hasTable('contacts_customers')) {
            Schema::create('contacts_customers', function (Blueprint $table) {
                $table->string('id', 10)->primary();
                $table->string('name');
                $table->string('type')->nullable();
                $table->string('city')->nullable();
                $table->decimal('credit_limit_idr', 15, 2)->default(0);
                $table->string('payment_terms')->nullable();
                $table->timestamps();
            });
        } else {
            $addColIfMissing('contacts_customers', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('contacts_customers', 'updated_at', "TIMESTAMP NULL");
        }

        if (!Schema::hasTable('contacts_vendors')) {
            Schema::create('contacts_vendors', function (Blueprint $table) {
                $table->string('id', 10)->primary();
                $table->string('name');
                $table->string('city')->nullable();
                $table->string('payment_terms')->nullable();
                $table->timestamps();
            });
        } else {
            $addColIfMissing('contacts_vendors', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('contacts_vendors', 'updated_at', "TIMESTAMP NULL");
        }

        if (!Schema::hasTable('opening_stock')) {
            Schema::create('opening_stock', function (Blueprint $table) {
                $table->id();
                $table->string('variant_sku', 30);
                $table->integer('wh_jkt_qty')->default(0);
                $table->integer('store_bdg_qty')->default(0);
                $table->integer('company_qty')->default(0);
                $table->decimal('standard_cost_idr', 15, 2)->default(0);
                $table->decimal('company_standard_value_idr', 15, 2)->default(0);
                $table->timestamps();
            });
        } else {
            $addColIfMissing('opening_stock', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('opening_stock', 'updated_at', "TIMESTAMP NULL");
        }

        if (!Schema::hasTable('payment_terms')) {
            Schema::create('payment_terms', function (Blueprint $table) {
                $table->string('term_id', 20)->primary();
                $table->string('description')->nullable();
                $table->integer('days_after_invoice')->default(0);
                $table->timestamps();
            });
        } else {
            $addColIfMissing('payment_terms', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('payment_terms', 'updated_at', "TIMESTAMP NULL");
        }

        if (!Schema::hasTable('existing_documents')) {
            Schema::create('existing_documents', function (Blueprint $table) {
                $table->id();
                $table->string('document_id', 30);
                $table->string('document_type', 50);
                $table->string('party_and_lines')->nullable();
                $table->string('status', 30)->nullable();
                $table->text('stock_financial_state')->nullable();
                $table->timestamps();
            });
        } else {
            $addColIfMissing('existing_documents', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('existing_documents', 'updated_at', "TIMESTAMP NULL");
        }

        if (!Schema::hasTable('vendor_pricelist')) {
            Schema::create('vendor_pricelist', function (Blueprint $table) {
                $table->id();
                $table->string('vendor_id', 10);
                $table->string('variant_sku', 30);
                $table->integer('min_qty')->default(1);
                $table->decimal('purchase_price_idr', 15, 2)->default(0);
                $table->timestamps();
            });
        } else {
            $addColIfMissing('vendor_pricelist', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('vendor_pricelist', 'updated_at', "TIMESTAMP NULL");
        }

        if (!Schema::hasTable('tax_rates')) {
            Schema::create('tax_rates', function (Blueprint $table) {
                $table->string('tax_id', 20)->primary();
                $table->string('tax_name');
                $table->string('formal_rate', 20)->default('12%');
                $table->string('tax_base_factor', 20)->default('11/12');
                $table->string('effective_rate', 20)->default('11%');
                $table->string('rounding')->nullable();
                $table->timestamps();
            });
        } else {
            if (DB::getDriverName() === 'mysql') {
                try {
                    DB::statement("ALTER TABLE tax_rates MODIFY formal_rate VARCHAR(20) DEFAULT '12%'");
                    DB::statement("ALTER TABLE tax_rates MODIFY tax_base_factor VARCHAR(20) DEFAULT '11/12'");
                    DB::statement("ALTER TABLE tax_rates MODIFY effective_rate VARCHAR(20) DEFAULT '11%'");
                } catch (\Throwable $e) {}
            }
            $addColIfMissing('tax_rates', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('tax_rates', 'updated_at', "TIMESTAMP NULL");
        }
        // ──────────────────────────────────────────────────────────────
        if (!Schema::hasTable('pos_sessions')) {
            Schema::create('pos_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('session_id', 30)->nullable()->unique();
                $table->string('location_code', 20)->nullable();
                $table->string('cashier')->nullable();
                $table->bigInteger('cashier_user_id')->nullable();
                $table->string('status')->default('Open');
                $table->decimal('opening_float_idr', 15, 2)->default(0);
                $table->decimal('recorded_cash_idr', 15, 2)->default(0);
                $table->decimal('counted_cash_idr', 15, 2)->default(0);
                $table->decimal('cash_difference_idr', 15, 2)->default(0);
                $table->integer('sales_count')->default(0);
                $table->decimal('cash_balance_idr', 15, 2)->default(0);
                $table->text('closing_notes')->nullable();
                $table->bigInteger('journal_entry_id')->nullable();
                $table->timestamps();
            });
        } else {
            if (!Schema::hasColumn('pos_sessions', 'id')) {
                DB::statement('ALTER TABLE pos_sessions DROP PRIMARY KEY');
                DB::statement('ALTER TABLE pos_sessions ADD COLUMN id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY FIRST');
                DB::statement('ALTER TABLE pos_sessions ADD UNIQUE KEY uk_session_id (session_id)');
            }
            $addColIfMissing('pos_sessions', 'cashier_user_id', "BIGINT NULL");
            $addColIfMissing('pos_sessions', 'recorded_cash_idr', "DECIMAL(15,2) DEFAULT 0");
            $addColIfMissing('pos_sessions', 'counted_cash_idr', "DECIMAL(15,2) DEFAULT 0");
            $addColIfMissing('pos_sessions', 'cash_difference_idr', "DECIMAL(15,2) DEFAULT 0");
            $addColIfMissing('pos_sessions', 'closing_notes', "TEXT NULL");
            $addColIfMissing('pos_sessions', 'journal_entry_id', "BIGINT NULL");
            $addColIfMissing('pos_sessions', 'created_at', "TIMESTAMP NULL");
            $addColIfMissing('pos_sessions', 'updated_at', "TIMESTAMP NULL");
        }

        // ──────────────────────────────────────────────────────────────
        // 10. ALTER dosen reference tables — add timestamps (skip if table doesn't exist)
        // ──────────────────────────────────────────────────────────────
        foreach (['contacts_customers', 'contacts_vendors', 'opening_stock', 'payment_terms', 'existing_documents', 'vendor_pricelist', 'tax_rates'] as $refTable) {
            if (Schema::hasTable($refTable)) {
                $addColIfMissing($refTable, 'created_at', "TIMESTAMP NULL");
                $addColIfMissing($refTable, 'updated_at', "TIMESTAMP NULL");
            }
        }

        // tax_rates: change decimal columns to varchar for seeder compatibility (MySQL legacy DB only)
        if (DB::getDriverName() === 'mysql' && Schema::hasTable('tax_rates')) {
            try {
                DB::statement("ALTER TABLE tax_rates MODIFY formal_rate VARCHAR(20) DEFAULT '12%'");
                DB::statement("ALTER TABLE tax_rates MODIFY tax_base_factor VARCHAR(20) DEFAULT '11/12'");
                DB::statement("ALTER TABLE tax_rates MODIFY effective_rate VARCHAR(20) DEFAULT '11%'");
            } catch (\Throwable $e) {}
        }

        // ──────────────────────────────────────────────────────────────
        // 11. CREATE operational tables (all new — don't exist in dosen's DB)
        // ──────────────────────────────────────────────────────────────

        // CRM Leads
        if (!Schema::hasTable('crm_leads')) {
            Schema::create('crm_leads', function (Blueprint $table) {
                $table->id();
                $table->string('lead_code', 30)->unique();
                $table->string('customer_id', 10);
                $table->string('name');
                $table->decimal('expected_revenue', 15, 2)->default(0);
                $table->string('stage')->default('New');
                $table->unsignedBigInteger('sales_order_id')->nullable();
                $table->timestamps();
                $table->foreign('customer_id')->references('id')->on('contacts');
            });
        }

        // Sales Orders
        if (!Schema::hasTable('sales_orders')) {
            Schema::create('sales_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_number', 30)->unique();
                $table->string('customer_id', 10);
                $table->date('order_date');
                $table->string('payment_terms');
                $table->string('warehouse_code', 20)->default('WH-JKT');
                $table->string('salesperson')->nullable();
                $table->foreignId('salesperson_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->default('Draft');
                $table->boolean('locked')->default(false);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->string('lead_code', 30)->nullable();
                $table->timestamps();
                $table->foreign('customer_id')->references('id')->on('contacts');
                $table->foreign('warehouse_code')->references('location_code')->on('warehouses_locations');
            });
        }

        // Sales Order Lines
        if (!Schema::hasTable('sales_order_lines')) {
            Schema::create('sales_order_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
                $table->string('variant_sku', 30);
                $table->integer('qty');
                $table->integer('delivered_qty')->default(0);
                $table->integer('invoiced_qty')->default(0);
                $table->decimal('unit_price', 15, 2);
                $table->decimal('discount_percent', 5, 2)->default(0);
                $table->boolean('discount_approved')->default(false);
                $table->decimal('tax_rate', 5, 2)->default(11.00);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('total', 15, 2)->default(0);
                $table->timestamps();
                $table->foreign('variant_sku')->references('variant_sku')->on('products');
            });
        }

        // Delivery Orders
        if (!Schema::hasTable('delivery_orders')) {
            Schema::create('delivery_orders', function (Blueprint $table) {
                $table->id();
                $table->string('do_number', 30)->unique();
                $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
                $table->string('location_code', 20)->default('WH-JKT');
                $table->string('status')->default('Waiting');
                $table->boolean('is_backorder')->default(false);
                $table->unsignedBigInteger('parent_do_id')->nullable();
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->timestamps();
                $table->foreign('location_code')->references('location_code')->on('warehouses_locations');
            });
        }

        // Delivery Order Lines
        if (!Schema::hasTable('delivery_order_lines')) {
            Schema::create('delivery_order_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('delivery_order_id')->constrained('delivery_orders')->cascadeOnDelete();
                $table->foreignId('sales_order_line_id')->constrained('sales_order_lines')->cascadeOnDelete();
                $table->string('variant_sku', 30);
                $table->integer('demand_qty');
                $table->integer('done_qty')->default(0);
                $table->decimal('standard_cost', 15, 2)->default(0);
                $table->timestamps();
                $table->foreign('variant_sku')->references('variant_sku')->on('products');
            });
        }

        // Purchase Orders
        if (!Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->id();
                $table->string('po_number', 30)->unique();
                $table->string('source_rfq', 30)->nullable();
                $table->string('vendor_id', 10);
                $table->date('order_date');
                $table->string('receipt_location_code', 20)->default('WH-JKT');
                $table->string('status')->default('RFQ');
                $table->boolean('locked')->default(false);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->timestamps();
                $table->foreign('vendor_id')->references('id')->on('contacts');
                $table->foreign('receipt_location_code')->references('location_code')->on('warehouses_locations');
            });
        }

        // Purchase Order Lines
        if (!Schema::hasTable('purchase_order_lines')) {
            Schema::create('purchase_order_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
                $table->string('variant_sku', 30);
                $table->integer('qty');
                $table->integer('received_accepted_qty')->default(0);
                $table->integer('received_rejected_qty')->default(0);
                $table->integer('billed_qty')->default(0);
                $table->decimal('unit_price', 15, 2);
                $table->decimal('tax_rate', 5, 2)->default(11.00);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('total', 15, 2)->default(0);
                $table->timestamps();
                $table->foreign('variant_sku')->references('variant_sku')->on('products');
            });
        }

        // Stock Receipts
        if (!Schema::hasTable('stock_receipts')) {
            Schema::create('stock_receipts', function (Blueprint $table) {
                $table->id();
                $table->string('receipt_number', 30)->unique();
                $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
                $table->string('location_code', 20)->default('WH-JKT');
                $table->string('status')->default('Draft');
                $table->integer('physically_received_total')->default(0);
                $table->integer('accepted_qty_total')->default(0);
                $table->integer('rejected_qty_total')->default(0);
                $table->decimal('accepted_value', 15, 2)->default(0);
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->timestamps();
                $table->foreign('location_code')->references('location_code')->on('warehouses_locations');
            });
        }

        // Stock Receipt Lines
        if (!Schema::hasTable('stock_receipt_lines')) {
            Schema::create('stock_receipt_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_receipt_id')->constrained('stock_receipts')->cascadeOnDelete();
                $table->foreignId('purchase_order_line_id')->constrained('purchase_order_lines')->cascadeOnDelete();
                $table->string('variant_sku', 30);
                $table->integer('physical_received_qty');
                $table->integer('accepted_qty');
                $table->integer('rejected_qty')->default(0);
                $table->decimal('unit_cost', 15, 2);
                $table->decimal('total_cost', 15, 2);
                $table->timestamps();
                $table->foreign('variant_sku')->references('variant_sku')->on('products');
            });
        }

        // Customer Invoices
        if (!Schema::hasTable('customer_invoices')) {
            Schema::create('customer_invoices', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_number', 50)->unique();
                $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
                $table->string('customer_id', 10);
                $table->date('invoice_date');
                $table->string('status')->default('Draft');
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->decimal('paid_amount', 15, 2)->default(0);
                $table->decimal('residual_amount', 15, 2)->default(0);
                $table->boolean('is_posted')->default(false);
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->timestamps();
                $table->foreign('customer_id')->references('id')->on('contacts');
            });
        }

        // Customer Invoice Lines
        if (!Schema::hasTable('customer_invoice_lines')) {
            Schema::create('customer_invoice_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_invoice_id')->constrained('customer_invoices')->cascadeOnDelete();
                $table->string('variant_sku', 30);
                $table->integer('quantity');
                $table->decimal('unit_price', 15, 2);
                $table->decimal('discount_percent', 5, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('total', 15, 2)->default(0);
                $table->timestamps();
                $table->foreign('variant_sku')->references('variant_sku')->on('products');
            });
        }

        // Vendor Bills
        if (!Schema::hasTable('vendor_bills')) {
            Schema::create('vendor_bills', function (Blueprint $table) {
                $table->id();
                $table->string('bill_number', 50)->unique();
                $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
                $table->foreignId('stock_receipt_id')->nullable()->constrained('stock_receipts')->nullOnDelete();
                $table->string('vendor_id', 10);
                $table->date('bill_date');
                $table->string('status')->default('Draft');
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->decimal('paid_amount', 15, 2)->default(0);
                $table->decimal('residual_amount', 15, 2)->default(0);
                $table->boolean('is_posted')->default(false);
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->timestamps();
                $table->foreign('vendor_id')->references('id')->on('contacts');
            });
        }

        // Vendor Bill Lines
        if (!Schema::hasTable('vendor_bill_lines')) {
            Schema::create('vendor_bill_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_bill_id')->constrained('vendor_bills')->cascadeOnDelete();
                $table->string('variant_sku', 30);
                $table->integer('quantity');
                $table->decimal('unit_price', 15, 2);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('total', 15, 2)->default(0);
                $table->timestamps();
                $table->foreign('variant_sku')->references('variant_sku')->on('products');
            });
        }

        // Payments
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->string('payment_number', 50)->unique();
                $table->string('payment_type');
                $table->foreignId('customer_invoice_id')->nullable()->constrained('customer_invoices')->nullOnDelete();
                $table->foreignId('vendor_bill_id')->nullable()->constrained('vendor_bills')->nullOnDelete();
                $table->string('contact_id', 10)->nullable();
                $table->date('payment_date');
                $table->decimal('amount', 15, 2);
                $table->string('payment_method');
                $table->string('memo')->nullable();
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->timestamps();
                $table->foreign('contact_id')->references('id')->on('contacts')->nullOnDelete();
            });
        }

        // POS Orders
        if (!Schema::hasTable('pos_orders')) {
            Schema::create('pos_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_number', 30)->unique();
                $table->foreignId('pos_session_id')->constrained('pos_sessions')->cascadeOnDelete();
                $table->string('location_code', 20)->default('STORE-BDG');
                $table->decimal('subtotal', 15, 2);
                $table->decimal('tax_amount', 15, 2);
                $table->decimal('total_amount', 15, 2);
                $table->decimal('amount_paid', 15, 2);
                $table->decimal('change_amount', 15, 2)->default(0);
                $table->string('payment_method')->default('Cash');
                $table->string('status')->default('paid');
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->timestamps();
                $table->foreign('location_code')->references('location_code')->on('warehouses_locations');
            });
        }

        // POS Order Lines
        if (!Schema::hasTable('pos_order_lines')) {
            Schema::create('pos_order_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pos_order_id')->constrained('pos_orders')->cascadeOnDelete();
                $table->string('variant_sku', 30);
                $table->integer('qty');
                $table->decimal('unit_price', 15, 2);
                $table->decimal('tax_amount', 15, 2);
                $table->decimal('subtotal', 15, 2);
                $table->decimal('total', 15, 2);
                $table->timestamps();
                $table->foreign('variant_sku')->references('variant_sku')->on('products');
            });
        }

        // Product Returns
        if (!Schema::hasTable('product_returns')) {
            Schema::create('product_returns', function (Blueprint $table) {
                $table->id();
                $table->string('return_number', 30)->unique();
                $table->string('origin_reference');
                $table->foreignId('pos_order_id')->nullable()->constrained('pos_orders')->nullOnDelete();
                $table->string('variant_sku', 30);
                $table->integer('qty');
                $table->enum('disposition', ['Resellable', 'Damaged / Defective']);
                $table->decimal('untaxed_amount', 15, 2);
                $table->decimal('vat_amount', 15, 2);
                $table->decimal('refund_amount', 15, 2);
                $table->decimal('cost_reversal', 15, 2);
                $table->string('target_location_code', 20);
                $table->string('status')->default('Draft');
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->timestamps();
                $table->foreign('variant_sku')->references('variant_sku')->on('products');
                $table->foreign('target_location_code')->references('location_code')->on('warehouses_locations');
            });
        }

        // Internal Transfers
        if (!Schema::hasTable('internal_transfers')) {
            Schema::create('internal_transfers', function (Blueprint $table) {
                $table->id();
                $table->string('transfer_number', 30)->unique();
                $table->string('source_location_code', 20);
                $table->string('target_location_code', 20);
                $table->string('variant_sku', 30);
                $table->integer('qty');
                $table->decimal('standard_cost', 15, 2);
                $table->decimal('total_value', 15, 2);
                $table->string('status')->default('Draft');
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->timestamps();
                $table->foreign('source_location_code')->references('location_code')->on('warehouses_locations');
                $table->foreign('target_location_code')->references('location_code')->on('warehouses_locations');
                $table->foreign('variant_sku')->references('variant_sku')->on('products');
            });
        }

        // Audit Logs
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->string('actor_name');
                $table->string('actor_role');
                $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action');
                $table->string('document_type');
                $table->string('document_number')->nullable();
                $table->text('details')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Only drop the operational tables we created (not dosen's tables)
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('internal_transfers');
        Schema::dropIfExists('product_returns');
        Schema::dropIfExists('pos_order_lines');
        Schema::dropIfExists('pos_orders');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('vendor_bill_lines');
        Schema::dropIfExists('vendor_bills');
        Schema::dropIfExists('customer_invoice_lines');
        Schema::dropIfExists('customer_invoices');
        Schema::dropIfExists('stock_receipt_lines');
        Schema::dropIfExists('stock_receipts');
        Schema::dropIfExists('purchase_order_lines');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('delivery_order_lines');
        Schema::dropIfExists('delivery_orders');
        Schema::dropIfExists('sales_order_lines');
        Schema::dropIfExists('sales_orders');
        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('journal_items');
        Schema::dropIfExists('inventory_stocks');
        Schema::dropIfExists('contacts');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'employee_code', 'department']);
        });
    }
};

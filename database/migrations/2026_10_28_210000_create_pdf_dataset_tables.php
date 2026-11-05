<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * This migration originally created the dosen's reference tables (contacts_customers,
 * contacts_vendors, vendor_pricelist, opening_stock, tax_rates, payment_terms, existing_documents).
 *
 * Since the dosen's MySQL database (erp_fashion_apparel) already has these tables,
 * this migration is now a no-op. The main ERP migration (2026_10_28_194358) ALTERs
 * these existing tables to add any missing columns the app needs.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op: all tables already exist in the dosen's database.
        // ALTERs to add missing columns are handled by 2026_10_28_194358_create_erp_tables.php
    }

    public function down(): void
    {
        // No-op: don't drop the dosen's tables
    }
};

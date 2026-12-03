<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update users.role enum to include master_admin and auditor
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(30), ALTER COLUMN role SET DEFAULT 'owner'");
        } else {
            DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(30) DEFAULT 'owner'");
        }

        // 2. Create audit_trails table (Auditor only — before/after detail)
        if (!Schema::hasTable('audit_trails')) {
            Schema::create('audit_trails', function (Blueprint $table) {
                $table->id();
                $table->string('actor_name');
                $table->string('actor_role');
                $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action');           // e.g. PRICE_CHANGED, STOCK_ADJUSTED, TRANSACTION_DELETED
                $table->string('module');            // e.g. Products, SalesOrders, Payments
                $table->string('record_type');       // e.g. Product, SalesOrder
                $table->string('record_id')->nullable(); // the ID of the record changed
                $table->string('field_changed')->nullable(); // which field
                $table->json('before_value')->nullable();    // state before change
                $table->json('after_value')->nullable();     // state after change
                $table->text('details')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_trails');
    }
};

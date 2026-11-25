<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->boolean('discount_approved')->default(false)->after('payment_note');
            $table->string('discount_approved_by')->nullable()->after('discount_approved');
            $table->timestamp('discount_approved_at')->nullable()->after('discount_approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropColumn(['discount_approved', 'discount_approved_by', 'discount_approved_at']);
        });
    }
};

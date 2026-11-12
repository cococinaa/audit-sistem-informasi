<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            // Finance konfirmasi pembayaran — SO hanya bisa dikirim setelah ini
            $table->boolean('payment_confirmed')->default(false)->after('locked');
            $table->string('payment_confirmed_by')->nullable()->after('payment_confirmed');
            $table->timestamp('payment_confirmed_at')->nullable()->after('payment_confirmed_by');
            $table->string('payment_note')->nullable()->after('payment_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropColumn(['payment_confirmed', 'payment_confirmed_by', 'payment_confirmed_at', 'payment_note']);
        });
    }
};

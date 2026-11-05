<?php

namespace App\Models;

use Exception;
use Illuminate\Database\Eloquent\Model;

class InventoryStock extends Model
{
    protected $fillable = [
        'variant_sku',
        'location_code',
        'on_hand',
        'reserved',
    ];

    /**
     * Strict Database Integrity: Database tidak boleh membiarkan kalkulasi stok menjadi negatif.
     */
    protected static function booted()
    {
        static::saving(function ($stock) {
            if ((int)$stock->on_hand < 0) {
                throw new Exception("Database constraint error: Kalkulasi stok On Hand tidak boleh negatif ({$stock->on_hand}).");
            }
            if ((int)$stock->reserved < 0) {
                throw new Exception("Database constraint error: Kalkulasi stok Reserved tidak boleh negatif ({$stock->reserved}).");
            }
        });
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'variant_sku', 'variant_sku');
    }

    public function location()
    {
        return $this->belongsTo(WarehouseLocation::class, 'location_code', 'location_code');
    }

    /**
     * Available Qty = On Hand - Reserved (SR-10)
     */
    public function getAvailableAttribute(): int
    {
        return max(0, (int)$this->on_hand - (int)$this->reserved);
    }
}

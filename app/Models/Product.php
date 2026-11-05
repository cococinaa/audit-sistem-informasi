<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $primaryKey = 'variant_sku';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'variant_sku',
        'name',
        'size',
        'color',
        'unit',
        'sales_price_idr',
        'cost_idr',
        'default_vendor_id',
        'default_vendor',
        'category',
        'image_url',
    ];

    public function defaultVendor()
    {
        return $this->belongsTo(Contact::class, 'default_vendor_id', 'id');
    }

    public function stocks()
    {
        return $this->hasMany(InventoryStock::class, 'variant_sku', 'variant_sku');
    }

    public function getStockAt(string $locationCode): ?InventoryStock
    {
        return $this->stocks()->where('location_code', $locationCode)->first();
    }

    public function getWhStockAttribute(): int
    {
        $stock = $this->getStockAt('WH-JKT');
        return $stock ? (int)$stock->on_hand : 0;
    }

    public function getWhReservedAttribute(): int
    {
        $stock = $this->getStockAt('WH-JKT');
        return $stock ? (int)$stock->reserved : 0;
    }

    public function getWhAvailableAttribute(): int
    {
        $stock = $this->getStockAt('WH-JKT');
        return $stock ? (int)$stock->available : 0;
    }

    public function getStoreStockAttribute(): int
    {
        $stock = $this->getStockAt('STORE-BDG');
        return $stock ? (int)$stock->on_hand : 0;
    }

    public function getStoreAvailableAttribute(): int
    {
        $stock = $this->getStockAt('STORE-BDG');
        return $stock ? (int)$stock->available : 0;
    }

    public function getTotalStockAttribute(): int
    {
        return (int)$this->stocks()->whereIn('location_code', ['WH-JKT', 'STORE-BDG'])->sum('on_hand');
    }

    public function getTotalValueAttribute(): float
    {
        return $this->total_stock * (float)$this->cost_idr;
    }
}

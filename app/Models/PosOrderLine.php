<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosOrderLine extends Model
{
    protected $fillable = [
        'pos_order_id',
        'variant_sku',
        'qty',
        'unit_price',
        'tax_amount',
        'subtotal',
        'total',
    ];

    public function order()
    {
        return $this->belongsTo(PosOrder::class, 'pos_order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'variant_sku', 'variant_sku');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorBillLine extends Model
{
    protected $fillable = [
        'vendor_bill_id',
        'variant_sku',
        'quantity',
        'unit_price',
        'tax_amount',
        'subtotal',
        'total',
    ];

    public function bill()
    {
        return $this->belongsTo(VendorBill::class, 'vendor_bill_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'variant_sku', 'variant_sku');
    }
}

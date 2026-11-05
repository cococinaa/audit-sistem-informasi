<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerInvoiceLine extends Model
{
    protected $fillable = [
        'customer_invoice_id',
        'variant_sku',
        'quantity',
        'unit_price',
        'discount_percent',
        'tax_amount',
        'subtotal',
        'total',
    ];

    public function invoice()
    {
        return $this->belongsTo(CustomerInvoice::class, 'customer_invoice_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'variant_sku', 'variant_sku');
    }
}

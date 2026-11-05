<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesOrderLine extends Model
{
    protected $fillable = [
        'sales_order_id',
        'variant_sku',
        'qty',
        'delivered_qty',
        'invoiced_qty',
        'unit_price',
        'discount_percent',
        'discount_approved',
        'tax_rate',
        'tax_amount',
        'subtotal',
        'total',
    ];

    protected $casts = [
        'discount_approved' => 'boolean',
    ];

    public function order()
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'variant_sku', 'variant_sku');
    }

    public function getPendingDeliveryQtyAttribute(): int
    {
        return max(0, (int)$this->qty - (int)$this->delivered_qty);
    }

    public function getDeliverableInvoiceQtyAttribute(): int
    {
        // SR-02: Customer Invoice yang dapat diposting tidak boleh melebihi kuantitas bersih yang sudah dikirim dan belum ditagih.
        return max(0, (int)$this->delivered_qty - (int)$this->invoiced_qty);
    }
}

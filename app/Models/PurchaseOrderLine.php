<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderLine extends Model
{
    protected $fillable = [
        'purchase_order_id',
        'variant_sku',
        'qty',
        'received_accepted_qty',
        'received_rejected_qty',
        'billed_qty',
        'unit_price',
        'tax_rate',
        'tax_amount',
        'subtotal',
        'total',
    ];

    public function order()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'variant_sku', 'variant_sku');
    }

    public function getPendingReceiptQtyAttribute(): int
    {
        return max(0, (int)$this->qty - ((int)$this->received_accepted_qty + (int)$this->received_rejected_qty));
    }

    public function getBillableQtyAttribute(): int
    {
        // SR-06: Jumlah Vendor Bill tidak boleh melebihi Accepted Qty yang sudah diterima dan belum ditagih
        return max(0, (int)$this->received_accepted_qty - (int)$this->billed_qty);
    }
}

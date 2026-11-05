<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockReceiptLine extends Model
{
    protected $fillable = [
        'stock_receipt_id',
        'purchase_order_line_id',
        'variant_sku',
        'physical_received_qty',
        'accepted_qty',
        'rejected_qty',
        'unit_cost',
        'total_cost',
    ];

    public function receipt()
    {
        return $this->belongsTo(StockReceipt::class, 'stock_receipt_id');
    }

    public function purchaseOrderLine()
    {
        return $this->belongsTo(PurchaseOrderLine::class, 'purchase_order_line_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'variant_sku', 'variant_sku');
    }
}

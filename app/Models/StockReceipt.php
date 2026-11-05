<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockReceipt extends Model
{
    protected $fillable = [
        'receipt_number',
        'purchase_order_id',
        'location_code',
        'status',
        'physically_received_total',
        'accepted_qty_total',
        'rejected_qty_total',
        'accepted_value',
        'journal_entry_id',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function location()
    {
        return $this->belongsTo(WarehouseLocation::class, 'location_code', 'location_code');
    }

    public function lines()
    {
        return $this->hasMany(StockReceiptLine::class, 'stock_receipt_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }
}

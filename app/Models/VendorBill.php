<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorBill extends Model
{
    protected $fillable = [
        'bill_number',
        'purchase_order_id',
        'stock_receipt_id',
        'vendor_id',
        'bill_date',
        'status',
        'subtotal',
        'tax_amount',
        'total_amount',
        'paid_amount',
        'residual_amount',
        'is_posted',
        'journal_entry_id',
    ];

    protected $casts = [
        'is_posted' => 'boolean',
        'bill_date' => 'date',
    ];

    public function vendor()
    {
        return $this->belongsTo(Contact::class, 'vendor_id', 'id');
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function stockReceipt()
    {
        return $this->belongsTo(StockReceipt::class, 'stock_receipt_id');
    }

    public function lines()
    {
        return $this->hasMany(VendorBillLine::class, 'vendor_bill_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'vendor_bill_id');
    }
}

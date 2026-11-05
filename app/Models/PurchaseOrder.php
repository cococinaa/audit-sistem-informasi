<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'po_number',
        'source_rfq',
        'vendor_id',
        'order_date',
        'receipt_location_code',
        'status',
        'locked',
        'subtotal',
        'tax_amount',
        'total_amount',
    ];

    protected $casts = [
        'locked' => 'boolean',
        'order_date' => 'date',
    ];

    public function vendor()
    {
        return $this->belongsTo(Contact::class, 'vendor_id', 'id');
    }

    public function receiptLocation()
    {
        return $this->belongsTo(WarehouseLocation::class, 'receipt_location_code', 'location_code');
    }

    public function lines()
    {
        return $this->hasMany(PurchaseOrderLine::class, 'purchase_order_id');
    }

    public function receipts()
    {
        return $this->hasMany(StockReceipt::class, 'purchase_order_id');
    }

    public function bills()
    {
        return $this->hasMany(VendorBill::class, 'purchase_order_id');
    }

    public function getReceivedAcceptedTotalAttribute(): int
    {
        return (int)$this->lines()->sum('received_accepted_qty');
    }

    public function getBilledTotalAttribute(): int
    {
        return (int)$this->lines()->sum('billed_qty');
    }
}

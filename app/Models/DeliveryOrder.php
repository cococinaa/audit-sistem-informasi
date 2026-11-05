<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryOrder extends Model
{
    protected $fillable = [
        'do_number',
        'sales_order_id',
        'location_code',
        'status',
        'is_backorder',
        'parent_do_id',
        'journal_entry_id',
    ];

    protected $casts = [
        'is_backorder' => 'boolean',
    ];

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function location()
    {
        return $this->belongsTo(WarehouseLocation::class, 'location_code', 'location_code');
    }

    public function lines()
    {
        return $this->hasMany(DeliveryOrderLine::class, 'delivery_order_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function parentDo()
    {
        return $this->belongsTo(DeliveryOrder::class, 'parent_do_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InternalTransfer extends Model
{
    protected $fillable = [
        'transfer_number',
        'source_location_code',
        'target_location_code',
        'variant_sku',
        'qty',
        'standard_cost',
        'total_value',
        'status',
        'journal_entry_id',
    ];

    public function sourceLocation()
    {
        return $this->belongsTo(WarehouseLocation::class, 'source_location_code', 'location_code');
    }

    public function targetLocation()
    {
        return $this->belongsTo(WarehouseLocation::class, 'target_location_code', 'location_code');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'variant_sku', 'variant_sku');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }
}

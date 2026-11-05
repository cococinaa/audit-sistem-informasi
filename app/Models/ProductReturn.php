<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductReturn extends Model
{
    protected $table = 'product_returns';

    protected $fillable = [
        'return_number',
        'origin_reference',
        'pos_order_id',
        'variant_sku',
        'qty',
        'disposition',
        'untaxed_amount',
        'vat_amount',
        'refund_amount',
        'cost_reversal',
        'target_location_code',
        'status',
        'journal_entry_id',
    ];

    public function posOrder()
    {
        return $this->belongsTo(PosOrder::class, 'pos_order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'variant_sku', 'variant_sku');
    }

    public function targetLocation()
    {
        return $this->belongsTo(WarehouseLocation::class, 'target_location_code', 'location_code');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }
}

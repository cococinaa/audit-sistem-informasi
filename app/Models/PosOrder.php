<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosOrder extends Model
{
    protected $fillable = [
        'order_number',
        'pos_session_id',
        'location_code',
        'subtotal',
        'tax_amount',
        'total_amount',
        'amount_paid',
        'change_amount',
        'payment_method',
        'status',
        'journal_entry_id',
    ];

    public function session()
    {
        return $this->belongsTo(PosSession::class, 'pos_session_id');
    }

    public function lines()
    {
        return $this->hasMany(PosOrderLine::class, 'pos_order_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function returns()
    {
        return $this->hasMany(ProductReturn::class, 'pos_order_id');
    }
}

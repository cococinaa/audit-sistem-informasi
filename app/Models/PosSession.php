<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosSession extends Model
{
    protected $fillable = [
        'session_id',
        'location_code',
        'cashier',
        'cashier_user_id',
        'status',
        'opening_float_idr',
        'recorded_cash_idr',
        'counted_cash_idr',
        'cash_difference_idr',
        'sales_count',
        'closing_notes',
        'journal_entry_id',
    ];

    public function location()
    {
        return $this->belongsTo(WarehouseLocation::class, 'location_code', 'location_code');
    }

    public function cashierUser()
    {
        return $this->belongsTo(User::class, 'cashier_user_id');
    }

    public function orders()
    {
        return $this->hasMany(PosOrder::class, 'pos_session_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }
}

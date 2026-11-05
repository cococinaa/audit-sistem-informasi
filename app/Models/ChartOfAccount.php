<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChartOfAccount extends Model
{
    protected $primaryKey = 'account_code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'account_code',
        'account_name',
        'type',
    ];

    public function journalItems()
    {
        return $this->hasMany(JournalItem::class, 'account_code', 'account_code');
    }

    public function getBalanceAttribute(): float
    {
        $debit = (float)$this->journalItems()->sum('debit');
        $credit = (float)$this->journalItems()->sum('credit');

        // Asset & Expense normal balance = Debit - Credit
        if (in_array($this->type, ['Asset', 'Expense', 'Contra Revenue'])) {
            return $debit - $credit;
        }
        // Liability, Equity, Income normal balance = Credit - Debit
        return $credit - $debit;
    }
}

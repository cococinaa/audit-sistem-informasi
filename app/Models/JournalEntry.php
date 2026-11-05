<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    protected $fillable = [
        'journal_id',       // dosen's column (NOT NULL) — auto-synced from entry_number
        'journal_date',     // dosen's column — auto-synced from posting_date
        'entry_number',
        'posting_date',
        'source_document',
        'reference_type',
        'description',
        'total_debit',
        'total_credit',
        'status',
    ];

    protected $casts = [
        'posting_date' => 'date',
        'journal_date' => 'date',
    ];

    /**
     * Auto-sync dosen's required columns (journal_id, journal_date)
     * so Laravel inserts never fail with "doesn't have a default value".
     */
    protected static function booted(): void
    {
        static::creating(function (JournalEntry $entry) {
            // journal_id mirrors entry_number (dosen's NOT NULL column)
            if (empty($entry->journal_id) && !empty($entry->entry_number)) {
                $entry->journal_id = $entry->entry_number;
            }
            // journal_date mirrors posting_date (dosen's date column)
            if (empty($entry->journal_date) && !empty($entry->posting_date)) {
                $entry->journal_date = $entry->posting_date;
            }
        });

        static::updating(function (JournalEntry $entry) {
            if (empty($entry->journal_id) && !empty($entry->entry_number)) {
                $entry->journal_id = $entry->entry_number;
            }
            if (empty($entry->journal_date) && !empty($entry->posting_date)) {
                $entry->journal_date = $entry->posting_date;
            }
        });
    }

    public function items()
    {
        return $this->hasMany(JournalItem::class, 'journal_entry_id');
    }

    public function isBalanced(): bool
    {
        return abs((float)$this->total_debit - (float)$this->total_credit) < 0.01;
    }
}

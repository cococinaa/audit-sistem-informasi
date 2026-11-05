<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerInvoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'sales_order_id',
        'customer_id',
        'invoice_date',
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
        'invoice_date' => 'date',
    ];

    public function customer()
    {
        return $this->belongsTo(Contact::class, 'customer_id', 'id');
    }

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function lines()
    {
        return $this->hasMany(CustomerInvoiceLine::class, 'customer_invoice_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'customer_invoice_id');
    }
}

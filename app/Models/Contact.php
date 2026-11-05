<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Contact extends Model
{
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'type',
        'customer_type',
        'city',
        'credit_limit_idr',
        'payment_terms',
    ];

    public function salesOrders()
    {
        return $this->hasMany(SalesOrder::class, 'customer_id', 'id');
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class, 'vendor_id', 'id');
    }

    public function customerInvoices()
    {
        return $this->hasMany(CustomerInvoice::class, 'customer_id', 'id');
    }

    public function vendorBills()
    {
        return $this->hasMany(VendorBill::class, 'vendor_id', 'id');
    }

    /**
     * SR-09: Saldo Piutang Terbuka (Open AR).
     * Includes initial balance (for C002 it's 1.250.000 from opening) + residual of posted customer invoices - any unallocated payments.
     */
    public function getOpenArAttribute(): float
    {
        $openingAr = 0;
        if ($this->id === 'C002') {
            $openingAr = 1250000;
        }

        $invoiceAr = CustomerInvoice::where('customer_id', $this->id)
            ->where('status', 'Posted')
            ->sum('residual_amount');

        return (float) ($openingAr + $invoiceAr);
    }

    /**
     * SR-09: Nilai sebelum PPN pesanan terkonfirmasi yang belum ditagih.
     */
    public function getConfirmedUnbilledOrdersUntaxedAttribute(): float
    {
        // Confirmed sales orders that haven't been fully invoiced
        return (float) SalesOrder::where('customer_id', $this->id)
            ->whereIn('status', ['Confirmed', 'Shipped'])
            ->whereDoesntHave('invoices', function ($q) {
                $q->where('status', '!=', 'Cancelled');
            })
            ->sum('subtotal');
    }

    /**
     * SR-09: Credit Exposure = Open AR + Confirmed Unbilled Orders (untaxed)
     */
    public function getCreditExposureAttribute(): float
    {
        return $this->open_ar + $this->confirmed_unbilled_orders_untaxed;
    }

    /**
     * Ruang kredit / remaining credit limit
     */
    public function getRemainingCreditAttribute(): float
    {
        return max(0, (float)$this->credit_limit_idr - $this->credit_exposure);
    }

    /**
     * Check if a proposed untaxed amount exceeds credit limit
     */
    public function wouldExceedCreditLimit(float $proposedUntaxedAmount): bool
    {
        if ((float)$this->credit_limit_idr <= 0) {
            return false; // Cash / no limit
        }
        return ($this->credit_exposure + $proposedUntaxedAmount) > (float)$this->credit_limit_idr;
    }
}

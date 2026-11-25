<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesOrder extends Model
{
    protected $fillable = [
        'order_number',
        'customer_id',
        'order_date',
        'payment_terms',
        'warehouse_code',
        'salesperson',
        'salesperson_id',
        'status',
        'locked',
        'payment_confirmed',
        'payment_confirmed_by',
        'payment_confirmed_at',
        'payment_note',
        'discount_approved',
        'discount_approved_by',
        'discount_approved_at',
        'subtotal',
        'tax_amount',
        'total_amount',
        'lead_code',
    ];

    protected $casts = [
        'locked'               => 'boolean',
        'payment_confirmed'    => 'boolean',
        'discount_approved'    => 'boolean',
        'order_date'           => 'date',
        'payment_confirmed_at' => 'datetime',
        'discount_approved_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Contact::class, 'customer_id', 'id');
    }

    public function warehouse()
    {
        return $this->belongsTo(WarehouseLocation::class, 'warehouse_code', 'location_code');
    }

    public function salespersonUser()
    {
        return $this->belongsTo(User::class, 'salesperson_id');
    }

    public function lines()
    {
        return $this->hasMany(SalesOrderLine::class, 'sales_order_id');
    }

    public function deliveryOrders()
    {
        return $this->hasMany(DeliveryOrder::class, 'sales_order_id');
    }

    public function invoices()
    {
        return $this->hasMany(CustomerInvoice::class, 'sales_order_id');
    }

    public function lead()
    {
        return $this->hasOne(CrmLead::class, 'sales_order_id');
    }

    public function getDeliveredQtyTotalAttribute(): int
    {
        return (int)$this->lines()->sum('delivered_qty');
    }

    public function getInvoicedQtyTotalAttribute(): int
    {
        return (int)$this->lines()->sum('invoiced_qty');
    }

    public function getOrderedQtyTotalAttribute(): int
    {
        return (int)$this->lines()->sum('qty');
    }
}

<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'code', 'customer_id', 'registered_by', 'marketer_user_id', 'attribution_id', 'campaign_id',
        'source', 'ref_code', 'status', 'total_amount', 'discount_amount', 'final_amount',
        'note', 'lost_reason', 'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'status'      => OrderStatus::class,
            'canceled_at' => 'datetime',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function histories()
    {
        return $this->hasMany(OrderStatusHistory::class)->orderByDesc('created_at');
    }

    public function quotations()
    {
        return $this->hasMany(Quotation::class)->orderByDesc('version');
    }

    public function latestQuotation()
    {
        return $this->hasOne(Quotation::class)->orderByDesc('version');
    }

    public function contract()
    {
        return $this->hasOne(Contract::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->orderByDesc('paid_at');
    }

    public function registeredBy()
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function marketer()
    {
        return $this->belongsTo(User::class, 'marketer_user_id');
    }

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    /** مجموع پرداخت‌های تأییدشده — تنها مبنای مالی معتبر */
    public function confirmedPaid(): int
    {
        return (int) $this->payments()->where('status', 'confirmed')->sum('amount');
    }

    public function remainingAmount(): int
    {
        return max(0, $this->final_amount - $this->confirmedPaid());
    }
}

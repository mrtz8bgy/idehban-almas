<?php

namespace App\Models;

use App\Enums\ContractStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'order_id', 'customer_id', 'title', 'total_amount', 'payment_terms',
        'start_date', 'end_date', 'status', 'signed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status'    => ContractStatus::class,
            'signed_at' => 'datetime',
            'start_date' => 'date',
            'end_date'  => 'date',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function items()
    {
        return $this->hasMany(ContractItem::class)->orderBy('sort');
    }

    public function installments()
    {
        return $this->hasMany(PaymentInstallment::class)->orderBy('number');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmedPaid(): int
    {
        return (int) $this->payments()->where('status', 'confirmed')->sum('amount');
    }
}

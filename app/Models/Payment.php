<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'code', 'contract_id', 'order_id', 'installment_id', 'customer_id', 'amount',
        'method', 'paid_at', 'status', 'confirmed_by', 'confirmed_at',
        'reference_number', 'receipt_path', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status'       => PaymentStatus::class,
            'paid_at'      => 'datetime',
            'confirmed_at' => 'datetime',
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

    public function contract()
    {
        return $this->belongsTo(Contract::class);
    }

    public function confirmer()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function installment()
    {
        return $this->belongsTo(PaymentInstallment::class, 'installment_id');
    }
}

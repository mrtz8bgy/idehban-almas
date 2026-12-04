<?php

namespace App\Models;

use App\Enums\CommissionStatus;
use Illuminate\Database\Eloquent\Model;

class Commission extends Model
{
    protected $fillable = [
        'code', 'marketer_id', 'order_id', 'payment_id', 'customer_id', 'rule_id',
        'level', 'rate', 'base_amount', 'amount', 'status',
        'hold_until', 'payable_at', 'paid_at', 'approved_by', 'reason',
    ];

    protected function casts(): array
    {
        return [
            'status'     => CommissionStatus::class,
            'rate'       => 'float',
            'hold_until' => 'datetime',
            'payable_at' => 'datetime',
            'paid_at'    => 'datetime',
        ];
    }

    public function marketer()
    {
        return $this->belongsTo(Marketer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function rule()
    {
        return $this->belongsTo(CommissionRule::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

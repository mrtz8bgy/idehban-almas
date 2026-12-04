<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentInstallment extends Model
{
    protected $fillable = ['contract_id', 'number', 'due_date', 'amount', 'status', 'payment_id'];

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    public function contract()
    {
        return $this->belongsTo(Contract::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }
}

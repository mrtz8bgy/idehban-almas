<?php

namespace App\Models;

use App\Enums\QuotationStatus;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    protected $fillable = [
        'code', 'order_id', 'version', 'issued_at', 'valid_until',
        'subtotal', 'discount_amount', 'total', 'status', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status'     => QuotationStatus::class,
            'issued_at'  => 'datetime',
            'valid_until' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

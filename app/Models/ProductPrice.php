<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductPrice extends Model
{
    protected $fillable = [
        'product_id', 'plan_id', 'amount', 'valid_from', 'valid_to', 'is_active', 'approved_by', 'note', 'image_path',
    ];

    protected function casts(): array
    {
        return [
            'valid_from' => 'datetime',
            'valid_to'   => 'datetime',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function plan()
    {
        return $this->belongsTo(ProductPlan::class, 'plan_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

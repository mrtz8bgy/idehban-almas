<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id', 'product_id', 'product_name', 'plan_id', 'plan_title',
        'unit_price', 'quantity', 'discount_amount', 'line_total', 'description',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

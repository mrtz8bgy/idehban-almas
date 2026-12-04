<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductPlan extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'title', 'slug', 'description', 'is_active', 'sort'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

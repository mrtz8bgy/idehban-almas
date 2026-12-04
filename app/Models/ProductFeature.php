<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductFeature extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'title', 'sort'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

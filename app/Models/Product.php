<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'code', 'name', 'slug', 'image_path', 'summary', 'description',
        'execution_time_note', 'support_terms', 'extra_services', 'is_published', 'sort',
    ];

    protected function casts(): array
    {
        return ['extra_services' => 'array'];
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function features()
    {
        return $this->hasMany(ProductFeature::class)->orderBy('sort');
    }

    public function plans()
    {
        return $this->hasMany(ProductPlan::class)->orderBy('sort');
    }

    public function activePlans()
    {
        return $this->plans()->where('is_active', true);
    }

    public function prices()
    {
        return $this->hasMany(ProductPrice::class)->orderByDesc('valid_from');
    }

    public function orders()
    {
        // سفارش‌ها از طریق اقلام سفارش به محصول متصل‌اند
        return $this->hasManyThrough(Order::class, OrderItem::class, 'product_id', 'id', 'id', 'order_id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    /** تعرفه فعال جاری (اولویت: تعرفه پلن، سپس تعرفه عمومی محصول) */
    public function currentPrice(?int $planId = null): ?ProductPrice
    {
        $query = ProductPrice::where('product_id', $this->id)
            ->where('is_active', true)
            ->where('valid_from', '<=', now())
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>', now()));

        if ($planId !== null) {
            $planPrice = (clone $query)->where('plan_id', $planId)->orderByDesc('id')->first();
            if ($planPrice) {
                return $planPrice;
            }
        }

        return (clone $query)->whereNull('plan_id')->orderByDesc('id')->first();
    }

    /** کمترین تعرفه فعال برای نمایش «از X تومان» */
    public function minPrice(): ?int
    {
        return ProductPrice::where('product_id', $this->id)
            ->where('is_active', true)
            ->where('valid_from', '<=', now())
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>', now()))
            ->min('amount');
    }
}

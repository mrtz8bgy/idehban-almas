<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaRule extends Model
{
    protected $fillable = [
        'title', 'category_id', 'priority', 'first_response_minutes', 'resolve_minutes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    /**
     * یافتن قاعده مناسب: تطابق دقیق دسته+اولویت → دسته → اولویت → قاعده عمومی
     */
    public static function resolveFor(?int $categoryId, string $priority): ?self
    {
        if ($categoryId) {
            $rule = self::where('is_active', true)
                ->where(function ($q) use ($categoryId) {
                    $q->where('category_id', $categoryId)->orWhereNull('category_id');
                })
                ->where(function ($q) use ($priority) {
                    $q->where('priority', $priority)->orWhereNull('priority');
                })
                ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$categoryId])
                ->orderByRaw('CASE WHEN priority = ? THEN 0 ELSE 1 END', [$priority])
                ->first();

            return $rule;
        }

        return self::where('is_active', true)
            ->whereNull('category_id')
            ->where(function ($q) use ($priority) {
                $q->where('priority', $priority)->orWhereNull('priority');
            })
            ->orderByRaw('CASE WHEN priority = ? THEN 0 ELSE 1 END', [$priority])
            ->first();
    }
}

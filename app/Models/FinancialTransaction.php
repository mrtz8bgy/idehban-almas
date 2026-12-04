<?php

namespace App\Models;

use App\Enums\FinancialType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/*
| دفتر کل تجمیعی — append-only: هیچ مسیر حذف/ویرایشی برای مبلغ وجود ندارد.
| رکوردهای خودکار با UNIQUE(ref_type, ref_id) یک‌بار تولید می‌شوند.
*/
class FinancialTransaction extends Model
{
    protected $fillable = [
        'type', 'category_id', 'amount', 'occurred_at',
        'ref_type', 'ref_id', 'title', 'description', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type'       => FinancialType::class,
            'occurred_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinancialCategory::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** مدل منبع مالی (Payment|ProjectCost|WithdrawalRequest) اگر خودکار باشد */
    public function source(): ?Model
    {
        if (! $this->ref_type || ! $this->ref_id) {
            return null;
        }

        return match ($this->ref_type) {
            'payment'      => Payment::find($this->ref_id),
            'project_cost' => ProjectCost::find($this->ref_id),
            'payout'       => WithdrawalRequest::find($this->ref_id),
            default        => null,
        };
    }

    public function scopeType(Builder $q, ?string $type): Builder
    {
        return $type ? $q->where('type', $type) : $q;
    }

    public function scopeBetween(Builder $q, $from, $to): Builder
    {
        return $q->whereBetween('occurred_at', [$from, $to]);
    }
}

<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

class AiModel extends Model
{
    protected $fillable = ['provider_id', 'model_id', 'owned_by', 'is_active', 'synced_at'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'synced_at' => 'datetime'];
    }

    public function provider()
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }

    public function rates()
    {
        return $this->hasMany(AiModelRate::class, 'model_id');
    }

    /** نرخ معتبر در تاریخ مشخص (آخرین نرخ با effective_from ≤ تاریخ) */
    public function rateAt($date = null): ?AiModelRate
    {
        return $this->rates()
            ->whereDate('effective_from', '<=', ($date ?? now())->toDateString())
            ->orderByDesc('effective_from')->orderByDesc('id')
            ->first();
    }
}

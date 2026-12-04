<?php

namespace App\Models;

use App\Enums\RequirementStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Requirement extends Model
{
    protected $fillable = [
        'code', 'customer_id', 'project_id', 'title', 'description', 'priority', 'expected_at',
        'reviewer_id', 'estimate_hours', 'estimate_amount', 'status', 'rejection_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status'      => RequirementStatus::class,
            'expected_at' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(RequirementHistory::class)->orderBy('id');
    }

    /** کد بعدی نیازمندی REQ-YYMM-NNNN */
    public static function nextCode(): string
    {
        $prefix = 'REQ-'.now()->format('ym').'-';
        $last = self::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}

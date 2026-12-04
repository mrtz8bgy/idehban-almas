<?php

namespace App\Models;

use App\Enums\CostType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectCost extends Model
{
    protected $fillable = [
        'project_id', 'contract_id', 'order_id', 'category_id', 'title', 'amount',
        'spent_at', 'cost_type', 'billable_to_customer', 'approved_by', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'cost_type'            => CostType::class,
            'spent_at'             => 'date',
            'billable_to_customer' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinancialCategory::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** هزینه تأییدشده — تنها حالتی که وارد دفتر کل و محاسبه سود می‌شود */
    public function isApproved(): bool
    {
        return $this->approved_by !== null;
    }
}

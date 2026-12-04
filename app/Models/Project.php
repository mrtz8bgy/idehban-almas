<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'code', 'title', 'customer_id', 'contract_id', 'manager_id', 'start_date', 'due_date',
        'status', 'progress_percent', 'priority', 'description', 'delivered_at', 'customer_approved_at',
    ];

    protected function casts(): array
    {
        return [
            'status'                => ProjectStatus::class,
            'start_date'            => 'date',
            'due_date'              => 'date',
            'delivered_at'          => 'datetime',
            'customer_approved_at'  => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members', 'project_id', 'user_id')
            ->withPivot('role_in_project')->withTimestamps();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('id');
    }

    public function costs(): HasMany
    {
        return $this->hasMany(ProjectCost::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(CustomerFeedback::class);
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(Requirement::class);
    }

    /** کد بعدی پروژه PRJ-YYMM-NNNN */
    public static function nextCode(): string
    {
        $prefix = 'PRJ-'.now()->format('ym').'-';
        $last = self::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * پیشرفت وزنی = Σ(پیشرفت×وزن) ÷ Σوزن — وزن: تخمین ساعت (پیش‌فرض ۱)
     * محاسبه از داده واقعی وظایف؛ بدون ورودی دستی.
     */
    public function recalcProgress(): int
    {
        $tasks = $this->tasks()->get();

        if ($tasks->isEmpty()) {
            $this->update(['progress_percent' => 0]);

            return 0;
        }

        $totalWeight = 0;
        $sum = 0;
        foreach ($tasks as $task) {
            $weight = max(0.5, (float) ($task->estimate_hours ?? 1));
            $totalWeight += $weight;
            $sum += $weight * (int) $task->progress;
        }

        $percent = $totalWeight > 0 ? (int) round($sum / $totalWeight) : 0;
        $percent = min(100, max(0, $percent));
        $this->update(['progress_percent' => $percent]);

        return $percent;
    }
}

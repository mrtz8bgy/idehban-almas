<?php

namespace App\AI\Services;

use App\AI\Exceptions\AiException;
use App\Models\Ai\AiModel;
use App\Models\Ai\AiProvider;
use App\Models\Ai\AiUsageLog;
use App\Models\User;
use App\Notifications\AiNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * ثبت مصرف توکن + برآورد هزینه بر اساس نرخ ثبت‌شده توسط مدیر.
 * هزینه‌ها همیشه «برآوردی» هستند؛ مرجع قطعی، صورت‌حساب Provider است.
 */
class UsageService
{
    public function __construct(protected AiSettings $settings) {}

    public function record(array $data): AiUsageLog
    {
        $model = null;
        if (! empty($data['provider_id']) && ! empty($data['model_name'])) {
            $model = AiModel::firstOrCreate(
                ['provider_id' => $data['provider_id'], 'model_id' => $data['model_name']],
                ['is_active' => true],
            );
        }

        $rate = $model?->rateAt();
        $cost = null;
        if ($rate) {
            $cost = ((int) ($data['input_tokens'] ?? 0) * (float) $rate->input_per_million
                   + (int) ($data['output_tokens'] ?? 0) * (float) $rate->output_per_million) / 1_000_000;
        }

        $log = AiUsageLog::create([
            'provider_id'        => $data['provider_id'] ?? null,
            'model_id'           => $model?->id,
            'model_name'         => $data['model_name'] ?? null,
            'purpose'            => $data['purpose'],
            'user_id'            => $data['user_id'] ?? null,
            'chatbot_session_id' => $data['chatbot_session_id'] ?? null,
            'conversation_id'    => $data['conversation_id'] ?? null,
            'input_tokens'       => (int) ($data['input_tokens'] ?? 0),
            'output_tokens'      => (int) ($data['output_tokens'] ?? 0),
            'total_tokens'       => (int) ($data['input_tokens'] ?? 0) + (int) ($data['output_tokens'] ?? 0),
            'estimated_cost'     => $cost,
            'currency'           => $rate?->currency,
            'rate_id'            => $rate?->id,
            'status'             => $data['status'] ?? 'success',
            'error_code'         => $data['error_code'] ?? null,
            'latency_ms'         => $data['latency_ms'] ?? null,
            'trace_id'           => $data['trace_id'] ?? null,
            'created_at'         => now(),
        ]);

        if ($cost !== null) {
            $this->checkAlert();
        }

        return $log;
    }

    /** هزینه برآوردی ماه جاری (میلادی) به واحد پول تنظیم‌شده */
    public function monthCost(?Carbon $at = null): float
    {
        $at ??= now();
        $currency = $this->settings->get('usage.currency', 'USD');

        return (float) AiUsageLog::query()
            ->where('currency', $currency)
            ->whereBetween('created_at', [$at->copy()->startOfMonth(), $at->copy()->endOfMonth()])
            ->sum('estimated_cost');
    }

    public function budget(): ?float
    {
        $b = $this->settings->get('usage.monthly_budget');

        return is_numeric($b) && (float) $b > 0 ? (float) $b : null;
    }

    /** پیش از هر فراخوانی Provider — اگر سقف عبور شده و توقف سخت فعال است، خطا */
    public function guardBudget(): void
    {
        $budget = $this->budget();
        if ($budget !== null && $this->settings->get('usage.hard_stop', true) && $this->monthCost() >= $budget) {
            throw AiException::make('budget_exceeded');
        }
    }

    protected function checkAlert(): void
    {
        $budget = $this->budget();
        if ($budget === null) {
            return;
        }
        $percent = (int) $this->settings->get('usage.alert_percent', 80);
        $used = $this->monthCost();
        if ($used < $budget * $percent / 100) {
            return;
        }

        // هر ماه یک‌بار هشدار
        $key = 'idehban-ai.budget-alert.'.now()->format('Y-m');
        if (! Cache::add($key, true, now()->endOfMonth())) {
            return;
        }

        // دارندگان مجوز مدیریت مصرف (مدیر کل از طریق Gate::before شامل می‌شود)
        $recipients = User::query()->where('status', 'active')->get()->filter(fn (User $u) => $u->can('ai.usage.manage'));
        foreach ($recipients as $user) {
            $user->notify(new AiNotification(
                'هشدار سقف مصرف هوش مصنوعی',
                'مصرف برآوردی ماه جاری به '.round($used / $budget * 100).'٪ سقف تعیین‌شده رسیده است.',
                route('admin.ai.usage.index'),
                'warning',
            ));
        }
        audit('ai.budget_alert', 'ai', null, [], ['used' => round($used, 4), 'budget' => $budget]);
    }
}

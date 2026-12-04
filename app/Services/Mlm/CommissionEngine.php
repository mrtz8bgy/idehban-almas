<?php

namespace App\Services\Mlm;

use App\Enums\CommissionStatus;
use App\Models\Attribution;
use App\Models\Commission;
use App\Models\CommissionRule;
use App\Models\Marketer;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Core\AuditService;
use App\Services\Sales\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * موتور پورسانت — سرویس مستقل:
 * • درآمد فقط از پرداخت تأییدشده واقعی (payments.status=confirmed)
 * • فروش مستقیم و چندسطحی تفکیک‌شده؛ چندسطحی فقط با تنظیمات و مجوز حقوقی
 * • قواعد نسخه‌دار/تاریخ‌دار — نرخ و قاعده روی هر رکورد Snapshot می‌شود
 * • بدون تکرار (unique(payment_id, level) + چک) — شناسه تراکنش یکتا
 * • محاسبات تسویه‌شده تغییرناپذیر؛ برگشت با status=returned و اصلاح کیف پول
 */
class CommissionEngine
{
    public function __construct(
        protected AuditService $audit,
        protected WalletService $wallets,
    ) {}

    /** دسترسی به سرویس انتساب (برای کنترلرها) */
    public function getAttributionService(): AttributionService
    {
        return app(AttributionService::class);
    }

    public static function nextCode(): string
    {
        $prefix = 'CM-'.now()->format('ym').'-';
        $last = Commission::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** نقطه ورود: پس از تأیید پرداخت — PaymentService این را صدا می‌زند */
    public function calculateForPayment(Payment $payment): void
    {
        if ($payment->status?->value !== 'confirmed') {
            return;
        }

        $order = $payment->order ?? $payment->contract?->order;
        if (! $order) {
            return;
        }

        $attribution = Attribution::where('order_id', $order->id)
            ->whereNotNull('marketer_id')
            ->first();

        if (! $attribution || ! $attribution->marketer) {
            return;
        }

        $this->markAttributionConfirmed($attribution);

        // سطح ۰ — فروش مستقیم
        $this->createFor($attribution->marketer, $order, $payment, 0);

        // سطوح بالاتر — فقط اگر پورسانت چندسطحی فعال باشد
        if ((bool) setting('mlm_multi_level_enabled', false)) {
            $current = $attribution->marketer;
            $level = 1;
            while ($level <= 10) {
                $parent = $current->parent()->first();
                if (! $parent) {
                    break;
                }
                $this->createFor($parent, $order, $payment, $level);
                $current = $parent;
                $level++;
            }
        }
    }

    /** محاسبه یک سطح — بدون تکرار، با Snapshot نرخ و دوره نگه‌داشت */
    protected function createFor(Marketer $marketer, Order $order, Payment $payment, int $level): ?Commission
    {
        if (Commission::where('payment_id', $payment->id)->where('level', $level)->exists()) {
            return null; // جلوگیری از تکرار
        }

        $rule = CommissionRule::activeFor($level);
        if (! $rule) {
            return null; // قاعده فعالی برای این سطح تعریف نشده
        }

        if ($level > 0 && $marketer->status->value !== 'approved') {
            return null; // پورسانت چندسطحی فقط برای بازاریابان فعال
        }

        /* فروش مستقیم (سطح ۰): مبنای «سود قابل تقسیم» + پله نرخ ماهانه — قوانین واقعی شرکت */
        $tierNote = '';
        if ($level === 0) {
            $base = $this->distributableBase($order);
            $tierRate = $this->directTierRate($marketer, $order, $tierNote);
            $rate = $tierRate ?? (float) $rule->rate;
        } else {
            $base = (int) $payment->amount;
            $rate = (float) $rule->rate;
        }

        $amount = (int) round($base * $rate / 100);
        if ($amount <= 0) {
            return null;
        }

        $holdDays = max(0, (int) setting('commission_hold_days', 14));

        $commission = Commission::create([
            'code'         => self::nextCode(),
            'marketer_id'  => $marketer->id,
            'order_id'     => $order->id,
            'payment_id'   => $payment->id,
            'customer_id'  => $order->customer_id,
            'rule_id'      => $rule->id,
            'level'        => $level,
            'rate'         => $rate,
            'base_amount'  => $base,
            'amount'       => $amount,
            'status'       => CommissionStatus::Pending,
            'hold_until'   => $holdDays > 0 ? now()->addDays($holdDays) : now(),
            'reason'       => 'تأیید پرداخت '.$payment->code.' — سفارش '.$order->code.' — قاعده «'.$rule->title.'»'.$tierNote,
        ]);

        $this->audit->record('commission.calculated', 'mlm', $commission, [], [
            'code'     => $commission->code,
            'marketer' => $marketer->code,
            'order'    => $order->code,
            'level'    => $level,
            'rate'     => $rule->rate,
            'amount'   => $amount,
        ]);

        return $commission;
    }

    protected function markAttributionConfirmed(Attribution $attribution): void
    {
        if ($attribution->status === 'attributed') {
            $attribution->update(['status' => 'confirmed', 'confirmed_at' => now()]);
            $this->audit->record('attribution.confirmed', 'mlm', $attribution,
                ['status' => 'attributed'], ['status' => 'confirmed']);
        }
    }

    /* ================= قوانین واقعی پورسانت مستقیم (ورود اطلاعات اولیه شرکت) ================= */

    /**
     * مبنای محاسبه پورسانت مستقیم — «سود قابل تقسیم» سفارش:
     *   وجه وصول‌شده (پرداخت‌های confirmed سفارش) − هزینه مستقیم تأییدشده متصل به سفارش/قرارداد/پروژه
     *   − پایه‌ای که قبلاً برای همین سفارش پورسانت خورده است (ضد محاسبه تکراری همان پول).
     * پورسانت برگشتی (returned) پایه را آزاد می‌کند → بازپرداخت، پورسانت را اصلاح می‌کند.
     */
    protected function distributableBase(Order $order): int
    {
        $received = (int) Payment::where('order_id', $order->id)->where('status', 'confirmed')->sum('amount');

        $contractIds = \App\Models\Contract::where('order_id', $order->id)->pluck('id');
        $costs = (int) \App\Models\ProjectCost::query()
            ->where('cost_type', 'direct')
            ->whereNotNull('approved_by')
            ->where(function ($q) use ($order, $contractIds) {
                $q->where('order_id', $order->id)
                    ->orWhereIn('contract_id', $contractIds)
                    ->orWhereHas('project', fn ($p) => $p->whereIn('contract_id', $contractIds));
            })
            ->sum('amount');

        $used = (int) Commission::where('order_id', $order->id)
            ->where('level', 0)
            ->whereNotIn('status', ['returned'])
            ->sum('base_amount');

        return max(0, $received - $costs - $used);
    }

    /**
     * نرخ پله‌ای مستقیم بر اساس «تعداد فروش موفق ماه» (شمسی) — از تنظیمات direct_commission_tiers.
     * شمارش شامل سفارش جاری است؛ یعنی فروشی که به پله می‌رسد، از همان فروش با نرخ پله جدید محاسبه می‌شود
     * و نرخ بالاتر به‌صورت پس‌روی به فروش‌های قبلی اعمال نمی‌شود.
     * خروجی null → نرخ ثابت قاعده (رفتار قدیمی).
     */
    protected function directTierRate(Marketer $marketer, Order $order, &$tierNote = ''): ?float
    {
        $raw = setting('direct_commission_tiers');
        $tiers = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($tiers) || $tiers === []) {
            return null;
        }

        $monthQuery = Commission::where('marketer_id', $marketer->id)
            ->where('level', 0)
            ->whereNotIn('status', ['returned'])
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);

        [$jy, $jm] = [\Morilog\Jalali\Jalalian::fromDateTime(now())->format('Y'), \Morilog\Jalali\Jalalian::fromDateTime(now())->format('n')];

        $count = (clone $monthQuery)->distinct('order_id')->count('order_id');
        // سفارش جاری اگر هنوز در شمارش این ماه نیست، خودش یک «فروش موفق» است
        if (! (clone $monthQuery)->where('order_id', $order->id)->exists()) {
            $count += 1;
        }

        foreach ($tiers as $tier) {
            $min = (int) ($tier['min'] ?? 0);
            $max = isset($tier['max']) && $tier['max'] !== null ? (int) $tier['max'] : null;
            if ($count >= $min && ($max === null || $count <= $max)) {
                $tierNote = ' — پله '.to_fa($min).($max ? ' تا '.to_fa($max) : ' به بالا').' فروش ماه '.$jy.'/'.to_fa($jm).' (فروش شماره '.to_fa($count).')';

                return (float) $tier['rate'];
            }
        }

        return null;
    }

    /** آزادسازی دوره نگه‌داشت — Scheduler روزانه */
    public function releaseHolds(): int
    {
        return Commission::query()
            ->where('status', CommissionStatus::Pending->value)
            ->whereNotNull('hold_until')
            ->where('hold_until', '<=', now())
            ->update(['status' => CommissionStatus::Approved->value]);
    }

    /** تأیید مالی → قابل پرداخت + واریز به کیف پول بازاریاب */
    public function approve(Commission $commission, $actor): void
    {
        if ($commission->status !== CommissionStatus::Approved) {
            throw ValidationException::withMessages([
                'commission' => 'فقط پورسانتِ تأییدشده (منقضی از نگه‌داشت) قابل تأیید مالی است.',
            ]);
        }

        DB::transaction(function () use ($commission, $actor) {
            $commission->update([
                'status'     => CommissionStatus::Payable,
                'payable_at' => now(),
                'approved_by' => $actor->id,
            ]);

            $wallet = $this->wallets->ensureWallet($commission->marketer->user);
            $this->wallets->credit(
                $wallet,
                $commission->amount,
                'commission_credit',
                Commission::class,
                $commission->id,
                'واریز پورسانت '.$commission->code,
                $actor
            );

            $this->audit->record('commission.approved', 'mlm', $commission,
                ['status' => 'approved'], ['status' => 'payable', 'approved_by' => $actor->fullname]);
        });
    }

    /** برگشت پورسانت‌های سفارش لغوشده — با اصلاح کیف پول در صورت واریز قبلی */
    public function returnForOrder(Order $order, ?string $reason, $actor): int
    {
        $count = 0;

        Commission::where('order_id', $order->id)
            ->whereIn('status', [CommissionStatus::Pending->value, CommissionStatus::Approved->value, CommissionStatus::Payable->value, CommissionStatus::Paid->value])
            ->chunkById(100, function ($commissions) use ($reason, $actor, &$count) {
                foreach ($commissions as $commission) {
                    DB::transaction(function () use ($commission, $reason, $actor, &$count) {
                        $wasCredited = in_array($commission->status, [CommissionStatus::Payable, CommissionStatus::Paid], true);

                        $commission->update([
                            'status' => CommissionStatus::Returned,
                            'reason' => trim(($reason ?? '').' — برگشت به دلیل لغو سفارش'),
                        ]);

                        if ($wasCredited) {
                            $wallet = $this->wallets->ensureWallet($commission->marketer->user);
                            $this->wallets->debit(
                                $wallet,
                                $commission->amount,
                                'reversal',
                                Commission::class,
                                $commission->id,
                                'برگشت پورسانت '.$commission->code.' (لغو سفارش)',
                                $actor,
                                true // اجازه مانده منفی برای اصلاحیه برگشت
                            );
                        }

                        $this->audit->record('commission.returned', 'mlm', $commission,
                            ['status' => $commission->getOriginal('status')], ['status' => 'returned', 'reason' => $reason]);
                        $count++;
                    });
                }
            });

        return $count;
    }
}

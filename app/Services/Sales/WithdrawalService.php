<?php

namespace App\Services\Sales;

use App\Enums\FinancialType;
use App\Enums\WithdrawalStatus;
use App\Models\WithdrawalRequest;
use App\Services\Core\AuditService;
use App\Services\Finance\FinanceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * درخواست برداشت — ۶ وضعیت؛ تسویه بانکی دستی توسط مدیر مالی در نسخه ۱.
 * بدون شبیه‌سازی درگاه بانکی؛ ثبت مرجع بانکی واقعی توسط مالی.
 */
class WithdrawalService
{
    public function __construct(
        protected AuditService $audit,
        protected WalletService $wallets,
    ) {}

    public static function nextCode(): string
    {
        $prefix = 'WD-'.now()->format('ym').'-';
        $last = WithdrawalRequest::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** ثبت درخواست توسط بازاریاب — اعتبارسنجی حداقل/حداکثر/مانده */
    public function request($user, int $amount, ?string $bankInfo): WithdrawalRequest
    {
        return DB::transaction(function () use ($user, $amount, $bankInfo) {
            $wallet = $this->wallets->ensureWallet($user);

            if ($wallet->status !== 'active') {
                throw ValidationException::withMessages(['amount' => 'کیف پول شما فعال نیست.']);
            }

            $min = max(0, (int) setting('withdrawal_min_amount', 10_000_000));
            $max = (int) setting('withdrawal_max_amount', 0);

            if ($amount < $min) {
                throw ValidationException::withMessages([
                    'amount' => 'حداقل مبلغ برداشت '.money_fa($min).' است.',
                ]);
            }

            if ($max > 0 && $amount > $max) {
                throw ValidationException::withMessages([
                    'amount' => 'حداکثر مبلغ برداشت '.money_fa($max).' است.',
                ]);
            }

            if ($amount > (int) $wallet->balance) {
                throw ValidationException::withMessages([
                    'amount' => 'مبلغ درخواست از مانده کیف پول شما بیشتر است.',
                ]);
            }

            $request = WithdrawalRequest::create([
                'code'      => self::nextCode(),
                'user_id'   => $user->id,
                'wallet_id' => $wallet->id,
                'amount'    => $amount,
                'status'    => WithdrawalStatus::Pending,
                'bank_info' => $bankInfo ?? $this->wallets->ensureWallet($user)->user->marketer?->bank_info,
            ]);

            $this->audit->record('withdrawal.requested', 'wallet', $request, [], [
                'code' => $request->code, 'amount' => $amount, 'user' => $user->code,
            ]);

            return $request;
        });
    }

    /** تأیید مالی → مسدودسازی وجه در کیف پول */
    public function approve(WithdrawalRequest $request, $actor): void
    {
        if ($request->status !== WithdrawalStatus::Pending) {
            throw ValidationException::withMessages(['status' => 'فقط درخواستِ در انتظارِ بررسی قابل تأیید است.']);
        }

        DB::transaction(function () use ($request, $actor) {
            $this->wallets->debit(
                $request->wallet,
                (int) $request->amount,
                'withdrawal_hold',
                WithdrawalRequest::class,
                $request->id,
                'مسدودسازی وجه برداشت '.$request->code,
                $actor
            );

            $request->update([
                'status'      => WithdrawalStatus::Approved,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);

            $this->audit->record('withdrawal.approved', 'wallet', $request,
                ['status' => 'pending'], ['status' => 'approved', 'by' => $actor->fullname]);
        });
    }

    public function markProcessing(WithdrawalRequest $request, $actor): void
    {
        if ($request->status !== WithdrawalStatus::Approved) {
            throw ValidationException::withMessages(['status' => 'فقط درخواستِ تأییدشده به «در حال واریز» می‌رود.']);
        }

        $request->update(['status' => WithdrawalStatus::Processing]);
        $this->audit->record('withdrawal.processing', 'wallet', $request,
            ['status' => 'approved'], ['status' => 'processing']);
    }

    /** ثبت تسویه بانکی واقعی با شماره پیگیری */
    public function markPaid(WithdrawalRequest $request, ?string $bankReference, $actor): void
    {
        if (! in_array($request->status, [WithdrawalStatus::Approved, WithdrawalStatus::Processing], true)) {
            throw ValidationException::withMessages(['status' => 'این درخواست در وضعیت قابل پرداخت نیست.']);
        }

        $request->update([
            'status'        => WithdrawalStatus::Paid,
            'bank_reference' => $bankReference,
            'paid_at'       => now(),
            'reviewed_by'   => $actor->id,
        ]);

        // دفتر کل مالی (فاز ۷) — هزینه خروج وجه به بازاریاب؛ idempotent
        $fin = app(FinanceService::class);
        $fin->ensureSourceTransaction(
            'payout',
            $request->id,
            FinancialType::Expense,
            (int) $request->amount,
            'تسویه برداشت '.$request->code,
            $request->paid_at,
            $fin->defaultCategoryId('payout'),
            $bankReference ? 'مرجع بانکی: '.$bankReference : null,
            $actor,
        );

        $this->audit->record('withdrawal.paid', 'wallet', $request,
            ['status' => $request->getOriginal('status')], ['status' => 'paid', 'bank_reference' => $bankReference]);
    }

    public function reject(WithdrawalRequest $request, ?string $reason, $actor): void
    {
        if ($request->status !== WithdrawalStatus::Pending) {
            throw ValidationException::withMessages(['status' => 'فقط درخواستِ در انتظارِ بررسی قابل رد است.']);
        }

        $request->update([
            'status'      => WithdrawalStatus::Rejected,
            'reason'      => $reason,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ]);

        $this->audit->record('withdrawal.rejected', 'wallet', $request,
            ['status' => 'pending'], ['status' => 'rejected', 'reason' => $reason]);
    }

    /** لغو توسط درخواست‌دهنده — فقط در انتظارِ بررسی */
    public function cancel(WithdrawalRequest $request, $actor): void
    {
        if ($request->status !== WithdrawalStatus::Pending) {
            throw ValidationException::withMessages(['status' => 'فقط درخواستِ در انتظارِ بررسی قابل لغو است.']);
        }

        $request->update(['status' => WithdrawalStatus::Canceled, 'reviewed_at' => now()]);
        $this->audit->record('withdrawal.canceled', 'wallet', $request,
            ['status' => 'pending'], ['status' => 'canceled']);
    }
}

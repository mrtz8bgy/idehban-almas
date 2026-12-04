<?php

namespace App\Services\Sales;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * کیف پول دفتری — تاریخچه تغییرناپذیر؛ اصلاح فقط با reversal/adjustment.
 * هر تراکنش با شناسه یکتا و Snapshot مانده پس از تراکنش ثبت می‌شود.
 */
class WalletService
{
    public function __construct(protected AuditService $audit) {}

    public static function nextCode(): string
    {
        $prefix = 'WT-'.now()->format('ym').'-';
        $last = WalletTransaction::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function ensureWallet(User $user): Wallet
    {
        $wallet = Wallet::firstOrCreate(['user_id' => $user->id], ['balance' => 0, 'status' => 'active']);

        return $wallet;
    }

    /** واریز به کیف پول */
    public function credit(Wallet $wallet, int $amount, string $type, ?string $refType, ?int $refId, string $description, $actor = null): WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $amount, $type, $refType, $refId, $description, $actor) {
            $balance = (int) $wallet->balance + $amount;
            $wallet->update(['balance' => $balance]);

            $txn = WalletTransaction::create([
                'code'           => self::nextCode(),
                'wallet_id'      => $wallet->id,
                'type'           => $type,
                'direction'      => 'credit',
                'amount'         => $amount,
                'balance_after'  => $balance,
                'reference_type' => $refType,
                'reference_id'   => $refId,
                'description'    => $description,
                'created_by'     => $actor?->id,
            ]);

            $this->audit->record('wallet.credit', 'wallet', $txn, [], [
                'wallet'  => $wallet->id,
                'amount'  => $amount,
                'type'    => $type,
                'balance' => $balance,
            ]);

            return $txn;
        });
    }

    /** برداشت از کیف پول — $allowNegative فقط برای اصلاحیه برگشت */
    public function debit(Wallet $wallet, int $amount, string $type, ?string $refType, ?int $refId, string $description, $actor = null, bool $allowNegative = false): WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $amount, $type, $refType, $refId, $description, $actor, $allowNegative) {
            $balance = (int) $wallet->balance - $amount;

            if ($balance < 0 && ! $allowNegative) {
                throw ValidationException::withMessages([
                    'amount' => 'مانده کیف پول کافی نیست.',
                ]);
            }

            $wallet->update(['balance' => $balance]);

            $txn = WalletTransaction::create([
                'code'           => self::nextCode(),
                'wallet_id'      => $wallet->id,
                'type'           => $type,
                'direction'      => 'debit',
                'amount'         => $amount,
                'balance_after'  => $balance,
                'reference_type' => $refType,
                'reference_id'   => $refId,
                'description'    => $description,
                'created_by'     => $actor?->id,
            ]);

            $this->audit->record('wallet.debit', 'wallet', $txn, [], [
                'wallet'  => $wallet->id,
                'amount'  => $amount,
                'type'    => $type,
                'balance' => $balance,
            ]);

            return $txn;
        });
    }

    /** اصلاحیه دستی مالی — همیشه با دلیل و ممیزی */
    public function adjust(Wallet $wallet, string $direction, int $amount, string $reason, $actor): WalletTransaction
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'مبلغ اصلاحیه باید مثبت باشد.']);
        }

        $txn = $direction === 'credit'
            ? $this->credit($wallet, $amount, 'adjustment', 'Manual', null, 'اصلاحیه: '.$reason, $actor)
            : $this->debit($wallet, $amount, 'adjustment', 'Manual', null, 'اصلاحیه: '.$reason, $actor);

        $this->audit->record('wallet.adjusted', 'wallet', $txn, [], [
            'direction' => $direction, 'amount' => $amount, 'reason' => $reason,
        ]);

        return $txn;
    }
}

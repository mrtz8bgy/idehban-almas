<?php

namespace App\Services\Sales;

use App\Enums\OrderStatus;
use App\Enums\FinancialType;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentInstallment;
use App\Services\Core\AuditService;
use App\Services\Finance\FinanceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        protected AuditService $audit,
        protected \App\Services\Mlm\CommissionEngine $commissions,
    ) {}

    public static function nextCode(): string
    {
        $prefix = 'PAY-'.now()->format('ym').'-';
        $last = Payment::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** ثبت پرداخت — وضعیت pending؛ برای سفارش لغوشده/ازدست‌رفته مسدود است */
    public function register(array $data, $actor): Payment
    {
        return DB::transaction(function () use ($data, $actor) {
            $order = isset($data['order_id']) ? Order::find($data['order_id']) : null;
            $contract = isset($data['contract_id']) ? \App\Models\Contract::find($data['contract_id']) : null;

            // پرداخت روی سفارشِ قرارداد‌دار → به همان قرارداد متصل می‌شود (فاز ۷)
            if (! $contract && $order) {
                $contract = \App\Models\Contract::where('order_id', $order->id)->first();
            }

            if (! $order && ! $contract) {
                throw ValidationException::withMessages(['order_id' => 'انتخاب سفارش یا قرارداد الزامی است.']);
            }

            if ($order && in_array($order->status, [OrderStatus::Canceled, OrderStatus::Lost], true)) {
                throw ValidationException::withMessages(['order_id' => 'ثبت پرداخت برای سفارش لغوشده یا ازدست‌رفته مجاز نیست.']);
            }

            $customerId = $order?->customer_id ?? $contract->customer_id;

            $payment = Payment::create([
                'code'             => self::nextCode(),
                'contract_id'      => $contract?->id,
                'order_id'         => $order?->id,
                'installment_id'   => $data['installment_id'] ?? null,
                'customer_id'      => $customerId,
                'amount'           => $data['amount'],
                'method'           => $data['method'],
                'paid_at'          => $data['paid_at'] ?? now(),
                'status'           => PaymentStatus::Pending,
                'reference_number' => $data['reference_number'] ?? null,
                'note'             => $data['note'] ?? null,
                'created_by'       => $actor->id,
            ]);

            $this->audit->record('payment.registered', 'sales', $payment, [], [
                'code' => $payment->code, 'amount' => $payment->amount,
                'order' => $order?->code, 'contract' => $contract?->code,
            ]);

            return $payment;
        });
    }

    /** تأیید مدیر مالی — تنها نقطه‌ای که وجه «وصول‌شده» می‌شود */
    public function confirm(Payment $payment, $actor): void
    {
        if ($payment->status !== PaymentStatus::Pending) {
            throw ValidationException::withMessages(['payment' => 'فقط پرداخت در انتظارِ تأیید قابل تأیید است.']);
        }

        DB::transaction(function () use ($payment, $actor) {
            $payment->update([
                'status'       => PaymentStatus::Confirmed,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            // اقساط مرتبط
            if ($payment->installment_id) {
                PaymentInstallment::where('id', $payment->installment_id)
                    ->whereIn('status', ['unpaid', 'overdue'])
                    ->update(['status' => 'paid', 'payment_id' => $payment->id]);
            }

            // به‌روزرسانی وضعیت سفارش
            if ($payment->order_id) {
                app(OrderService::class)->refreshAfterPayment($payment->order);
            }

            // موتور پورسانت — درآمد فقط از پرداخت تأییدشده واقعی
            $this->commissions->calculateForPayment($payment->fresh());

            // دفتر کل مالی (فاز ۷) — تراکنش درآمد خودکار و idempotent از منبع پرداخت
            $fin = app(FinanceService::class);
            $fin->ensureSourceTransaction(
                'payment',
                $payment->id,
                FinancialType::Income,
                (int) $payment->amount,
                'وصولی پرداخت '.$payment->code,
                $payment->confirmed_at,
                $fin->defaultCategoryId('payment'),
                null,
                $actor,
            );

            $this->audit->record('payment.confirmed', 'sales', $payment,
                ['status' => 'pending'],
                ['status' => 'confirmed', 'confirmed_by' => $actor->fullname, 'amount' => $payment->amount]);
        });
    }

    public function reject(Payment $payment, ?string $note, $actor): void
    {
        if ($payment->status !== PaymentStatus::Pending) {
            throw ValidationException::withMessages(['payment' => 'فقط پرداخت در انتظارِ تأیید قابل رد است.']);
        }

        $payment->update(['status' => PaymentStatus::Rejected, 'note' => $note ?? $payment->note]);
        $this->audit->record('payment.rejected', 'sales', $payment, ['status' => 'pending'], ['status' => 'rejected']);
    }
}

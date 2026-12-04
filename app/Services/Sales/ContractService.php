<?php

namespace App\Services\Sales;

use App\Enums\ContractStatus;
use App\Enums\OrderStatus;
use App\Models\Contract;
use App\Models\Order;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContractService
{
    public function __construct(protected AuditService $audit) {}

    public static function nextCode(): string
    {
        $prefix = 'CTR-'.now()->format('ym').'-';
        $last = Contract::withTrashed()->where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** ساخت قرارداد از سفارش — اقلام از Snapshot سفارش */
    public function createFromOrder(Order $order, array $data, $actor): Contract
    {
        if (! in_array($order->status, [OrderStatus::QuotationSent, OrderStatus::PartiallyPaid, OrderStatus::Paid], true)) {
            throw ValidationException::withMessages(['contract' => 'قرارداد پس از صدور/پذیرش پیش‌فاکتور یا پرداخت قابل ایجاد است.']);
        }

        return DB::transaction(function () use ($order, $data, $actor) {
            $contract = Contract::create([
                'code'         => self::nextCode(),
                'order_id'     => $order->id,
                'customer_id'  => $order->customer_id,
                'title'        => $data['title'] ?? ('قرارداد سفارش '.$order->code),
                'total_amount' => $order->final_amount,
                'payment_terms' => $data['payment_terms'] ?? null,
                'start_date'   => $data['start_date'] ?? now()->toDateString(),
                'end_date'     => $data['end_date'] ?? null,
                'status'       => ContractStatus::AwaitingSignature,
                'created_by'   => $actor->id,
            ]);

            $sort = 0;
            foreach ($order->items as $item) {
                \App\Models\ContractItem::create([
                    'contract_id' => $contract->id,
                    'title'       => $item->product_name.($item->plan_title ? ' — پلن '.$item->plan_title : ''),
                    'description' => $item->description,
                    'amount'      => $item->line_total,
                    'sort'        => $sort++,
                ]);
            }

            // اتصال پرداخت‌های قبلی سفارش به قرارداد — وصولی/مانده قرارداد درست محاسبه شود (فاز ۷)
            \App\Models\Payment::where('order_id', $order->id)->whereNull('contract_id')
                ->update(['contract_id' => $contract->id]);

            $this->audit->record('contract.created', 'sales', $contract, [], [
                'code' => $contract->code, 'order' => $order->code, 'total' => $contract->total_amount,
            ]);

            return $contract;
        });
    }

    /** ثبت امضا → قرارداد فعال + سفارش contract_signed */
    public function sign(Contract $contract, $actor): void
    {
        if ($contract->status !== ContractStatus::AwaitingSignature && $contract->status !== ContractStatus::Draft) {
            throw ValidationException::withMessages(['contract' => 'این قرارداد در وضعیت قابل امضا نیست.']);
        }

        DB::transaction(function () use ($contract, $actor) {
            $contract->update(['status' => ContractStatus::Active, 'signed_at' => now()]);

            $order = $contract->order;
            if ($order && ! $order->status->isFinal() && $order->status !== OrderStatus::ContractSigned) {
                app(self::class)->forceOrderStatus($order, OrderStatus::ContractSigned, 'امضای قرارداد '.$contract->code, $actor);
            }

            $this->audit->record('contract.signed', 'sales', $contract,
                ['status' => $contract->getOriginal('status')], ['status' => 'active', 'signed_at' => now()->toDateTimeString()]);
        });
    }

    public function complete(Contract $contract, $actor): void
    {
        if ($contract->status !== ContractStatus::Active) {
            throw ValidationException::withMessages(['contract' => 'فقط قرارداد فعال قابل خاتمه است.']);
        }
        $contract->update(['status' => ContractStatus::Completed, 'end_date' => now()]);
        $this->audit->record('contract.completed', 'sales', $contract, ['status' => 'active'], ['status' => 'completed']);
    }

    public function terminate(Contract $contract, string $reason, $actor): void
    {
        if ($contract->status === ContractStatus::Terminated) {
            return;
        }
        $contract->update(['status' => ContractStatus::Terminated, 'end_date' => now()]);
        $this->audit->record('contract.terminated', 'sales', $contract,
            ['status' => $contract->getOriginal('status')], ['status' => 'terminated', 'reason' => $reason]);
    }

    /** افزودن اقساط به قرارداد */
    public function createInstallments(Contract $contract, array $rows): void
    {
        DB::transaction(function () use ($contract, $rows) {
            $number = ((int) $contract->installments()->max('number')) + 1;
            foreach ($rows as $row) {
                \App\Models\PaymentInstallment::create([
                    'contract_id' => $contract->id,
                    'number'      => $number++,
                    'due_date'    => $row['due_date'],
                    'amount'      => $row['amount'],
                    'status'      => 'unpaid',
                ]);
            }
            $this->audit->record('contract.installments_added', 'sales', $contract, [], ['count' => count($rows)]);
        });
    }

    protected function forceOrderStatus(Order $order, OrderStatus $to, string $note, $actor): void
    {
        $from = $order->status;
        $order->update(['status' => $to->value]);
        \App\Models\OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => $actor->id,
            'note' => $note,
        ]);
    }
}

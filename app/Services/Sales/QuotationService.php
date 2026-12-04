<?php

namespace App\Services\Sales;

use App\Enums\OrderStatus;
use App\Enums\QuotationStatus;
use App\Models\Order;
use App\Models\Quotation;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotationService
{
    public function __construct(protected AuditService $audit) {}

    public static function nextCode(): string
    {
        $prefix = 'QTN-'.now()->format('ym').'-';
        $last = Quotation::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** صدور پیش‌فاکتور با نسخه‌گذاری — Snapshot مبالغ از اقلام سفارش */
    public function create(Order $order, ?string $note, int $validDays, $actor): Quotation
    {
        if (in_array($order->status, [OrderStatus::Canceled, OrderStatus::Lost, OrderStatus::Delivered], true)) {
            throw ValidationException::withMessages(['quotation' => 'برای سفارش در این وضعیت نمی‌توان پیش‌فاکتور صادر کرد.']);
        }

        return DB::transaction(function () use ($order, $note, $validDays, $actor) {
            $version = ((int) $order->quotations()->max('version')) + 1;
            $subtotal = (int) $order->items()->sum('line_total');

            $quotation = Quotation::create([
                'code'        => self::nextCode(),
                'order_id'    => $order->id,
                'version'     => $version,
                'issued_at'   => now(),
                'valid_until' => now()->addDays(max(1, $validDays)),
                'subtotal'    => $subtotal,
                'discount_amount' => $order->discount_amount,
                'total'       => $subtotal - $order->discount_amount,
                'status'      => QuotationStatus::Draft,
                'note'        => $note,
                'created_by'  => $actor->id,
            ]);

            $this->audit->record('quotation.created', 'sales', $quotation, [], [
                'code' => $quotation->code, 'version' => $version, 'total' => $quotation->total,
            ]);

            return $quotation;
        });
    }

    public function send(Quotation $quotation, $actor): void
    {
        if ($quotation->status !== QuotationStatus::Draft) {
            throw ValidationException::withMessages(['quotation' => 'فقط پیش‌نویس قابل ارسال است.']);
        }

        DB::transaction(function () use ($quotation, $actor) {
            $quotation->update(['status' => QuotationStatus::Sent]);

            // سفارش به وضعیت پیش‌فاکتور ارسال‌شده (اگر هنوز پرداختی قطعی نشده)
            $order = $quotation->order;
            if (in_array($order->status, [OrderStatus::UnderReview, OrderStatus::PriceApproved], true)) {
                $this->forceStatus($order, OrderStatus::QuotationSent, 'صدور پیش‌فاکتور '.$quotation->code, $actor);
            }

            $this->audit->record('quotation.sent', 'sales', $quotation, ['status' => 'draft'], ['status' => 'sent']);
        });
    }

    public function accept(Quotation $quotation, $actor): void
    {
        if ($quotation->status !== QuotationStatus::Sent) {
            throw ValidationException::withMessages(['quotation' => 'فقط پیش‌فاکتور ارسال‌شده قابل پذیرش است.']);
        }

        $quotation->update(['status' => QuotationStatus::Accepted]);
        $this->audit->record('quotation.accepted', 'sales', $quotation, ['status' => 'sent'], ['status' => 'accepted']);
    }

    public function reject(Quotation $quotation, ?string $note, $actor): void
    {
        if ($quotation->status !== QuotationStatus::Sent) {
            throw ValidationException::withMessages(['quotation' => 'فقط پیش‌فاکتور ارسال‌شده قابل رد است.']);
        }

        $quotation->update(['status' => QuotationStatus::Rejected, 'note' => $note ?? $quotation->note]);
        $this->audit->record('quotation.rejected', 'sales', $quotation, ['status' => 'sent'], ['status' => 'rejected']);
    }

    protected function forceStatus(Order $order, OrderStatus $to, string $note, $actor): void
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

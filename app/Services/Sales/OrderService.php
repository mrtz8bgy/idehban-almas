<?php

namespace App\Services\Sales;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Services\Core\AuditService;
use App\Services\Crm\CustomerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        protected AuditService $audit,
        protected \App\Services\Mlm\AttributionService $attribution,
        protected \App\Services\Mlm\CommissionEngine $commissions,
    ) {}

    public static function nextCode(): string
    {
        $prefix = 'ORD-'.now()->format('ym').'-';
        $last = Order::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        while (Order::where('code', $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT))->exists()) {
            $seq++;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * ثبت سفارش عمومی از سایت — مبلغ فقط از تعرفه سرور (دستکاری فرم نادیده گرفته می‌شود)
     * + ایجاد/اتصال پرونده مشتری با تشخیص تکراری + اعلان به مدیران فروش.
     */
    public function createFromPublicSite(array $data, Product $product, ?int $planId): Order
    {
        return DB::transaction(function () use ($data, $product, $planId) {
            // ۱) پرونده مشتری — تکراری اتصال می‌شود
            $customer = Customer::findByMobile($data['mobile']);
            if (! $customer) {
                $customer = Customer::create([
                    'code'               => CustomerService::nextCode(),
                    'type'               => 'individual',
                    'display_name'       => $data['full_name'],
                    'mobile'             => $data['mobile'],
                    'email'              => $data['email'] ?? null,
                    'city'               => $data['city'] ?? null,
                    'business_field'     => null,
                    'acquisition_source' => 'وب‌سایت',
                    'owner_user_id'      => self::defaultSalesOwner(),
                ]);
            } elseif (empty($customer->acquisition_source)) {
                // منبع پیشین خالی است — ثبت منبع وب‌سایت روی پرونده موجود
                $customer->update(['acquisition_source' => 'وب‌سایت']);
            }

            // ۲) قیمت فقط از تعرفه فعال سرور
            $price = $product->currentPrice($planId);
            $plan = $planId ? $product->plans()->where('id', $planId)->first() : null;
            if ($price === null) {
                throw ValidationException::withMessages(['amount' => 'برای این محصول فعلاً تعرفه فعالی ثبت نشده است.']);
            }

            $lineTotal = $price->amount;

            // کد معرف: بازاریاب اول، سپس کمپین فعال (فقط پیوند؛ کد خام هم در سفارش می‌ماند)
            $refCode = isset($data['ref']) ? strtoupper(trim($data['ref'])) : null;
            $marketer = $refCode ? \App\Models\Marketer::where('code', $refCode)->first() : null;

            $campaign = null;
            if ($refCode && ! $marketer) {
                $campaign = \App\Models\Campaign::where('is_active', true)
                    ->whereRaw('UPPER(slug) = ?', [$refCode])
                    ->where(fn ($q) => $q
                        ->whereNull('ends_at')
                        ->orWhere('ends_at', '>=', now()))
                    ->first();
            }

            // ۳) سفارش — فیلدهای مبلغ از ورودی کاربر هرگز استفاده نمی‌شوند
            $order = Order::create([
                'code'           => self::nextCode(),
                'customer_id'    => $customer->id,
                'source'         => 'site',
                'ref_code'       => $refCode,
                'marketer_user_id' => $marketer?->user_id,
                'campaign_id'    => $campaign?->id,
                'status'         => OrderStatus::UnderReview,
                'total_amount'   => $lineTotal,
                'discount_amount' => 0,
                'final_amount'   => $lineTotal,
                'note'           => $data['description'] ?? null,
            ]);

            // ۳الف) انتساب به بازاریاب (فاز ۴)
            if ($marketer) {
                $this->attribution->attributeFromCode($order, $refCode);
            }

            OrderItem::create([
                'order_id'     => $order->id,
                'product_id'   => $product->id,
                'product_name' => $product->name,   // snapshot
                'plan_id'      => $plan?->id,
                'plan_title'   => $plan?->title,     // snapshot
                'unit_price'   => $price->amount,    // snapshot
                'quantity'     => 1,
                'line_total'   => $lineTotal,
                'description'  => null,
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'to_status' => OrderStatus::UnderReview,
                'user_id' => null,
                'note' => 'ثبت سفارش از وب‌سایت',
            ]);

            $this->audit->record('order.created', 'sales', $order, [], [
                'code'         => $order->code,
                'customer'     => $customer->code,
                'product'      => $product->name,
                'final_amount' => $order->final_amount,
                'ref_code'     => $order->ref_code,
                'customer_existing' => $customer->wasRecentlyCreated === false,
            ]);

            // ۴) اعلان به مدیران فروش
            $salesManagers = User::where('status', 'active')
                ->whereHas('roles', fn ($q) => $q->whereIn('roles.name', ['sales-manager', 'super-admin']))
                ->get();
            Notification::send($salesManagers, new NewOrderNotification($order));

            return $order;
        });
    }

    /** اولین مدیر فروش فعال؛ در نبود او مدیر کل */
    public static function defaultSalesOwner(): ?int
    {
        $manager = User::where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->where('roles.name', 'sales-manager'))
            ->orderBy('id')->first();

        return $manager?->id
            ?? User::where('status', 'active')->whereHas('roles', fn ($q) => $q->where('roles.name', 'super-admin'))->orderBy('id')->value('id');
    }

    /** ثبت سفارش دستی توسط کارشناس فروش (از پنل ادمین) */
    public function createManual(Customer $customer, ?int $productId, ?int $planId, ?string $note, $actor): Order
    {
        return DB::transaction(function () use ($customer, $productId, $planId, $note, $actor) {
            $order = Order::create([
                'code'            => self::nextCode(),
                'customer_id'     => $customer->id,
                'registered_by'   => $actor->id,
                'source'          => 'admin',
                'status'          => OrderStatus::UnderReview,
                'total_amount'    => 0,
                'discount_amount' => 0,
                'final_amount'    => 0,
                'note'            => $note,
            ]);

            if ($productId) {
                $product = Product::find($productId);
                if ($product) {
                    $price = $product->currentPrice($planId);
                    if ($price) {
                        $plan = $planId ? $product->plans()->where('id', $planId)->first() : null;
                        OrderItem::create([
                            'order_id'     => $order->id,
                            'product_id'   => $product->id,
                            'product_name' => $product->name,
                            'plan_id'      => $plan?->id,
                            'plan_title'   => $plan?->title,
                            'unit_price'   => $price->amount,
                            'quantity'     => 1,
                            'line_total'   => $price->amount,
                        ]);
                    }
                }
            }

            $this->recalculateTotals($order);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'to_status' => OrderStatus::UnderReview,
                'user_id' => $actor->id,
                'note' => 'ثبت دستی سفارش در پنل',
            ]);

            $this->audit->record('order.created', 'sales', $order, [], [
                'code' => $order->code, 'customer' => $customer->code, 'manual' => true,
            ]);

            return $order;
        });
    }

    /** گذار وضعیت با ماشین وضعیت + تاریخچه — علت برای lost/canceled الزامی */
    public function changeStatus(Order $order, OrderStatus $to, ?string $reason, $actor): void
    {
        DB::transaction(function () use ($order, $to, $reason, $actor) {
            $from = $order->status;

            if ($from === $to) {
                return;
            }

            if (! in_array($to, $from->allowedTransitions(), true)) {
                throw ValidationException::withMessages([
                    'status' => "گذار از «{$from->label()}» به «{$to->label()}» مجاز نیست.",
                ]);
            }

            if (in_array($to, [OrderStatus::Lost, OrderStatus::Canceled], true) && empty(trim((string) $reason))) {
                throw ValidationException::withMessages([
                    'reason' => 'ثبت دلیل برای وضعیت «'.$to->label().'» الزامی است.',
                ]);
            }

            $order->update([
                'status'      => $to->value,
                'lost_reason' => $to === OrderStatus::Lost ? $reason : $order->lost_reason,
                'canceled_at' => $to === OrderStatus::Canceled ? now() : $order->canceled_at,
            ]);

            // لغو سفارش → برگشت پورسانت‌ها + ابطال انتساب (فاز ۴)
            if ($to === OrderStatus::Canceled) {
                $this->commissions->returnForOrder($order, $reason, $actor);
                $this->attribution->voidForOrder($order);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $actor->id,
                'note' => $reason,
            ]);

            $this->audit->record('order.status_changed', 'sales', $order,
                ['status' => $from->value], ['status' => $to->value, 'reason' => $reason]);
        });
    }

    /** افزودن قلم با Snapshot قیمت سرور */
    public function addItem(Order $order, Product $product, ?int $planId, int $quantity, ?string $description, $actor): void
    {
        if ($order->status->isFinal() || in_array($order->status, [OrderStatus::Paid, OrderStatus::ContractSigned, OrderStatus::InProject], true)) {
            throw ValidationException::withMessages(['item' => 'افزودن قلم در این وضعیت مجاز نیست.']);
        }

        DB::transaction(function () use ($order, $product, $planId, $quantity, $description, $actor) {
            $price = $product->currentPrice($planId);
            if (! $price) {
                throw ValidationException::withMessages(['item' => 'تعرفه فعال برای این محصول یافت نشد.']);
            }
            $plan = $planId ? $product->plans()->where('id', $planId)->first() : null;
            $qty = max(1, $quantity);

            $item = OrderItem::create([
                'order_id'     => $order->id,
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'plan_id'      => $plan?->id,
                'plan_title'   => $plan?->title,
                'unit_price'   => $price->amount,
                'quantity'     => $qty,
                'line_total'   => $price->amount * $qty,
                'description'  => $description,
            ]);

            $this->recalculateTotals($order);
            $this->audit->record('order.item_added', 'sales', $order, [], [
                'item' => $item->product_name.' × '.$qty, 'unit_price' => $item->unit_price,
            ]);
        });
    }

    public function removeItem(OrderItem $item, $actor): void
    {
        $order = $item->order;
        if ($order->status->isFinal() || in_array($order->status, [OrderStatus::Paid, OrderStatus::ContractSigned, OrderStatus::InProject], true)) {
            throw ValidationException::withMessages(['item' => 'حذف قلم در این وضعیت مجاز نیست.']);
        }

        DB::transaction(function () use ($item, $order, $actor) {
            $old = ['item' => $item->product_name.' × '.$item->quantity, 'unit_price' => $item->unit_price];
            $item->delete();
            $this->recalculateTotals($order);
            $this->audit->record('order.item_removed', 'sales', $order, $old, []);
        });
    }

    /** تخفیف مدیریتی روی سفارش — با ممیزی */
    public function applyDiscount(Order $order, int $rialAmount, $actor): void
    {
        if ($order->status->isFinal()) {
            throw ValidationException::withMessages(['discount_amount' => 'سفارش بسته شده است.']);
        }
        if ($rialAmount > $order->total_amount) {
            throw ValidationException::withMessages(['discount_amount' => 'تخفیف نمی‌تواند از مبلغ کل بیشتر باشد.']);
        }

        $original = $order->getOriginal();
        $order->update([
            'discount_amount' => $rialAmount,
            'final_amount'    => $order->total_amount - $rialAmount,
        ]);

        [$old, $new] = AuditService::diff($order, $original);
        if ($old !== []) {
            $this->audit->record('order.discount_applied', 'sales', $order, $old, $new);
        }
    }

    public function recalculateTotals(Order $order): void
    {
        $total = (int) $order->items()->sum('line_total');
        $discount = min($order->discount_amount, $total);
        $order->update(['total_amount' => $total, 'final_amount' => $total - $discount]);
    }

    /** به‌روزرسانی وضعیت سفارش پس از تأیید پرداخت */
    public function refreshAfterPayment(Order $order): void
    {
        if (! in_array($order->status, OrderStatus::payableFrom(), true)) {
            return; // قرارداد امضا/در اجرا/تحویل — تغییر نمی‌کند
        }

        $confirmed = $order->confirmedPaid();
        if ($confirmed <= 0) {
            return;
        }

        $newStatus = $confirmed >= $order->final_amount ? OrderStatus::Paid : OrderStatus::PartiallyPaid;
        if ($newStatus === $order->status) {
            return;
        }

        $from = $order->status;
        $order->update(['status' => $newStatus->value]);
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $newStatus,
            'user_id' => null,
            'note' => 'به‌روزرسانی خودکار پس از تأیید پرداخت',
        ]);
    }
}

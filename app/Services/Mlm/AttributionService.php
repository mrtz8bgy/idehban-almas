<?php

namespace App\Services\Mlm;

use App\Models\Attribution;
use App\Models\Marketer;
use App\Models\Order;
use App\Models\ReferralVisit;
use App\Services\Core\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * انتساب سفارش به بازاریاب — کد خامِ ثبت‌شده در فاز ۳ اینجا مالک‌دار می‌شود.
 * پنجره انتساب (پیش‌فرض ۳۰ روز) با کوکی تنظیم‌شده اعمال می‌شود.
 */
class AttributionService
{
    public function __construct(protected AuditService $audit) {}

    /** ثبت بازدید + نگهداری کد در نشست/کوکی — خروجی: کد مؤثر */
    public function captureRef(Request $request, ?string $forced = null): ?string
    {
        $ref = $forced ?? $request->query('ref');

        if ($ref && preg_match('/^[A-Za-z0-9\-]{3,30}$/', $ref)) {
            $ref = strtoupper($ref);
            $request->session()->put('referral_code', $ref);

            $days = max(1, (int) setting('attribution_window_days', 30));
            Cookie::queue('ref_code', $ref, $days * 1440);

            // ثبت بازدید لینک معرف (فقط کد بازاریاب)
            $marketer = Marketer::where('code', $ref)->first();
            ReferralVisit::create([
                'marketer_id' => $marketer?->id,
                'code'        => $ref,
                'ip_hash'     => $request->ip() ? hash('sha256', $request->ip()) : null,
                'user_agent'  => mb_substr((string) $request->userAgent(), 0, 300),
                'visited_at'  => now(),
            ]);

            return $ref;
        }

        $session = $request->session()->get('referral_code');
        if ($session && preg_match('/^[A-Z0-9\-]{3,30}$/', (string) $session)) {
            return strtoupper((string) $session);
        }

        $cookie = $request->cookie('ref_code');
        if ($cookie && preg_match('/^[A-Za-z0-9\-]{3,30}$/', (string) $cookie)) {
            return strtoupper((string) $cookie);
        }

        return null;
    }

    /** انتساب خودکار سفارش سایت از روی کد خام — داخل تراکنش سفارش */
    public function attributeFromCode(Order $order, ?string $ref, string $source = 'link'): ?Attribution
    {
        if (! $ref) {
            return null;
        }

        $marketer = Marketer::where('code', strtoupper(trim($ref)))->first();
        if (! $marketer) {
            return null; // کد کمپین در OrderService هندل می‌شود
        }

        return $this->attach($order, $marketer, $ref, $source, null);
    }

    /** اتصال انتساب به سفارش */
    public function attach(Order $order, Marketer $marketer, ?string $code, string $source, $actor): Attribution
    {
        $attribution = Attribution::updateOrCreate(
            ['order_id' => $order->id],
            [
                'marketer_id' => $marketer->id,
                'code'        => $code,
                'source'      => $source,
                'status'      => 'attributed',
                'created_by'  => $actor?->id,
            ]
        );

        $order->update(['attribution_id' => $attribution->id, 'marketer_user_id' => $marketer->user_id]);

        $this->audit->record('attribution.created', 'mlm', $attribution, [], [
            'order'    => $order->code,
            'marketer' => $marketer->code,
            'source'   => $source,
        ]);

        return $attribution;
    }

    /** انتساب/اصلاح دستی توسط مدیر بازاریابی — با ممیزی */
    public function manualAttribute(Order $order, Marketer $marketer, $actor): Attribution
    {
        $existing = Attribution::where('order_id', $order->id)->first();
        $old = $existing ? ['marketer' => $existing->marketer?->code, 'source' => $existing->source] : [];

        $attribution = $this->attach($order, $marketer, $marketer->code, 'manual', $actor);

        $this->audit->record('attribution.overridden', 'mlm', $attribution, $old, [
            'marketer' => $marketer->code, 'by' => $actor->fullname,
        ]);

        return $attribution;
    }

    /** تأیید انتساب پس از اولین پرداخت قطعی */
    public function markConfirmed(Attribution $attribution): void
    {
        if ($attribution->status !== 'attributed') {
            return;
        }

        $attribution->update(['status' => 'confirmed', 'confirmed_at' => now()]);
        $this->audit->record('attribution.confirmed', 'mlm', $attribution,
            ['status' => 'attributed'], ['status' => 'confirmed']);
    }

    /** باطل‌سازی انتساب در لغو سفارش */
    public function voidForOrder(Order $order): void
    {
        $attribution = Attribution::where('order_id', $order->id)->first();
        if ($attribution && in_array($attribution->status, ['attributed', 'confirmed'], true)) {
            $attribution->update(['status' => 'void']);
            $this->audit->record('attribution.voided', 'mlm', $attribution,
                ['status' => $attribution->getOriginal('status')], ['status' => 'void']);
        }
    }
}

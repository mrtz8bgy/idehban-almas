<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Attribution;
use App\Models\Commission;
use App\Models\Marketer;
use App\Models\ReferralVisit;
use App\Models\WalletTransaction;
use App\Models\WithdrawalRequest;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * پنل بازاریاب — لینک و QR اختصاصی، بازدیدها، پورسانت‌ها، کیف پول و برداشت
 * همه صفحات فقط داده خودِ بازاریاب (محدوده افقی).
 */
class MarketerLinkController extends Controller
{
    /** صفحه لینک‌های من + QR */
    public function links(Request $request): View
    {
        $marketer = $this->myMarketer($request);

        $refUrl = url('/').'/?ref='.$marketer->code;

        $qrSvg = $this->qrSvg($refUrl);

        // آمار بازدید و تبدیل خود بازاریاب
        $visits = ReferralVisit::where('marketer_id', $marketer->id)->count();
        $attributed = Attribution::where('marketer_id', $marketer->id)->count();
        $confirmed = Attribution::where('marketer_id', $marketer->id)->where('status', 'confirmed')->count();

        return view('admin.marketer.links', [
            'marketer'  => $marketer,
            'refUrl'    => $refUrl,
            'qrSvg'     => $qrSvg,
            'visitCount' => $visits,
            'attributedCount' => $attributed,
            'confirmedCount' => $confirmed,
        ]);
    }

    /** بازدیدهای من */
    public function visits(Request $request): View
    {
        $marketer = $this->myMarketer($request);

        $visits = ReferralVisit::where('marketer_id', $marketer->id)
            ->orderByDesc('visited_at')
            ->paginate(30);

        return view('admin.marketer.visits', ['marketer' => $marketer, 'visits' => $visits]);
    }

    /** پورسانت‌های من + نمودار ۶ ماه */
    public function commissions(Request $request): View
    {
        $user = $request->user();
        $marketer = $this->myMarketer($request);

        $query = Commission::query()->with(['order:id,code', 'customer:id,code,display_name', 'rule'])->where('marketer_id', $marketer->id);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $monthly = Commission::where('marketer_id', $marketer->id)
            ->whereIn('status', [CommissionStatus::Payable->value, CommissionStatus::Paid->value])
            ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->get()
            ->groupBy(fn ($c) => $c->created_at->format('Y-m'));

        $chart = collect();
        for ($i = 5; $i >= 0; $i--) {
            $key = now()->subMonths($i)->startOfMonth()->format('Y-m');
            $chart->push([
                'label' => 'ماه '.j_date(now()->subMonths($i)->startOfMonth(), 'n'),
                'value' => (int) round(($monthly[$key] ?? collect())->sum('amount') / 10), // تومان
            ]);
        }

        $totals = [
            'pending'  => (int) Commission::where('marketer_id', $marketer->id)->where('status', CommissionStatus::Pending->value)->sum('amount'),
            'approved' => (int) Commission::where('marketer_id', $marketer->id)->where('status', CommissionStatus::Approved->value)->sum('amount'),
            'payable'  => (int) Commission::where('marketer_id', $marketer->id)->where('status', CommissionStatus::Payable->value)->sum('amount'),
            'paid'     => (int) Commission::where('marketer_id', $marketer->id)->where('status', CommissionStatus::Paid->value)->sum('amount'),
        ];

        return view('admin.marketer.commissions', [
            'marketer' => $marketer,
            'commissions' => $query->orderByDesc('id')->paginate(25)->withQueryString(),
            'chart'    => $chart,
            'totals'   => $totals,
            'filters'  => ['status' => $status],
        ]);
    }

    /** کیف پول من + دفتر تراکنش */
    public function wallet(Request $request): View
    {
        $user = $request->user();
        $wallet = app(\App\Services\Sales\WalletService::class)->ensureWallet($user);

        $transactions = WalletTransaction::where('wallet_id', $wallet->id)->orderByDesc('id')->paginate(30);

        return view('admin.marketer.wallet', ['wallet' => $wallet, 'transactions' => $transactions]);
    }

    protected function myMarketer(Request $request): Marketer
    {
        $marketer = Marketer::where('user_id', $request->user()->id)->first();

        abort_if(! $marketer, 403, 'پروفایل بازاریاب برای حساب شما تعریف نشده است.');

        return $marketer;
    }

    /** تولید QR به‌صورت SVG — پکیج bacon/bacon-qr-code */
    protected function qrSvg(string $url, int $size = 200): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($url);
    }
}

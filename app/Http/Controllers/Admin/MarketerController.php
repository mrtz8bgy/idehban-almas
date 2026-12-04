<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribution;
use App\Models\Commission;
use App\Models\Marketer;
use App\Models\ReferralVisit;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketerController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $query = Marketer::query()->with(['user', 'parent.user']);

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->where('code', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u
                    ->where('fullname', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%")));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $marketers = $query->orderByDesc('id')->paginate(25)->withQueryString();

        // آمار هر بازاریاب در یک کوئری جمعی
        $directCounts = Marketer::query()->selectRaw('parent_marketer_id, count(*) as total')->groupBy('parent_marketer_id')->pluck('total', 'parent_marketer_id');
        $commissionSums = Commission::query()->selectRaw('marketer_id, sum(amount) as total')->groupBy('marketer_id')->pluck('total', 'marketer_id');

        return view('admin.marketers.index', [
            'marketers'     => $marketers,
            'directCounts'  => $directCounts,
            'commissionSums' => $commissionSums,
            'filters'       => ['q' => $q, 'status' => $status],
        ]);
    }

    public function show(Request $request, Marketer $marketer): View
    {
        $marketer->load(['user', 'parent.user', 'children.user']);

        $stats = [
            'visits'       => ReferralVisit::where('marketer_id', $marketer->id)->count(),
            'attributed'   => Attribution::where('marketer_id', $marketer->id)->count(),
            'confirmed'    => Attribution::where('marketer_id', $marketer->id)->where('status', 'confirmed')->count(),
            'commissionTotal' => (int) Commission::where('marketer_id', $marketer->id)->sum('amount'),
        ];

        $commissions = Commission::where('marketer_id', $marketer->id)
            ->with(['order:id,code', 'customer:id,code,display_name'])
            ->orderByDesc('id')->take(10)->get();

        return view('admin.marketers.show', [
            'marketer' => $marketer,
            'stats'    => $stats,
            'commissions' => $commissions,
        ]);
    }
}

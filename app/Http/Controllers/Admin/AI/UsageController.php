<?php

namespace App\Http\Controllers\Admin\AI;

use App\AI\Services\AiSettings;
use App\AI\Services\UsageService;
use App\Http\Controllers\Controller;
use App\Models\Ai\AiUsageLog;
use App\Services\Core\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** مصرف و هزینه — همه مبالغ «برآوردی» بر اساس نرخ ثبت‌شده توسط مدیر هستند؛ مرجع قطعی، صورت‌حساب Provider است */
class UsageController extends Controller
{
    public function index(Request $request, UsageService $usage, AiSettings $settings): View
    {
        $from = $request->query('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfMonth();
        $to = $request->query('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfDay();
        $base = AiUsageLog::whereBetween('created_at', [$from, $to]);

        $summary = (clone $base)->selectRaw('count(*) requests, coalesce(sum(input_tokens),0) input, coalesce(sum(output_tokens),0) output, coalesce(sum(total_tokens),0) total, sum(case when status = ? then 1 else 0 end) errors', ['error'])->first();

        return view('admin.ai.usage.index', [
            'from'      => $from,
            'to'        => $to,
            'summary'   => $summary,
            'costs'     => (clone $base)->whereNotNull('estimated_cost')->selectRaw('currency, sum(estimated_cost) c')->groupBy('currency')->pluck('c', 'currency'),
            'unrated'   => (clone $base)->where('status', 'success')->whereNull('estimated_cost')->count(),
            'byPurpose' => (clone $base)->selectRaw('purpose, count(*) n, sum(total_tokens) t, sum(estimated_cost) c')->groupBy('purpose')->get(),
            'byModel'   => (clone $base)->selectRaw('model_name, count(*) n, sum(input_tokens) i, sum(output_tokens) o, sum(estimated_cost) c, max(currency) cur')->groupBy('model_name')->orderByDesc('n')->get(),
            'byUser'    => (clone $base)->whereNotNull('user_id')->with('user:id,fullname')->selectRaw('user_id, count(*) n, sum(total_tokens) t, sum(estimated_cost) c')->groupBy('user_id')->orderByDesc('t')->take(10)->get(),
            'errorCodes' => (clone $base)->where('status', 'error')->selectRaw('error_code, count(*) n')->groupBy('error_code')->pluck('n', 'error_code'),
            'logs'      => (clone $base)->with('user:id,fullname')->latest('id')->paginate(30)->withQueryString(),
            'monthCost' => $usage->monthCost(),
            'budget'    => $usage->budget(),
            'currency'  => $settings->get('usage.currency', 'USD'),
            'alertPct'  => (int) $settings->get('usage.alert_percent', 80),
            'hardStop'  => (bool) $settings->get('usage.hard_stop', true),
        ]);
    }

    public function updateBudget(Request $request, AiSettings $settings, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'currency'       => ['required', 'string', 'size:3'],
            'monthly_budget' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'alert_percent'  => ['required', 'integer', 'min:10', 'max:100'],
            'hard_stop'      => ['required', 'boolean'],
        ]);
        $old = ['currency' => $settings->get('usage.currency'), 'budget' => $settings->get('usage.monthly_budget'), 'alert' => $settings->get('usage.alert_percent'), 'hard_stop' => $settings->get('usage.hard_stop')];
        $settings->set([
            'usage.currency'       => strtoupper($data['currency']),
            'usage.monthly_budget' => $data['monthly_budget'] !== null ? (float) $data['monthly_budget'] : null,
            'usage.alert_percent'  => (int) $data['alert_percent'],
            'usage.hard_stop'      => (bool) $data['hard_stop'],
        ], $request->user()->id);
        $audit->record('ai.budget.updated', 'ai', null, $old, $data);

        return back()->with('success', 'سقف مصرف و هشدار ذخیره شد.');
    }
}

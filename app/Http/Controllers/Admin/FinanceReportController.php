<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\FinancialTransaction;
use App\Services\Finance\FinanceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\Jalalian;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/*
| گزارش مالی ماهانه/سالانه + خروجی CSV — فاز ۷ (M09)
| سود قرارداد تفکیکی: قرارداد/وصولی/هزینه/پورسانت (docs/05 §۹).
| خروجی CSV با مجوز finance.report.export — append-only پس هیچ رکورد حذف‌شده‌ای نمایش داده نمی‌شود.
*/
class FinanceReportController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected FinanceService $finance) {}

    public function reports(Request $request): View
    {
        $jYear = (int) to_en_digits($request->query('year', Jalalian::fromDateTime(now())->format('Y')));
        $jMonth = $request->filled('month') ? (int) to_en_digits($request->query('month')) : null;

        if ($jMonth) {
            [$from, $to] = FinanceService::jalaliRange($jYear, $jMonth);
        } else {
            [$from, $to] = FinanceService::jalaliRange($jYear);
        }

        $summary = $this->finance->ledgerSummary($from, $to);

        // نمودار ماهانه سال — همیشه محاسبه می‌شود (در نمای ماهی برای مقایسه نمایش داده نمی‌شود)
        $monthRows = [];
        foreach (FinanceService::jalaliMonths($jYear) as $m) {
            $s = $this->finance->ledgerSummary($m['from'], $m['to']);
            $monthRows[] = ['month' => $m['month'], 'label' => $m['label'], 'income' => $s['income'], 'expense' => $s['expense'], 'net' => $s['net']];
        }

        // سود تفکیکی قراردادها — فقط قراردادهای دارای مانده/تراکنش در بازه
        $contracts = Contract::query()
            ->with('customer')
            ->where(fn ($q) => $q
                ->whereHas('payments', fn ($p) => $p->whereBetween('paid_at', [$from, $to->copy()->endOfDay()]))
                ->orWhereBetween('created_at', [$from, $to->copy()->endOfDay()]))
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn ($c) => ['contract' => $c, 'profit' => $this->finance->contractProfit($c)]);

        return view('admin.finance.reports', [
            'jYear'     => $jYear,
            'jMonth'    => $jMonth,
            'summary'   => $summary,
            'monthRows' => $monthRows,
            'contracts' => $contracts,
            'from'      => $from,
            'to'        => $to,
        ]);
    }

    /** معیار پذیرش ۴ — CSV فقط با مجوز export؛ append-only (بدون رکورد حذف‌شده) */
    public function export(Request $request): StreamedResponse
    {
        $jYear = (int) to_en_digits($request->query('year', Jalalian::fromDateTime(now())->format('Y')));
        $jMonth = $request->filled('month') ? (int) to_en_digits($request->query('month')) : null;
        [$from, $to] = $jMonth ? FinanceService::jalaliRange($jYear, $jMonth) : FinanceService::jalaliRange($jYear);

        $rows = FinancialTransaction::query()
            ->between($from, $to->copy()->endOfDay())
            ->with('category')
            ->orderBy('occurred_at')
            ->get()
            ->map(fn ($t) => [
                $t->type === 'income' ? 'درآمد' : 'هزینه',
                $t->title,
                $t->category?->title ?? '—',
                $t->amount,
                $t->ref_type ?? 'manual',
                $t->occurred_at->format('Y-m-d H:i'),
            ]);

        $name = 'financial-report-'.$jYear.($jMonth ? '-'.$jMonth : '').'.csv';

        return FinanceService::csvResponse($name, ['نوع', 'عنوان', 'دسته', 'مبلغ (ریال)', 'منبع', 'تاریخ'], $rows->all());
    }
}

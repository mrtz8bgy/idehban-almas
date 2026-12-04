<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FinancialType;
use App\Http\Controllers\Controller;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Services\Finance\FinanceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/*
| دفتر کل تجمیعی — فاز ۷ (M09)
| نمایش همه تراکنش‌های درآمد/هزینه (خودکار از منابع + دستی)؛
| ثبت دستی؛ ویرایش متادیتای رکورد دستی؛ **هیچ حذفی وجود ندارد (append-only)**.
*/
class FinanceTransactionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected FinanceService $finance) {}

    public function index(Request $request): View
    {
        $query = FinancialTransaction::query()->with(['category', 'creator'])->latest('occurred_at')->latest('id');

        $type = $request->query('type');
        if ($type && in_array($type, [FinancialType::Income->value, FinancialType::Expense->value], true)) {
            $query->where('type', $type);
        }

        if ($categoryId = $request->query('category')) {
            $query->where('category_id', (int) $categoryId);
        }

        if ($ref = $request->query('ref')) {
            if ($ref === 'manual') {
                $query->whereNull('ref_type');
            } else {
                $query->where('ref_type', $ref);
            }
        }

        $from = to_en_digits((string) $request->query('from', ''));
        $to = to_en_digits((string) $request->query('to', ''));
        if ($from && $to) {
            $query->whereBetween('occurred_at', [$from.' 00:00:00', $to.' 23:59:59']);
        }

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%"));
        }

        $summary = $this->finance->ledgerSummary(
            $from ?: now()->startOfYear()->subYear(), // پیش‌فرض: از ابتدای سال میلادی گذشته تا امروز
            $to ?: now(),
        );

        return view('admin.finance.transactions', [
            'transactions' => $query->paginate(25)->withQueryString(),
            'categories'   => FinancialCategory::orderBy('title')->get(),
            'types'        => FinancialType::cases(),
            'summary'      => $summary,
            'filters'      => ['q' => $q, 'type' => $type, 'category' => $categoryId, 'ref' => $ref, 'from' => $from, 'to' => $to],
        ]);
    }

    /** ثبت دستی درآمد/هزینه عمومی — ref_type=null */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type'        => ['required', Rule::in(array_column(FinancialType::cases(), 'value'))],
            'category_id' => ['nullable', 'integer', 'exists:financial_categories,id'],
            'amount'      => ['required', 'numeric', 'min:1'],
            'title'       => ['required', 'string', 'max:200'],
            'occurred_at' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $this->finance->recordManualTransaction(
            FinancialType::from($data['type']),
            $data['category_id'] ?? null,
            toman_to_rial($data['amount']),
            $data['title'],
            \Carbon\Carbon::parse($data['occurred_at']),
            $data['description'] ?? null,
            $request->user(),
        );

        return back()->with('success', 'تراکنش دستی ثبت شد.');
    }

    /** ویرایش متادیتای رکورد دستی — مبلغ و نوع تغییرناپذیرند */
    public function update(Request $request, FinancialTransaction $transaction): RedirectResponse
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer', 'exists:financial_categories,id'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $this->finance->updateManualTransaction(
            $transaction,
            $data['title'],
            $data['category_id'] ?? null,
            $data['description'] ?? null,
            $request->user(),
        );

        return back()->with('success', 'تراکنش به‌روزرسانی شد.');
    }
}

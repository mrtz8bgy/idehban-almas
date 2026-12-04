<?php

namespace App\Services\Finance;

use App\Enums\FinancialType;
use App\Models\Contract;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Payment;
use App\Models\ProjectCost;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\Jalalian;

/*
| سرویس مالی عمومی (M09) — docs/05 §۹:
|   سود قرارداد = وصولی (پرداخت confirmed) − هزینه مستقیم تأییدشده − پورسانت‌های نهایی
| دفتر کل تجمیعی: تراکنش‌ها از منابع اصلی تولید می‌شوند (idempotent) یا دستی ثبت می‌شوند؛
| هیچ رکورد مالی حذف نمی‌شود (append-only — معیار پذیرش ۶).
*/
class FinanceService
{
    /** دسته پیش‌فرض هر منبع — در Seeder ساخته می‌شوند */
    public const SOURCE_CATEGORY_KEYS = [
        'payment'      => 'وصولی فروش و قرارداد',
        'project_cost' => 'هزینه پروژه',
        'payout'       => 'پرداخت پورسانت به بازاریاب',
    ];

    /** شناسه دسته پیش‌فرض منبع (null اگر Seeder اجرا نشده باشد) — کوئری سبک، بدون کش بین تست‌ها */
    public function defaultCategoryId(string $sourceKey): ?int
    {
        $title = self::SOURCE_CATEGORY_KEYS[$sourceKey] ?? null;
        if (! $title) {
            return null;
        }

        return FinancialCategory::query()->where('title', $title)->value('id');
    }

    public function __construct(private AuditService $audit)
    {
    }

    /* ================= دسته‌های مالی ================= */

    public function createCategory(?int $parentId, string $title, FinancialType $type, bool $isActive = true): FinancialCategory
    {
        if ($parentId) {
            $parent = FinancialCategory::findOrFail($parentId);
            if ($parent->type !== $type) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'parent_id' => 'دسته والد باید از همان نوع (درآمد/هزینه) باشد.',
                ]);
            }
        }

        $category = FinancialCategory::create([
            'parent_id' => $parentId,
            'title'     => $title,
            'type'      => $type,
            'is_active' => $isActive,
        ]);

        $this->audit->record('finance.category.created', 'finance', $category, [], $category->only(['title', 'type']));

        return $category;
    }

    public function updateCategory(FinancialCategory $category, string $title, ?int $parentId, bool $isActive): FinancialCategory
    {
        $old = $category->only(['title', 'parent_id', 'is_active']);

        if ($parentId === $category->id || ($parentId && FinancialCategory::find($parentId)?->type !== $category->type)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'parent_id' => 'دسته والد نامعتبر است.',
            ]);
        }

        $category->update(['title' => $title, 'parent_id' => $parentId, 'is_active' => $isActive]);

        $this->audit->record('finance.category.updated', 'finance', $category, $old, $category->only(['title', 'parent_id', 'is_active']));

        return $category;
    }

    /** حذف دسته فقط وقتی استفاده نشده (اعمال restrict روی تراکنش/هزینه/فرزند) */
    public function deleteCategory(FinancialCategory $category): void
    {
        if ($category->children()->exists() || $category->transactions()->exists() || $category->costs()->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'category' => 'دسته استفاده‌شده حذف نمی‌شود؛ آن را غیرفعال کنید.',
            ]);
        }

        $old = $category->only(['title', 'type']);
        $category->delete();
        $this->audit->record('finance.category.deleted', 'finance', $category, $old, []);
    }

    /* ================= دفتر کل ================= */

    /**
     * تولید idempotent تراکنش از منبع مالی (payment|project_cost|payout).
     * UNIQUE(ref_type, ref_id) تولید تکراری را در سطح DB هم می‌بندد.
     */
    public function ensureSourceTransaction(
        string $refType,
        int $refId,
        FinancialType $type,
        int $amount,
        string $title,
        \DateTimeInterface $occurredAt,
        ?int $categoryId = null,
        ?string $description = null,
        $actor = null,
    ): FinancialTransaction {
        return DB::transaction(function () use ($refType, $refId, $type, $amount, $title, $occurredAt, $categoryId, $description, $actor) {
            $existing = FinancialTransaction::where('ref_type', $refType)->where('ref_id', $refId)->first();
            if ($existing) {
                return $existing;
            }

            $tx = FinancialTransaction::create([
                'type'        => $type,
                'category_id' => $categoryId,
                'amount'      => $amount,
                'occurred_at' => $occurredAt,
                'ref_type'    => $refType,
                'ref_id'      => $refId,
                'title'       => $title,
                'description' => $description,
                'created_by'  => $actor?->id,
            ]);

            $this->audit->record("finance.transaction.{$refType}", 'finance', $tx, [], [
                'type' => $type->value, 'amount' => $amount, 'ref' => "{$refType}#{$refId}",
            ]);

            return $tx;
        });
    }

    /** ثبت دستی (ref_type = null) — درآمد یا هزینه عمومی */
    public function recordManualTransaction(FinancialType $type, ?int $categoryId, int $amount, string $title, \DateTimeInterface $occurredAt, ?string $description, $actor): FinancialTransaction
    {
        if ($amount <= 0) {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'مبلغ باید مثبت باشد.']);
        }

        return DB::transaction(function () use ($type, $categoryId, $amount, $title, $occurredAt, $description, $actor) {
            $tx = FinancialTransaction::create([
                'type'        => $type,
                'category_id' => $categoryId,
                'amount'      => $amount,
                'occurred_at' => $occurredAt,
                'ref_type'    => null,
                'ref_id'      => null,
                'title'       => $title,
                'description' => $description,
                'created_by'  => $actor?->id,
            ]);

            $this->audit->record('finance.transaction.manual', 'finance', $tx, [], [
                'type' => $type->value, 'amount' => $amount, 'title' => $title,
            ]);

            return $tx;
        });
    }

    /** ویرایش متادیتای رکورد دستی — مبلغ هرگز تغییر نمی‌کند (ledger ثابت) */
    public function updateManualTransaction(FinancialTransaction $tx, string $title, ?int $categoryId, ?string $description, $actor): FinancialTransaction
    {
        if ($tx->ref_type !== null) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'tx' => 'تراکنش خودکارِ منبع‌دار قابل ویرایش نیست.',
            ]);
        }

        $old = $tx->only(['title', 'category_id', 'description']);
        $tx->update(['title' => $title, 'category_id' => $categoryId, 'description' => $description]);
        $this->audit->record('finance.transaction.updated', 'finance', $tx, $old, $tx->only(['title', 'category_id', 'description']));

        return $tx;
    }

    /* ================= گزارش‌ها ================= */

    /** خلاصه دفتر کل در بازه + تفکیک دسته‌ای */
    public function ledgerSummary($from, $to): array
    {
        $rows = FinancialTransaction::query()
            ->between($from, $to->copy()->endOfDay())
            ->selectRaw("type, category_id, SUM(amount) AS total, COUNT(*) AS cnt")
            ->groupBy('type', 'category_id')
            ->with('category')
            ->get();

        $income = (int) $rows->where('type', FinancialType::Income->value)->sum('total');
        $expense = (int) $rows->where('type', FinancialType::Expense->value)->sum('total');

        $byCategory = $rows->map(fn ($r) => [
            'type'     => $r->type,
            'title'    => $r->category?->title ?? 'بدون دسته',
            'total'    => (int) $r->total,
            'count'    => (int) $r->cnt,
        ])->sortByDesc('total')->values();

        return [
            'income'     => $income,
            'expense'    => $expense,
            'net'        => $income - $expense,
            'byCategory' => $byCategory,
            'count'      => (int) $rows->sum('cnt'),
        ];
    }

    /** تبدیل سال/ماه شمسی به بازه میلادی — با CalendarUtils (fromFormat با ماه تک‌رقمی پایدار نیست) */
    public static function jalaliRange(int $jYear, ?int $jMonth = null): array
    {
        if ($jMonth) {
            [$gy, $gm, $gd] = \Morilog\Jalali\CalendarUtils::toGregorian($jYear, $jMonth, 1);
            $start = \Carbon\Carbon::create($gy, $gm, $gd, 0, 0, 0);
            $end = self::monthEndFrom($jYear, $jMonth);
        } else {
            [$gy, $gm, $gd] = \Morilog\Jalali\CalendarUtils::toGregorian($jYear, 1, 1);
            $start = \Carbon\Carbon::create($gy, $gm, $gd, 0, 0, 0);
            [$ny, $nm, $nd] = \Morilog\Jalali\CalendarUtils::toGregorian($jYear + 1, 1, 1);
            $end = \Carbon\Carbon::create($ny, $nm, $nd, 0, 0, 0)->subSecond();
        }

        return [$start, $end];
    }

    /** پایان ماه شمسی = ابتدای ماه بعد − ۱ ثانیه (طول ماه‌های شمسی ۲۹–۳۱ روز) */
    protected static function monthEndFrom(int $jYear, int $jMonth): \Carbon\Carbon
    {
        if ($jMonth < 12) {
            [$gy, $gm, $gd] = \Morilog\Jalali\CalendarUtils::toGregorian($jYear, $jMonth + 1, 1);
        } else {
            [$gy, $gm, $gd] = \Morilog\Jalali\CalendarUtils::toGregorian($jYear + 1, 1, 1);
        }

        return \Carbon\Carbon::create($gy, $gm, $gd, 0, 0, 0)->subSecond();
    }

    /** ۱۲ ماه سال شمسی — برای نمودار سالانه */
    public static function jalaliMonths(int $jYear): array
    {
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            [$from, $to] = self::jalaliRange($jYear, $m);
            $months[] = [
                'month'    => $m,
                'label'    => Jalalian::fromCarbon($from)->format('F'),
                'from'     => $from,
                'to'       => $to,
            ];
        }

        return $months;
    }

    /**
     * سود تفکیکی قرارداد (docs/05 §۹ — معیار پذیرش ۱ و ۲):
     *   profit = وصولی − هزینه مستقیم تأییدشده − پورسانت‌های نهایی
     * پورسانت نهایی = هر وضعیت به‌جز pending و returned (ثبت‌شده/قطعی).
     * جمع اجزا همیشه = سود نهایی (تست عددی).
     */
    public function contractProfit(Contract $contract): array
    {
        $received = (int) Payment::query()
            ->where('contract_id', $contract->id)
            ->where('status', 'confirmed')
            ->sum('amount');

        $directCosts = (int) ProjectCost::query()
            ->where('cost_type', 'direct')
            ->whereNotNull('approved_by')
            ->where(function ($q) use ($contract) {
                $q->where('contract_id', $contract->id)
                    ->orWhereHas('project', fn ($p) => $p->where('contract_id', $contract->id));
            })
            ->sum('amount');

        $commissions = (int) \App\Models\Commission::query()
            ->whereHas('payment', fn ($q) => $q->where('contract_id', $contract->id))
            ->whereNotIn('status', ['pending', 'returned'])
            ->sum('amount');

        $profit = $received - $directCosts - $commissions;

        return [
            'contract_total' => (int) $contract->total_amount,
            'received'       => $received,
            'direct_costs'   => $directCosts,
            'commissions'    => $commissions,
            'profit'         => $profit,
            'remaining'      => (int) $contract->total_amount - $received,
        ];
    }

    /* ================= CSV (معیار پذیرش ۴) ================= */

    /** استریم CSV با BOM برای اکسل فارسی — بدون کتابخانه خارجی */
    public static function csvResponse(string $filename, array $headers, $rows): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => (string) $v, $row));
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}

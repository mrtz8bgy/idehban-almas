<?php

namespace App\Services\Finance;

use App\Enums\CostType;
use App\Enums\FinancialType;
use App\Models\FinancialCategory;
use App\Models\ProjectCost;
use App\Models\Project;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/*
| هزینه پروژه/قرارداد (سند ۰۳ دامنه H):
| ثبت → تأیید مدیر مالی/مدیر پروژه (approved_by) → ورود خودکار به دفتر کل.
| پس از تأیید، هزینه تغییرناپذیر است (حذف/ویرایش مسدود) — append-only.
| هزینه مستقیمِ تأییدشده، ورودی «سود قابل تقسیم» پورسانت است.
*/
class ProjectCostService
{
    public function __construct(
        private AuditService $audit,
        private FinanceService $finance,
    ) {
    }

    public function create(array $data, $actor): ProjectCost
    {
        return DB::transaction(function () use ($data, $actor) {
            $category = FinancialCategory::findOrFail($data['category_id']);
            if ($category->type !== FinancialType::Expense || ! $category->is_active) {
                throw ValidationException::withMessages([
                    'category_id' => 'دسته هزینه باید از نوع «هزینه» و فعال باشد.',
                ]);
            }

            $project = isset($data['project_id']) ? Project::findOrFail($data['project_id']) : null;

            $cost = ProjectCost::create([
                'project_id'            => $data['project_id'] ?? null,
                'contract_id'           => $data['contract_id'] ?? $project?->contract_id,
                'order_id'              => $data['order_id'] ?? null,
                'category_id'           => $category->id,
                'title'                 => $data['title'],
                'amount'                => (int) $data['amount'],
                'spent_at'              => $data['spent_at'],
                'cost_type'             => $data['cost_type'] ?? CostType::Direct->value,
                'billable_to_customer'  => (bool) ($data['billable_to_customer'] ?? false),
                'created_by'            => $actor?->id,
            ]);

            $this->audit->record('cost.created', 'finance', $cost, [], $cost->only(['title', 'amount', 'cost_type']));

            return $cost;
        });
    }

    /** ویرایش فقط پیش از تأیید؛ پس از تأیید رکورد قطعی است */
    public function update(ProjectCost $cost, array $data, $actor): ProjectCost
    {
        if ($cost->isApproved()) {
            throw ValidationException::withMessages(['cost' => 'هزینه تأییدشده قابل ویرایش نیست.']);
        }

        return DB::transaction(function () use ($cost, $data, $actor) {
            $old = $cost->only(['title', 'amount', 'spent_at', 'cost_type', 'category_id', 'billable_to_customer']);

            if (isset($data['category_id'])) {
                $category = FinancialCategory::findOrFail($data['category_id']);
                if ($category->type !== FinancialType::Expense || ! $category->is_active) {
                    throw ValidationException::withMessages(['category_id' => 'دسته هزینه نامعتبر است.']);
                }
                $data['category_id'] = $category->id;
            }

            $cost->update($data);

            $this->audit->record('cost.updated', 'finance', $cost, $old, $cost->only(['title', 'amount', 'spent_at', 'cost_type', 'category_id', 'billable_to_customer']));

            return $cost;
        });
    }

    /** تأیید → ثبت در دفتر کل به‌صورت خودکار و idempotent */
    public function approve(ProjectCost $cost, $actor): ProjectCost
    {
        if ($cost->isApproved()) {
            throw ValidationException::withMessages(['cost' => 'این هزینه قبلاً تأیید شده است.']);
        }

        return DB::transaction(function () use ($cost, $actor) {
            $cost->update(['approved_by' => $actor->id]);

            $this->finance->ensureSourceTransaction(
                'project_cost',
                $cost->id,
                FinancialType::Expense,
                (int) $cost->amount,
                $cost->title,
                \Carbon\Carbon::parse($cost->spent_at)->startOfDay(),
                $cost->category_id,
                $cost->cost_type === CostType::Direct->value ? 'هزینه مستقیم تأییدشده' : 'هزینه عمومی',
                $actor,
            );

            $this->audit->record('cost.approved', 'finance', $cost, ['approved_by' => null], ['approved_by' => $actor->fullname]);

            return $cost->fresh();
        });
    }

    /** حذف فقط پیش از تأیید (رکورد مالی تأییدشده هرگز حذف نمی‌شود) */
    public function delete(ProjectCost $cost, $actor): void
    {
        if ($cost->isApproved()) {
            throw ValidationException::withMessages(['cost' => 'هزینه تأییدشده حذف نمی‌شود (رکورد مالی قطعی است).']);
        }

        DB::transaction(function () use ($cost, $actor) {
            $old = $cost->only(['title', 'amount']);
            $cost->delete();
            $this->audit->record('cost.deleted', 'finance', $cost, $old, []);
        });
    }
}

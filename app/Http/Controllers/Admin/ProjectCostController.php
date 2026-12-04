<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CostType;
use App\Http\Controllers\Controller;
use App\Models\FinancialCategory;
use App\Models\Project;
use App\Models\ProjectCost;
use App\Services\Finance\ProjectCostService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/*
| هزینه‌های پروژه/قرارداد — فاز ۷ (M09)
| دسترسی: مدیر مالی/مدیر کل دید کامل؛ مدیر فنی فقط هزینه پروژه‌های خودش (خوشه پروژه — docs/04).
| گردش: ثبت (create) → تأیید مالی (approve → ورود خودکار به دفتر کل) — پس از تأیید قطعی.
*/
class ProjectCostController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected ProjectCostService $costs) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $fullAccess = $user->can('finance.report.view'); // مالی/مدیر کل

        $query = ProjectCost::query()->with(['category', 'project', 'contract', 'approver'])->latest('spent_at');

        if (! $fullAccess) {
            // خوشه پروژه: فقط پروژه‌هایی که کاربر مدیر یا عضو آن است
            $query->where(function ($w) use ($user) {
                $w->whereHas('project', fn ($p) => $p
                    ->where('manager_id', $user->id)
                    ->orWhereHas('members', fn ($m) => $m->where('project_members.user_id', $user->id)));
            });
        }

        if ($projectId = $request->query('project')) {
            $query->where('project_id', (int) $projectId);
        }

        if ($costType = $request->query('cost_type')) {
            $query->where('cost_type', $costType);
        }

        $state = $request->query('state'); // approved | pending
        if ($state === 'approved') {
            $query->whereNotNull('approved_by');
        } elseif ($state === 'pending') {
            $query->whereNull('approved_by');
        }

        $projects = Project::query()
            ->when(! $fullAccess, fn ($q) => $q
                ->where('manager_id', $user->id)
                ->orWhereHas('members', fn ($m) => $m->where('project_members.user_id', $user->id)))
            ->orderBy('code')
            ->get(['id', 'code', 'title']);

        return view('admin.costs.index', [
            'costs'        => $query->paginate(25)->withQueryString(),
            'projects'     => $projects,
            'costTypes'    => CostType::cases(),
            'filters'      => ['project' => $projectId, 'cost_type' => $costType, 'state' => $state],
            'fullAccess'   => $fullAccess,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->costs->create($data, $request->user());

        return back()->with('success', 'هزینه ثبت شد و در انتظار تأیید مالی است.');
    }

    public function update(Request $request, ProjectCost $cost): RedirectResponse
    {
        $this->costs->update($cost, $this->validated($request, $cost), $request->user());

        return back()->with('success', 'هزینه به‌روزرسانی شد.');
    }

    public function approve(Request $request, ProjectCost $cost): RedirectResponse
    {
        $this->costs->approve($cost, $request->user());

        return back()->with('success', 'هزینه تأیید و به دفتر کل منتقل شد.');
    }

    public function destroy(Request $request, ProjectCost $cost): RedirectResponse
    {
        $this->costs->delete($cost, $request->user());

        return back()->with('success', 'هزینه حذف شد.');
    }

    private function validated(Request $request, ?ProjectCost $existing = null): array
    {
        $data = $request->validate([
            'project_id'            => ['nullable', 'integer', 'exists:projects,id'],
            'contract_id'           => ['nullable', 'integer', 'exists:contracts,id'],
            'category_id'           => ['required', 'integer', 'exists:financial_categories,id'],
            'title'                 => ['required', 'string', 'max:200'],
            'amount'                => ['required', 'numeric', 'min:1'],
            'spent_at'              => ['required', 'date'],
            'cost_type'             => ['required', Rule::in(array_column(CostType::cases(), 'value'))],
            'billable_to_customer'  => ['nullable', 'boolean'],
        ]);

        $data['amount'] = toman_to_rial($data['amount']);
        $data['billable_to_customer'] = (bool) ($data['billable_to_customer'] ?? false);
        if (! $existing) {
            $data['spent_at'] = \Carbon\Carbon::parse($data['spent_at'])->startOfDay();
        }

        return $data;
    }
}

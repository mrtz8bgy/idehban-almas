<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequirementStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Requirement;
use App\Services\Support\RequirementService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RequirementController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected RequirementService $requirements) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Requirement::query()->with(['customer:id,code,display_name', 'reviewer:id,fullname', 'creator:id,fullname']);

        $scoped = ! $user->can('requirement.requirement.view_all');
        if ($scoped) {
            // کارمند بدون view_all: نیازمندی‌هایی که بازبین او هستند
            $query->where('reviewer_id', $user->id);
        }

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->where('code', 'like', "%{$q}%")
                ->orWhere('title', 'like', "%{$q}%")
                ->orWhereHas('customer', fn ($c) => $c->where('display_name', 'like', "%{$q}%")));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $counts = Requirement::query()
            ->when($scoped, fn ($qq) => $qq->where('reviewer_id', $user->id))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.requirements.index', [
            'requirements' => $query->orderByDesc('id')->paginate(25)->withQueryString(),
            'statuses'     => RequirementStatus::cases(),
            'counts'       => $counts,
            'filters'      => ['q' => $q, 'status' => $status],
        ]);
    }

    public function show(Request $request, Requirement $requirement): View
    {
        $this->authorize('view', $requirement);
        $requirement->load(['customer', 'reviewer', 'creator', 'histories.user']);

        return view('admin.requirements.show', [
            'requirement'  => $requirement,
            'statuses'     => RequirementStatus::cases(),
            'nextStatuses' => collect($requirement->status->allowedTransitions()),
        ]);
    }

    /** ثبت دستی توسط کارشناس */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'title'       => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'priority'    => ['nullable', 'in:low,medium,high,critical'],
            'expected_at' => ['nullable', 'date'],
        ], ['customer_id.required' => 'انتخاب مشتری الزامی است.']);

        $requirement = $this->requirements->create($data, $request->user(), 'admin');

        return redirect()->route('admin.requirements.show', $requirement)
            ->with('success', "نیازمندی {$requirement->code} ثبت شد.");
    }

    /** گذار وضعیت‌های غیرمالی — بررسی/تحلیل/تخصیص/اجرا/تست/تحویل */
    public function setStatus(Request $request, Requirement $requirement): RedirectResponse
    {
        $this->authorize('edit', $requirement);

        $data = $request->validate([
            'status'  => ['required', 'string'],
            'note'    => ['nullable', 'string', 'max:300'],
            'reviewer_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $to = RequirementStatus::tryFrom($data['status']);
        if (! $to) {
            return back()->withErrors(['status' => 'وضعیت نامعتبر است.']);
        }

        try {
            $this->requirements->transition($requirement, $to, $request->user(), $data['note'] ?? null, $data['reviewer_id'] ?? null);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'وضعیت نیازمندی به «'.$to->label().'» تغییر کرد.');
    }

    /** ثبت برآورد زمان/هزینه (ورودی تومان → ذخیره ریال) */
    public function estimate(Request $request, Requirement $requirement): RedirectResponse
    {
        $this->authorize('estimate', $requirement);

        $data = $request->validate([
            'estimate_hours'  => ['required', 'numeric', 'min:0.5', 'max:10000'],
            'estimate_amount' => ['required', 'numeric', 'min:1'],
            'note'            => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $this->requirements->estimate($requirement, (float) to_en_digits((string) $data['estimate_hours']), toman_to_rial($data['estimate_amount']), $request->user(), $data['note'] ?? null);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'برآورد ثبت شد و در انتظار تأیید مشتری است.');
    }

    public function reject(Request $request, Requirement $requirement): RedirectResponse
    {
        $this->authorize('edit', $requirement);

        $data = $request->validate(['reason' => ['required', 'string', 'max:300']],
            ['reason.required' => 'ثبت دلیل رد الزامی است.']);

        try {
            $this->requirements->reject($requirement, $request->user(), $data['reason']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'نیازمندی رد شد.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LeadStatusRequest;
use App\Http\Requests\StoreLeadRequest;
use App\Http\Requests\UpdateLeadRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStatus;
use App\Models\User;
use App\Services\Crm\LeadService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected LeadService $service) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Lead::query()->with(['status', 'owner', 'source'])->orderByDesc('created_at');

        if (! $user->can('crm.lead.view_all')) {
            $query->where(fn ($w) => $w
                ->where('owner_user_id', $user->id)
                ->orWhere('marketer_user_id', $user->id));
        }

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->where('full_name', 'like', "%{$q}%")
                ->orWhere('mobile', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%"));
        }

        if ($statusId = $request->query('status')) {
            $query->where('status_id', $statusId);
        }

        if ($request->query('converted') === '1') {
            $query->whereNotNull('converted_customer_id');
        } elseif ($request->query('converted') === '0') {
            $query->whereNull('converted_customer_id');
        }

        $statuses = LeadStatus::orderBy('sort')->get();
        $counts = Lead::query()
            ->when(! $user->can('crm.lead.view_all'),
                fn ($qq) => $qq->where(fn ($w) => $w->where('owner_user_id', $user->id)->orWhere('marketer_user_id', $user->id)))
            ->selectRaw('status_id, count(*) as total')
            ->groupBy('status_id')
            ->pluck('total', 'status_id');

        $totalLeads = (int) array_sum($counts->all());
        $wonCount = (int) $statuses->where('is_won', true)
            ->sum(fn ($s) => $counts[$s->id] ?? 0);

        return view('admin.leads.index', [
            'leads'     => $query->paginate(25)->withQueryString(),
            'statuses'  => $statuses,
            'counts'    => $counts,
            'totalLeads' => $totalLeads,
            'wonCount'  => $wonCount,
            'winRate'   => $totalLeads > 0 ? round($wonCount / $totalLeads * 100, 1) : null,
            'filters'   => ['q' => $q, 'status' => $statusId, 'converted' => $request->query('converted')],
        ]);
    }

    public function create(): View
    {
        return view('admin.leads.create', [
            'statuses' => LeadStatus::orderBy('sort')->get(),
            'sources'  => LeadSource::where('is_active', true)->orderBy('sort')->get(),
            'users'    => User::orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    public function store(StoreLeadRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['owner_user_id'] ??= $request->user()->id;

        $lead = $this->service->create($data, $request->user());

        return redirect()->route('admin.leads.show', $lead)
            ->with('success', "سرنخ «{$lead->full_name}» با کد {$lead->code} ثبت شد.");
    }

    public function show(Request $request, Lead $lead): View
    {
        $this->authorize('view', $lead);

        $lead->load(['status', 'source', 'owner', 'marketer', 'convertedCustomer', 'histories.user', 'histories.fromStatus', 'histories.toStatus']);

        return view('admin.leads.show', [
            'lead'     => $lead,
            'statuses' => LeadStatus::orderBy('sort')->get(),
        ]);
    }

    public function edit(Request $request, Lead $lead): View
    {
        $this->authorize('update', $lead);

        return view('admin.leads.edit', [
            'lead'     => $lead,
            'statuses' => LeadStatus::orderBy('sort')->get(),
            'sources'  => LeadSource::orderBy('sort')->get(),
            'users'    => User::orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    public function update(UpdateLeadRequest $request, Lead $lead): RedirectResponse
    {
        $this->service->update($lead, $request->validated());

        return redirect()->route('admin.leads.show', $lead)->with('success', 'سرنخ به‌روزرسانی شد.');
    }

    /** تغییر وضعیت در قیف فروش — علت ازدست‌رفتن الزامی */
    public function setStatus(LeadStatusRequest $request, Lead $lead): RedirectResponse
    {
        try {
            $this->service->setStatus(
                $lead,
                (int) $request->validated('status_id'),
                $request->validated('body'),
                $request->user(),
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'وضعیت سرنخ تغییر کرد و در تاریخچه ثبت شد.');
    }

    /** تبدیل سرنخ به مشتری — ضدتکرار با موبایل */
    public function convert(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorize('convert', $lead);

        try {
            $customer = $this->service->convert($lead, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', 'سرنخ به پرونده مشتری «'.$customer->display_name.'» ('.$customer->code.') متصل شد.');
    }

    public function destroy(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorize('delete', $lead);
        $this->service->delete($lead);

        return redirect()->route('admin.leads.index')->with('success', 'سرنخ حذف شد.');
    }
}

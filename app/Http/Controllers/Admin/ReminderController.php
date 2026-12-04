<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReminderRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Reminder;
use App\Services\Crm\ReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReminderController extends Controller
{
    public function __construct(protected ReminderService $service) {}

    public function index(): View
    {
        return view('admin.reminders.index', [
            'reminders' => Reminder::with('user')
                ->where('user_id', auth()->id())
                ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")
                ->orderBy('due_at')
                ->paginate(25),
        ]);
    }

    public function create(Request $request): View
    {
        $customers = [];
        $leads = [];

        if ($request->user()->can('crm.customer.view')) {
            $customers = Customer::query()
                ->when(! $request->user()->can('crm.customer.view_all'),
                    fn ($q) => $q->where('owner_user_id', $request->user()->id))
                ->orderBy('display_name')->get(['id', 'code', 'display_name']);
        }

        if ($request->user()->can('crm.lead.view')) {
            $leads = Lead::query()
                ->when(! $request->user()->can('crm.lead.view_all'),
                    fn ($q) => $q->where(fn ($w) => $w->where('owner_user_id', $request->user()->id)->orWhere('marketer_user_id', $request->user()->id)))
                ->orderBy('full_name')->get(['id', 'code', 'full_name']);
        }

        return view('admin.reminders.create', [
            'customers' => $customers,
            'leads'     => $leads,
        ]);
    }

    public function store(StoreReminderRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // اتصال به مشتری یا سرنخ (در صورت انتخاب)
        if ($ref = $request->input('ref')) {
            [$type, $id] = explode(':', $ref);
            if ($type === 'customer') {
                $customer = Customer::findOrFail($id);
                $this->authorize('view', $customer);
                $data['remindable_type'] = Customer::class;
                $data['remindable_id'] = $customer->id;
            } elseif ($type === 'lead') {
                $lead = Lead::findOrFail($id);
                $this->authorize('view', $lead);
                $data['remindable_type'] = Lead::class;
                $data['remindable_id'] = $lead->id;
            }
        }

        $this->service->create($data, $request->user());

        return redirect()->route('admin.reminders.index')->with('success', 'یادآور ثبت شد.');
    }

    public function done(Request $request, Reminder $reminder): RedirectResponse
    {
        $this->service->markDone($reminder, $request->user());

        return back()->with('success', 'یادآور انجام‌شده علامت‌گذاری شد.');
    }

    public function cancel(Request $request, Reminder $reminder): RedirectResponse
    {
        $this->service->cancel($reminder, $request->user());

        return back()->with('success', 'یادآور لغو شد.');
    }

    public function destroy(Request $request, Reminder $reminder): RedirectResponse
    {
        $this->service->delete($reminder, $request->user());

        return back()->with('success', 'یادآور حذف شد.');
    }
}

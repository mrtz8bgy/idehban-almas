<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerActivityRequest;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\User;
use App\Services\Crm\CustomerService;
use App\Enums\ActivityType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected CustomerService $service) {}

    /** فهرست مشتریان — با محدوده افقی: بدون view_all فقط پرونده‌های خود کاربر */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Customer::query()->with('owner')->orderByDesc('created_at');

        if (! $user->can('crm.customer.view_all')) {
            $query->where('owner_user_id', $user->id);
        }

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->where('display_name', 'like', "%{$q}%")
                ->orWhere('mobile', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%"));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($ownerId = $request->query('owner')) {
            $query->where('owner_user_id', $ownerId);
        }

        return view('admin.customers.index', [
            'customers' => $query->paginate(25)->withQueryString(),
            'owners'    => $user->can('crm.customer.view_all')
                ? User::orderBy('fullname')->get(['id', 'fullname']) : collect(),
            'filters'   => ['q' => $q, 'status' => $status, 'owner' => $ownerId],
        ]);
    }

    public function create(): View
    {
        return view('admin.customers.create', [
            'users' => User::orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['owner_user_id'] ??= $request->user()->id;

        try {
            $customer = $this->service->create($data, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', "پرونده مشتری «{$customer->display_name}» با کد {$customer->code} ایجاد شد.");
    }

    public function show(Request $request, Customer $customer): View
    {
        $this->authorize('view', $customer);

        $customer->load(['owner', 'referrer', 'contacts', 'activities.user', 'convertedLead']);

        $notes = $customer->notes()->with('author')
            ->where(fn ($q) => $q->where('is_private', false)
                ->orWhere('author_id', $request->user()->id))
            ->orderByDesc('created_at')->get();

        return view('admin.customers.show', [
            'customer'  => $customer,
            'notes'     => $notes,
            'users'     => User::orderBy('fullname')->get(['id', 'fullname']),
            'activityTypes' => ActivityType::options(),
        ]);
    }

    public function edit(Request $request, Customer $customer): View
    {
        $this->authorize('update', $customer);

        return view('admin.customers.edit', [
            'customer' => $customer,
            'users'    => User::orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->service->update($customer, $request->validated());

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', 'پرونده مشتری به‌روزرسانی شد.');
    }

    /** انتقال مالکیت — با مجوز crm.customer.transfer و ثبت ممیزی */
    public function transfer(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('transfer', $customer);

        $data = $request->validate([
            'owner_user_id' => ['required', 'exists:users,id'],
        ], ['owner_user_id.required' => 'انتخاب مسئول پرونده جدید الزامی است.']);

        $this->service->transfer($customer, (int) $data['owner_user_id'], $request->user());

        return back()->with('success', 'مسئولیت پرونده منتقل شد و در ممیزی ثبت گردید.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('delete', $customer);
        $this->service->delete($customer);

        return redirect()->route('admin.customers.index')->with('success', 'پرونده مشتری حذف شد.');
    }

    /* ---------------- اقدام‌های داخل پرونده ---------------- */

    public function storeContact(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('update', $customer);

        $data = $request->validate([
            'full_name'  => ['required', 'string', 'max:100'],
            'position'   => ['nullable', 'string', 'max:100'],
            'mobile'     => ['nullable', 'regex:/^09\d{9}$/'],
            'phone'      => ['nullable', 'string', 'max:20'],
            'email'      => ['nullable', 'email', 'max:190'],
            'is_primary' => ['nullable', 'boolean'],
        ], ['mobile.regex' => 'موبایل مخاطب باید با ۰۹ شروع شود و ۱۱ رقم باشد.']);

        $this->service->addContact($customer, $data);

        return back()->with('success', 'مخاطب افزوده شد.');
    }

    public function storeNote(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('view', $customer);

        $data = $request->validate([
            'body'       => ['required', 'string', 'max:2000'],
            'is_private' => ['nullable', 'boolean'],
        ]);

        $this->service->addNote($customer, $data, $request->user());

        return back()->with('success', 'یادداشت ثبت شد.');
    }

    public function storeActivity(StoreCustomerActivityRequest $request, Customer $customer): RedirectResponse
    {
        $this->service->addActivity($customer, $request->validated(), $request->user());

        return back()->with('success', 'فعالیت ثبت شد.');
    }
}

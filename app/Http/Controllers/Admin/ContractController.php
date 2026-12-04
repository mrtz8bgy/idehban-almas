<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateContractRequest;
use App\Enums\ContractStatus;
use App\Enums\PaymentStatus;
use App\Models\Contract;
use App\Models\Order;
use App\Services\Sales\ContractService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContractController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected ContractService $contracts) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Contract::query()->with(['customer', 'order'])->latest();

        if (! $user->can('sales.contract.view_all')) {
            $query->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id));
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

        return view('admin.contracts.index', [
            'contracts' => $query->paginate(25)->withQueryString(),
            'statuses'  => ContractStatus::cases(),
            'filters'   => ['q' => $q, 'status' => $status],
        ]);
    }

    public function store(CreateContractRequest $request): RedirectResponse
    {
        $order = Order::findOrFail($request->validated('order_id'));
        $this->authorize('update', $order);

        try {
            $contract = $this->contracts->createFromOrder($order, $request->validated(), $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('admin.contracts.show', $contract)
            ->with('success', "قرارداد {$contract->code} از سفارش {$order->code} ایجاد شد.");
    }

    public function show(Request $request, Contract $contract): View
    {
        $this->authorize('view', $contract);
        $contract->load(['customer', 'order.items', 'items', 'installments', 'payments', 'creator']);

        return view('admin.contracts.show', [
            'contract' => $contract,
            'paidTotal' => (int) $contract->payments()->where('status', PaymentStatus::Confirmed->value)->sum('amount'),
            'profit'   => app(\App\Services\Finance\FinanceService::class)->contractProfit($contract),
        ]);
    }

    public function sign(Request $request, Contract $contract): RedirectResponse
    {
        $this->authorize('update', $contract);

        try {
            $this->contracts->sign($contract, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'امضای قرارداد ثبت شد؛ وضعیت سفارش مرتبط به‌روزرسانی گردید.');
    }

    public function complete(Request $request, Contract $contract): RedirectResponse
    {
        $this->authorize('update', $contract);

        try {
            $this->contracts->complete($contract, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'قرارداد خاتمه‌یافته علامت خورد.');
    }

    public function terminate(Request $request, Contract $contract): RedirectResponse
    {
        $this->authorize('update', $contract);

        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']],
            ['reason.required' => 'ثبت دلیل خاتمه الزامی است.']);

        $this->contracts->terminate($contract, $data['reason'], $request->user());

        return back()->with('success', 'قرارداد با ثبت دلیل خاتمه شد.');
    }

    public function addInstallments(Request $request, Contract $contract): RedirectResponse
    {
        $this->authorize('update', $contract);

        $data = $request->validate([
            'rows'                 => ['required', 'array', 'min:1', 'max:24'],
            'rows.*.due_date'      => ['required', 'date'],
            'rows.*.amount'        => ['required', 'numeric', 'min:1'],
        ], [
            'rows.required' => 'حداقل یک قسط وارد کنید.',
        ]);

        $rows = collect($data['rows'])->map(fn ($row) => [
            'due_date' => $row['due_date'],
            'amount'   => toman_to_rial($row['amount']),
        ])->all();

        $this->contracts->createInstallments($contract, $rows);

        return back()->with('success', count($rows).' قسط به قرارداد افزوده شد.');
    }
}

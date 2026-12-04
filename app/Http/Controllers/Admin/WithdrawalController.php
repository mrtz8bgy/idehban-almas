<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWithdrawalRequest;
use App\Models\WithdrawalRequest;
use App\Services\Sales\WithdrawalService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WithdrawalController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected WithdrawalService $withdrawals) {}

    /** فهرست برداشت‌ها — همه برای مالی؛ خود کاربر با مجوز view */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = WithdrawalRequest::query()->with(['user:id,code,fullname', 'wallet', 'reviewer']);

        if (! $user->can('withdrawal.request.view_all')) {
            $query->where('user_id', $user->id);
        }

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->where('code', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u->where('fullname', 'like', "%{$q}%")));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $counts = WithdrawalRequest::query()
            ->when(! $user->can('withdrawal.request.view_all'), fn ($qq) => $qq->where('user_id', $user->id))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.withdrawals.index', [
            'withdrawals' => $query->orderByDesc('id')->paginate(25)->withQueryString(),
            'statuses'    => WithdrawalStatus::cases(),
            'counts'      => $counts,
            'filters'     => ['q' => $q, 'status' => $status],
        ]);
    }

    /** ثبت درخواست برداشت توسط بازاریاب */
    public function store(StoreWithdrawalRequest $request): RedirectResponse
    {
        try {
            $request2 = $this->withdrawals->request(
                $request->user(),
                toman_to_rial($request->validated('amount')),
                $request->validated('bank_info')
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('admin.withdrawals.index')
            ->with('success', "درخواست برداشت {$request2->code} ثبت شد و در انتظار بررسی مدیر مالی است.");
    }

    public function show(Request $request, WithdrawalRequest $withdrawal): View
    {
        $this->authorize('view', $withdrawal);
        $withdrawal->load(['user', 'wallet.user', 'reviewer']);

        return view('admin.withdrawals.show', [
            'withdrawal' => $withdrawal,
            'nextStatuses' => collect($withdrawal->status->allowedTransitions()),
        ]);
    }

    public function approve(Request $request, WithdrawalRequest $withdrawal): RedirectResponse
    {
        try {
            $this->withdrawals->approve($withdrawal, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'درخواست تأیید شد و وجه از کیف پول مسدود گردید.');
    }

    public function markProcessing(Request $request, WithdrawalRequest $withdrawal): RedirectResponse
    {
        try {
            $this->withdrawals->markProcessing($withdrawal, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'وضعیت به «در حال واریز» تغییر کرد.');
    }

    public function markPaid(Request $request, WithdrawalRequest $withdrawal): RedirectResponse
    {
        $data = $request->validate([
            'bank_reference' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $this->withdrawals->markPaid($withdrawal, $data['bank_reference'] ?? null, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'تسویه بانکی ثبت شد؛ درخواست «پرداخت‌شده» شد.');
    }

    public function reject(Request $request, WithdrawalRequest $withdrawal): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']],
            ['reason.required' => 'ثبت دلیل رد الزامی است.']);

        try {
            $this->withdrawals->reject($withdrawal, $data['reason'], $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'درخواست رد شد.');
    }

    /** لغو توسط درخواست‌دهنده */
    public function cancel(Request $request, WithdrawalRequest $withdrawal): RedirectResponse
    {
        abort_unless($withdrawal->user_id === $request->user()->id, 403);

        try {
            $this->withdrawals->cancel($withdrawal, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'درخواست شما لغو شد.');
    }
}

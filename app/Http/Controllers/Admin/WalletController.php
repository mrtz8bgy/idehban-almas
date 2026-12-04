<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\Sales\WalletService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected WalletService $wallets) {}

    /** کیف پول‌ها — همه برای مدیر مالی؛ خود کاربر با wallet.wallet.view */
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Wallet::query()->with('user');
        if (! $user->can('wallet.wallet.view_all')) {
            $query->where('user_id', $user->id);
        }

        return view('admin.wallets.index', [
            'wallets' => $query->orderByDesc('balance')->get(),
            'totals'  => [
                'sum' => (int) Wallet::query()
                    ->when(! $user->can('wallet.wallet.view_all'), fn ($q) => $q->where('user_id', $user->id))
                    ->sum('balance'),
            ],
        ]);
    }

    /** دفتر یک کیف پول */
    public function show(Request $request, Wallet $wallet): View
    {
        $this->authorize('view', $wallet);

        $transactions = WalletTransaction::where('wallet_id', $wallet->id)
            ->with('recorder')
            ->orderByDesc('id')
            ->paginate(30);

        return view('admin.wallets.show', [
            'wallet' => $wallet,
            'transactions' => $transactions,
        ]);
    }

    /** اصلاحیه دستی مالی */
    public function adjust(Request $request, Wallet $wallet): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', 'in:credit,debit'],
            'amount'    => ['required', 'numeric', 'min:1'],
            'reason'    => ['required', 'string', 'max:300'],
        ], [
            'reason.required' => 'ثبت دلیل اصلاحیه الزامی است.',
            'amount.min'      => 'مبلغ اصلاحیه نامعتبر است.',
        ]);

        try {
            $this->wallets->adjust($wallet, $data['direction'], toman_to_rial($data['amount']), $data['reason'], $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'اصلاحیه کیف پول ثبت شد و در ممیزی ثبت گردید.');
    }
}

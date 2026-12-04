<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Marketer;
use App\Models\Role;
use App\Models\User;
use App\Services\Core\AuditService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NetworkController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected AuditService $audit) {}

    /**
     * درخت شبکه — مدیر بازاریابی کل شبکه؛ بازاریاب فقط زیرمجموعه خودش
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $myMarketer = Marketer::where('user_id', $user->id)->first();

        if ($user->can('mlm.network.manage') || $user->can('mlm.attribution.override')) {
            // نمای کامل — ریشه‌های بدون والد
            $roots = Marketer::with('user')->whereNull('parent_marketer_id')->orderBy('id')->get();
            $scope = 'all';
            $all = Marketer::with('user')->get();
        } else {
            // زیرمجموعه خود بازاریاب
            $roots = collect($myMarketer ? [$myMarketer->load('user')] : []);
            $scope = 'self';
            $all = $myMarketer ? collect([$myMarketer]) : collect();
            if ($myMarketer) {
                $ids = [$myMarketer->id];
                $this->collectDescendants($myMarketer, $ids);
                $all = Marketer::with('user')->whereIn('id', $ids)->get();
            }
        }

        $tree = $this->buildTree($roots, $all);

        $stats = [
            'total'    => $all->count(),
            'approved' => $all->where('status', 'approved')->count(),
            'pending'  => $all->where('status', 'pending')->count(),
        ];

        // کاربران بدون پروفایل بازاریاب — برای افزودن (مدیر شبکه)
        $users = $user->can('mlm.network.manage')
            ? User::where('status', 'active')->whereDoesntHave('marketer')->orderBy('fullname')->get(['id', 'mobile', 'fullname'])
            : collect();

        return view('admin.network.index', [
            'tree'      => $tree,
            'stats'     => $stats,
            'scope'     => $scope,
            'myMarketer' => $myMarketer,
            'users'     => $users,
            'roles'     => Role::whereIn('name', ['marketer', 'sales-representative'])->get(['id', 'name']),
        ]);
    }

    /** افزودن بازاریاب از کاربر موجود (مدیر شبکه) */
    public function storeMarketer(Request $request): RedirectResponse
    {
        $this->authorize('manage', \App\Models\Marketer::class);

        $data = $request->validate([
            'user_id'            => ['required', 'integer', 'exists:users,id'],
            'parent_marketer_id' => ['nullable', 'integer', 'exists:marketers,id'],
        ], ['user_id.required' => 'انتخاب کاربر الزامی است.']);

        $user = User::findOrFail($data['user_id']);
        if ($user->marketer) {
            return back()->with('error', 'این کاربر قبلاً بازاریاب شده است.');
        }

        $marketer = DB::transaction(function () use ($data, $user) {
            $marketer = Marketer::create([
                'user_id'            => $user->id,
                'parent_marketer_id' => $data['parent_marketer_id'] ?? null,
                'code'               => Marketer::generateCode(),
                'status'             => 'pending',
                'joined_at'          => now(),
            ]);

            // نقش بازاریاب (اگر ندارد)
            $role = Role::where('name', 'marketer')->first();
            if ($role && ! $user->hasRole('marketer') && ! $user->hasRole('sales-representative')) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }

            return $marketer;
        });

        $this->audit->record('marketer.created', 'mlm', $marketer, [], [
            'code' => $marketer->code, 'user' => $user->code,
        ]);

        return back()->with('success', "بازاریاب {$user->fullname} با کد معرف {$marketer->code} ایجاد شد (در انتظار تأیید).");
    }

    public function approve(Request $request, Marketer $marketer): RedirectResponse
    {
        $this->authorize('approve', $marketer);

        if ($marketer->status->value !== 'pending') {
            return back()->with('error', 'فقط بازاریابِ در انتظارِ تأیید قابل فعال‌سازی است.');
        }

        $marketer->update(['status' => 'approved', 'approved_at' => now()]);
        $this->audit->record('marketer.approved', 'mlm', $marketer,
            ['status' => 'pending'], ['status' => 'approved']);

        return back()->with('success', 'بازاریاب فعال شد؛ کد معرف او لینک و QR اختصاصی دارد.');
    }

    public function suspend(Request $request, Marketer $marketer): RedirectResponse
    {
        $this->authorize('deactivate', $marketer);

        $from = $marketer->status->value;
        $marketer->update(['status' => $marketer->status->value === 'suspended' ? 'approved' : 'suspended']);
        $this->audit->record('marketer.status_changed', 'mlm', $marketer,
            ['status' => $from], ['status' => $marketer->status->value]);

        return back()->with('success', $marketer->status->value === 'suspended'
            ? 'بازاریاب معلق شد؛ پورسانت چندسطحی جدید به او تعلق نمی‌گیرد.'
            : 'بازاریاب مجدداً فعال شد.');
    }

    public function updateBank(Request $request, Marketer $marketer): RedirectResponse
    {
        // خود بازاریاب یا مدیر شبکه
        $isOwner = $marketer->user_id === $request->user()->id;
        abort_unless($isOwner || $request->user()->can('mlm.network.manage'), 403);

        $data = $request->validate([
            'bank_info' => ['nullable', 'string', 'max:300'],
        ]);

        $marketer->update(['bank_info' => $data['bank_info'] ?? null]);
        $this->audit->record('marketer.bank_updated', 'mlm', $marketer, [], ['by' => $request->user()->fullname]);

        return back()->with('success', 'اطلاعات بانکی به‌روزرسانی شد.');
    }

    /** جمع‌آوری نسل‌ها به‌صورت بازگشتی */
    protected function collectDescendants(Marketer $marketer, array &$ids): void
    {
        foreach ($marketer->children as $child) {
            $ids[] = $child->id;
            $this->collectDescendants($child, $ids);
        }
    }

    /** ساخت درخت از فهرست تخت */
    protected function buildTree($roots, $all)
    {
        $byParent = $all->groupBy(fn ($m) => $m->parent_marketer_id ?? 0);

        $render = function ($nodes) use (&$render, $byParent) {
            return $nodes->map(fn ($node) => (object) [
                'marketer' => $node,
                'children' => $render($byParent->get($node->id, collect())->sortBy('id')),
            ]);
        };

        return $render($roots);
    }
}

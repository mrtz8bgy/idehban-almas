<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\Org\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(protected UserService $service) {}

    public function index(Request $request): View
    {
        $query = User::query()
            ->with(['roles', 'department'])
            ->orderByDesc('created_at');

        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('fullname', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($roleId = $request->query('role')) {
            $query->whereHas('roles', fn ($r) => $r->where('roles.id', $roleId));
        }

        if ($deptId = $request->query('department')) {
            $query->where('department_id', $deptId);
        }

        return view('admin.users.index', [
            'users'       => $query->paginate(25)->withQueryString(),
            'roles'       => Role::orderBy('title')->get(),
            'departments' => Department::orderBy('title')->get(),
            'filters'     => ['q' => $q, 'status' => $status, 'role' => $roleId, 'department' => $deptId],
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles'       => Role::orderBy('title')->get(),
            'departments' => Department::orderBy('title')->get(),
            'managers'    => User::orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = $this->service->create(
            $request->validated(),
            $request->input('roles', []),
            $request->file('avatar'),
        );

        return redirect()->route('admin.users.index')
            ->with('success', "کاربر «{$user->fullname}» ایجاد شد.");
    }

    public function edit(User $user): View
    {
        $user->load(['roles', 'department', 'employeeProfile']);

        return view('admin.users.edit', [
            'user'        => $user,
            'roles'       => Role::orderBy('title')->get(),
            'departments' => Department::orderBy('title')->get(),
            'managers'    => User::where('id', '!=', $user->id)->orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->service->update(
            $user,
            $request->validated(),
            $request->input('roles', []),
            $request->file('avatar'),
        );

        return redirect()->route('admin.users.index')
            ->with('success', "کاربر «{$user->fullname}» به‌روزرسانی شد.");
    }

    /** تغییر وضعیت حساب (فعال/غیرفعال/مسدود) — خروج اجباری از نشست‌ها */
    public function setStatus(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:active,inactive,blocked']]);

        if ($user->id === $request->user()->id && $data['status'] !== 'active') {
            return back()->with('error', 'تغییر وضعیت حساب خودتان مجاز نیست.');
        }

        $this->service->setStatus($user, $data['status']);

        return back()->with('success', 'وضعیت حساب تغییر کرد.');
    }

    public function destroy(User $user): RedirectResponse
    {
        try {
            $this->service->delete($user);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', $e->errors()['user'][0] ?? 'حذف ممکن نیست.');
        }

        return redirect()->route('admin.users.index')->with('success', 'کاربر حذف شد.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Role;
use App\Services\Org\RoleService;
use App\Support\PermissionRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(protected RoleService $service) {}

    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::withCount(['users', 'permissions'])->orderBy('title')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.create', [
            'groupedPermissions' => PermissionRegistry::grouped(),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $role = $this->service->create($request->validated(), $request->input('permissions', []));

        return redirect()->route('admin.roles.index')->with('success', "نقش «{$role->title}» ایجاد شد.");
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.edit', [
            'role'               => $role->load('permissions'),
            'groupedPermissions' => PermissionRegistry::grouped(),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->service->update($role, $request->validated(), $request->input('permissions', []));

        return redirect()->route('admin.roles.index')->with('success', 'نقش به‌روزرسانی شد.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        try {
            $this->service->delete($role);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', $e->errors()['role'][0] ?? 'حذف ممکن نیست.');
        }

        return redirect()->route('admin.roles.index')->with('success', 'نقش حذف شد.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\Org\DepartmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function __construct(protected DepartmentService $service) {}

    public function index(): View
    {
        return view('admin.departments.index', [
            'tree' => Department::tree(),
        ]);
    }

    public function create(): View
    {
        return view('admin.departments.create', [
            'departments' => Department::orderBy('title')->get(),
            'users'       => User::orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $dept = $this->service->create($request->validated());

        return redirect()->route('admin.departments.index')->with('success', "واحد «{$dept->title}» ایجاد شد.");
    }

    public function edit(Department $department): View
    {
        return view('admin.departments.edit', [
            'department'  => $department->load('manager'),
            'departments' => Department::where('id', '!=', $department->id)->orderBy('title')->get(),
            'users'       => User::orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->service->update($department, array_filter($request->validated(), fn ($v) => $v !== null) + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.departments.index')->with('success', 'واحد سازمانی به‌روزرسانی شد.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        try {
            $this->service->delete($department);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', $e->errors()['department'][0] ?? 'حذف ممکن نیست.');
        }

        return redirect()->route('admin.departments.index')->with('success', 'واحد سازمانی حذف شد.');
    }
}

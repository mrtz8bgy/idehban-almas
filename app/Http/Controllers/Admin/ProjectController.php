<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Project;
use App\Models\Requirement;
use App\Models\User;
use App\Services\Project\ProjectService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected ProjectService $projects) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Project::query()->with(['customer:id,code,display_name', 'manager:id,fullname', 'contract:id,code']);

        $scoped = ! $user->can('project.project.view_all');
        if ($scoped) {
            $query->where(fn ($w) => $w
                ->where('manager_id', $user->id)
                ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id)));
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

        return view('admin.projects.index', [
            'projects'  => $query->orderByDesc('id')->paginate(25)->withQueryString(),
            'statuses'  => ProjectStatus::cases(),
            'scoped'    => $scoped,
            'filters'   => ['q' => $q, 'status' => $status],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Project::class);

        return view('admin.projects.create', [
            'customers' => Customer::orderBy('display_name')->get(['id', 'code', 'display_name']),
            'contracts' => Contract::where('status', 'active')->with('order.customer:id,display_name')->get(['id', 'code', 'order_id']),
            'managers'  => User::where('status', 'active')
                ->whereHas('roles', fn ($r) => $r->whereIn('name', ['tech-manager', 'support-manager']))
                ->orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $data = $request->validate([
            'title'        => ['required', 'string', 'max:150'],
            'contract_id'  => ['nullable', 'integer', 'exists:contracts,id'],
            'customer_id'  => ['nullable', 'integer', 'exists:customers,id'],
            'manager_id'   => ['nullable', 'integer', 'exists:users,id'],
            'start_date'   => ['nullable', 'date'],
            'due_date'     => ['nullable', 'date', 'after_or_equal:start_date'],
            'priority'     => ['nullable', 'in:low,medium,high,critical'],
            'description'  => ['nullable', 'string', 'max:3000'],
        ], [
            'title.required' => 'عنوان پروژه الزامی است.',
            'due_date.after_or_equal' => 'تاریخ پایان نمی‌تواند پیش از شروع باشد.',
        ]);

        try {
            $project = $this->projects->create($data, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('admin.projects.show', $project)
            ->with('success', "پروژه {$project->code} ایجاد شد (وضعیت: برنامه‌ریزی).");
    }

    public function show(Request $request, Project $project): View
    {
        $this->authorize('view', $project);
        $project->load(['customer', 'contract.order', 'manager', 'members', 'requirements']);

        $tasks = $project->tasks()->with(['assignee:id,fullname', 'requirement:id,code,title'])->get();

        $requirements = Requirement::where('customer_id', $project->customer_id)
            ->whereNull('project_id')->where('status', 'delivered')
            ->get(['id', 'code', 'title']);

        $candidates = User::where('status', 'active')->orderBy('fullname')
            ->get(['id', 'code', 'fullname']);

        return view('admin.projects.show', [
            'project'      => $project,
            'tasks'        => $tasks,
            'requirements' => $requirements,
            'candidates'   => $candidates,
            'costs'        => $project->costs()->with(['category', 'approver'])->latest('spent_at')->get(),
            'statuses'     => ProjectStatus::cases(),
            'nextStatuses' => collect($project->status->allowedTransitions()),
        ]);
    }

    /** گذار وضعیت — تحویل با مجوز اختصاصی */
    public function setStatus(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string'],
            'note'   => ['nullable', 'string', 'max:300'],
        ]);

        $to = ProjectStatus::tryFrom($data['status']);
        if (! $to) {
            return back()->withErrors(['status' => 'وضعیت نامعتبر است.']);
        }

        if ($to === ProjectStatus::Delivered) {
            $this->authorize('deliver', $project);
        } else {
            $this->authorize('edit', $project);
        }

        try {
            $this->projects->changeStatus($project, $to, $request->user(), $data['note'] ?? null);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'وضعیت پروژه به «'.$to->label().'» تغییر کرد.');
    }

    public function addMember(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('edit', $project);

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_in_project' => ['nullable', 'string', 'max:80'],
        ]);

        $this->projects->addMember($project, $data['user_id'], $data['role_in_project'] ?? null, $request->user());

        return back()->with('success', 'عضو به پروژه اضافه شد.');
    }

    public function removeMember(Request $request, Project $project, User $user): RedirectResponse
    {
        $this->authorize('edit', $project);
        $this->projects->removeMember($project, $user->id, $request->user());

        return back()->with('success', 'عضو از پروژه حذف شد.');
    }

    public function attachRequirement(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('edit', $project);

        $data = $request->validate(['requirement_id' => ['required', 'integer', 'exists:requirements,id']]);

        try {
            $requirement = $this->projects->attachRequirement($project, $data['requirement_id'], $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "نیازمندی {$requirement->code} به پروژه متصل شد.");
    }
}

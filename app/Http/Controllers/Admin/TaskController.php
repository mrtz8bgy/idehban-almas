<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Services\Project\TaskService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TaskController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected TaskService $tasks) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Task::query()->with(['project:id,code,title', 'assignee:id,fullname']);

        $scoped = ! $user->can('task.task.view_all');
        if ($scoped) {
            $query->where(fn ($w) => $w
                ->where('assignee_id', $user->id)
                ->orWhere('creator_id', $user->id)
                ->orWhereHas('project.members', fn ($m) => $m->where('users.id', $user->id)));
        }

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where('title', 'like', "%{$q}%");
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($project = $request->query('project')) {
            $query->where('project_id', $project);
        }

        $base = Task::query()->when($scoped, fn ($qq) => $qq->where(function ($w) use ($user) {
            $w->where('assignee_id', $user->id)->orWhere('creator_id', $user->id)
                ->orWhereHas('project.members', fn ($m) => $m->where('users.id', $user->id));
        }));
        $counts = $base->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.tasks.index', [
            'tasks'    => $query->orderByDesc('id')->paginate(30)->withQueryString(),
            'statuses' => TaskStatus::cases(),
            'projects' => Project::orderBy('code')->get(['id', 'code', 'title']),
            'counts'   => $counts,
            'scoped'   => $scoped,
            'filters'  => ['q' => $q, 'status' => $status, 'project' => $project],
        ]);
    }

    public function show(Request $request, Task $task): View
    {
        $this->authorize('view', $task);
        $task->load(['project', 'assignee', 'creator', 'approver', 'requirement', 'children.assignee']);

        return view('admin.tasks.show', [
            'task'         => $task,
            'comments'     => $task->comments()->with('user:id,code,fullname')->get(),
            'statuses'     => TaskStatus::cases(),
            'nextStatuses' => collect($task->status->allowedTransitions()),
            'members'      => $task->project?->members()->orderBy('fullname')->get(['users.id', 'users.fullname']) ?? collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Task::class);

        $data = $request->validate([
            'project_id'     => ['nullable', 'integer', 'exists:projects,id'],
            'parent_task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'title'          => ['required', 'string', 'max:150'],
            'description'    => ['nullable', 'string', 'max:3000'],
            'assignee_id'    => ['nullable', 'integer', 'exists:users,id'],
            'priority'       => ['nullable', 'in:low,medium,high,critical'],
            'due_date'       => ['nullable', 'date'],
            'estimate_hours' => ['nullable', 'numeric', 'min:0.5', 'max:10000'],
        ], ['title.required' => 'عنوان وظیفه الزامی است.']);

        $task = $this->tasks->create($data, $request->user());

        return redirect()->route($task->project_id ? 'admin.projects.show' : 'admin.tasks.index', $task->project_id ?? [])
            ->with('success', "وظیفه «{$task->title}» ایجاد شد.");
    }

    public function assign(Request $request, Task $task): RedirectResponse
    {
        $data = $request->validate(['assignee_id' => ['required', 'integer', 'exists:users,id']]);

        // مدیر پروژه یا مجوز view_all+edit
        abort_unless($request->user()->can('task.task.view_all'), 403);
        abort_unless($request->user()->can('task.task.edit'), 403);

        $this->tasks->assign($task, $data['assignee_id'], $request->user());

        return back()->with('success', 'وظیفه تخصیص یافت.');
    }

    public function setStatus(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('edit', $task);

        $data = $request->validate([
            'status' => ['required', 'string'],
            'note'   => ['nullable', 'string', 'max:300'],
        ]);

        $to = TaskStatus::tryFrom($data['status']);
        if (! $to) {
            return back()->withErrors(['status' => 'وضعیت نامعتبر است.']);
        }

        try {
            $this->tasks->changeStatus($task, $to, $request->user(), $data['note'] ?? null);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'وضعیت وظیفه به «'.$to->label().'» تغییر کرد.');
    }

    /** درخواست تأیید توسط مجری */
    public function requestApproval(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('edit', $task);

        $data = $request->validate(['note' => ['required', 'string', 'max:300']],
            ['note.required' => 'گزارش کار/توضیح تحویل الزامی است.']);

        try {
            $this->tasks->requestApproval($task, $request->user(), $data['note']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'درخواست تأیید ثبت شد؛ در انتظار بررسی مدیر.');
    }

    /** تأیید مدیر — review → done */
    public function approve(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('approve', $task);

        try {
            $this->tasks->approve($task, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'وظیفه تأیید و انجام‌شده شد.');
    }

    public function updateProgress(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('edit', $task);

        $data = $request->validate(['progress' => ['required', 'integer', 'min:0', 'max:100']]);

        try {
            $this->tasks->updateProgress($task, (int) $data['progress'], $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'پیشرفت ثبت شد.');
    }

    /** گزارش کار/کامنت با پیوست اختیاری */
    public function comment(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('view', $task);

        $data = $request->validate([
            'body'       => ['required', 'string', 'max:3000'],
            'attachment' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,gif,pdf,zip,txt,doc,docx,xls,xlsx'],
        ], ['body.required' => 'متن گزارش الزامی است.']);

        $attachment = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $path = $file->store('task-attachments', 'local');
            $attachment = ['path' => $path, 'name' => $file->getClientOriginalName()];
        }

        $this->tasks->comment($task, $request->user(), $data['body'], $attachment);

        return back()->with('success', 'گزارش کار ثبت شد.');
    }

    /** دانلود پیوست کامنت */
    public function attachment(Request $request, Task $task, TaskComment $comment)
    {
        $this->authorize('view', $task);

        if ($comment->task_id !== $task->id || ! $comment->attachment_path) {
            abort(404);
        }

        return Storage::disk('local')->download($comment->attachment_path, $comment->attachment_name);
    }
}

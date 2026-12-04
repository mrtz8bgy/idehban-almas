<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobAssignmentRequest;
use App\Models\JobAssignment;
use App\Models\JobDescription;
use App\Models\User;
use App\Services\Core\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JobAssignmentController extends Controller
{
    public function __construct(protected AuditService $audit) {}

    public function index(): View
    {
        return view('admin.job-assignments.index', [
            'assignments' => JobAssignment::with(['user', 'supervisor', 'description.department'])
                ->orderByDesc('started_at')
                ->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('admin.job-assignments.create', [
            'descriptions' => JobDescription::where('is_active', true)->orderBy('title')->get(),
            'users'        => User::orderBy('fullname')->get(['id', 'fullname']),
        ]);
    }

    public function store(StoreJobAssignmentRequest $request): RedirectResponse
    {
        $assignment = JobAssignment::create($request->validated());
        $this->audit->record('job_assignment.created', 'org', $assignment, [], [
            'user' => $assignment->user->fullname,
            'job'  => $assignment->description->title,
        ]);

        return redirect()->route('admin.job-assignments.index')->with('success', 'انتساب شرح وظیفه ثبت شد.');
    }

    public function update(Request $request, JobAssignment $assignment): RedirectResponse
    {
        $data = $request->validate([
            'ended_at' => ['nullable', 'date'],
            'status'   => ['required', 'in:active,closed'],
        ]);

        $original = $assignment->getOriginal();
        $assignment->update($data);

        [$old, $new] = AuditService::diff($assignment, $original);
        if ($old !== []) {
            $this->audit->record('job_assignment.updated', 'org', $assignment, $old, $new);
        }

        return back()->with('success', 'انتساب به‌روزرسانی شد.');
    }

    public function destroy(JobAssignment $assignment): RedirectResponse
    {
        $this->audit->record('job_assignment.deleted', 'org', $assignment, ['user' => $assignment->user->fullname], []);
        $assignment->delete();

        return redirect()->route('admin.job-assignments.index')->with('success', 'انتساب حذف شد.');
    }
}

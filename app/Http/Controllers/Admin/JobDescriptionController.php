<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobDescriptionRequest;
use App\Http\Requests\UpdateJobDescriptionRequest;
use App\Models\Department;
use App\Models\JobDescription;
use App\Models\Role;
use App\Services\Core\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JobDescriptionController extends Controller
{
    public function __construct(protected AuditService $audit) {}

    public function index(): View
    {
        return view('admin.job-descriptions.index', [
            'descriptions' => JobDescription::with(['department', 'role'])
                ->withCount('assignments')
                ->orderBy('title')
                ->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('admin.job-descriptions.create', [
            'departments' => Department::orderBy('title')->get(),
            'roles'       => Role::orderBy('title')->get(),
        ]);
    }

    public function store(StoreJobDescriptionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $jd = JobDescription::create($data);
        $this->audit->record('job_description.created', 'org', $jd, [], ['title' => $jd->title]);

        return redirect()->route('admin.job-descriptions.index')->with('success', 'شرح وظیفه ایجاد شد.');
    }

    public function edit(JobDescription $jobDescription): View
    {
        return view('admin.job-descriptions.edit', [
            'jd'          => $jobDescription,
            'departments' => Department::orderBy('title')->get(),
            'roles'       => Role::orderBy('title')->get(),
        ]);
    }

    public function update(UpdateJobDescriptionRequest $request, JobDescription $jobDescription): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $original = $jobDescription->getOriginal();
        $jobDescription->update($data);

        [$old, $new] = AuditService::diff($jobDescription, $original);
        if ($old !== []) {
            $this->audit->record('job_description.updated', 'org', $jobDescription, $old, $new);
        }

        return redirect()->route('admin.job-descriptions.index')->with('success', 'شرح وظیفه به‌روزرسانی شد.');
    }

    public function destroy(JobDescription $jobDescription): RedirectResponse
    {
        $this->audit->record('job_description.deleted', 'org', $jobDescription, ['title' => $jobDescription->title], []);
        $jobDescription->delete();

        return redirect()->route('admin.job-descriptions.index')->with('success', 'شرح وظیفه حذف شد.');
    }
}

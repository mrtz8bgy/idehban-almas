<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerFeedback;
use App\Models\Project;
use App\Services\Core\AuditService;
use App\Services\Project\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** «پروژه من» در پنل مشتری — مشاهده پیشرفت، تأیید تحویل و نظرسنجی رضایت */
class PortalProjectController extends Controller
{
    public function __construct(protected ProjectService $projects, protected AuditService $audit) {}

    protected function customer(): ?Customer
    {
        return Customer::where('user_id', auth()->user()->id)->first();
    }

    public function index(): View
    {
        $customer = $this->customer();
        abort_if(! $customer, 403);

        $projects = Project::where('customer_id', $customer->id)
            ->with('manager:id,fullname')->orderByDesc('id')->get();

        return view('portal.project', ['customer' => $customer, 'projects' => $projects]);
    }

    public function show(Request $request, Project $project): View
    {
        $customer = $this->customer();
        abort_if(! $customer || $project->customer_id !== $customer->id, 403); // محدوده افقی

        $project->load(['manager:id,fullname', 'contract:id,code']);
        $feedback = CustomerFeedback::where('project_id', $project->id)->first();

        return view('portal.project-detail', [
            'project'   => $project,
            'tasks'     => $project->tasks()->with('assignee:id,fullname')->orderBy('id')->get(),
            'feedback'  => $feedback,
        ]);
    }

    /** تأیید تحویل توسط مشتری → closed */
    public function approveDelivery(Request $request, Project $project): RedirectResponse
    {
        try {
            $this->projects->customerApproveDelivery($project, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'تحویل پروژه تأیید شد؛ پروژه بسته شد. از همراهی شما سپاسگزاریم.');
    }

    /** نظرسنجی رضایت پس از بسته‌شدن پروژه — فقط مشتریِ صاحب پروژه، یک‌بار (فاز ۸) */
    public function submitFeedback(Request $request, Project $project): RedirectResponse
    {
        $customer = $this->customer();
        abort_if(! $customer || $project->customer_id !== $customer->id, 403); // محدوده افقی

        try {
            $data = $request->validate([
                'rating'  => ['required', 'integer', 'min:1', 'max:5'],
                'comment' => ['nullable', 'string', 'max:500'],
            ]);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        if ($project->status->value !== 'closed') {
            return back()->withErrors(['rating' => 'نظرسنجی پس از بسته‌شدن پروژه فعال می‌شود.']);
        }

        if (CustomerFeedback::where('project_id', $project->id)->exists()) {
            return back()->withErrors(['rating' => 'برای این پروژه قبلاً نظرسنجی ثبت شده است.']);
        }

        CustomerFeedback::create([
            'customer_id' => $customer->id,
            'order_id'    => $project->contract?->order_id,
            'project_id'  => $project->id,
            'rating'      => (int) $data['rating'],
            'comment'     => $data['comment'] ?? null,
        ]);

        $this->audit->record('project.feedback', 'project', $project, [], [
            'rating' => (int) $data['rating'], 'customer' => $customer->code,
        ]);

        return back()->with('success', 'از ثبت نظر شما سپاسگزاریم.');
    }
}

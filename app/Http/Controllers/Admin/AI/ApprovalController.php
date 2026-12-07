<?php

namespace App\Http\Controllers\Admin\AI;

use App\AI\Security\ApprovalService;
use App\AI\Tools\ToolRegistry;
use App\Http\Controllers\Controller;
use App\Models\Ai\AiApprovalRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ApprovalController extends Controller
{
    public function __construct(protected ApprovalService $approvals) {}

    public function index(Request $request): View
    {
        $this->approvals->expireStale();
        $status = $request->query('status', 'pending');

        return view('admin.ai.approvals.index', [
            'items'  => AiApprovalRequest::with(['requester:id,fullname', 'decider:id,fullname', 'connection:id,name'])
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => AiApprovalRequest::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(AiApprovalRequest $approval, ToolRegistry $registry): View
    {
        return view('admin.ai.approvals.show', [
            'approval' => $approval->load(['requester:id,fullname', 'decider:id,fullname', 'connection:id,name']),
            'tool'     => $registry->find($approval->tool_name),
        ]);
    }

    public function approve(Request $request, AiApprovalRequest $approval): RedirectResponse
    {
        $data = $request->validate([
            'confirm' => ['accepted'],
            'note'    => ['nullable', 'string', 'max:500'],
        ], ['confirm.accepted' => 'برای اجرا، تأیید صریح (تیک «جزئیات را بررسی کردم») الزامی است.']);

        try {
            $result = $this->approvals->approve($approval, $request->user(), $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with($result->status === 'success' ? 'success' : 'error',
            $result->status === 'success' ? 'عملیات تأیید و اجرا شد. '.($result->message ?? '') : 'تأیید ثبت شد اما اجرا ناموفق بود: '.$result->message);
    }

    public function reject(Request $request, AiApprovalRequest $approval): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        try {
            $this->approvals->reject($approval, $request->user(), $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'درخواست رد شد و هیچ تغییری اعمال نشد.');
    }
}

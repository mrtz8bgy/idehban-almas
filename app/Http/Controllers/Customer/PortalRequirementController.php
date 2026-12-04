<?php

namespace App\Http\Controllers\Customer;

use App\Enums\RequirementStatus;
use App\Http\Controllers\Controller;
use App\Models\Requirement;
use App\Services\Support\RequirementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** نیازمندی‌های مشتری — ثبت، مشاهده گردش و تأیید برآورد */
class PortalRequirementController extends Controller
{
    public function __construct(protected RequirementService $requirements) {}

    protected function customer()
    {
        return $this->requirements->customerOf(auth()->user());
    }

    public function index(): View
    {
        $customer = $this->customer();
        abort_if(! $customer, 403);

        $requirements = Requirement::where('customer_id', $customer->id)->orderByDesc('id')->paginate(15);

        return view('portal.requirements.index', ['customer' => $customer, 'requirements' => $requirements]);
    }

    public function create(): View
    {
        abort_if(! $this->customer(), 403);

        return view('portal.requirements.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'priority'    => ['nullable', 'in:low,medium,high,critical'],
            'expected_at' => ['nullable', 'date'],
        ], [
            'title.required'       => 'عنوان نیازمندی الزامی است.',
            'description.required' => 'توصیف نیازمندی الزامی است.',
        ]);

        try {
            $requirement = $this->requirements->create($data, $request->user(), 'panel');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('portal.requirements.show', $requirement)
            ->with('success', "نیازمندی {$requirement->code} ثبت شد و در صف بررسی است.");
    }

    public function show(Request $request, Requirement $requirement): View
    {
        $customer = $this->customer();
        abort_if(! $customer || $requirement->customer_id !== $customer->id, 403); // محدوده افقی

        $requirement->load('histories.user:id,fullname');

        return view('portal.requirements.show', [
            'requirement'  => $requirement,
            'canApprove'   => $requirement->status === RequirementStatus::Estimated,
        ]);
    }

    /** تأیید برآورد توسط مشتری — دروازه ورود به اجرا */
    public function approve(Request $request, Requirement $requirement): RedirectResponse
    {
        try {
            $this->requirements->customerApprove($requirement, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'برآورد شما تأیید شد؛ نیازمندی وارد فاز تخصیص و اجرا می‌شود.');
    }
}

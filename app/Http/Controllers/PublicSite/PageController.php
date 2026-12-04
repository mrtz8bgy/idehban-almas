<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConsultRequest;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStatus;
use App\Models\User;
use App\Services\Core\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(protected AuditService $audit) {}

    public function about(): View
    {
        return view('public.about');
    }

    public function contact(): View
    {
        return view('public.contact');
    }

    public function consultShow(Request $request): View
    {
        $ref = app(\App\Services\Mlm\AttributionService::class)->captureRef($request);

        return view('public.consult', ['ref' => $ref]);
    }

    /** لینک کوتاه معرف /r/{CODE} — ثبت بازدید + کوکی و هدایت به خانه */
    public function referral(Request $request, string $code): RedirectResponse
    {
        app(\App\Services\Mlm\AttributionService::class)->captureRef($request, strtoupper($code));

        return redirect()->route('public.home');
    }

    /** درخواست مشاوره → ثبت سرنخ با منبع «وب‌سایت» */
    public function consultStore(ConsultRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $source = LeadSource::where('title', 'وب‌سایت')->first()
            ?? LeadSource::create(['title' => 'وب‌سایت', 'is_active' => true, 'sort' => 99]);

        $lead = Lead::create([
            'code'           => \App\Services\Crm\LeadService::nextCode(),
            'full_name'      => $data['full_name'],
            'mobile'         => $data['mobile'],
            'email'          => $data['email'] ?? null,
            'description'    => 'درخواست مشاوره از وب‌سایت: '.($data['description'] ?? ''),
            'source_id'      => $source->id,
            'status_id'      => LeadStatus::orderBy('sort')->value('id'),
            'owner_user_id'  => \App\Services\Sales\OrderService::defaultSalesOwner(),
            'marketer_user_id' => $this->leadMarketerId($request),
            'follow_up_at'   => now()->addDay(),
        ]);

        \App\Models\LeadHistory::create([
            'lead_id'     => $lead->id,
            'to_status_id' => $lead->status_id,
            'body'        => 'ثبت سرنخ از فرم درخواست مشاوره وب‌سایت',
            'occurred_at' => now(),
        ]);

        $this->audit->record('lead.from_website', 'crm', $lead, [], ['code' => $lead->code]);

        return redirect()->route('public.consult')->with('success', 'درخواست مشاوره شما ثبت شد؛ کارشناسان ما در اولین فرصت با شما تماس می‌گیرند.');
    }

    /** کد معرف مؤثر → شناسه بازاریاب برای تخصیص سرنخ */
    protected function leadMarketerId(Request $request): ?int
    {
        $ref = $request->session()->get('referral_code') ?? $request->cookie('ref_code');
        if (! $ref || ! preg_match('/^[A-Za-z0-9\-]{3,30}$/', (string) $ref)) {
            return null;
        }

        return \App\Models\Marketer::where('code', strtoupper((string) $ref))->value('user_id');
    }
}

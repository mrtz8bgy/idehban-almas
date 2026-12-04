<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCampaignRequest;
use App\Models\Campaign;
use App\Services\Core\AuditService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CampaignController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected AuditService $audit) {}

    public function index(): View
    {
        return view('admin.campaigns.index', [
            'campaigns' => Campaign::orderByDesc('created_at')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('admin.campaigns.create');
    }

    public function store(StoreCampaignRequest $request): RedirectResponse
    {
        $campaign = Campaign::create($request->validated());
        $this->audit->record('campaign.created', 'catalog', $campaign, [], ['title' => $campaign->title, 'slug' => $campaign->slug]);

        return redirect()->route('admin.campaigns.index')->with('success', "کمپین «{$campaign->title}» ایجاد شد.");
    }

    public function edit(Campaign $campaign): View
    {
        return view('admin.campaigns.edit', ['campaign' => $campaign]);
    }

    public function update(StoreCampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        $original = $campaign->getOriginal();
        $campaign->update($request->validated());

        [$old, $new] = AuditService::diff($campaign, $original);
        if ($old !== []) {
            $this->audit->record('campaign.updated', 'catalog', $campaign, $old, $new);
        }

        return redirect()->route('admin.campaigns.index')->with('success', 'کمپین به‌روزرسانی شد.');
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        if ($campaign->orders()->exists()) {
            return back()->with('error', 'این کمپین در سفارش‌ها استفاده شده و قابل حذف نیست.');
        }

        $title = $campaign->title;
        $campaign->delete();
        $this->audit->record('campaign.deleted', 'catalog', $campaign, ['title' => $title], []);

        return redirect()->route('admin.campaigns.index')->with('success', 'کمپین حذف شد.');
    }
}

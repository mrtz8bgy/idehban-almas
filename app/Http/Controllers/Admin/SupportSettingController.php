<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\SlaRule;
use App\Models\TicketCategory;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** دسته‌بندی تیکت‌ها و قواعد SLA — مدیریت پشتیبانی */
class SupportSettingController extends Controller
{
    use AuthorizesRequests;

    /* ---------- دسته‌بندی‌ها ---------- */

    public function categories(Request $request): View
    {
        return view('admin.support.categories', [
            'categories' => TicketCategory::with(['slaRule', 'department'])->orderBy('id')->get(),
            'rules'      => SlaRule::orderBy('title')->get(),
            'departments' => Department::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'            => ['required', 'string', 'max:80'],
            'department_id'    => ['nullable', 'integer', 'exists:departments,id'],
            'default_priority' => ['required', 'in:low,medium,high,critical'],
            'sla_rule_id'      => ['nullable', 'integer', 'exists:sla_rules,id'],
        ], ['title.required' => 'عنوان دسته الزامی است.']);

        TicketCategory::create($data + ['is_active' => true]);

        return back()->with('success', 'دسته تیکت ایجاد شد.');
    }

    public function updateCategory(Request $request, TicketCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'title'            => ['required', 'string', 'max:80'],
            'department_id'    => ['nullable', 'integer', 'exists:departments,id'],
            'default_priority' => ['required', 'in:low,medium,high,critical'],
            'sla_rule_id'      => ['nullable', 'integer', 'exists:sla_rules,id'],
            'is_active'        => ['nullable', 'boolean'],
        ]);

        $category->update([
            'title'            => $data['title'],
            'department_id'    => $data['department_id'] ?? null,
            'default_priority' => $data['default_priority'],
            'sla_rule_id'      => $data['sla_rule_id'] ?? null,
            'is_active'        => (bool) ($data['is_active'] ?? false),
        ]);

        return back()->with('success', 'دسته تیکت به‌روزرسانی شد.');
    }

    /* ---------- قواعد SLA ---------- */

    public function slaRules(Request $request): View
    {
        return view('admin.support.sla-rules', [
            'rules'      => SlaRule::with('category')->orderBy('title')->get(),
            'categories' => TicketCategory::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function storeSlaRule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'                  => ['required', 'string', 'max:100'],
            'category_id'            => ['nullable', 'integer', 'exists:ticket_categories,id'],
            'priority'               => ['nullable', 'in:low,medium,high,critical'],
            'first_response_minutes' => ['required', 'integer', 'min:1', 'max:100000'],
            'resolve_minutes'        => ['required', 'integer', 'min:1', 'max:100000', 'gte:first_response_minutes'],
        ], [
            'resolve_minutes.gte' => 'زمان حل باید بزرگ‌تر یا مساوی زمان پاسخ اول باشد.',
        ]);

        SlaRule::create($data + ['is_active' => true]);

        return back()->with('success', 'قاعده SLA ایجاد شد.');
    }

    public function updateSlaRule(Request $request, SlaRule $rule): RedirectResponse
    {
        $data = $request->validate([
            'title'                  => ['required', 'string', 'max:100'],
            'category_id'            => ['nullable', 'integer', 'exists:ticket_categories,id'],
            'priority'               => ['nullable', 'in:low,medium,high,critical'],
            'first_response_minutes' => ['required', 'integer', 'min:1', 'max:100000'],
            'resolve_minutes'        => ['required', 'integer', 'min:1', 'max:100000', 'gte:first_response_minutes'],
            'is_active'              => ['nullable', 'boolean'],
        ]);

        $rule->update([
            'title'                  => $data['title'],
            'category_id'            => $data['category_id'] ?? null,
            'priority'               => $data['priority'] ?? null,
            'first_response_minutes' => $data['first_response_minutes'],
            'resolve_minutes'        => $data['resolve_minutes'],
            'is_active'              => (bool) ($data['is_active'] ?? false),
        ]);

        return back()->with('success', 'قاعده SLA به‌روزرسانی شد.');
    }
}

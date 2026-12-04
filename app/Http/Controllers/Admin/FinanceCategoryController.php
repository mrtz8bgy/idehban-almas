<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FinancialType;
use App\Http\Controllers\Controller;
use App\Models\FinancialCategory;
use App\Services\Finance\FinanceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** دسته‌های مالی درختی — فاز ۷ (M09) */
class FinanceCategoryController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected FinanceService $finance) {}

    public function index(Request $request): View
    {
        $categories = FinancialCategory::query()
            ->withCount('children')
            ->with('parent')
            ->orderBy('type')->orderBy('title')
            ->get()
            ->groupBy(fn ($c) => $c->type->value);

        return view('admin.finance.categories', [
            'categories' => $categories,
            'types'      => FinancialType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'     => ['required', 'string', 'max:120', Rule::unique('financial_categories', 'title')],
            'type'      => ['required', Rule::in(array_column(FinancialType::cases(), 'value'))],
            'parent_id' => ['nullable', 'integer', 'exists:financial_categories,id'],
        ]);

        $this->finance->createCategory(
            $data['parent_id'] ?: null,
            $data['title'],
            FinancialType::from($data['type']),
        );

        return back()->with('success', 'دسته مالی ایجاد شد.');
    }

    public function update(Request $request, FinancialCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'title'     => ['required', 'string', 'max:120', Rule::unique('financial_categories', 'title')->ignore($category->id)],
            'parent_id' => ['nullable', 'integer', 'exists:financial_categories,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->finance->updateCategory(
            $category,
            $data['title'],
            $data['parent_id'] ?: null,
            (bool) ($data['is_active'] ?? false),
        );

        return back()->with('success', 'دسته مالی به‌روزرسانی شد.');
    }

    public function toggle(FinancialCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', 'وضعیت دسته تغییر کرد.');
    }

    public function destroy(FinancialCategory $category): RedirectResponse
    {
        $this->finance->deleteCategory($category);

        return back()->with('success', 'دسته مالی حذف شد.');
    }
}

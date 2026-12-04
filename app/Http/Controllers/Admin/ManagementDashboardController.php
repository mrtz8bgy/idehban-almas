<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Contract;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentInstallment;
use App\Models\Project;
use App\Models\Requirement;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Services\Finance\FinanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Morilog\Jalali\Jalalian;

/*
| داشبورد مدیریتی — فاز ۷ (M10 / بخش ۲۸ سند اصلی)
| محتوای خوشه‌ای بر پایه مجوزها (docs/04 — گزارش‌های مدیریتی):
| مدیر کل همه خوشه‌ها؛ مدیر فروش خوشه فروش؛ مدیر بازاریابی خوشه بازار؛
| مدیر پشتیبانی خوشه پشتیبانی؛ مدیر فنی خوشه فنی؛ مدیر مالی خوشه مالی.
| معیار پذیرش ۵: اعداد با کوئری مستقیم DB منطبق‌اند (تست).
*/
class ManagementDashboardController extends Controller
{
    public function __construct(protected FinanceService $finance) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $sections = [];

        /* ---------- خوشه فروش ---------- */
        if ($user->can('sales.order.view')) {
            $orderScope = Order::query()
                ->when(! $user->can('sales.order.view_all'),
                    fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id)));
            $paymentScope = Payment::query()->where('status', 'confirmed')
                ->when(! $user->can('sales.payment.view_all'),
                    fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id)));

            $sections['sales'] = [
                'title' => 'فروش',
                'tiles' => [
                    ['label' => 'سفارش‌های این ماه', 'value' => (clone $orderScope)->whereMonth('created_at', now()->month)->count()],
                    ['label' => 'سفارش‌های جاری', 'value' => (clone $orderScope)->whereNotIn('status', ['canceled', 'lost'])->count()],
                    ['label' => 'وصولی کل (تأییدشده)', 'value' => (clone $paymentScope)->sum('amount'), 'money' => true],
                    ['label' => 'قراردادهای فعال', 'value' => Contract::query()
                        ->when(! $user->can('sales.contract.view_all'),
                            fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id)))
                        ->where('status', 'active')->count()],
                ],
            ];
        }

        /* ---------- خوشه بازاریابی ---------- */
        if ($user->can('mlm.marketer.view')) {
            $sections['marketing'] = [
                'title' => 'بازاریابی',
                'tiles' => [
                    ['label' => 'بازاریابان فعال', 'value' => DB::table('marketers')->where('status', 'active')->count()],
                    ['label' => 'انتساب‌های این ماه', 'value' => DB::table('attributions')->whereMonth('created_at', now()->month)->count()],
                    ['label' => 'پورسانت قابل پرداخت', 'value' => Commission::whereIn('status', ['payable'])->sum('amount'), 'money' => true],
                    ['label' => 'پورسانت پرداخت‌شده', 'value' => Commission::where('status', 'paid')->sum('amount'), 'money' => true],
                ],
            ];
        }

        /* ---------- خوشه پشتیبانی ---------- */
        if ($user->can('support.ticket.view')) {
            $ticketScope = Ticket::query()
                ->when(! $user->can('support.ticket.view_all'),
                    fn ($q) => $q->where(fn ($w) => $w->where('assignee_id', $user->id)->orWhere('opener_id', $user->id)));

            $sections['support'] = [
                'title' => 'پشتیبانی',
                'tiles' => [
                    ['label' => 'تیکت‌های باز', 'value' => (clone $ticketScope)->whereNotIn('status', ['resolved', 'closed'])->count()],
                    ['label' => 'نقض SLA', 'value' => (clone $ticketScope)
                        ->whereNotIn('status', ['resolved', 'closed'])
                        ->whereNotNull('sla_resolve_due')
                        ->where('sla_resolve_due', '<', now())->count()],
                    ['label' => 'نیازمندی‌های باز', 'value' => Requirement::whereNotIn('status', ['delivered', 'rejected'])->count()],
                ],
            ];
        }

        /* ---------- خوشه فنی ---------- */
        if ($user->can('project.project.view')) {
            $projectScope = Project::query()
                ->when(! $user->can('project.project.view_all'), fn ($q) => $q
                    ->where('manager_id', $user->id)
                    ->orWhereHas('members', fn ($m) => $m->where('project_members.user_id', $user->id)));

            $sections['tech'] = [
                'title' => 'فنی',
                'tiles' => [
                    ['label' => 'پروژه‌های در جریان', 'value' => (clone $projectScope)->where('status', 'in_progress')->count()],
                    ['label' => 'پروژه‌های دیرکرد', 'value' => (clone $projectScope)
                        ->whereIn('status', ['in_progress', 'qa'])
                        ->whereNotNull('due_date')->whereDate('due_date', '<', today())->count()],
                    ['label' => 'وظایف متوقف (مانع)', 'value' => Task::where('status', 'blocked')->count()],
                    ['label' => 'وظایف باز من', 'value' => Task::where('assignee_id', $user->id)->whereNotIn('status', ['done'])->count()],
                ],
            ];
        }

        /* ---------- خوشه مالی ---------- */
        if ($user->can('finance.report.view')) {
            [$from, $to] = FinanceService::jalaliRange((int) Jalalian::fromDateTime(now())->format('Y'), (int) Jalalian::fromDateTime(now())->format('n'));
            $ledger = $this->finance->ledgerSummary($from, $to);

            $receivable = Contract::where('status', 'active')->get()
                ->sum(fn ($c) => max(0, $c->total_amount - $c->payments()->where('status', 'confirmed')->sum('amount')));

            $sections['finance'] = [
                'title' => 'مالی',
                'tiles' => [
                    ['label' => 'درآمد این ماه (شمسی)', 'value' => $ledger['income'], 'money' => true],
                    ['label' => 'هزینه این ماه (شمسی)', 'value' => $ledger['expense'], 'money' => true],
                    ['label' => 'سود این ماه (شمسی)', 'value' => $ledger['net'], 'money' => true],
                    ['label' => 'مطالبات قراردادهای فعال', 'value' => $receivable, 'money' => true],
                    ['label' => 'برداشت در انتظار', 'value' => WithdrawalRequest::whereIn('status', ['pending', 'approved', 'processing'])->sum('amount'), 'money' => true],
                    ['label' => 'اقساط سررسیدشده', 'value' => PaymentInstallment::where('status', 'overdue')->count()],
                ],
            ];
        }

        return view('admin.management-dashboard', [
            'sections' => $sections,
            'isCeo'    => $user->hasRole('super-admin') || count($sections) >= 5,
        ]);
    }
}

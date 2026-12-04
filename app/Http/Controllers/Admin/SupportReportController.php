<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\View\View;

/** گزارش عملکرد پشتیبانی — میانگین پاسخ/حل، نرخ رعایت SLA، عملکرد کارشناسان، رضایت */
class SupportReportController extends Controller
{
    public function index(): View
    {
        $closed = [TicketStatus::Resolved->value, TicketStatus::Closed->value];

        // میانگین زمان پاسخ اول (دقیقه)
        $avgResponse = (int) round(Ticket::whereNotNull('first_response_at')->get()
            ->avg(fn ($t) => $t->first_response_at->diffInMinutes($t->created_at)) ?? 0);

        // میانگین زمان حل (دقیقه)
        $avgResolve = (int) round(Ticket::whereNotNull('resolved_at')->get()
            ->avg(fn ($t) => $t->resolved_at->diffInMinutes($t->created_at)) ?? 0);

        $totalWithSla = Ticket::whereNotNull('sla_resolve_due')->count();
        $complied = Ticket::whereNotNull('sla_resolve_due')
            ->whereNull('sla_resolve_breached_at')->count();
        $complianceRate = $totalWithSla > 0 ? (int) round($complied * 100 / $totalWithSla) : 100;

        // عملکرد کارشناسان
        $agents = User::whereHas('roles', fn ($r) => $r->whereIn('name', ['support-agent', 'support-manager']))
            ->withCount(['assignedTickets as total', 'assignedTickets as resolved_count' => fn ($q) => $q->whereIn('status', $closed)])
            ->get()
            ->map(function ($agent) {
                $agent->avg_rating = (float) (Ticket::where('assignee_id', $agent->id)->whereNotNull('satisfaction_rating')->avg('satisfaction_rating') ?? 0);
                $agent->breached = Ticket::where('assignee_id', $agent->id)->whereNotNull('sla_resolve_breached_at')->count();

                return $agent;
            });

        $satisfactionAvg = (float) (Ticket::whereNotNull('satisfaction_rating')->avg('satisfaction_rating') ?? 0);
        $openCount = Ticket::whereNotIn('status', $closed)->count();
        $breachedOpen = Ticket::whereNotIn('status', $closed)
            ->where(function ($w) {
                $w->whereNotNull('sla_response_breached_at')->orWhereNotNull('sla_resolve_breached_at');
            })->count();

        return view('admin.support.report', [
            'avgResponse'      => $avgResponse,
            'avgResolve'       => $avgResolve,
            'complianceRate'   => $complianceRate,
            'agents'           => $agents,
            'satisfactionAvg'  => $satisfactionAvg,
            'openCount'        => $openCount,
            'breachedOpen'     => $breachedOpen,
        ]);
    }
}

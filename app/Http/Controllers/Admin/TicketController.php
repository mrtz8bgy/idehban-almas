<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\SlaRule;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\Support\TicketService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TicketController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected TicketService $tickets) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Ticket::query()->with(['customer:id,code,display_name', 'assignee:id,fullname', 'category:id,title']);

        // کارشناس فقط تیکت‌های تخصیصی؛ مدیر با view_all همه
        $scoped = ! $user->can('support.ticket.view_all');
        if ($scoped) {
            $query->where('assignee_id', $user->id);
        }

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->where('code', 'like', "%{$q}%")
                ->orWhere('subject', 'like', "%{$q}%")
                ->orWhereHas('customer', fn ($c) => $c->where('display_name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%")));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($priority = $request->query('priority')) {
            $query->where('priority', $priority);
        }
        if ($category = $request->query('category')) {
            $query->where('category_id', $category);
        }
        if ($request->query('breached') === '1') {
            $query->where(function ($w) {
                $w->whereNotNull('sla_response_breached_at')->orWhereNotNull('sla_resolve_breached_at');
            });
        }

        $base = Ticket::query()
            ->when($scoped, fn ($qq) => $qq->where('assignee_id', $user->id));
        $counts = $base->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $breachedCount = (clone $base)->where(function ($w) {
            $w->whereNotNull('sla_response_breached_at')->orWhereNotNull('sla_resolve_breached_at');
        })->count();

        return view('admin.tickets.index', [
            'tickets'   => $query->orderByDesc('id')->paginate(25)->withQueryString(),
            'statuses'  => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'categories' => TicketCategory::where('is_active', true)->get(),
            'counts'    => $counts,
            'breachedCount' => $breachedCount,
            'scoped'    => $scoped,
            'filters'   => ['q' => $q, 'status' => $status, 'priority' => $priority, 'category' => $category, 'breached' => $request->query('breached')],
        ]);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorize('view', $ticket);
        $ticket->load(['customer', 'opener', 'assignee', 'category', 'assignments.assignee', 'assignments.assigner']);
        $messages = $ticket->messages()->with('sender:id,code,fullname')->get();

        $agents = User::where('status', 'active')
            ->whereHas('roles', fn ($r) => $r->whereIn('name', ['support-agent', 'support-manager', 'tech-manager']))
            ->orderBy('fullname')->get(['id', 'code', 'fullname']);

        return view('admin.tickets.show', [
            'ticket'   => $ticket,
            'messages' => $messages,
            'agents'   => $agents,
            'statuses' => TicketStatus::cases(),
            'nextStatuses' => collect($ticket->status->allowedTransitions()),
        ]);
    }

    /** پاسخ کارشناس — با یادداشت خصوصی اختیاری */
    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('respond', $ticket);

        $data = $request->validate([
            'body'       => ['required', 'string', 'max:5000'],
            'is_private' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,gif,pdf,zip,txt,doc,docx,xls,xlsx'],
        ], [
            'body.required' => 'متن پاسخ الزامی است.',
            'attachment.max' => 'حجم پیوست حداکثر ۲ مگابایت است.',
        ]);

        $attachment = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $path = $file->store('ticket-attachments', 'local');
            $attachment = ['path' => $path, 'name' => $file->getClientOriginalName()];
        }

        $this->tickets->reply($ticket, $request->user(), $data['body'], (bool) ($data['is_private'] ?? false), $attachment);

        return back()->with('success', 'پاسخ ثبت شد.');
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('assign', $ticket);

        $data = $request->validate([
            'assignee_id' => ['required', 'integer', 'exists:users,id'],
            'note'        => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $this->tickets->assign($ticket, $data['assignee_id'], $request->user(), $data['note'] ?? null);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'تیکت تخصیص یافت.');
    }

    public function setStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string'],
            'note'   => ['nullable', 'string', 'max:300'],
        ]);

        $to = TicketStatus::tryFrom($data['status']);
        if (! $to) {
            return back()->withErrors(['status' => 'وضعیت نامعتبر است.']);
        }

        // بستن تیکت نیازمند مجوز close؛ گذارهای دیگر برای کارشناس پاسخ‌گو
        if ($to === TicketStatus::Closed) {
            $this->authorize('close', $ticket);
        } else {
            $this->authorize('respond', $ticket);
        }

        try {
            $this->tickets->changeStatus($ticket, $to, $request->user(), $data['note'] ?? null);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'وضعیت تیکت به «'.$to->label().'» تغییر کرد.');
    }

    /** دانلود پیوست — فقط دارندگان مجوز مشاهده تیکت */
    public function attachment(Request $request, Ticket $ticket, TicketMessage $message)
    {
        $this->authorize('view', $ticket);

        if ($message->ticket_id !== $ticket->id || ! $message->attachment_path) {
            abort(404);
        }

        // یادداشت خصوصی فقط برای کارشناسان
        if ($message->is_private && ! $request->user()->can('support.ticket.respond')) {
            abort(403);
        }

        return Storage::disk('local')->download($message->attachment_path, $message->attachment_name);
    }
}

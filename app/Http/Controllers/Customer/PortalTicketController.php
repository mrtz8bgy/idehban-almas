<?php

namespace App\Http\Controllers\Customer;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Services\Support\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** تیکت‌های مشتری — فقط تیکت‌های پرونده خودش */
class PortalTicketController extends Controller
{
    public function __construct(protected TicketService $tickets) {}

    protected function customer()
    {
        return $this->tickets->customerOf(auth()->user());
    }

    public function index(): View
    {
        $customer = $this->customer();
        abort_if(! $customer, 403);

        $tickets = Ticket::where('customer_id', $customer->id)
            ->with('category:id,title')
            ->orderByDesc('id')->paginate(15);

        return view('portal.tickets.index', ['customer' => $customer, 'tickets' => $tickets]);
    }

    public function create(): View
    {
        abort_if(! $this->customer(), 403);

        return view('portal.tickets.create', [
            'categories' => TicketCategory::where('is_active', true)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:ticket_categories,id'],
            'subject'     => ['required', 'string', 'max:150'],
            'body'        => ['required', 'string', 'max:5000'],
        ], [
            'subject.required' => 'عنوان تیکت الزامی است.',
            'body.required'    => 'متن تیکت الزامی است.',
        ]);

        try {
            $ticket = $this->tickets->create($data, $request->user(), 'panel');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('portal.tickets.show', $ticket)
            ->with('success', "تیکت {$ticket->code} ثبت شد؛ کارشناسان ما در اولین فرصت بررسی می‌کنند.");
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $customer = $this->customer();
        abort_if(! $customer || $ticket->customer_id !== $customer->id, 403); // محدوده افقی

        $ticket->load('category');
        $messages = $ticket->publicMessages()->with('sender:id,code,fullname')->get();

        return view('portal.tickets.show', [
            'ticket'   => $ticket,
            'messages' => $messages,
        ]);
    }

    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        $customer = $this->customer();
        abort_if(! $customer || $ticket->customer_id !== $customer->id, 403);

        $data = $request->validate([
            'body'       => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,gif,pdf,zip,txt,doc,docx,xls,xlsx'],
        ], ['body.required' => 'متن پاسخ الزامی است.']);

        $attachment = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $path = $file->store('ticket-attachments', 'local');
            $attachment = ['path' => $path, 'name' => $file->getClientOriginalName()];
        }

        $this->tickets->reply($ticket, $request->user(), $data['body'], false, $attachment);

        return back()->with('success', 'پاسخ شما ثبت شد.');
    }

    /** دانلود پیوست — فقط مشتریِ صاحب تیکت */
    public function attachmentDownload(Request $request, Ticket $ticket, $messageId)
    {
        $customer = $this->customer();
        abort_if(! $customer || $ticket->customer_id !== $customer->id, 403);

        $message = \App\Models\TicketMessage::where('ticket_id', $ticket->id)
            ->where('id', (int) $messageId)
            ->where('is_private', false)
            ->whereNotNull('attachment_path')
            ->firstOrFail();

        return Storage::disk('local')->download($message->attachment_path, $message->attachment_name);
    }

    /** ثبت رضایت پس از حل */
    public function rate(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'note'   => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $this->tickets->rate($ticket, $request->user(), (int) $data['rating'], $data['note'] ?? null);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'از ثبت رضایت شما سپاسگزاریم.');
    }
}

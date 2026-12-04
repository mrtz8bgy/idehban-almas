<?php

namespace App\Services\Support;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\SlaRule;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketMessage;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Notifications\SlaWarningNotification;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * سرویس تیکت — گردش ۸ وضعیتی + SLA قاعده‌مند (docs/05 §۶)
 * due در لحظه ایجاد محاسبه؛ اولین پاسخ کارشناس ثبت می‌شود؛
 * تایمر حل با شاخه‌های انتظار متوقف نمی‌شود (فقط ثبت می‌شود).
 */
class TicketService
{
    public function __construct(protected AuditService $audit) {}

    /** یافتن پرونده مشتری متصل به کاربر پنل */
    public function customerOf(User $user): ?Customer
    {
        return Customer::where('user_id', $user->id)->first();
    }

    /** ایجاد تیکت — از پنل مشتری یا پنل مدیریت */
    public function create(array $data, User $actor, string $channel = 'panel'): Ticket
    {
        return DB::transaction(function () use ($data, $actor, $channel) {
            $category = \App\Models\TicketCategory::where('is_active', true)->findOrFail($data['category_id']);

            $priority = $data['priority'] ?? $category->default_priority;
            if (! in_array($priority, TicketPriority::values(), true)) {
                throw ValidationException::withMessages(['priority' => 'اولویت نامعتبر است.']);
            }

            // مشتری: برای پنل مشتری از اتصال کاربر؛ برای پنل مدیریت از ورودی
            $customer = null;
            if ($channel === 'panel') {
                $customer = $this->customerOf($actor);
                if (! $customer) {
                    throw ValidationException::withMessages(['customer' => 'حساب شما به پرونده مشتری متصل نیست.']);
                }
            } else {
                $customer = isset($data['customer_id']) ? Customer::find($data['customer_id']) : null;
            }

            $rule = SlaRule::resolveFor($category->id, $priority);
            $now = now();

            $ticket = Ticket::create([
                'code'                    => Ticket::nextCode(),
                'customer_id'             => $customer?->id,
                'opener_id'               => $actor->id,
                'channel'                 => $channel,
                'category_id'             => $category->id,
                'priority'                => $priority,
                'status'                  => TicketStatus::New,
                'subject'                 => $data['subject'],
                'body'                    => $data['body'],
                'sla_first_response_due'  => $rule ? $now->copy()->addMinutes($rule->first_response_minutes) : null,
                'sla_resolve_due'         => $rule ? $now->copy()->addMinutes($rule->resolve_minutes) : null,
                'assignee_id'             => $channel === 'admin' ? ($data['assignee_id'] ?? null) : null,
            ]);

            // بدنه اولیه به‌عنوان پیام مشتری ثبت می‌شود
            TicketMessage::create([
                'ticket_id'   => $ticket->id,
                'sender_id'   => $actor->id,
                'sender_role' => $channel === 'panel' ? 'customer' : 'staff',
                'body'        => $data['body'],
                'created_at'  => $now,
            ]);

            TicketStatusHistory::create([
                'ticket_id'  => $ticket->id,
                'to_status'  => TicketStatus::New->value,
                'user_id'    => $actor->id,
                'note'       => 'ایجاد تیکت',
                'created_at' => $now,
            ]);

            if ($ticket->assignee_id) {
                $this->recordAssignment($ticket, $ticket->assignee_id, $actor, 'تخصیص هم‌زمان با ایجاد');
                $ticket->update(['status' => TicketStatus::Assigned->value]);
            }

            $this->audit->record('ticket.created', 'support', $ticket, [], [
                'code'      => $ticket->code,
                'customer'  => $customer?->code,
                'priority'  => $priority,
                'response_due' => $ticket->sla_first_response_due?->format('Y-m-d H:i'),
                'resolve_due'  => $ticket->sla_resolve_due?->format('Y-m-d H:i'),
            ]);

            return $ticket;
        });
    }

    /** پاسخ به تیکت — مشتری از پنل، کارشناس از پنل مدیریت */
    public function reply(Ticket $ticket, User $sender, string $body, bool $isPrivate = false, ?array $attachment = null): TicketMessage
    {
        if ($ticket->status === TicketStatus::Closed) {
            throw ValidationException::withMessages(['body' => 'تیکت بسته‌شده است و پاسخ جدید نمی‌پذیرد.']);
        }

        $isStaff = $sender->can('support.ticket.respond') || $sender->hasRole('support-manager') || $sender->hasRole('support-agent');
        if ($isPrivate && ! $isStaff) {
            throw ValidationException::withMessages(['body' => 'یادداشت خصوصی فقط برای کارشناسان است.']);
        }

        return DB::transaction(function () use ($ticket, $sender, $body, $isPrivate, $attachment, $isStaff) {
            $message = TicketMessage::create([
                'ticket_id'        => $ticket->id,
                'sender_id'        => $sender->id,
                'sender_role'      => $isStaff ? 'staff' : 'customer',
                'body'             => $body,
                'is_private'       => $isPrivate,
                'attachment_path'  => $attachment['path'] ?? null,
                'attachment_name'  => $attachment['name'] ?? null,
                'created_at'       => now(),
            ]);

            $updates = [];

            // اولین پاسخ غیرخصوصی کارشناس → ثبت زمان پاسخ اول
            if ($isStaff && ! $isPrivate && $ticket->first_response_at === null) {
                $updates['first_response_at'] = now();
            }

            // پاسخ مشتری روی «منتظر مشتری» → بازگشت به در حال انجام (تایمر حل ادامه دارد)
            if (! $isStaff && ! $isPrivate && $ticket->status === TicketStatus::WaitingCustomer) {
                $updates['status'] = TicketStatus::InProgress->value;
                TicketStatusHistory::create([
                    'ticket_id'  => $ticket->id,
                    'from_status' => TicketStatus::WaitingCustomer->value,
                    'to_status'  => TicketStatus::InProgress->value,
                    'user_id'    => $sender->id,
                    'note'       => 'بازگشت به چرخه پس از پاسخ مشتری',
                    'created_at' => now(),
                ]);
            }

            if ($updates !== []) {
                $ticket->update($updates);
            }

            $this->audit->record('ticket.replied', 'support', $ticket, [], [
                'message'    => $message->id,
                'by'         => $sender->fullname,
                'is_private' => $isPrivate,
            ]);

            return $message;
        });
    }

    /** تخصیص به کارشناس */
    public function assign(Ticket $ticket, int $assigneeId, User $actor, ?string $note = null): void
    {
        $assignee = User::findOrFail($assigneeId);

        DB::transaction(function () use ($ticket, $assignee, $actor, $note) {
            $from = $ticket->status;

            $ticket->update(['assignee_id' => $assignee->id]);
            $this->recordAssignment($ticket, $assignee->id, $actor, $note);

            // از جدید/در انتظار بررسی → تخصیص‌یافته؛ در سایر وضعیت‌ها فقط تعویض مسئول
            if (in_array($from, [TicketStatus::New, TicketStatus::PendingReview], true)) {
                $ticket->update(['status' => TicketStatus::Assigned->value]);
                TicketStatusHistory::create([
                    'ticket_id'  => $ticket->id,
                    'from_status' => $from->value,
                    'to_status'  => TicketStatus::Assigned->value,
                    'user_id'    => $actor->id,
                    'note'       => 'تخصیص به '.$assignee->fullname,
                    'created_at' => now(),
                ]);
            } else {
                TicketStatusHistory::create([
                    'ticket_id'  => $ticket->id,
                    'from_status' => $from->value,
                    'to_status'  => $from->value,
                    'user_id'    => $actor->id,
                    'note'       => 'تعویض مسئول به '.$assignee->fullname,
                    'created_at' => now(),
                ]);
            }

            $this->audit->record('ticket.assigned', 'support', $ticket, [], [
                'assignee' => $assignee->fullname, 'by' => $actor->fullname,
            ]);
        });
    }

    /** گذار وضعیت با ماشین وضعیت */
    public function changeStatus(Ticket $ticket, TicketStatus $to, User $actor, ?string $note = null): void
    {
        DB::transaction(function () use ($ticket, $to, $actor, $note) {
            $from = $ticket->status;

            if ($from === $to) {
                return;
            }

            if (! in_array($to, $from->allowedTransitions(), true)) {
                throw ValidationException::withMessages([
                    'status' => "گذار از «{$from->label()}» به «{$to->label()}» مجاز نیست.",
                ]);
            }

            $updates = ['status' => $to->value];
            if ($to === TicketStatus::Resolved) {
                $updates['resolved_at'] = now();
            }
            if ($to === TicketStatus::Closed) {
                $updates['closed_at'] = now();
            }

            $ticket->update($updates);

            TicketStatusHistory::create([
                'ticket_id'  => $ticket->id,
                'from_status' => $from->value,
                'to_status'  => $to->value,
                'user_id'    => $actor->id,
                'note'       => $note,
                'created_at' => now(),
            ]);

            $this->audit->record('ticket.status_changed', 'support', $ticket,
                ['status' => $from->value], ['status' => $to->value, 'note' => $note]);
        });
    }

    /** رضایت‌سنجی مشتری پس از حل */
    public function rate(Ticket $ticket, User $customerUser, int $rating, ?string $note): void
    {
        $customer = $this->customerOf($customerUser);
        if (! $customer || $ticket->customer_id !== $customer->id) {
            abort(403);
        }

        if (! in_array($ticket->status, [TicketStatus::Resolved, TicketStatus::Closed], true)) {
            throw ValidationException::withMessages(['rating' => 'رضایت‌سنجی فقط پس از حل‌شدن تیکت امکان‌پذیر است.']);
        }

        if ($ticket->satisfaction_rating !== null) {
            throw ValidationException::withMessages(['rating' => 'برای این تیکت قبلاً رضایت ثبت شده است.']);
        }

        $ticket->update([
            'satisfaction_rating' => $rating,
            'satisfaction_note'   => $note,
        ]);

        $this->audit->record('ticket.rated', 'support', $ticket, [], [
            'rating' => $rating, 'note' => $note,
        ]);
    }

    /** Scheduler هر ۱۵ دقیقه — هشدار ۷۵٪ + علامت تأخیر */
    public function checkSla(): array
    {
        $warned = 0;
        $breached = 0;
        $now = now();

        Ticket::whereNotIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])
            ->whereNotNull('sla_resolve_due')
            ->chunkById(200, function ($tickets) use (&$warned, &$breached, $now) {
                foreach ($tickets as $ticket) {
                    $updates = [];

                    // هشدار ۷۵٪ مهلت حل — کل پنجره: ایجاد → مهلت حل؛ سپری‌شده: ایجاد → اکنون
                    if ($ticket->sla_warned_at === null) {
                        $totalMinutes = $ticket->created_at->diffInMinutes($ticket->sla_resolve_due, false);
                        $elapsedMinutes = $ticket->created_at->diffInMinutes($now, false);
                        if ($totalMinutes > 0 && $elapsedMinutes >= floor($totalMinutes * 0.75)
                            && $ticket->sla_resolve_due->isFuture()) {
                            $updates['sla_warned_at'] = $now;
                        }
                    }

                    // نقض مهلت پاسخ اول
                    if ($ticket->sla_response_breached_at === null
                        && $ticket->first_response_at === null
                        && $ticket->sla_first_response_due
                        && $now->greaterThan($ticket->sla_first_response_due)) {
                        $updates['sla_response_breached_at'] = $now;
                    }

                    // نقض مهلت حل
                    if ($ticket->sla_resolve_breached_at === null
                        && $now->greaterThan($ticket->sla_resolve_due)) {
                        $updates['sla_resolve_breached_at'] = $now;
                    }

                    if ($updates !== []) {
                        $ticket->update($updates);
                        if (isset($updates['sla_warned_at'])) {
                            $warned++;
                            optional($ticket->assignee)->notify(new SlaWarningNotification($ticket));
                        }
                        if (isset($updates['sla_resolve_breached_at']) || isset($updates['sla_response_breached_at'])) {
                            $breached++;
                        }
                    }
                }
            });

        return ['warned' => $warned, 'breached' => $breached];
    }

    protected function recordAssignment(Ticket $ticket, int $assigneeId, User $actor, ?string $note): void
    {
        TicketAssignment::create([
            'ticket_id'  => $ticket->id,
            'assignee_id' => $assigneeId,
            'assigned_by' => $actor->id,
            'note'       => $note,
            'created_at' => now(),
        ]);
    }
}

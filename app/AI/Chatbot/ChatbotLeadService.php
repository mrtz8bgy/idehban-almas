<?php

namespace App\AI\Chatbot;

use App\Models\Ai\AiChatbotLead;
use App\Models\Ai\AiChatbotSession;
use App\Models\Lead;
use App\Models\LeadHistory;
use App\Models\LeadSource;
use App\Models\LeadStatus;
use App\Models\Product;
use App\Models\TicketCategory;
use App\Models\User;
use App\Notifications\AiNotification;
use App\Services\Crm\LeadService;
use App\Services\Sales\OrderService;
use App\Services\Support\TicketService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ثبت درخواست از چت‌بات در CRM موجود — فقط با رضایت صریح کاربر.
 * همان الگوی فرم «درخواست مشاوره» سایت (سرنخ با منبع «چت‌بات سایت») + جزئیات تکمیلی در ai_chatbot_leads.
 * مشتری واردشده با پرونده متصل: درخواست پشتیبانی → تیکت واقعی در ماژول پشتیبانی.
 */
class ChatbotLeadService
{
    public const KINDS = [
        'consultation' => 'درخواست مشاوره',
        'sales'        => 'خرید / استعلام قیمت',
        'demo'         => 'درخواست دمو',
        'support'      => 'درخواست پشتیبانی',
        'handoff'      => 'گفتگو با کارشناس',
    ];

    public function __construct(protected TicketService $tickets) {}

    public function submit(AiChatbotSession $session, array $data, string $consentText, ?User $user): array
    {
        return DB::transaction(function () use ($session, $data, $consentText, $user) {
            // مشتری واردشده + پشتیبانی → تیکت واقعی
            if ($data['kind'] === 'support' && $user && ($customer = $this->tickets->customerOf($user))) {
                $category = TicketCategory::where('is_active', true)->orderBy('id')->first();
                if ($category) {
                    $ticket = $this->tickets->create([
                        'category_id' => $category->id,
                        'subject'     => 'درخواست پشتیبانی از چت‌بات: '.Str::limit($data['need_type'] ?? ($data['message'] ?? 'پشتیبانی'), 120),
                        'body'        => $this->body($session, $data),
                    ], $user, 'panel');
                    $session->update(['ticket_id' => $ticket->id, 'customer_id' => $customer->id, 'status' => 'handed_off', 'handoff_requested_at' => now()]);
                    audit('ai.chatbot.ticket_created', 'ai', $ticket, [], ['session' => $session->public_id]);

                    return ['type' => 'ticket', 'code' => $ticket->code, 'message' => "تیکت پشتیبانی شما با کد {$ticket->code} ثبت شد و از طریق پنل مشتری قابل پیگیری است."];
                }
            }

            $source = LeadSource::where('title', 'چت‌بات سایت')->first()
                ?? LeadSource::create(['title' => 'چت‌بات سایت', 'is_active' => true, 'sort' => 98]);
            $product = ! empty($data['product_id']) ? Product::published()->find($data['product_id']) : null;
            $ownerId = OrderService::defaultSalesOwner();

            $lead = Lead::create([
                'code'                => LeadService::nextCode(),
                'full_name'           => $data['full_name'],
                'mobile'              => $data['mobile'],
                'email'               => $data['email'] ?? null,
                'description'         => Str::limit(self::KINDS[$data['kind']].' از چت‌بات سایت: '.($data['message'] ?? ''), 1000),
                'source_id'           => $source->id,
                'status_id'           => LeadStatus::orderBy('sort')->value('id'),
                'owner_user_id'       => $ownerId,
                'expected_product_id' => $product?->id,
                'follow_up_at'        => now()->addDay(),
            ]);

            LeadHistory::create([
                'lead_id'      => $lead->id,
                'to_status_id' => $lead->status_id,
                'body'         => 'ثبت سرنخ از چت‌بات سایت ('.self::KINDS[$data['kind']].') با رضایت کاربر',
                'occurred_at'  => now(),
            ]);

            AiChatbotLead::create([
                'session_id'             => $session->id,
                'lead_id'                => $lead->id,
                'kind'                   => $data['kind'],
                'business_name'          => $data['business_name'] ?? null,
                'need_type'              => $data['need_type'] ?? null,
                'interested_product_id'  => $product?->id,
                'preferred_contact_time' => $data['preferred_contact_time'] ?? null,
                'priority'               => in_array($data['kind'], ['support', 'handoff'], true) ? 'high' : 'medium',
                'consent_at'             => now(),
                'consent_text'           => $consentText,
                'summary'                => $this->summary($session),
            ]);

            $session->update(['lead_id' => $lead->id, 'status' => 'handed_off', 'handoff_requested_at' => now()]);
            audit('lead.from_chatbot', 'crm', $lead, [], ['code' => $lead->code, 'kind' => $data['kind']]);

            $this->notify($lead, $data['kind'], $ownerId);

            return ['type' => 'lead', 'code' => $lead->code, 'message' => 'درخواست شما با کد پیگیری '.$lead->code.' ثبت شد. کارشناسان ما به‌زودی با شما تماس می‌گیرند.'];
        });
    }

    protected function notify(Lead $lead, string $kind, ?int $ownerId): void
    {
        $recipients = collect();
        if ($ownerId) {
            $recipients->push(User::find($ownerId));
        }
        if ($kind === 'support') {
            $recipients = $recipients->merge(User::where('status', 'active')->whereHas('roles', fn ($q) => $q->where('roles.name', 'support-manager'))->get());
        }
        $recipients->filter()->unique('id')->each(fn (User $u) => $u->notify(new AiNotification(
            'درخواست جدید از چت‌بات: '.self::KINDS[$kind],
            "{$lead->full_name} — {$lead->code}",
            route('admin.leads.show', $lead),
            in_array($kind, ['support', 'handoff'], true) ? 'warning' : 'info',
        )));
    }

    protected function body(AiChatbotSession $session, array $data): string
    {
        return trim(($data['message'] ?? '')."\n\n— خلاصه گفتگو با چت‌بات —\n".$this->summary($session));
    }

    /** خلاصه متنی آخرین پیام‌های گفتگو برای کارشناس (بدون فراخوانی مدل) */
    protected function summary(AiChatbotSession $session): string
    {
        return $session->messages()->whereIn('role', ['user', 'assistant'])->latest('id')->take(8)->get()->reverse()
            ->map(fn ($m) => ($m->role === 'user' ? 'کاربر: ' : 'دستیار: ').Str::limit($m->content, 200))->implode("\n");
    }
}

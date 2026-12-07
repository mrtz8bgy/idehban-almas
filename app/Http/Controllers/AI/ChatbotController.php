<?php

namespace App\Http\Controllers\AI;

use App\AI\Chatbot\ChatbotLeadService;
use App\AI\Chatbot\ChatbotService;
use App\AI\Services\AiSettings;
use App\Http\Controllers\Controller;
use App\Models\Ai\AiChatbotSession;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * API چت‌بات عمومی — Session + CSRF؛ شناسه جلسه فقط در Session سرور (نه ورودی کاربر) نگه‌داری می‌شود
 * تا هیچ بازدیدکننده‌ای نتواند گفتگوی دیگری را بخواند.
 */
class ChatbotController extends Controller
{
    protected const SESSION_KEY = 'ai_chatbot_session';

    public function __construct(protected ChatbotService $chatbot, protected AiSettings $settings) {}

    public function session(Request $request): JsonResponse
    {
        if (! $this->chatbot->isAvailable()) {
            return response()->json(['enabled' => false]);
        }

        $session = $this->chatbot->resolveSession($request->session()->get(self::SESSION_KEY), $request->user()?->id, null, null, false);

        return response()->json([
            'enabled'  => true,
            'title'    => $this->settings->get('chatbot.title'),
            'welcome'  => $this->settings->get('chatbot.welcome'),
            'consent'  => $this->settings->get('chatbot.consent_text'),
            'kinds'    => ChatbotLeadService::KINDS,
            'products' => Product::published()->orderBy('sort')->get(['id', 'name'])->toArray(),
            'history'  => $session ? $this->chatbot->history($session) : [],
            'handed_off' => $session?->status === 'handed_off',
            'user'     => $request->user() ? ['name' => $request->user()->fullname, 'mobile' => $request->user()->mobile, 'email' => $request->user()->email] : null,
        ]);
    }

    public function message(Request $request): JsonResponse
    {
        if (! $this->chatbot->isAvailable()) {
            return response()->json(['message' => 'چت‌بات در حال حاضر غیرفعال است.'], 503);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:'.(int) config('idehban-ai.chatbot.max_message_length', 1500)],
        ], ['message.max' => 'پیام بیش از حد طولانی است.']);

        // سقف روزانه هر IP (جلوگیری از سوءاستفاده و هزینه)
        $ipKey = 'ai-chatbot-ip:'.hash('sha256', (string) $request->ip()).':'.now()->toDateString();
        $count = Cache::increment($ipKey);
        if ($count === 1) {
            Cache::put($ipKey, 1, now()->endOfDay());
        }
        if ($count > (int) $this->settings->get('chatbot.daily_ip_limit', 200)) {
            return response()->json(['message' => 'سقف پیام روزانه به پایان رسیده است. لطفاً فردا تلاش کنید یا با پشتیبانی تماس بگیرید.'], 429);
        }

        $session = $this->chatbot->resolveSession($request->session()->get(self::SESSION_KEY), $request->user()?->id, $request->ip(), $request->userAgent());
        $request->session()->put(self::SESSION_KEY, $session->public_id);

        $result = $this->chatbot->reply($session, $data['message']);

        return response()->json($result);
    }

    public function lead(Request $request, ChatbotLeadService $leads): JsonResponse
    {
        if (! $this->chatbot->isAvailable()) {
            return response()->json(['message' => 'چت‌بات در حال حاضر غیرفعال است.'], 503);
        }

        $request->merge(['mobile' => to_en_digits((string) $request->input('mobile'))]);
        $data = $request->validate([
            'kind'        => ['required', Rule::in(array_keys(ChatbotLeadService::KINDS))],
            'full_name'   => ['required', 'string', 'min:2', 'max:150'],
            'mobile'      => ['required', 'regex:/^09\d{9}$/'],
            'email'       => ['nullable', 'email', 'max:190'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'need_type'   => ['nullable', 'string', 'max:150'],
            'product_id'  => ['nullable', 'integer'],
            'preferred_contact_time' => ['nullable', 'string', 'max:100'],
            'message'     => ['nullable', 'string', 'max:1000'],
            'consent'     => ['accepted'],
        ], [
            'consent.accepted' => 'برای ثبت درخواست، موافقت با تماس الزامی است.',
            'mobile.regex'     => 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
            'full_name.required' => 'نام الزامی است.',
        ]);

        $session = $this->chatbot->resolveSession($request->session()->get(self::SESSION_KEY), $request->user()?->id, $request->ip(), $request->userAgent());
        $request->session()->put(self::SESSION_KEY, $session->public_id);

        $result = $leads->submit($session, $data, (string) $this->settings->get('chatbot.consent_text'), $request->user());
        $this->chatbot->store($session, 'system', $result['message']);

        return response()->json($result);
    }

    public function reset(Request $request): JsonResponse
    {
        $publicId = $request->session()->pull(self::SESSION_KEY);
        if ($publicId) {
            AiChatbotSession::where('public_id', $publicId)->where('status', 'active')->update(['status' => 'closed']);
        }

        return response()->json(['ok' => true]);
    }
}

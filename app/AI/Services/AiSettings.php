<?php

namespace App\AI\Services;

use App\Models\Ai\AiSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * تنظیمات قابل تغییر ماژول AI در پنل (جدول مستقل ai_settings تا تنظیمات قبلی سامانه دست‌نخورده بماند).
 */
class AiSettings
{
    public const CACHE_KEY = 'idehban-ai.settings';

    public const DEFAULTS = [
        // چت‌بات
        'chatbot.enabled'          => false,      // پیش‌فرض خاموش تا مدیر تنظیم کند
        'chatbot.model'            => null,
        'chatbot.title'            => 'دستیار هوشمند ایده‌بان',
        'chatbot.welcome'          => 'سلام! من دستیار هوشمند ایده‌بان الماس هستم. درباره خدمات، محصولات یا ثبت درخواست مشاوره می‌توانم کمکتان کنم.',
        'chatbot.extra_instructions' => null,
        'chatbot.fallback_message' => 'متأسفانه اطلاعات کافی برای پاسخ دقیق به این سؤال ندارم. می‌توانید درخواست تماس کارشناس ثبت کنید.',
        'chatbot.consent_text'     => 'با ثبت این فرم موافقت می‌کنم که ایده‌بان الماس برای پیگیری درخواستم با من تماس بگیرد.',
        'chatbot.session_message_limit' => 40,
        'chatbot.daily_ip_limit'   => 200,
        'chatbot.show_prices'      => true,      // قیمت فقط از جدول تعرفه فعال خوانده می‌شود

        // دستیار مدیریتی
        'assistant.model'          => null,
        'assistant.enabled'        => true,

        // پایگاه دانش
        'knowledge.embedding_model' => null,     // خالی = جست‌وجوی کلیدواژه‌ای

        // مصرف و هزینه
        'usage.currency'           => 'USD',
        'usage.monthly_budget'     => null,      // در واحد usage.currency — خالی = بدون سقف
        'usage.alert_percent'      => 80,
        'usage.hard_stop'          => true,      // توقف فراخوانی پس از عبور از سقف

        // پایش
        'mcp.last_known_url'       => null,
    ];

    protected ?array $loaded = null;

    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $stored = Cache::remember(self::CACHE_KEY, 300, function () {
            if (! Schema::hasTable('ai_settings')) {
                return [];
            }

            return AiSetting::query()->pluck('value', 'key')
                ->map(fn ($v) => $v === null ? null : json_decode($v, true))
                ->all();
        });

        return $this->loaded = array_merge(self::DEFAULTS, $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    public function set(array $values, ?int $userId = null): void
    {
        foreach ($values as $key => $value) {
            AiSetting::updateOrCreate(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'updated_by' => $userId]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }
}

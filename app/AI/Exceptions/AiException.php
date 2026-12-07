<?php

namespace App\AI\Exceptions;

use RuntimeException;
use Throwable;

/**
 * خطای استاندارد ماژول AI — پیام فارسی قابل نمایش + کد خطا + شناسه پیگیری.
 * جزئیات فنی (پیام Provider، stack trace) فقط در لاگ سرور ثبت می‌شود.
 */
class AiException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        public readonly string $userMessage,
        public readonly string $traceId,
        public readonly int $httpStatus = 503,
        ?Throwable $previous = null,
        string $technical = '',
    ) {
        parent::__construct($technical !== '' ? $technical : $userMessage, 0, $previous);
    }

    public static function make(string $code, ?string $traceId = null, ?Throwable $previous = null, string $technical = ''): self
    {
        $traceId ??= self::newTraceId();

        [$message, $status] = match ($code) {
            'disabled'            => ['ماژول هوش مصنوعی در حال حاضر غیرفعال است.', 503],
            'provider_missing'    => ['هیچ Provider فعالی برای هوش مصنوعی تعریف نشده است.', 503],
            'model_missing'       => ['مدل هوش مصنوعی برای این بخش تعیین نشده است.', 503],
            'invalid_key'         => ['کلید API ارائه‌دهنده هوش مصنوعی نامعتبر است.', 502],
            'unsupported_region'  => ['ارائه‌دهنده هوش مصنوعی درخواست را به دلیل محدودیت منطقه‌ای رد کرد.', 502],
            'rate_limited'        => ['محدودیت تعداد درخواست ارائه‌دهنده هوش مصنوعی فعال شده است؛ کمی بعد تلاش کنید.', 429],
            'quota_exceeded'      => ['اعتبار یا سهمیه ارائه‌دهنده هوش مصنوعی به پایان رسیده است.', 402],
            'budget_exceeded'     => ['سقف مصرف تعیین‌شده برای هوش مصنوعی به پایان رسیده است.', 429],
            'timeout'             => ['پاسخ ارائه‌دهنده هوش مصنوعی در زمان مقرر دریافت نشد.', 504],
            'connection_failed'   => ['ارتباط با ارائه‌دهنده هوش مصنوعی برقرار نشد.', 503],
            'incomplete_response' => ['پاسخ دریافتی از هوش مصنوعی ناقص یا نامعتبر بود.', 502],
            'provider_error'      => ['ارائه‌دهنده هوش مصنوعی با خطا مواجه شد.', 502],
            'embedding_failed'    => ['تولید بردار معنایی (Embedding) ناموفق بود.', 502],
            'file_processing'     => ['پردازش فایل ناموفق بود.', 422],
            default               => ['خطای داخلی ماژول هوش مصنوعی.', 500],
        };

        return new self($code, $message, $traceId, $status, $previous, $technical);
    }

    public static function newTraceId(): string
    {
        return 'AI-'.strtoupper(bin2hex(random_bytes(5)));
    }

    /** پیام کامل برای نمایش عمومی (بدون جزئیات داخلی) */
    public function publicMessage(): string
    {
        return $this->userMessage.' (کد پیگیری: '.$this->traceId.')';
    }
}

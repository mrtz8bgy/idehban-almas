<?php

namespace App\AI\Security;

/**
 * پاک‌سازی داده‌ها پیش از ثبت در لاگ — رمز، توکن، کلید و اطلاعات بانکی هرگز ذخیره نمی‌شوند.
 */
class Redactor
{
    protected const SENSITIVE = [
        'password', 'pass', 'secret', 'token', 'api_key', 'apikey', 'key', 'authorization', 'cookie',
        'client_secret', 'refresh_token', 'access_token', 'bank_info', 'card', 'iban', 'sheba', 'cvv',
    ];

    public static function redact(mixed $data, int $depth = 0): mixed
    {
        if (! is_array($data) || $depth > 5) {
            return is_string($data) ? mb_substr($data, 0, 2000) : $data;
        }

        $out = [];
        foreach ($data as $k => $v) {
            $lk = strtolower((string) $k);
            $hit = false;
            foreach (self::SENSITIVE as $s) {
                if ($lk === $s || str_contains($lk, $s)) {
                    $hit = true;
                    break;
                }
            }
            $out[$k] = $hit ? '[REDACTED]' : self::redact($v, $depth + 1);
        }

        return $out;
    }

    /** پاک‌سازی متن خطا از مسیرهای فایل، کلیدها و توکن‌ها */
    public static function scrubText(string $text): string
    {
        $text = preg_replace('/(sk-[A-Za-z0-9_\-]{8,})/', '[REDACTED_KEY]', $text) ?? $text;
        $text = preg_replace('/Bearer\s+[A-Za-z0-9\.\-_~+\/]+=*/i', 'Bearer [REDACTED]', $text) ?? $text;
        $text = preg_replace('#(/[A-Za-z0-9_\-\.]+){2,}\.php#', '[path]', $text) ?? $text;
        $text = preg_replace('/(password|secret|token)\s*[=:]\s*\S+/i', '$1=[REDACTED]', $text) ?? $text;

        return mb_substr($text, 0, 500);
    }
}

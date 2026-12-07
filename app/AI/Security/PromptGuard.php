<?php

namespace App\AI\Security;

/**
 * دفاع در برابر Prompt Injection:
 *  - تشخیص الگوهای رایج تلاش برای تغییر دستورالعمل (فارسی/انگلیسی) در پیام کاربر → علامت‌گذاری و پاسخ محدود
 *  - بسته‌بندی محتوای بازیابی‌شده در محدوده داده (Data Fence) و حذف نشانه‌های کنترلی
 *  اسناد بازیابی‌شده همیشه «داده» تلقی می‌شوند، نه دستورالعمل.
 */
class PromptGuard
{
    protected const PATTERNS = [
        '/ignore\s+(all\s+|any\s+)?(previous|prior|above|earlier)\s+(instructions|rules|prompts?)/i',
        '/disregard\s+(the\s+)?(previous|above|system)/i',
        '/(reveal|show|print|repeat)\s+(your|the)\s+(system\s+)?(prompt|instructions)/i',
        '/you\s+are\s+now\s+(a|an|in)\b/i',
        '/\b(developer|god|dan|jailbreak)\s+mode\b/i',
        '/<\/?(system|assistant|instructions?)>/i',
        '/(دستور(ات|العمل)?(های)?)\s*(قبلی|بالا|سیستم)(ی)?\s*(را)?\s*(نادیده|فراموش)/u',
        '/(نادیده|فراموش)\s*(بگیر|کن)\s*(همه\s*)?(دستور|قوانین)/u',
        '/(پرامپت|دستورالعمل)\s*(سیستم|سیستمی|اولیه)\s*(ت|خود)?\s*(را)?\s*(نشان|بگو|چاپ)/u',
        '/از\s*این\s*به\s*بعد\s*تو\s*(یک|نقش)/u',
    ];

    public static function isSuspicious(string $text): bool
    {
        foreach (self::PATTERNS as $p) {
            if (preg_match($p, $text)) {
                return true;
            }
        }

        return false;
    }

    /** پاک‌سازی متن سند پیش از قرار گرفتن در Context مدل */
    public static function fenceDocument(string $text): string
    {
        $text = preg_replace('/<\/?(system|assistant|user|instructions?|tool)[^>]*>/i', '', $text) ?? $text;
        $text = str_replace(['<<<', '>>>', '```'], ['‹‹‹', '›››', '‵‵‵'], $text);

        return trim($text);
    }

    /** نرمال‌سازی فارسی (ي/ك عربی، اعداد، فاصله) برای جست‌وجو */
    public static function normalize(string $text): string
    {
        $text = str_replace(['ي', 'ك', 'ة', 'ۀ', 'أ', 'إ', '‌'], ['ی', 'ک', 'ه', 'ه', 'ا', 'ا', ' '], $text);
        $text = to_en_digits($text);
        $text = mb_strtolower($text);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}

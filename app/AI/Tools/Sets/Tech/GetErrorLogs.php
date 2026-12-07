<?php

namespace App\AI\Tools\Sets\Tech;

use App\AI\Security\Redactor;
use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolException;
use Illuminate\Support\Facades\File;

/**
 * خلاصه خطاهای اخیر — فقط super-admin. فقط سطر عنوان هر خطا (بدون stack trace) و پس از پاک‌سازی
 * مسیرها، کلیدها و توکن‌ها. دسترسی آزاد به فایل داده نمی‌شود (فقط ۲۵۶KB انتهای laravel.log).
 */
class GetErrorLogs extends ToolDefinition
{
    public string $name = 'get_error_logs';
    public string $title = 'خلاصه خطاهای اخیر';
    public string $description = 'خلاصه پاک‌سازی‌شده آخرین خطاهای ثبت‌شده برنامه (سطح، زمان، پیام کوتاه) — فقط برای مدیر کل.';
    public string $group = 'tech';
    public string|array $permission = ['ai.mcp.access', 'system.setting.manage'];

    public function properties(): array
    {
        return ['limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]];
    }

    public function rules(): array
    {
        return ['limit' => ['nullable', 'integer', 'min:1', 'max:50']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        if (! $ctx->user->hasRole('super-admin')) {
            throw ToolException::denied('خلاصه خطاها فقط برای مدیر کل در دسترس است.');
        }

        $file = storage_path('logs/laravel.log');
        if (! File::exists($file)) {
            return ['entries' => [], 'note' => 'فایل لاگ وجود ندارد.'];
        }

        $size = File::size($file);
        $fh = fopen($file, 'rb');
        fseek($fh, max(0, $size - 262144));
        $tail = stream_get_contents($fh);
        fclose($fh);

        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\]\s+\w+\.(ERROR|CRITICAL|ALERT|EMERGENCY|WARNING):\s?(.*)$/m', (string) $tail, $m, PREG_SET_ORDER);

        $entries = collect($m)->reverse()->take($args['limit'] ?? 20)->map(fn ($row) => [
            'at'      => $row[1],
            'level'   => $row[2],
            'message' => Redactor::scrubText(mb_substr(preg_replace('/\{.*$/s', '', $row[3]) ?? '', 0, 300)),
        ])->values()->all();

        return ['entries' => $entries, 'log_size_mb' => round($size / 1048576, 2)];
    }
}

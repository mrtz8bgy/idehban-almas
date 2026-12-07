<?php

namespace App\AI\MCP;

use App\AI\Tools\ToolRegistry;
use Laravel\Mcp\Server;

/**
 * سرور MCP ایده‌بان الماس — ابزارها به‌صورت پویا و فقط در محدوده مجاز کاربر و اتصال فعلی فهرست می‌شوند.
 */
class IdehbanMcpServer extends Server
{
    protected string $name = 'Idehban Almas';

    protected string $version = '1.0.0';

    protected string $instructions = <<<'TXT'
        این سرور ابزارهای مدیریتی سامانه ایده‌بان الماس (CRM، فروش، محصولات، پشتیبانی و گزارش‌ها) را در اختیار شما می‌گذارد.
        - همه پاسخ‌ها با مجوزهای نقش کاربر متصل محدود شده‌اند.
        - مبالغ هم به ریال (rial) و هم به تومان (toman) برگردانده می‌شوند؛ نمایش پیش‌فرض تومان است. تاریخ‌ها ISO و شمسی (jalali) هستند.
        - ابزارهای حساس اجرا نمی‌شوند؛ فقط درخواست تأیید با کد APR-… ثبت می‌کنند و مدیر باید در پنل تأیید کند. هرگز ادعا نکنید عملیات حساس انجام شده است.
        - فهرست‌ها صفحه‌بندی دارند (page, per_page و pagination.has_more).
        - اگر قابلیتی وجود ندارد، get_available_tools بخش not_implemented را نشان می‌دهد؛ داده نسازید.
        TXT;

    public int $maxPaginationLength = 100;

    public int $defaultPaginationLength = 50;

    protected function boot(): void
    {
        $user = request()->user();
        if (! $user) {
            $this->tools = [];

            return;
        }

        $connection = request()->attributes->get('ai_connection');
        $this->tools = app(ToolRegistry::class)
            ->availableFor($user, $connection)
            ->map(fn ($definition) => new McpToolAdapter($definition))
            ->values()
            ->all();
    }
}

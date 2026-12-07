<?php

namespace App\AI\Tools;

/**
 * تعریف یک ابزار AI — منبع واحد برای MCP (ChatGPT) و دستیار مدیریتی داخلی.
 *
 * هر ابزار:
 *  - فقط از سرویس‌ها/مدل‌های موجود سامانه استفاده می‌کند (بدون SQL آزاد، Shell یا فایل آزاد)؛
 *  - مجوز RBAC مشخص دارد ($permission) که روی کاربر واقعی بررسی می‌شود؛
 *  - ورودی‌اش با قواعد Validation لاراول اعتبارسنجی می‌شود؛
 *  - اگر حساس باشد ($sensitive) فقط پس از تأیید صریح مدیر اجرا می‌شود.
 */
abstract class ToolDefinition
{
    /** نام یکتا (snake_case) */
    public string $name;

    public string $title;

    public string $description;

    /** گروه ابزار: info|catalog|sales|crm|support|users|settings|reports|tech */
    public string $group;

    /** مجوز(های) لازم — همه باید برقرار باشند */
    public string|array $permission;

    /** فقط‌خواندنی؟ ابزارهای نوشتنی فقط روی اتصال با سطح read_write در دسترس‌اند */
    public bool $readOnly = true;

    /** مخرب (حذف/غیرقابل بازگشت) */
    public bool $destructive = false;

    /** حساس — نیاز به تأیید صریح مدیر پیش از اجرا */
    public bool $sensitive = false;

    public string $version = '1.0';

    /** JSON Schema خصوصیات ورودی (properties) */
    public function properties(): array
    {
        return [];
    }

    /** فیلدهای الزامی */
    public function required(): array
    {
        return [];
    }

    /** قواعد Validation لاراول */
    public function rules(): array
    {
        return [];
    }

    /** خلاصه فارسی عملیات برای صفحه تأیید (فقط ابزارهای حساس) */
    public function summarize(array $args, ToolContext $ctx): string
    {
        return $this->title;
    }

    /** پیش‌بررسی پیش از ایجاد درخواست تأیید (مثلاً وجود رکورد و مالکیت) — خطا = ToolException */
    public function precheck(array $args, ToolContext $ctx): void {}

    abstract public function handle(array $args, ToolContext $ctx): array;

    /**
     * مجوزهای داده‌ای ابزار. مجوز «کانال» (ai.mcp.access برای ChatGPT، ai.assistant.access برای دستیار پنل)
     * در ورودی همان کانال اعمال می‌شود (AuthenticateMcp / صفحه رضایت OAuth / middleware مسیر دستیار)،
     * پس اینجا حذف می‌شود تا کاربر دستیار بدون مجوز MCP هم به ابزارهای مجاز خود دسترسی داشته باشد.
     */
    public const CHANNEL_PERMISSIONS = ['ai.mcp.access', 'ai.assistant.access'];

    public function permissions(): array
    {
        return array_values(array_diff((array) $this->permission, self::CHANNEL_PERMISSIONS));
    }

    public function inputSchema(): array
    {
        $schema = ['type' => 'object', 'properties' => (object) $this->properties(), 'additionalProperties' => false];
        if ($this->required() !== []) {
            $schema['required'] = $this->required();
        }

        return $schema;
    }

    /** ابزارهای استاندارد صفحه‌بندی */
    protected static function paginationProperties(): array
    {
        return [
            'page'     => ['type' => 'integer', 'minimum' => 1, 'description' => 'شماره صفحه (پیش‌فرض ۱)'],
            'per_page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'description' => 'تعداد در هر صفحه (حداکثر ۵۰، پیش‌فرض ۱۵)'],
        ];
    }

    protected static function paginationRules(): array
    {
        return ['page' => ['nullable', 'integer', 'min:1'], 'per_page' => ['nullable', 'integer', 'min:1', 'max:50']];
    }

    /** صفحه‌بندی ساده و یکسان برای همه ابزارهای فهرستی */
    protected function paginate($query, array $args, callable $map): array
    {
        $perPage = min(50, max(1, (int) ($args['per_page'] ?? 15)));
        $page = max(1, (int) ($args['page'] ?? 1));
        $total = (clone $query)->count();
        $items = $query->forPage($page, $perPage)->get()->map($map)->values()->all();

        return [
            'items'      => $items,
            'pagination' => [
                'page'      => $page,
                'per_page'  => $perPage,
                'total'     => $total,
                'last_page' => max(1, (int) ceil($total / $perPage)),
                'has_more'  => $page * $perPage < $total,
            ],
        ];
    }

    /** مبلغ ریالی → ساختار استاندارد (تومان پیش‌فرض نمایش) */
    protected static function money(int|float|null $rial): ?array
    {
        if ($rial === null) {
            return null;
        }

        return ['rial' => (int) $rial, 'toman' => (int) round($rial / 10), 'formatted' => money_fa((int) $rial)];
    }

    /** مقدار enum یا رشته → {value, label} */
    protected static function status(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof \BackedEnum) {
            return ['value' => $value->value, 'label' => method_exists($value, 'label') ? $value->label() : $value->value];
        }

        return ['value' => (string) $value, 'label' => (string) $value];
    }

    protected static function date($value): ?array
    {
        if (! $value) {
            return null;
        }

        return ['iso' => $value->toIso8601String(), 'jalali' => j_datetime($value)];
    }
}

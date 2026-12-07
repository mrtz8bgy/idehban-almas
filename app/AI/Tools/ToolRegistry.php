<?php

namespace App\AI\Tools;

use App\Models\Ai\AiConnection;
use App\Models\Ai\AiTool;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * رجیستری ابزارهای AI — منبع واحد ابزارها برای MCP، دستیار مدیریتی و پنل.
 * قاعده دسترسی نهایی: ابزار فعال ∩ Scope اتصال ∩ مجوز RBAC کاربر.
 */
class ToolRegistry
{
    /** @var array<int, class-string<ToolDefinition>> */
    public const TOOLS = [
        // ۵.۱ اطلاعات عمومی و داشبورد
        Sets\Info\GetSiteInfo::class,
        Sets\Info\GetDashboard::class,
        Sets\Info\GetAvailableModules::class,
        Sets\Info\GetAvailableTools::class,
        Sets\Info\SearchSite::class,
        // ۵.۳ محصولات و قیمت‌گذاری
        Sets\Catalog\ListProducts::class,
        Sets\Catalog\GetProduct::class,
        Sets\Catalog\ListPricing::class,
        Sets\Catalog\CreateProduct::class,
        Sets\Catalog\UpdateProduct::class,
        Sets\Catalog\SetProductPublished::class,
        Sets\Catalog\DeleteProduct::class,
        Sets\Catalog\UpdatePricing::class,
        // ۵.۴ سفارش‌ها و فروش
        Sets\Sales\ListOrders::class,
        Sets\Sales\GetOrder::class,
        Sets\Sales\GetPaymentStatus::class,
        Sets\Sales\GetSalesReport::class,
        // ۵.۵ مشتریان و CRM
        Sets\Crm\ListCustomers::class,
        Sets\Crm\GetCustomer::class,
        Sets\Crm\CreateCustomer::class,
        Sets\Crm\ListLeads::class,
        Sets\Crm\CreateLead::class,
        Sets\Crm\UpdateLeadStatus::class,
        Sets\Crm\CreateFollowup::class,
        Sets\Crm\ListFollowups::class,
        Sets\Crm\AddCustomerNote::class,
        // ۵.۶ پشتیبانی
        Sets\Support\ListTickets::class,
        Sets\Support\GetTicket::class,
        Sets\Support\CreateTicket::class,
        Sets\Support\UpdateTicketStatus::class,
        Sets\Support\AssignTicket::class,
        Sets\Support\ReplyToTicket::class,
        // ۵.۷ کاربران و دسترسی‌ها
        Sets\Users\ListUsers::class,
        Sets\Users\ListRoles::class,
        Sets\Users\GetActivityLogs::class,
        // ۵.۸ تنظیمات
        Sets\Settings\GetSettings::class,
        // ۵.۹ گزارش و تحلیل
        Sets\Reports\GetStatistics::class,
        Sets\Reports\GetMarketerPerformance::class,
        // ۵.۱۰ عملیات فنی
        Sets\Tech\GetSystemHealth::class,
        Sets\Tech\GetErrorLogs::class,
    ];

    public const GROUPS = [
        'info'     => 'اطلاعات عمومی و داشبورد',
        'catalog'  => 'محصولات و قیمت‌گذاری',
        'sales'    => 'سفارش‌ها و فروش',
        'crm'      => 'مشتریان و CRM',
        'support'  => 'پشتیبانی',
        'users'    => 'کاربران و دسترسی‌ها',
        'settings' => 'تنظیمات',
        'reports'  => 'گزارش و تحلیل',
        'tech'     => 'عملیات فنی',
    ];

    /** ابزارهایی که درخواست شده‌اند ولی قابلیت پشتیبان در سامانه ندارند (گزارش شفاف) */
    public const NOT_IMPLEMENTED = [
        'list_pages / get_page / create_page / update_page / delete_page / publish_page' => 'ماژول صفحات (CMS) در سامانه وجود ندارد.',
        'list_articles / create_article / update_article / publish_article'             => 'ماژول مقاله/وبلاگ وجود ندارد.',
        'manage_categories / manage_tags (محتوا)'                                       => 'دسته‌بندی و برچسب محتوا وجود ندارد.',
        'upload_media / search_media'                                                    => 'کتابخانه رسانه عمومی وجود ندارد.',
        'get_notification_settings'                                                      => 'تنظیمات اعلان در سامانه تعریف نشده است.',
        'manage_service_details'                                                         => 'موجودیت مستقل «خدمت» وجود ندارد (خدمات = محصولات و پلن‌ها).',
        'get_analytics (بازدید سایت)'                                                     => 'آنالیتیکس بازدید سایت ثبت نمی‌شود؛ فقط آمار داخلی موجود است.',
        'change_user_role'                                                               => 'عمداً ارائه نشده — تغییر نقش فقط از پنل و توسط مدیر کل.',
    ];

    /** @var Collection<string, ToolDefinition>|null */
    protected ?Collection $tools = null;

    protected ?array $settings = null;

    /** @return Collection<string, ToolDefinition> */
    public function all(): Collection
    {
        return $this->tools ??= collect(self::TOOLS)
            ->map(fn (string $class) => app($class))
            ->keyBy(fn (ToolDefinition $t) => $t->name);
    }

    public function find(string $name): ?ToolDefinition
    {
        return $this->all()->get($name);
    }

    public function setting(string $name): ?AiTool
    {
        if ($this->settings === null) {
            $this->settings = Schema::hasTable('ai_tools') ? AiTool::all()->keyBy('name')->all() : [];
        }

        return $this->settings[$name] ?? null;
    }

    public function isEnabled(ToolDefinition $tool): bool
    {
        return $this->setting($tool->name)?->is_enabled ?? true;
    }

    public function requiresApproval(ToolDefinition $tool): bool
    {
        // ابزار حساس همیشه تأیید می‌خواهد؛ مدیر فقط می‌تواند برای ابزارهای نوشتنیِ غیرحساس، تأیید را «اضافه» کند
        if ($tool->sensitive) {
            return true;
        }

        return ! $tool->readOnly && (bool) ($this->setting($tool->name)?->requires_approval ?? false);
    }

    public function description(ToolDefinition $tool): string
    {
        $override = $this->setting($tool->name)?->description_override;
        $desc = $override ?: $tool->description;
        if ($this->requiresApproval($tool)) {
            $desc .= ' [عملیات حساس: پس از فراخوانی، یک درخواست تأیید ثبت می‌شود و اجرا فقط پس از تأیید صریح مدیر در پنل انجام می‌گیرد.]';
        }

        return $desc;
    }

    /** دلیل عدم دسترسی (null = مجاز) */
    public function denialReason(ToolDefinition $tool, User $user, ?AiConnection $connection = null): ?string
    {
        if (! $this->isEnabled($tool)) {
            return 'این ابزار توسط مدیر غیرفعال شده است.';
        }
        if ($connection) {
            if (! $connection->allowsTool($tool->name)) {
                return 'این ابزار در محدوده دسترسی (Scope) این اتصال نیست.';
            }
            if (! $tool->readOnly && ! $connection->allowsWrite()) {
                return 'این اتصال فقط دسترسی خواندنی دارد.';
            }
        }
        foreach ($tool->permissions() as $perm) {
            if (! $user->can($perm)) {
                return 'نقش کاربری شما مجوز «'.$perm.'» را ندارد.';
            }
        }

        return null;
    }

    /** @return Collection<string, ToolDefinition> */
    public function availableFor(User $user, ?AiConnection $connection = null): Collection
    {
        return $this->all()->filter(fn (ToolDefinition $t) => $this->denialReason($t, $user, $connection) === null);
    }

    public function flush(): void
    {
        $this->settings = null;
    }
}

<?php

/**
 * رجیستری مجوزهای سامانه — منبع یگانه تعریف مجوزها (سند ۰۴ پروژه)
 * قالب مجوز: module.entity.action
 * هر ماژول دارای phase است؛ Seeder همه مجوزها را ثبت می‌کند و
 * فعال‌سازی UI آن‌ها با افزایش app.phase انجام می‌شود.
 */
return [
    'action_titles' => [
        'view'        => 'مشاهده',
        'view_all'    => 'مشاهده همه',
        'create'      => 'ایجاد',
        'edit'        => 'ویرایش',
        'delete'      => 'حذف',
        'approve'     => 'تأیید',
        'reject'      => 'رد',
        'assign'      => 'تخصیص',
        'assign_role' => 'تخصیص نقش',
        'export'      => 'خروجی',
        'manage'      => 'مدیریت',
        'pay'         => 'پرداخت',
        'audit'       => 'ممیزی',
        'transfer'    => 'انتقال مالکیت',
        'convert'     => 'تبدیل',
        'cancel'      => 'لغو',
        'send'        => 'ارسال',
        'confirm'     => 'تأیید',
        'respond'     => 'پاسخ‌گویی',
        'close'       => 'بستن',
        'estimate'    => 'تخمین',
        'deliver'     => 'تحویل',
        'override'    => 'اصلاح انتساب',
        'deactivate'  => 'غیرفعال‌سازی',
        'access'      => 'دسترسی',
    ],

    'modules' => [
        'org' => [
            'title'    => 'سازمان و دسترسی‌ها',
            'phase'    => 1,
            'entities' => [
                'user'            => ['title' => 'کاربران', 'actions' => ['view', 'create', 'edit', 'delete', 'assign_role']],
                'role'            => ['title' => 'نقش‌ها', 'actions' => ['view', 'create', 'edit', 'delete']],
                'permission'      => ['title' => 'مجوزها', 'actions' => ['view']],
                'department'      => ['title' => 'واحدهای سازمانی', 'actions' => ['view', 'create', 'edit', 'delete']],
                'employee'        => ['title' => 'کارکنان', 'actions' => ['view', 'create', 'edit', 'delete']],
                'job_description' => ['title' => 'شرح وظایف', 'actions' => ['view', 'create', 'edit', 'delete', 'assign']],
            ],
        ],
        'system' => [
            'title'    => 'سیستم',
            'phase'    => 1,
            'entities' => [
                'setting' => ['title' => 'تنظیمات', 'actions' => ['view', 'manage']],
                'slider'  => ['title' => 'اسلایدر سایت', 'actions' => ['view', 'manage']],
                'audit'   => ['title' => 'ممیزی', 'actions' => ['view']],
            ],
        ],
        'crm' => [
            'title'    => 'مدیریت ارتباط با مشتری',
            'phase'    => 2,
            'entities' => [
                'customer' => ['title' => 'مشتریان', 'actions' => ['view', 'view_all', 'create', 'edit', 'delete', 'transfer', 'export']],
                'lead'     => ['title' => 'سرنخ‌ها', 'actions' => ['view', 'view_all', 'create', 'edit', 'delete', 'convert', 'export']],
                'activity' => ['title' => 'فعالیت‌ها', 'actions' => ['view', 'create', 'edit', 'delete']],
                'reminder' => ['title' => 'یادآورها', 'actions' => ['view', 'create', 'edit', 'delete']],
            ],
        ],
        'catalog' => [
            'title'    => 'محصولات و تعرفه',
            'phase'    => 3,
            'entities' => [
                'product'  => ['title' => 'محصولات', 'actions' => ['view', 'create', 'edit', 'delete']],
                'price'    => ['title' => 'تعرفه‌ها', 'actions' => ['view', 'create', 'edit', 'delete', 'approve']],
                'discount' => ['title' => 'تخفیف‌ها', 'actions' => ['view', 'create', 'edit', 'delete', 'approve']],
                'campaign' => ['title' => 'کمپین‌ها', 'actions' => ['view', 'create', 'edit', 'delete']],
            ],
        ],
        'sales' => [
            'title'    => 'فروش و سفارش',
            'phase'    => 3,
            'entities' => [
                'order'      => ['title' => 'سفارش‌ها', 'actions' => ['view', 'view_all', 'create', 'edit', 'cancel', 'export']],
                'quotation'  => ['title' => 'پیش‌فاکتورها', 'actions' => ['view', 'create', 'edit', 'send', 'approve']],
                'contract'   => ['title' => 'قراردادها', 'actions' => ['view', 'view_all', 'create', 'edit', 'delete']],
                'payment'    => ['title' => 'پرداخت‌ها', 'actions' => ['view', 'view_all', 'create', 'confirm', 'reject', 'export']],
                'installment' => ['title' => 'اقساط', 'actions' => ['view', 'manage']],
            ],
        ],
        'mlm' => [
            'title'    => 'شبکه بازاریابی',
            'phase'    => 4,
            'entities' => [
                'network'     => ['title' => 'درخت شبکه', 'actions' => ['view', 'manage']],
                'marketer'    => ['title' => 'بازاریابان', 'actions' => ['view', 'approve', 'deactivate']],
                'referral'    => ['title' => 'لینک‌های معرف', 'actions' => ['view', 'override']],
                'visit'       => ['title' => 'بازدیدها', 'actions' => ['view']],
                'attribution' => ['title' => 'انتساب‌ها', 'actions' => ['view', 'override']],
            ],
        ],
        'commission' => [
            'title'    => 'پورسانت',
            'phase'    => 4,
            'entities' => [
                'rule'         => ['title' => 'قواعد پورسانت', 'actions' => ['view', 'manage']],
                'calculation'  => ['title' => 'محاسبات پورسانت', 'actions' => ['view', 'approve']],
            ],
        ],
        'wallet' => [
            'title'    => 'کیف پول',
            'phase'    => 4,
            'entities' => [
                'wallet'      => ['title' => 'کیف پول‌ها', 'actions' => ['view', 'view_all']],
                'transaction' => ['title' => 'تراکنش‌ها', 'actions' => ['view', 'create']],
                'adjustment'  => ['title' => 'اصلاحیه‌ها', 'actions' => ['create', 'approve']],
            ],
        ],
        'withdrawal' => [
            'title'    => 'برداشت و تسویه',
            'phase'    => 4,
            'entities' => [
                'request' => ['title' => 'درخواست برداشت', 'actions' => ['view', 'view_all', 'create', 'approve', 'reject', 'pay']],
            ],
        ],
        'support' => [
            'title'    => 'پشتیبانی',
            'phase'    => 5,
            'entities' => [
                'ticket' => ['title' => 'تیکت‌ها', 'actions' => ['view', 'view_all', 'create', 'edit', 'respond', 'assign', 'close']],
                'sla'    => ['title' => 'قواعد SLA', 'actions' => ['view', 'manage']],
                'report' => ['title' => 'گزارش پشتیبانی', 'actions' => ['view']],
            ],
        ],
        'requirement' => [
            'title'    => 'نیازمندی‌ها',
            'phase'    => 5,
            'entities' => [
                'requirement' => ['title' => 'نیازمندی‌ها', 'actions' => ['view', 'view_all', 'create', 'edit', 'estimate', 'approve']],
            ],
        ],
        'project' => [
            'title'    => 'پروژه‌ها',
            'phase'    => 6,
            'entities' => [
                'project' => ['title' => 'پروژه‌ها', 'actions' => ['view', 'view_all', 'create', 'edit', 'delete', 'deliver']],
            ],
        ],
        'task' => [
            'title'    => 'وظایف',
            'phase'    => 6,
            'entities' => [
                'task' => ['title' => 'وظایف', 'actions' => ['view', 'view_all', 'create', 'edit', 'delete', 'approve']],
            ],
        ],
        'finance' => [
            'title'    => 'مالی',
            'phase'    => 7,
            'entities' => [
                // append-only (سند ۰۳ §۱.۸): رکورد مالی حذف‌ناپذیر است؛ اکشن delete تعریف نمی‌شود
                'expense'  => ['title' => 'هزینه‌ها', 'actions' => ['view', 'create', 'edit']],
                'category' => ['title' => 'دسته‌های مالی', 'actions' => ['view', 'manage']],
                'report'   => ['title' => 'گزارش مالی', 'actions' => ['view', 'export']],
            ],
        ],
        'report' => [
            'title'    => 'گزارش‌های مدیریتی',
            'phase'    => 7,
            'entities' => [
                'dashboard' => ['title' => 'داشبورد مدیریتی', 'actions' => ['view']],
            ],
        ],
        'ai' => [
            'title'    => 'هوش مصنوعی',
            'phase'    => 8,
            'entities' => [
                'dashboard'    => ['title' => 'داشبورد هوش مصنوعی', 'actions' => ['view']],
                'provider'     => ['title' => 'Provider و مدل‌ها', 'actions' => ['view', 'manage']],
                'connection'   => ['title' => 'اتصال‌ها (ChatGPT/MCP)', 'actions' => ['view', 'manage']],
                'tool'         => ['title' => 'ابزارهای MCP', 'actions' => ['view', 'manage']],
                'approval'     => ['title' => 'تأیید عملیات حساس AI', 'actions' => ['view', 'approve']],
                'conversation' => ['title' => 'مکالمات AI', 'actions' => ['view', 'delete']],
                'usage'        => ['title' => 'مصرف و هزینه AI', 'actions' => ['view', 'manage']],
                'knowledge'    => ['title' => 'پایگاه دانش', 'actions' => ['view', 'manage']],
                'chatbot'      => ['title' => 'چت‌بات مشتریان', 'actions' => ['manage']],
                'mcp'          => ['title' => 'اتصال ChatGPT به حساب کاربری', 'actions' => ['access']],
                'assistant'    => ['title' => 'دستیار مدیریتی', 'actions' => ['access']],
            ],
        ],
        'customer-portal' => [
            'title'    => 'پنل مشتری',
            'phase'    => 5,
            'entities' => [
                'portal'      => ['title' => 'پنل مشتری', 'actions' => ['access']],
                'ticket'      => ['title' => 'تیکت مشتری', 'actions' => ['create']],
                'requirement' => ['title' => 'نیازمندی مشتری', 'actions' => ['create']],
            ],
        ],
    ],
];

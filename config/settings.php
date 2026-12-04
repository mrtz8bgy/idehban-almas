<?php

/**
 * تعریف تنظیمات سیستم — مقادیر پیش‌فرض و گروه‌ها
 * مقادیر واقعی در جدول system_settings نگهداری و کش می‌شوند.
 */
$groups = [
    'general' => [
        'title'    => 'عمومی',
        'settings' => [
            'site_name' => [
                'type'    => 'string',
                'title'   => 'نام نمایشی سامانه',
                'default' => 'ایده‌بان الماس',
            ],
            'site_tagline' => [
                'type'    => 'string',
                'title'   => 'شعار / توضیح کوتاه',
                'default' => 'سامانه جامع مدیریت کسب‌وکار',
            ],
            'site_phone' => [
                'type'    => 'string',
                'title'   => 'تلفن تماس (نمایش در سایت عمومی)',
                'default' => '',
            ],
            'site_email' => [
                'type'    => 'string',
                'title'   => 'ایمیل تماس (نمایش در سایت عمومی)',
                'default' => '',
            ],
        ],
    ],
    'mlm' => [
        'title'    => 'شبکه بازاریابی و مالی',
        'settings' => [
            'mlm_multi_level_enabled' => [
                'type'    => 'bool',
                'title'   => 'فعال‌سازی پورسانت چندسطحی (MLM)',
                'default' => false,
                'note'    => 'نیازمند تأیید حقوقی و اقتصادی مدیر کل؛ پیش‌فرض فقط فروش مستقیم',
            ],
            'attribution_window_days' => [
                'type'    => 'int',
                'title'   => 'پنجره انتساب معرف (روز)',
                'default' => 30,
            ],
            'commission_hold_days' => [
                'type'    => 'int',
                'title'   => 'دوره نگه‌داشت پورسانت پیش از پرداخت (روز)',
                'default' => 14,
            ],
            'direct_commission_tiers' => [
                'type'    => 'string',
                'title'   => 'پله‌های نرخ پورسانت مستقیم — JSON [{"min":1,"max":4,"rate":10}]',
                'default' => '[{"min":1,"max":4,"rate":10},{"min":5,"max":10,"rate":15},{"min":11,"max":null,"rate":25}]',
                'note'    => 'نرخ بر اساس تعداد فروش موفق ماه (شمسی)؛ min/max شامل خودشان؛ max خالی = بی‌نهایت؛ خالی بودن = نرخ ثابت قاعده',
            ],
            'withdrawal_min_amount' => [
                'type'    => 'int',
                'title'   => 'حداقل مبلغ برداشت (ریال)',
                'default' => 10000000,
            ],
            'withdrawal_max_amount' => [
                'type'    => 'int',
                'title'   => 'حداکثر مبلغ برداشت در هر درخواست (ریال — صفر یعنی بدون سقف)',
                'default' => 0,
            ],
        ],
    ],
    'security' => [
        'title'    => 'امنیت',
        'settings' => [
            'login_max_attempts' => [
                'type'    => 'int',
                'title'   => 'حداکثر تلاش ناموفق ورود (در بازه دقایقی)',
                'default' => 5,
            ],
            'password_min_length' => [
                'type'    => 'int',
                'title'   => 'حداقل طول رمز عبور',
                'default' => 8,
            ],
        ],
    ],
];

// ساخت نقشه تخت کلیدها برای اعتبارسنجی و دریافت پیش‌فرض‌ها
$flat = [];
foreach ($groups as $groupKey => $group) {
    foreach ($group['settings'] as $key => $def) {
        $flat[$key] = $def + ['group' => $groupKey];
    }
}

return [
    'groups' => $groups,
    'flat'   => $flat,
];

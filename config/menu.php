<?php

/**
 * ساختار منو و عناوین Breadcrumb
 * آیتم‌ها بر اساس مجوز کاربر و فاز جاری توسعه فیلتر می‌شوند.
 */
return [
    'groups' => [
        [
            'title' => null,
            'phase' => 1,
            'items' => [
                ['title' => 'داشبورد', 'route' => 'admin.dashboard', 'icon' => 'dashboard'],
            ],
        ],
        [
            'title' => 'CRM',
            'phase' => 2,
            'items' => [
                ['title' => 'مشتریان', 'route' => 'admin.customers.index', 'icon' => 'users', 'permission' => 'crm.customer.view'],
                ['title' => 'سرنخ‌ها', 'route' => 'admin.leads.index', 'icon' => 'target', 'permission' => 'crm.lead.view'],
                ['title' => 'یادآورها', 'route' => 'admin.reminders.index', 'icon' => 'clock', 'permission' => 'crm.reminder.view'],
            ],
        ],
        [
            'title' => 'محصولات',
            'phase' => 3,
            'items' => [
                ['title' => 'محصولات', 'route' => 'admin.products.index', 'icon' => 'box', 'permission' => 'catalog.product.view'],
                ['title' => 'تعرفه‌ها', 'route' => 'admin.prices.index', 'icon' => 'wallet', 'permission' => 'catalog.price.view'],
                ['title' => 'کمپین‌ها', 'route' => 'admin.campaigns.index', 'icon' => 'target', 'permission' => 'catalog.campaign.view'],
            ],
        ],
        [
            'title' => 'فروش',
            'phase' => 3,
            'items' => [
                ['title' => 'سفارش‌ها', 'route' => 'admin.orders.index', 'icon' => 'cart', 'permission' => 'sales.order.view'],
                ['title' => 'پیش‌فاکتورها', 'route' => 'admin.quotations.index', 'icon' => 'file', 'permission' => 'sales.quotation.view'],
                ['title' => 'قراردادها', 'route' => 'admin.contracts.index', 'icon' => 'file', 'permission' => 'sales.contract.view'],
                ['title' => 'پرداخت‌ها', 'route' => 'admin.payments.index', 'icon' => 'wallet', 'permission' => 'sales.payment.view'],
            ],
        ],
        [
            'title' => 'شبکه بازاریابی',
            'phase' => 4,
            'items' => [
                ['title' => 'درخت شبکه', 'route' => 'admin.network.index', 'icon' => 'network', 'permission' => 'mlm.network.view'],
                ['title' => 'بازاریابان', 'route' => 'admin.marketers.index', 'icon' => 'users', 'permission' => 'mlm.marketer.view'],
                ['title' => 'لینک‌های من', 'route' => 'admin.my-links.index', 'icon' => 'key', 'permission' => 'mlm.referral.view'],
                ['title' => 'بازدیدهای من', 'route' => 'admin.my-visits.index', 'icon' => 'eye', 'permission' => 'mlm.visit.view'],
                ['title' => 'انتساب‌ها', 'route' => 'admin.attributions.index', 'icon' => 'target', 'permission' => 'mlm.attribution.view'],
                ['title' => 'پورسانت‌ها', 'route' => 'admin.commissions.index', 'icon' => 'diamond', 'permission' => 'commission.calculation.view'],
                ['title' => 'بازدیدها', 'route' => 'admin.referral-visits.index', 'icon' => 'chart', 'permission' => 'mlm.visit.view'],
            ],
        ],
        [
            'title' => 'کیف پول',
            'phase' => 4,
            'items' => [
                ['title' => 'کیف پول من', 'route' => 'admin.my-wallet.index', 'icon' => 'wallet', 'permission' => 'wallet.wallet.view'],
                ['title' => 'کیف پول‌ها', 'route' => 'admin.wallets.index', 'icon' => 'wallet', 'permission' => 'wallet.wallet.view_all'],
                ['title' => 'برداشت‌ها', 'route' => 'admin.withdrawals.index', 'icon' => 'bank', 'permission' => 'withdrawal.request.view'],
            ],
        ],
        [
            'title' => 'پشتیبانی',
            'phase' => 5,
            'items' => [
                ['title' => 'تیکت‌ها', 'route' => 'admin.tickets.index', 'icon' => 'chat', 'permission' => 'support.ticket.view'],
                ['title' => 'دسته‌بندی و SLA', 'route' => 'admin.support.categories', 'icon' => 'life', 'permission' => 'support.sla.view'],
                ['title' => 'قواعد SLA', 'route' => 'admin.support.sla-rules', 'icon' => 'clock', 'permission' => 'support.sla.view'],
                ['title' => 'گزارش پشتیبانی', 'route' => 'admin.support.report', 'icon' => 'chart', 'permission' => 'support.report.view'],
            ],
        ],
        [
            'title' => 'نیازمندی‌ها',
            'phase' => 5,
            'items' => [
                ['title' => 'نیازمندی‌ها', 'route' => 'admin.requirements.index', 'icon' => 'target', 'permission' => 'requirement.requirement.view'],
            ],
        ],
        [
            'title' => 'پروژه‌ها',
            'phase' => 6,
            'items' => [
                ['title' => 'پروژه‌ها', 'route' => 'admin.projects.index', 'icon' => 'briefcase', 'permission' => 'project.project.view'],
                ['title' => 'وظایف من', 'route' => 'admin.tasks.index', 'icon' => 'list', 'permission' => 'task.task.view'],
            ],
        ],
        [
            'title' => 'پشتیبانی',
            'phase' => 5,
            'items' => [
                ['title' => 'تیکت‌ها', 'route' => 'admin.tickets.index', 'icon' => 'life', 'permission' => 'support.ticket.view'],
            ],
        ],
        [
            'title' => 'پروژه‌ها',
            'phase' => 6,
            'items' => [
                ['title' => 'پروژه‌ها', 'route' => 'admin.projects.index', 'icon' => 'briefcase', 'permission' => 'project.project.view'],
                ['title' => 'وظایف', 'route' => 'admin.tasks.index', 'icon' => 'check', 'permission' => 'task.task.view'],
            ],
        ],
        [
            'title' => 'مالی',
            'phase' => 7,
            'items' => [
                ['title' => 'گزارش مالی', 'route' => 'admin.finance.reports', 'icon' => 'chart', 'permission' => 'finance.report.view'],
                ['title' => 'دفتر کل', 'route' => 'admin.finance.transactions.index', 'icon' => 'list', 'permission' => 'finance.expense.view'],
                ['title' => 'هزینه‌های پروژه', 'route' => 'admin.costs.index', 'icon' => 'briefcase', 'permission' => 'finance.expense.view'],
                ['title' => 'دسته‌های مالی', 'route' => 'admin.finance.categories.index', 'icon' => 'settings', 'permission' => 'finance.category.view'],
            ],
        ],
        [
            'title' => 'سازمان',
            'phase' => 1,
            'items' => [
                ['title' => 'کاربران', 'route' => 'admin.users.index', 'icon' => 'users', 'permission' => 'org.user.view'],
                ['title' => 'نقش‌ها', 'route' => 'admin.roles.index', 'icon' => 'shield', 'permission' => 'org.role.view'],
                ['title' => 'مجوزها', 'route' => 'admin.permissions.index', 'icon' => 'key', 'permission' => 'org.permission.view'],
                ['title' => 'واحدهای سازمانی', 'route' => 'admin.departments.index', 'icon' => 'building', 'permission' => 'org.department.view'],
                ['title' => 'شرح وظایف', 'route' => 'admin.job-descriptions.index', 'icon' => 'file', 'permission' => 'org.job_description.view'],
                ['title' => 'انتساب وظایف', 'route' => 'admin.job-assignments.index', 'icon' => 'briefcase', 'permission' => 'org.job_description.assign'],
            ],
        ],
        [
            'title' => 'سیستم',
            'phase' => 1,
            'items' => [
                ['title' => 'تنظیمات', 'route' => 'admin.settings.edit', 'icon' => 'settings', 'permission' => 'system.setting.view'],
                ['title' => 'اسلایدر سایت', 'route' => 'admin.slider.index', 'icon' => 'star', 'permission' => 'system.slider.view'],
                ['title' => 'ممیزی (Audit)', 'route' => 'admin.audit.index', 'icon' => 'list', 'permission' => 'system.audit.view'],
            ],
        ],
    ],

    /** عناوین Breadcrumb بر اساس نام روت */
    'titles' => [
        'admin.dashboard'           => 'داشبورد',
        'admin.users.index'         => 'کاربران',
        'admin.users.create'        => 'افزودن کاربر',
        'admin.users.edit'          => 'ویرایش کاربر',
        'admin.roles.index'         => 'نقش‌ها',
        'admin.roles.create'        => 'افزودن نقش',
        'admin.roles.edit'          => 'ویرایش نقش',
        'admin.permissions.index'   => 'مجوزها',
        'admin.departments.index'   => 'واحدهای سازمانی',
        'admin.departments.create'  => 'افزودن واحد',
        'admin.departments.edit'    => 'ویرایش واحد',
        'admin.job-descriptions.index' => 'شرح وظایف',
        'admin.job-descriptions.create' => 'افزودن شرح وظیفه',
        'admin.job-descriptions.edit'   => 'ویرایش شرح وظیفه',
        'admin.job-assignments.index' => 'انتساب وظایف',
        'admin.settings.edit'       => 'تنظیمات سیستم',
        'admin.slider.index'        => 'اسلایدر سایت',
        'admin.audit.index'         => 'ممیزی (Audit)',
        'admin.search'              => 'جست‌وجو',
        'admin.notifications.index' => 'اعلان‌ها',
        'profile.edit'              => 'پروفایل من',
        'admin.customers.index'     => 'مشتریان',
        'admin.customers.create'    => 'افزودن مشتری',
        'admin.customers.edit'      => 'ویرایش مشتری',
        'admin.customers.show'      => 'پرونده مشتری',
        'admin.leads.index'         => 'سرنخ‌ها',
        'admin.leads.create'        => 'افزودن سرنخ',
        'admin.leads.edit'          => 'ویرایش سرنخ',
        'admin.leads.show'          => 'جزئیات سرنخ',
        'admin.reminders.index'     => 'یادآورها',
        'admin.reminders.create'    => 'افزودن یادآور',
        'admin.products.index'      => 'محصولات',
        'admin.orders.index'        => 'سفارش‌ها',
        'admin.contracts.index'     => 'قراردادها',
        'admin.marketers.index'     => 'بازاریابان',
        'admin.commissions.index'   => 'پورسانت‌ها',
        'admin.wallets.index'       => 'کیف پول‌ها',
        'admin.withdrawals.index'   => 'برداشت‌ها',
        'admin.tickets.index'       => 'تیکت‌ها',
        'admin.projects.index'      => 'پروژه‌ها',
        'admin.tasks.index'         => 'وظایف',
        'admin.finance.reports'     => 'گزارش مالی',
        'admin.finance.transactions.index' => 'دفتر کل',
        'admin.finance.categories.index'   => 'دسته‌های مالی',
        'admin.costs.index'         => 'هزینه‌های پروژه',
        'admin.management-dashboard' => 'داشبورد مدیریتی',
    ],

    'actions' => [
        'create' => 'افزودن',
        'edit'   => 'ویرایش',
    ],
];

<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionRegistry;
use Illuminate\Database\Seeder;

/**
 * ثبت مجوزها از رجیستری config/modules.php و ساخت نقش‌های اولیه
 * بر اساس ماتریس دسترسی سند ۰۴ پروژه.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $sort = 0;
        foreach (PermissionRegistry::names() as $name) {
            $meta = PermissionRegistry::meta($name);
            Permission::firstOrCreate(
                ['name' => $name],
                [
                    'title'  => $meta['title'],
                    'module' => $meta['module'],
                    'action' => $meta['action'],
                    'sort'   => $sort++,
                ],
            );
        }

        $roles = [
            [
                'name' => 'super-admin', 'title' => 'مدیر کل', 'is_system' => true,
                'description' => 'دسترسی کامل به تمام بخش‌های سامانه',
                'permissions' => ['*'],
            ],
            [
                'name' => 'sales-manager', 'title' => 'مدیر فروش', 'is_system' => true,
                'description' => 'مدیریت کامل CRM و فروش',
                'permissions' => ['crm.*', 'sales.*', 'catalog.*', 'report.dashboard.view'],
            ],
            [
                'name' => 'sales-agent', 'title' => 'کارشناس فروش', 'is_system' => true,
                'description' => 'CRM محدود به پرونده‌های خود',
                'permissions' => [
                    'crm.customer.view', 'crm.customer.create', 'crm.customer.edit', 'crm.customer.export',
                    'crm.lead.view', 'crm.lead.create', 'crm.lead.edit', 'crm.lead.convert',
                    'crm.activity.view', 'crm.activity.create', 'crm.reminder.view', 'crm.reminder.create',
                    'sales.order.view', 'sales.order.create', 'sales.order.edit', 'sales.order.cancel',
                    'sales.quotation.view', 'sales.quotation.create', 'sales.contract.view',
                    'catalog.product.view', 'catalog.price.view',
                    'sales.payment.view', 'sales.payment.create', 'report.dashboard.view',
                ],
            ],
            [
                'name' => 'marketing-manager', 'title' => 'مدیر بازاریابی', 'is_system' => true,
                'description' => 'مدیریت شبکه بازاریابی، لینک‌ها و کمپین‌ها',
                'permissions' => ['mlm.*', 'commission.rule.view', 'commission.calculation.view', 'wallet.wallet.view_all', 'withdrawal.request.view', 'catalog.campaign.*', 'report.dashboard.view'],
            ],
            [
                'name' => 'marketer', 'title' => 'بازاریاب', 'is_system' => true,
                'description' => 'پنل بازاریاب — داده خود و زیرمجموعه',
                'permissions' => ['mlm.network.view', 'mlm.referral.view', 'mlm.visit.view', 'commission.calculation.view', 'wallet.wallet.view', 'withdrawal.request.view', 'withdrawal.request.create'],
            ],
            [
                'name' => 'sales-representative', 'title' => 'نماینده فروش', 'is_system' => true,
                'description' => 'مانند بازاریاب؛ بدون زیرمجموعه چندسطحی',
                'permissions' => ['mlm.referral.view', 'mlm.visit.view', 'commission.calculation.view', 'wallet.wallet.view', 'withdrawal.request.view', 'withdrawal.request.create'],
            ],
            [
                'name' => 'support-manager', 'title' => 'مدیر پشتیبانی', 'is_system' => true,
                'description' => 'مدیریت کل تیکت‌ها و SLA',
                'permissions' => ['support.*', 'requirement.requirement.view', 'report.dashboard.view'],
            ],
            [
                'name' => 'support-agent', 'title' => 'کارشناس پشتیبانی', 'is_system' => true,
                'description' => 'پاسخ‌گویی به تیکت‌های تخصیصی',
                'permissions' => ['support.ticket.view', 'support.ticket.respond', 'support.ticket.assign', 'support.sla.view', 'report.dashboard.view'],
            ],
            [
                'name' => 'tech-manager', 'title' => 'مدیر فنی', 'is_system' => true,
                'description' => 'مدیریت پروژه‌ها، نیازمندی‌ها و وظایف',
                'permissions' => ['project.*', 'task.*', 'requirement.*', 'report.dashboard.view',
                    // خوشه پروژه (docs/04): ثبت و دید هزینه پروژه‌های خودش — تأیید فقط مدیر مالی
                    'finance.expense.view', 'finance.expense.create'],
            ],
            [
                'name' => 'developer', 'title' => 'توسعه‌دهنده', 'is_system' => true,
                'description' => 'وظایف تخصیصی و گزارش کار',
                'permissions' => ['task.task.view', 'task.task.edit', 'requirement.requirement.view'],
            ],
            [
                'name' => 'finance-manager', 'title' => 'مدیر مالی', 'is_system' => true,
                'description' => 'مدیریت پرداخت‌ها، هزینه‌ها، پورسانت و کیف پول',
                'permissions' => ['finance.*', 'wallet.*', 'withdrawal.*', 'commission.*', 'sales.payment.*',
                    'sales.order.view', 'sales.order.view_all', 'sales.contract.view', 'sales.contract.view_all',
                    'system.setting.view', 'system.audit.view', 'report.dashboard.view'],
            ],
            [
                'name' => 'content-manager', 'title' => 'مدیر محتوا', 'is_system' => true,
                'description' => 'مدیریت محصولات و محتوای عمومی',
                'permissions' => ['catalog.*', 'crm.customer.view', 'report.dashboard.view'],
            ],
            [
                'name' => 'customer', 'title' => 'مشتری', 'is_system' => true,
                'description' => 'پنل مشتری — فقط داده خود',
                'permissions' => ['customer-portal.*'],
            ],
        ];

        $allPermissions = Permission::pluck('id', 'name');

        foreach ($roles as $roleData) {
            $role = Role::firstOrCreate(
                ['name' => $roleData['name']],
                [
                    'title'       => $roleData['title'],
                    'description' => $roleData['description'],
                    'is_system'   => $roleData['is_system'],
                ],
            );

            $matchedNames = PermissionRegistry::forPatterns($roleData['permissions']);
            $role->permissions()->sync(array_values(array_intersect_key(
                $allPermissions->all(),
                array_flip($matchedNames)
            )));
        }
    }
}

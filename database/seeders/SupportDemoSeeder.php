<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Role;
use App\Models\SlaRule;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\Sales\OrderService;
use Illuminate\Database\Seeder;

/**
 * داده اولیه پشتیبانی — دسته‌ها و قواعد SLA واقعی + اتصال حساب مشتری دمو
 * به پرونده CRM (کاربر ۰۱۰) و یک سفارش نمونه تا پنل مشتری داده واقعی داشته باشد.
 */
class SupportDemoSeeder extends Seeder
{
    public function run(): void
    {
        /* ---------- قواعد SLA ---------- */
        $rules = [
            ['title' => 'بحرانی — پاسخ ۶۰ دقیقه، حل ۴ ساعت', 'priority' => 'critical', 'first_response_minutes' => 60, 'resolve_minutes' => 240],
            ['title' => 'زیاد — پاسخ ۲ ساعت، حل ۸ ساعت', 'priority' => 'high', 'first_response_minutes' => 120, 'resolve_minutes' => 480],
            ['title' => 'متوسط — پاسخ ۴ ساعت، حل ۲۴ ساعت', 'priority' => 'medium', 'first_response_minutes' => 240, 'resolve_minutes' => 1440],
            ['title' => 'کم — پاسخ ۸ ساعت، حل ۴۸ ساعت', 'priority' => 'low', 'first_response_minutes' => 480, 'resolve_minutes' => 2880],
        ];

        foreach ($rules as $rule) {
            SlaRule::firstOrCreate(
                ['title' => $rule['title']],
                ['priority' => $rule['priority'], 'first_response_minutes' => $rule['first_response_minutes'], 'resolve_minutes' => $rule['resolve_minutes'], 'is_active' => true]
            );
        }

        /* ---------- دسته‌های تیکت ---------- */
        $critical = SlaRule::where('priority', 'critical')->first();
        $high = SlaRule::where('priority', 'high')->first();
        $medium = SlaRule::where('priority', 'medium')->first();

        $categories = [
            ['title' => 'خرید و حسابداری', 'default_priority' => 'medium', 'sla_rule_id' => $medium?->id],
            ['title' => 'خطای فنی سامانه', 'default_priority' => 'high', 'sla_rule_id' => $high?->id],
            ['title' => 'سایت پایین آمده', 'default_priority' => 'critical', 'sla_rule_id' => $critical?->id],
            ['title' => 'درخواست آموزش', 'default_priority' => 'low', 'sla_rule_id' => null],
        ];

        foreach ($categories as $category) {
            TicketCategory::firstOrCreate(['title' => $category['title']], $category);
        }

        // نکته: اتصال حساب کاربری مشتری به پرونده CRM (customers.user_id) در استقرار واقعی
        // توسط مدیر از پنل انجام می‌شود؛ برای پاکیزگی seed، داده دمو مشتری اینجا ساخته نمی‌شود.
    }
}

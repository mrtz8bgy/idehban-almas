<?php

namespace Database\Seeders;

use App\Enums\FinancialType;
use App\Models\FinancialCategory;
use App\Services\Finance\FinanceService;
use Illuminate\Database\Seeder;

/*
| فاز ۷ — دسته‌های مالی پیش‌فرض (فقط ساختار، بدون داده دمو)
| دسته‌های منبع‌دار با عنوان دقیق SOURCE_CATEGORY_KEYS ساخته می‌شوند
| تا تراکنش‌های خودکار (payment/payout) دسته داشته باشند.
*/
class FinanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $sources = FinanceService::SOURCE_CATEGORY_KEYS;

        // درآمد
        $income = FinancialCategory::firstOrCreate(
            ['title' => $sources['payment']],
            ['type' => FinancialType::Income, 'is_active' => true],
        );

        // هزینه
        $projectCost = FinancialCategory::firstOrCreate(
            ['title' => $sources['project_cost']],
            ['type' => FinancialType::Expense, 'is_active' => true],
        );
        FinancialCategory::firstOrCreate(
            ['title' => $sources['payout']],
            ['type' => FinancialType::Expense, 'is_active' => true],
        );

        // زیردسته‌های هزینه پروژه — والد هزینه مستقیم
        foreach (['زیرساخت و سرور', 'نرم‌افزار و لایسنس', 'پیمانکار', 'سفر و نصب'] as $sub) {
            FinancialCategory::firstOrCreate(
                ['title' => $sub],
                ['type' => FinancialType::Expense, 'parent_id' => $projectCost->id, 'is_active' => true],
            );
        }

        // هزینه عمومی
        $overhead = FinancialCategory::firstOrCreate(
            ['title' => 'هزینه عمومی (سربار)'],
            ['type' => FinancialType::Expense, 'is_active' => true],
        );
        foreach (['اجاره', 'حقوق و دستمزد', 'تبلیغات', 'متفرقه'] as $sub) {
            FinancialCategory::firstOrCreate(
                ['title' => $sub],
                ['type' => FinancialType::Expense, 'parent_id' => $overhead->id, 'is_active' => true],
            );
        }

        // درآمد متفرقه (دستی)
        FinancialCategory::firstOrCreate(
            ['title' => 'درآمد متفرقه'],
            ['type' => FinancialType::Income, 'parent_id' => null, 'is_active' => true],
        );
    }
}

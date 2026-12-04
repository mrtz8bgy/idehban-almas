<?php

namespace Database\Seeders;

use App\Models\Marketer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * داده اولیه شبکه بازاریابی — حساب‌های دموی واقعی سامانه
 * (همان الگوی DemoUsersSeeder؛ بدون داده ساختگی فیک)
 */
class MlmDemoSeeder extends Seeder
{
    public function run(): void
    {
        $marketerRole = Role::where('name', 'marketer')->first();

        $rows = [
            ['mobile' => '09120000004', 'parent' => null],            // بازاریاب نمونه (موجود) — ریشه
            ['mobile' => '09120000011', 'parent' => '09120000004'],   // فرزند سطح ۱
            ['mobile' => '09120000012', 'parent' => '09120000004'],   // فرزند سطح ۱
            ['mobile' => '09120000013', 'parent' => '09120000011'],   // نوه — سطح ۲
        ];

        $created = [];

        foreach ($rows as $row) {
            $user = User::firstOrCreate(
                ['mobile' => $row['mobile']],
                [
                    'fullname'         => 'بازاریاب دمو '.substr($row['mobile'], -3),
                    'password'         => 'User@1405',
                    'status'           => 'active',
                    'cooperation_type' => 'marketer',
                    'joined_at'        => now(),
                ]
            );

            if ($marketerRole && ! $user->hasRole('marketer')) {
                $user->roles()->syncWithoutDetaching([$marketerRole->id]);
            }

            $parent = $row['parent'] ? ($created[$row['parent']] ?? null) : null;

            $marketer = Marketer::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'parent_marketer_id' => $parent?->id,
                    'code'               => Marketer::generateCode(),
                    'status'             => 'approved',
                    'approved_at'        => now(),
                    'joined_at'          => now(),
                ]
            );

            $created[$row['mobile']] = $marketer;
        }

        // قاعده پورسانت فروش مستقیم — نسخه ۱ فعال (طبق سند فاز صفر: نرخ ۱۰٪)
        DB::table('commission_rules')->insertOrIgnore([
            'title'      => 'فروش مستقیم — نرخ پایه',
            'level'      => 0,
            'rate'       => 10,
            'valid_from' => now(),
            'is_active'  => true,
            'note'       => 'نسخه اول — تغییر نرخ فقط با رکورد جدید و تاریخ اعتبار',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // قواعد چندسطحی — تعریف‌شده اما غیرفعال (فعال‌سازی نیازمند مجوز حقوقی و تنظیمات)
        DB::table('commission_rules')->insertOrIgnore([
            ['title' => 'چندسطحی — سطح ۱', 'level' => 1, 'rate' => 5, 'valid_from' => now(),
                'is_active' => false, 'note' => 'غیرفعال تا فعال‌سازی تنظیم mlm_multi_level_enabled', 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'چندسطحی — سطح ۲', 'level' => 2, 'rate' => 3, 'valid_from' => now(),
                'is_active' => false, 'note' => 'غیرفعال تا فعال‌سازی تنظیم mlm_multi_level_enabled', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}

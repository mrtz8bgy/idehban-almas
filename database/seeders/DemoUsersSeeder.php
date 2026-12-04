<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * کاربران نمونه برای تست دسترسی نقش‌ها — در استقرار واقعی حذف یا غیرفعال شوند.
 */
class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['fullname' => 'مدیر فروش نمونه',   'role' => 'sales-manager',        'mobile' => '09120000001'],
            ['fullname' => 'کارشناس فروش نمونه', 'role' => 'sales-agent',          'mobile' => '09120000002'],
            ['fullname' => 'مدیر بازاریابی نمونه', 'role' => 'marketing-manager',  'mobile' => '09120000003'],
            ['fullname' => 'بازاریاب نمونه',     'role' => 'marketer',             'mobile' => '09120000004'],
            ['fullname' => 'مدیر پشتیبانی نمونه', 'role' => 'support-manager',     'mobile' => '09120000005'],
            ['fullname' => 'کارشناس پشتیبانی نمونه', 'role' => 'support-agent',    'mobile' => '09120000006'],
            ['fullname' => 'مدیر فنی نمونه',     'role' => 'tech-manager',         'mobile' => '09120000007'],
            ['fullname' => 'مدیر مالی نمونه',    'role' => 'finance-manager',      'mobile' => '09120000008'],
            ['fullname' => 'مدیر محتوا نمونه',   'role' => 'content-manager',      'mobile' => '09120000009'],
            ['fullname' => 'مشتری نمونه',        'role' => 'customer',             'mobile' => '09120000010'],
        ];

        foreach ($users as $u) {
            $user = User::firstOrCreate(
                ['mobile' => $u['mobile']],
                [
                    'fullname' => $u['fullname'],
                    'password' => 'User@1405',
                    'status'   => 'active',
                    'cooperation_type' => 'none',
                    'joined_at' => now(),
                ],
            );

            $role = Role::where('name', $u['role'])->first();
            if ($role && ! $user->hasRole($u['role'])) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * حساب مدیر کل — رمز پیش‌فرض باید در استقرار واقعی تغییر داده شود!
     */
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['mobile' => '09120000000'],
            [
                'fullname' => 'مدیر کل سامانه',
                'email'    => 'admin@idehban-almas.local',
                'password' => 'Admin@1405',
                'status'   => 'active',
                'cooperation_type' => 'full_time',
                'city'     => 'تهران',
                'joined_at' => now(),
            ],
        );

        $role = Role::where('name', 'super-admin')->first();
        if ($role && ! $admin->hasRole('super-admin')) {
            $admin->roles()->syncWithoutDetaching([$role->id]);
        }
    }
}

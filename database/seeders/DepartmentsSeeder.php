<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentsSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['title' => 'مدیریت', 'code' => 'management'],
            ['title' => 'فروش', 'code' => 'sales'],
            ['title' => 'بازاریابی', 'code' => 'marketing'],
            ['title' => 'پشتیبانی', 'code' => 'support'],
            ['title' => 'فنی', 'code' => 'tech'],
            ['title' => 'توسعه نرم‌افزار', 'code' => 'software_dev'],
            ['title' => 'محتوا', 'code' => 'content'],
            ['title' => 'تبلیغات', 'code' => 'ads'],
            ['title' => 'مالی', 'code' => 'finance'],
            ['title' => 'کنترل کیفیت', 'code' => 'qa'],
        ];

        foreach ($departments as $d) {
            Department::firstOrCreate(['code' => $d['code']], ['title' => $d['title'], 'is_active' => true]);
        }
    }
}

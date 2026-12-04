<?php

namespace Database\Seeders;

use App\Models\LeadSource;
use App\Models\LeadStatus;
use Illuminate\Database\Seeder;

/**
 * قیف فروش پیش‌فرض (۱۲ مرحله سند اصلی) و منابع جذب سرنخ.
 * پس از راه‌اندازی، مدیر می‌تواند مرحله/منبع جدید تعریف یا غیرفعال کند.
 */
class LeadFunnelSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['title' => 'جدید',           'slug' => 'new',            'sort' => 1,  'color' => 'new'],
            ['title' => 'تماس اولیه',      'slug' => 'initial_call',   'sort' => 2,  'color' => 'gld'],
            ['title' => 'نیازسنجی',        'slug' => 'needs_analysis', 'sort' => 3,  'color' => 'gld'],
            ['title' => 'واجد شرایط',      'slug' => 'qualified',      'sort' => 4,  'color' => 'gld'],
            ['title' => 'جلسه',           'slug' => 'meeting',        'sort' => 5,  'color' => 'gld'],
            ['title' => 'دمو',            'slug' => 'demo',           'sort' => 6,  'color' => 'gld'],
            ['title' => 'پیشنهاد قیمت',    'slug' => 'price_proposal', 'sort' => 7,  'color' => 'gld'],
            ['title' => 'مذاکره',          'slug' => 'negotiation',    'sort' => 8,  'color' => 'gld'],
            ['title' => 'قرارداد',         'slug' => 'contract',       'sort' => 9,  'color' => 'gld'],
            ['title' => 'پرداخت',          'slug' => 'payment',        'sort' => 10, 'color' => 'gld'],
            ['title' => 'فروش موفق',       'slug' => 'won',            'sort' => 11, 'is_won' => true, 'color' => 'ok'],
            ['title' => 'ازدست‌رفته',      'slug' => 'lost',           'sort' => 12, 'is_lost' => true, 'color' => 'dgr'],
        ];

        foreach ($statuses as $s) {
            LeadStatus::firstOrCreate(['slug' => $s['slug']], $s);
        }

        $sources = [
            'وب‌سایت', 'بازاریاب/معرف', 'تماس سرماست', 'کمپین تبلیغاتی',
            'نمایشگاه', 'شبکه‌های اجتماعی', 'توصیه مشتری', 'سایر',
        ];
        foreach ($sources as $i => $title) {
            LeadSource::firstOrCreate(['title' => $title], ['is_active' => true, 'sort' => $i + 1]);
        }
    }
}

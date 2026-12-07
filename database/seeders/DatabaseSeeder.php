<?php

namespace Database\Seeders;

use App\Models\SiteSlide;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            DepartmentsSeeder::class,
            SettingsSeeder::class,
            LeadFunnelSeeder::class,
            CatalogDemoSeeder::class,
            ServicesCatalogSeeder::class,
            AdminUserSeeder::class,
            DemoUsersSeeder::class,
            MlmDemoSeeder::class,
            SupportDemoSeeder::class,
            FinanceDemoSeeder::class,
        ]);

        $this->seedDefaultSlides();
    }

    /** اسلایدهای پیش‌فرض اسلایدر صفحه اصلی (تصاویر موجود public/images/site) */
    protected function seedDefaultSlides(): void
    {
        if (SiteSlide::exists()) {
            return;
        }

        SiteSlide::firstOrCreate(['image_path' => '/images/site/hero-composite.jpg'], ['title' => 'ایده‌بان الماس', 'sort' => 1]);
        SiteSlide::firstOrCreate(['image_path' => '/images/site/hero-bg.jpg'], ['title' => 'ایده‌بان الماس', 'sort' => 2]);
        SiteSlide::firstOrCreate(['image_path' => '/images/site/product-laravel.jpg'], ['title' => 'توسعه نرم‌افزار اختصاصی', 'sort' => 3]);
        SiteSlide::firstOrCreate(['image_path' => '/images/site/cooperation-network.jpg'], ['title' => 'رشد و همکاری', 'sort' => 4]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductFeature;
use App\Models\ProductPlan;
use App\Models\ProductPrice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * داده اولیه کاتالوگ فاز ۳ — بر اساس اسناد فاز صفر:
 * سه محصول با قیمت پایه ۴۰ / ۸۰ / ۴۰ میلیون تومان + پلن‌ها و تعرفه نسخه‌دار
 */
class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $web = ProductCategory::firstOrCreate(
            ['slug' => 'web-shop'],
            ['title' => 'وب‌سایت و فروشگاه', 'sort' => 1]
        );
        $custom = ProductCategory::firstOrCreate(
            ['slug' => 'custom-software'],
            ['title' => 'نرم‌افزار اختصاصی', 'sort' => 2]
        );

        // ---------------- ۱) فروشگاه اینترنتی وردپرسی — پایه ۴۰ میلیون ----------------
        $wp = Product::updateOrCreate(
            ['slug' => 'wordpress-shop'],
            [
                'code'               => $this->productCode('wordpress-shop'),
                'category_id'        => $web->id,
                'name'               => 'فروشگاه اینترنتی وردپرسی',
                'summary'            => 'راه‌اندازی فروشگاه اینترنتی حرفه‌ای بر پایه ووکامرس؛ مناسب شروع سریع فروش آنلاین با هزینه بهینه.',
                'description'        => "طراحی و راه‌اندازی کامل فروشگاه اینترنتی با وردپرس و ووکامرس شامل:\n• نصب و پیکربندی کامل فروشگاه\n• طراحی اختصاصی صفحه اصلی و صفحات محصول\n• اتصال درگاه پرداخت و تنظیمات ارسال\n• آموزش مدیریت فروشگاه به تیم شما\n• بهینه‌سازی سرعت و سئو پایه",
                'execution_time_note'=> '۳ تا ۵ هفته کاری',
                'support_terms'      => '۳ ماه پشتیبانی رایگان پس از تحویل',
                'is_published'       => true,
                'sort'               => 1,
            ]
        );
        $this->features($wp, [
            'طراحی اختصاصی رابط کاربری',
            'درگاه پرداخت آنلاین',
            'مدیریت محصول و انبار',
            'سئو پایه و بهینه‌سازی سرعت',
            'آموزش تیم فروش',
        ]);
        $this->plansWithPrices($wp, [
            ['title' => 'اقتصادی', 'slug' => 'standard', 'description' => 'قالب آماده با شخصی‌سازی کامل', 'sort' => 1, 'rial' => 400_000_000],
            ['title' => 'حرفه‌ای', 'slug' => 'pro', 'description' => 'طراحی کاملاً اختصاصی + افزونه‌های تجاری', 'sort' => 2, 'rial' => 600_000_000],
        ], 400_000_000);

        // ---------------- ۲) فروشگاه اختصاصی Laravel — پایه ۸۰ میلیون ----------------
        $laravel = Product::updateOrCreate(
            ['slug' => 'custom-laravel-shop'],
            [
                'code'               => $this->productCode('custom-laravel-shop'),
                'category_id'        => $custom->id,
                'name'               => 'فروشگاه اینترنتی اختصاصی (Laravel)',
                'summary'            => 'توسعه فروشگاه اختصاصی با لاراول؛ برای کسب‌وکارهایی که نیاز به امکانات منحصربه‌فرد و مقیاس‌پذیری دارند.',
                'description'        => "توسعه فروشگاه اختصاصی با فریم‌ورک لاراول:\n• تحلیل نیازها و طراحی معماری\n• پنل مدیریت اختصاصی\n• هرگونه منطق کسب‌وکار خاص شما\n• API و اتصال به سامانه‌های دیگر\n• مقیاس‌پذیری و امنیت بالا\n• تحویل سورس‌کد کامل",
                'execution_time_note'=> '۸ تا ۱۲ هفته کاری',
                'support_terms'      => '۶ ماه پشتیبانی رایگان پس از تحویل',
                'is_published'       => true,
                'sort'               => 2,
            ]
        );
        $this->features($laravel, [
            'معماری اختصاصی مطابق نیاز شما',
            'پنل مدیریت پیشرفته',
            'API و اتصال به سامانه‌های بیرونی',
            'امنیت و مقیاس‌پذیری سازمانی',
            'تحویل سورس‌کد کامل',
        ]);
        $this->plansWithPrices($laravel, [
            ['title' => 'پایه', 'slug' => 'base', 'description' => 'فروشگاه کامل با امکانات استاندارد', 'sort' => 1, 'rial' => 800_000_000],
            ['title' => 'سازمانی', 'slug' => 'enterprise', 'description' => 'امکانات پیشرفته + یکپارچه‌سازی‌ها', 'sort' => 2, 'rial' => 1_200_000_000],
        ], 800_000_000);

        // ---------------- ۳) سامانه سفارش‌گیری آنلاین رستوران — پایه ۴۰ میلیون ----------------
        $restaurant = Product::updateOrCreate(
            ['slug' => 'restaurant-ordering'],
            [
                'code'               => $this->productCode('restaurant-ordering'),
                'category_id'        => $custom->id,
                'name'               => 'سامانه سفارش‌گیری آنلاین رستوران',
                'summary'            => 'سامانه سفارش‌گیری آنلاین اختصاصی برای رستوران‌ها و کافه‌ها با منوی دیجیتال و پنل مدیریت سفارش.',
                'description'        => "سامانه سفارش‌گیری آنلاین برای رستوران:\n• منوی دیجیتال با تصاویر و قیمت\n• سفارش‌گیری آنلاین مشتری\n• پنل مدیریت سفارش‌ها و آشپزخانه\n• گزارش فروش روزانه\n• QR کد منو برای میزها",
                'execution_time_note'=> '۴ تا ۶ هفته کاری',
                'support_terms'      => '۳ ماه پشتیبانی رایگان پس از تحویل',
                'is_published'       => true,
                'sort'               => 3,
            ]
        );
        $this->features($restaurant, [
            'منوی دیجیتال با QR کد',
            'سفارش‌گیری آنلاین',
            'پنل آشپزخانه و مدیریت سفارش',
            'گزارش فروش روزانه',
        ]);
        $this->plansWithPrices($restaurant, [
            ['title' => 'تک‌شعبه', 'slug' => 'single', 'description' => 'مناسب یک شعبه', 'sort' => 1, 'rial' => 400_000_000],
            ['title' => 'چندشعبه‌ای', 'slug' => 'multi', 'description' => 'مدیریت مرکزی چند شعبه', 'sort' => 2, 'rial' => 600_000_000],
        ], 400_000_000);

        // ---------------- کمپین نمونه (کد کمپین = slug) ----------------
        Campaign::firstOrCreate(
            ['slug' => 'nowruz1405'],
            [
                'title'       => 'کمپین نوروز ۱۴۰۵',
                'description' => 'کمپین تخفیف نوروزی — کد معرف NOWRUZ1405 در فرم سفارش آنلاین',
                'starts_at'   => now()->subDays(5),
                'ends_at'     => now()->addDays(25),
                'is_active'   => true,
            ]
        );
    }

    /** کد محصول پایدار بر اساس نامک — PRD-xxxx */
    protected function productCode(string $slug): string
    {
        return 'PRD-'.Str::upper(Str::substr(Str::slug($slug, ''), 0, 8));
    }

    protected function features(Product $product, array $titles): void
    {
        foreach ($titles as $i => $title) {
            ProductFeature::updateOrCreate(
                ['product_id' => $product->id, 'title' => $title],
                ['sort' => $i + 1]
            );
        }
    }

    /** پلن‌ها + تعرفه نسخه‌دار (نسخه ۱ فعال) + قیمت پایه محصول */
    protected function plansWithPrices(Product $product, array $plans, int $baseRial): void
    {
        foreach ($plans as $data) {
            $plan = ProductPlan::firstOrCreate(
                ['product_id' => $product->id, 'slug' => $data['slug']],
                ['title' => $data['title'], 'description' => $data['description'], 'sort' => $data['sort'], 'is_active' => true]
            );

            $exists = ProductPrice::where('product_id', $product->id)->where('plan_id', $plan->id)->exists();
            if (! $exists) {
                ProductPrice::create([
                    'product_id'  => $product->id,
                    'plan_id'     => $plan->id,
                    'amount'      => $data['rial'],
                    'valid_from'  => now(),
                    'is_active'   => true,
                ]);
            }
        }

        $baseExists = ProductPrice::where('product_id', $product->id)->whereNull('plan_id')->exists();
        if (! $baseExists) {
            ProductPrice::create([
                'product_id'  => $product->id,
                'plan_id'     => null,
                'amount'      => $baseRial,
                'valid_from'  => now(),
                'is_active'   => true,
            ]);
        }
        // تصاویر کلاژ محصولات در سایت عمومی (قالب مصوب)
        $images = [
            'wordpress-shop'      => '/images/site/collage-ecommerce.jpg',
            'custom-laravel-shop' => '/images/site/collage-laravel.jpg',
            'restaurant-ordering' => '/images/site/collage-restaurant.jpg',
        ];
        foreach ($images as $slug => $path) {
            Product::where('slug', $slug)->update(['image_path' => $path]);
        }
    }
}

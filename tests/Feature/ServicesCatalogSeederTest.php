<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductPrice;
use Database\Seeders\ServicesCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicesCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_services_catalog_with_plans_and_prices_in_rial(): void
    {
        $this->seed(ServicesCatalogSeeder::class);

        $this->assertSame(18, Product::whereIn('category_id', ProductCategory::whereIn('slug', ['devops-cloud', 'cybersecurity', 'network-infrastructure'])->pluck('id'))->count());

        $web = Product::where('slug', 'pentest-web-api')->firstOrFail();
        $this->assertTrue((bool) $web->is_published);
        $this->assertSame(450_000_000, $web->currentPrice()->amount);              // ۴۵ میلیون تومان = ۴۵۰ میلیون ریال
        $this->assertCount(3, $web->activePlans);
        $this->assertSame(1_500_000_000, $web->currentPrice($web->activePlans->last()->id)->amount);
        $this->assertCount(5, $web->features);

        // هر محصول: قیمت پایه + قیمت هر پلن؛ پایه = ارزان‌ترین پلن
        foreach (Product::whereIn('slug', ['network-passive', 'devops-kubernetes', 'network-maintenance'])->get() as $p) {
            $this->assertNotNull($p->currentPrice(), $p->slug);
            $this->assertSame($p->minPrice(), $p->currentPrice()->amount, $p->slug);
            foreach ($p->activePlans as $plan) {
                $this->assertNotNull($p->currentPrice($plan->id), "{$p->slug}/{$plan->slug}");
            }
        }

        $this->get(route('public.products.show', 'network-passive'))->assertOk()->assertSee('اجرای شبکه پسیو')->assertSee('۲٫۵۰۰٫۰۰۰');
        $this->get(route('public.products.index'))->assertOk()->assertSee('تست نفوذ شبکه و زیرساخت');
    }

    public function test_rerun_never_overwrites_admin_edits_or_revives_deleted_products(): void
    {
        $this->seed(ServicesCatalogSeeder::class);
        $prices = ProductPrice::count();

        Product::where('slug', 'pentest-mobile')->firstOrFail()->update(['name' => 'نام ویرایش‌شده', 'is_published' => false]);
        Product::where('slug', 'network-wifi')->firstOrFail()->delete();

        $this->seed(ServicesCatalogSeeder::class);

        $this->assertSame('نام ویرایش‌شده', Product::where('slug', 'pentest-mobile')->value('name'));
        $this->assertFalse((bool) Product::where('slug', 'pentest-mobile')->value('is_published'));
        $this->assertNull(Product::where('slug', 'network-wifi')->first());
        $this->assertSame($prices, ProductPrice::count());
        $this->assertSame(1, Product::withTrashed()->where('slug', 'network-wifi')->count());
    }
}

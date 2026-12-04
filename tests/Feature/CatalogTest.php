<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $manager;
    protected User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->manager = User::where('mobile', '09120000001')->firstOrFail();   // sales-manager
        $this->agent = User::where('mobile', '09120000002')->firstOrFail();     // sales-agent
    }

    /* ---------------- سایت عمومی ---------------- */

    public function test_public_site_pages_render_for_guests(): void
    {
        foreach (['/', '/products', '/pricing', '/about-us', '/contact-us', '/consult'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_mobile_navigation_has_quick_links_and_marks_current_page(): void
    {
        $this->get('/pricing')
            ->assertOk()
            ->assertSee('aria-label="دسترسی سریع موبایل"', false)
            ->assertSee('href="'.route('public.products.index').'"', false)
            ->assertSee('href="'.route('public.pricing').'"', false)
            ->assertSee('class="mobile-bottom-nav-item on"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('href="'.route('public.consult').'"', false)
            ->assertSee('href="'.route('public.contact').'"', false)
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_public_products_listing_shows_published_products_with_price(): void
    {
        $this->get('/products')
            ->assertOk()
            ->assertSee('فروشگاه اینترنتی وردپرسی');

        // قیمت «از ۴۰٫۰۰۰٫۰۰۰ تومان» باید دیده شود
        $this->get('/products')->assertSee('۴۰٫۰۰۰٫۰۰۰');
    }

    public function test_public_product_show_displays_plans_and_order_link(): void
    {
        $this->get('/products/wordpress-shop')
            ->assertOk()
            ->assertSee('اقتصادی')
            ->assertSee(route('public.order.show', 'wordpress-shop'));
    }

    public function test_unpublished_product_is_hidden_from_public_site(): void
    {
        $product = Product::create([
            'code' => 'PRD-HIDDENTES',
            'name' => 'محصول مخفی',
            'slug' => 'hidden-product',
            'is_published' => false,
            'sort' => 99,
        ]);

        $this->get('/products')->assertOk()->assertDontSee('محصول مخفی');
        $this->get('/products/hidden-product')->assertNotFound();
    }

    public function test_public_pricing_page_shows_active_tariffs(): void
    {
        $this->get('/pricing')
            ->assertOk()
            ->assertSee('۸۰٫۰۰۰٫۰۰۰'); // پایه فروشگاه اختصاصی
    }

    /* ---------------- دسترسی پنل ---------------- */

    public function test_guest_cannot_access_admin_catalog(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
    }

    public function test_agent_without_permission_gets_403_on_catalog_admin(): void
    {
        // کارشناس پشتیبانی — هیچ مجوز کاتالوگ ندارد
        $support = User::where('mobile', '09120000006')->firstOrFail();

        $this->actingAs($support)
            ->get(route('admin.products.index'))
            ->assertForbidden();
    }

    public function test_manager_can_access_catalog_admin(): void
    {
        $this->actingAs($this->manager)
            ->get(route('admin.products.index'))
            ->assertOk();
    }

    /* ---------------- CRUD محصول ---------------- */

    public function test_admin_can_create_product_with_audit(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'name'         => 'سامانه آموزش آنلاین',
                'slug'         => 'lms-online',
                'summary'      => 'سامانه آموزش آنلاین اختصاصی',
                'is_published' => 1,
                'sort'         => 10,
            ])
            ->assertRedirect();

        $product = Product::where('slug', 'lms-online')->firstOrFail();
        $this->assertEquals('سامانه آموزش آنلاین', $product->name);
        $this->assertMatchesRegularExpression('/^PRD-/', $product->code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.created', 'module' => 'catalog']);
    }

    public function test_admin_can_upload_product_image_and_public_pages_display_it(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'name' => 'فروشگاه آزمایشی',
                'slug' => 'image-shop',
                'is_published' => 1,
                'sort' => 0,
                'image' => UploadedFile::fake()->image('product.png'),
            ])
            ->assertRedirect();

        $product = Product::where('slug', 'image-shop')->firstOrFail();
        $this->assertStringStartsWith('storage/products/', $product->image_path);
        Storage::disk('public')->assertExists(substr($product->image_path, strlen('storage/')));

        $imageUrl = asset($product->image_path);
        $this->get('/')->assertOk()->assertSee($imageUrl, false);
        $this->get('/products')->assertOk()->assertSee($imageUrl, false);
        $this->get('/products/image-shop')->assertOk()->assertSee($imageUrl, false);
    }

    public function test_product_edit_form_updates_product_and_image_using_put(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/old-image.png', 'old image');

        $product = Product::create([
            'code' => 'PRD-EDITIMAGE',
            'name' => 'محصول قبلی',
            'slug' => 'old-image-product',
            'image_path' => 'storage/products/old-image.png',
            'is_published' => true,
            'sort' => 0,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('name="_method" value="PUT"', false);

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), [
                'name' => 'محصول ویرایش‌شده',
                'slug' => 'updated-image-product',
                'is_published' => 1,
                'sort' => 0,
                'image' => UploadedFile::fake()->image('updated-product.png'),
            ])
            ->assertRedirect(route('admin.products.show', $product));

        $product->refresh();
        $this->assertSame('محصول ویرایش‌شده', $product->name);
        $this->assertSame('updated-image-product', $product->slug);
        $this->assertStringStartsWith('storage/products/', $product->image_path);
        Storage::disk('public')->assertMissing('products/old-image.png');
        Storage::disk('public')->assertExists(substr($product->image_path, strlen('storage/')));
    }

    public function test_product_update_accepts_post_from_an_already_open_edit_form(): void
    {
        Storage::fake('public');
        $product = Product::create([
            'code' => 'PRD-POSTEDIT',
            'name' => 'محصول قبلی',
            'slug' => 'post-edit-product',
            'is_published' => true,
            'sort' => 0,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.update.compat', $product), [
                'name' => 'محصول ویرایش‌شده با فرم باز',
                'slug' => 'post-edit-product-updated',
                'is_published' => 1,
                'sort' => 0,
                'image' => UploadedFile::fake()->image('post-updated-product.png'),
            ])
            ->assertRedirect(route('admin.products.show', $product));

        $product->refresh();
        $this->assertSame('محصول ویرایش‌شده با فرم باز', $product->name);
        $this->assertStringStartsWith('storage/products/', $product->image_path);
        Storage::disk('public')->assertExists(substr($product->image_path, strlen('storage/')));
    }

    public function test_duplicate_slug_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'name'         => 'تکراری',
                'slug'         => 'wordpress-shop',
                'is_published' => 0,
                'sort'         => 0,
            ])
            ->assertSessionHasErrors('slug');
    }

    public function test_toggle_publish_updates_public_site_and_audits(): void
    {
        $product = Product::create([
            'code' => 'PRD-TOGGLETE',
            'name' => 'محصول تغییر وضعیت',
            'slug' => 'toggle-product',
            'is_published' => true,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.publish', $product))
            ->assertRedirect();

        $this->assertFalse((bool) $product->fresh()->is_published);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.status_changed']);
    }

    /* ---------------- تعرفه نسخه‌دار ---------------- */

    public function test_new_price_closes_previous_active_price_of_same_scope(): void
    {
        $product = Product::where('slug', 'wordpress-shop')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.prices.store'), [
                'product_id' => $product->id,
                'plan_id'    => null,
                'amount'     => '45000000', // تومان
            ])
            ->assertRedirect();

        $old = ProductPrice::where('product_id', $product->id)->whereNull('plan_id')->orderBy('id')->first();
        $new = ProductPrice::where('product_id', $product->id)->whereNull('plan_id')->orderByDesc('id')->first();

        $this->assertNotEquals($old->id, $new->id);
        $this->assertFalse((bool) $old->is_active);
        $this->assertNotNull($old->valid_to);      // تعرفه قبلی بسته شده
        $this->assertTrue((bool) $new->is_active); // تعرفه جدید فعال
        $this->assertEquals(450_000_000, $new->amount); // ریال
        $this->assertDatabaseHas('audit_logs', ['action' => 'price.created']);
    }

    public function test_admin_can_upload_update_display_and_delete_tariff_image(): void
    {
        Storage::fake('public');
        $product = Product::where('slug', 'wordpress-shop')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.prices.store'), [
                'product_id' => $product->id,
                'plan_id' => $product->activePlans()->firstOrFail()->id,
                'amount' => '45000000',
                'image' => UploadedFile::fake()->image('tariff.png'),
            ])
            ->assertRedirect();

        $price = ProductPrice::where('product_id', $product->id)->latest('id')->firstOrFail();
        $originalImage = $price->image_path;
        Storage::disk('public')->assertExists(substr($originalImage, strlen('storage/')));

        $this->actingAs($this->admin)
            ->get(route('admin.prices.edit', $price))
            ->assertOk();

        $this->actingAs($this->admin)
            ->put(route('admin.prices.update', $price), [
                'amount' => '46000000',
                'note' => 'به‌روزرسانی تصویر',
                'image' => UploadedFile::fake()->image('updated-tariff.png'),
            ])
            ->assertRedirect(route('admin.prices.index'));

        $price->refresh();
        $this->assertSame(460_000_000, $price->amount);
        $this->assertNotSame($originalImage, $price->image_path);
        Storage::disk('public')->assertMissing(substr($originalImage, strlen('storage/')));
        Storage::disk('public')->assertExists(substr($price->image_path, strlen('storage/')));
        $this->get('/pricing')->assertOk()->assertSee(asset($price->image_path), false);

        $this->actingAs($this->admin)
            ->delete(route('admin.prices.destroy', $price))
            ->assertRedirect(route('admin.prices.index'));

        $this->assertDatabaseMissing('product_prices', ['id' => $price->id]);
        Storage::disk('public')->assertMissing(substr($price->image_path, strlen('storage/')));
        $this->assertDatabaseHas('audit_logs', ['action' => 'price.updated', 'module' => 'catalog']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'price.deleted', 'module' => 'catalog']);
    }

    public function test_price_delete_requires_delete_permission(): void
    {
        $price = ProductPrice::firstOrFail();

        $this->actingAs($this->agent)
            ->delete(route('admin.prices.destroy', $price))
            ->assertForbidden();

        $this->assertDatabaseHas('product_prices', ['id' => $price->id]);
    }

    public function test_price_without_approve_permission_stays_pending(): void
    {
        // نقش سفارشی با مجوز ثبت تعرفه اما بدون مجوز تأیید
        $role = Role::create(['name' => 'price-editor', 'title' => 'ویرایشگر تعرفه']);
        $perms = \App\Models\Permission::whereIn('name', ['catalog.price.view', 'catalog.price.create'])->pluck('id');
        $role->permissions()->sync($perms);

        $user = User::firstOrCreate(
            ['mobile' => '09350222000'],
            ['fullname' => 'ویرایشگر تعرفه', 'password' => 'Passw0rd123', 'status' => 'active']
        );
        $user->roles()->sync([$role->id]);

        $product = Product::where('slug', 'wordpress-shop')->firstOrFail();

        $this->actingAs($user)
            ->post(route('admin.prices.store'), [
                'product_id' => $product->id,
                'amount'     => '50000000',
            ])
            ->assertRedirect();

        $pending = ProductPrice::where('product_id', $product->id)->whereNull('plan_id')->orderByDesc('id')->first();
        $this->assertFalse((bool) $pending->is_active);
        $this->assertNull($pending->approved_by);
        $this->assertNull($pending->valid_to);

        // همان کاربر اجازه تأیید ندارد
        $this->actingAs($user)
            ->post(route('admin.prices.approve', $pending))
            ->assertForbidden();

        // مدیر با مجوز approve تعرفه را فعال می‌کند
        $this->actingAs($this->admin)
            ->post(route('admin.prices.approve', $pending))
            ->assertRedirect();

        $this->assertTrue((bool) $pending->fresh()->is_active);
        $this->assertNotNull($pending->fresh()->approved_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'price.approved']);
    }

    public function test_agent_cannot_create_price(): void
    {
        $product = Product::where('slug', 'wordpress-shop')->firstOrFail();

        $this->actingAs($this->agent)
            ->post(route('admin.prices.store'), [
                'product_id' => $product->id,
                'amount'     => '99999999',
            ])
            ->assertForbidden();

        $this->assertEquals(1, ProductPrice::where('product_id', $product->id)->whereNull('plan_id')->count());
    }
}

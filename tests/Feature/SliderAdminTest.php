<?php

namespace Tests\Feature;

use App\Models\SiteSlide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/*
| اسلایدر صفحه اصلی — قابل مدیریت از پنل ادمین:
|  • افزودن (با آپلود تصویر یا مسیر موجود) / ویرایش / حذف / ترتیب / فعال‌سازی
|  • صفحه اصلی سایت فقط اسلایدهای فعال را به ترتیب نمایش می‌دهد
|  • دسترسی: system.slider.view / system.slider.manage
*/
class SliderAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    /** فایل‌های موجود پیش از تست — فایل‌های ساخته‌شده توسط تست در tearDown پاک می‌شوند */
    protected array $slideFilesBefore = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->slideFilesBefore = glob(public_path('images/slides/slide-*')) ?: [];
    }

    protected function tearDown(): void
    {
        foreach (array_diff(glob(public_path('images/slides/slide-*')) ?: [], $this->slideFilesBefore) as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    public function test_home_renders_seeded_slides_in_order(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('/images/site/hero-bg.jpg')
            ->assertSee('/images/site/product-laravel.jpg')
            ->assertSee('/images/site/cooperation-network.jpg');

        $this->assertEquals(4, SiteSlide::count());
    }

    public function test_admin_can_create_slide_with_upload(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.slider.store'), [
            'title'     => 'اسلاید آزمون',
            'image'     => UploadedFile::fake()->image('banner.jpg', 1400, 768),
            'sort'      => 10,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.slider.index'));
        $slide = SiteSlide::where('title', 'اسلاید آزمون')->firstOrFail();
        $this->assertStringStartsWith('/images/slides/slide-', $slide->image_path);
        $this->assertTrue(is_file(public_path($slide->image_path)), 'فایل آپلودشده باید در public ذخیره شود');
        $this->assertTrue((bool) $slide->is_active);
        $this->assertEquals(10, $slide->sort);

        // در فهرست پنل و صفحه اصلی نمایش داده می‌شود
        $this->actingAs($this->admin)->get(route('admin.slider.index'))
            ->assertOk()->assertSee('اسلاید آزمون');
        $this->get('/')->assertOk()->assertSee($slide->image_path);
    }

    public function test_admin_can_update_slide(): void
    {
        $slide = SiteSlide::firstOrFail();

        $this->actingAs($this->admin)->put(route('admin.slider.update', $slide), [
            'title'     => 'عنوان جدید',
            'image_path' => $slide->image_path,
            'sort'      => '0',
            'is_active' => '1',
        ])->assertRedirect(route('admin.slider.index'));

        $slide->refresh();
        $this->assertEquals('عنوان جدید', $slide->title);
        $this->assertEquals(0, $slide->sort);
    }

    public function test_inactive_slide_is_hidden_from_home(): void
    {
        // اسلاید اختصاصی با تصویر یکتا (تصاویر پیش‌فرض در بخش‌های دیگر صفحه هم استفاده شده‌اند)
        $this->actingAs($this->admin)->post(route('admin.slider.store'), [
            'title'     => 'اسلاید موقت',
            'image'     => UploadedFile::fake()->image('temp.jpg', 1400, 768),
            'is_active' => '1',
        ]);
        $slide = SiteSlide::where('title', 'اسلاید موقت')->firstOrFail();
        $this->get('/')->assertOk()->assertSee($slide->image_path);

        $this->actingAs($this->admin)->put(route('admin.slider.update', $slide), [
            'title'     => $slide->title,
            'is_active' => '0',
        ])->assertRedirect(route('admin.slider.index'));

        $this->assertFalse((bool) $slide->fresh()->is_active);
        $this->get('/')->assertOk()->assertDontSee($slide->image_path);
    }

    public function test_admin_can_delete_slide_and_its_file(): void
    {
        // ساخت اسلاید با فایل واقعی
        $this->actingAs($this->admin)->post(route('admin.slider.store'), [
            'title' => 'برای حذف',
            'image' => UploadedFile::fake()->image('del.jpg'),
        ]);
        $slide = SiteSlide::where('title', 'برای حذف')->firstOrFail();
        $file = public_path($slide->image_path);
        $this->assertFileExists($file);

        $this->actingAs($this->admin)->delete(route('admin.slider.destroy', $slide))
            ->assertRedirect(route('admin.slider.index'));

        $this->assertModelMissing($slide);
        $this->assertFileDoesNotExist($file);
    }

    public function test_replacing_image_removes_old_file(): void
    {
        $this->actingAs($this->admin)->post(route('admin.slider.store'), [
            'title' => 'جایگزینی تصویر',
            'image' => UploadedFile::fake()->image('a.jpg'),
        ]);
        $slide = SiteSlide::where('title', 'جایگزینی تصویر')->firstOrFail();
        $oldFile = public_path($slide->image_path);

        $this->actingAs($this->admin)->put(route('admin.slider.update', $slide), [
            'title' => 'جایگزینی تصویر',
            'image' => UploadedFile::fake()->image('b.jpg'),
        ])->assertRedirect(route('admin.slider.index'));

        $this->assertFileDoesNotExist($oldFile);
        $this->assertFileExists(public_path($slide->fresh()->image_path));
    }

    public function test_validation_rejects_non_image_upload(): void
    {
        $this->actingAs($this->admin)->from(route('admin.slider.create'))
            ->post(route('admin.slider.store'), [
                'title' => 'بدون تصویر معتبر',
                'image' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('image');

        $this->assertEquals(4, SiteSlide::count());
    }

    public function test_create_requires_image_or_path(): void
    {
        $this->actingAs($this->admin)->post(route('admin.slider.store'), [
            'title' => 'فقط عنوان',
        ])->assertSessionHasErrors('image');

        $this->assertEquals(4, SiteSlide::count());
    }

    public function test_non_authorized_user_cannot_manage_slider(): void
    {
        $marketer = User::where('mobile', '09120000004')->firstOrFail();

        $this->actingAs($marketer)->get(route('admin.slider.index'))->assertForbidden();
        $this->actingAs($marketer)->post(route('admin.slider.store'), ['title' => 'x'])->assertForbidden();
        $this->actingAs($marketer)->delete(route('admin.slider.destroy', SiteSlide::firstOrFail()))->assertForbidden();

        $this->assertEquals(4, SiteSlide::count());
    }

    public function test_slider_action_is_audited(): void
    {
        $this->actingAs($this->admin)->post(route('admin.slider.store'), [
            'title' => 'ممیزی اسلاید',
            'image' => UploadedFile::fake()->image('audit.jpg'),
        ]);

        $slide = SiteSlide::where('title', 'ممیزی اسلاید')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'action'       => 'slider.slide_created',
            'auditable_id' => $slide->id,
        ]);
    }
}

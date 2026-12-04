<?php

namespace App\Services\Cms;

use App\Models\SiteSlide;
use App\Services\Core\AuditService;
use Illuminate\Http\UploadedFile;

/**
 * مدیریت اسلایدهای صفحه اصلی سایت (افزودن/ویرایش/حذف) با ممیزی کامل.
 */
class SlideService
{
    public function __construct(protected AuditService $audit) {}

    public function create(array $data, ?UploadedFile $image = null): SiteSlide
    {
        if ($image) {
            $data['image_path'] = $this->storeImage($image);
        }

        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        $slide = SiteSlide::create($data);

        $this->audit->record('slider.slide_created', 'system', $slide, [], $slide->only(['title', 'image_path', 'sort', 'is_active']));

        return $slide;
    }

    public function update(SiteSlide $slide, array $data, ?UploadedFile $image = null): void
    {
        $old = $slide->only(['title', 'image_path', 'sort', 'is_active']);

        if ($image) {
            $this->deleteImage($slide->image_path);
            $data['image_path'] = $this->storeImage($image);
        } elseif (($data['image_path'] ?? null) === $slide->image_path || ! isset($data['image_path'])) {
            unset($data['image_path']); // بدون تغییر تصویر
        }

        $data['sort'] = (int) ($data['sort'] ?? $slide->sort);
        $data['is_active'] = (bool) ($data['is_active'] ?? $slide->is_active);

        $slide->update($data);

        $this->audit->record('slider.slide_updated', 'system', $slide, $old, $slide->only(['title', 'image_path', 'sort', 'is_active']));
    }

    public function destroy(SiteSlide $slide): void
    {
        $old = $slide->only(['title', 'image_path', 'sort', 'is_active']);

        $this->deleteImage($slide->image_path);
        $slide->delete();

        $this->audit->record('slider.slide_deleted', 'system', null, $old, []);
    }

    protected function storeImage(UploadedFile $file): string
    {
        $dir = public_path('images/slides');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $name = 'slide-'.now()->format('Ymd-His').'-'.substr(sha1($file->getClientOriginalName().microtime()), 0, 8).'.'
            .strtolower($file->getClientOriginalExtension() ?: $file->extension());

        $file->move($dir, $name);

        return '/images/slides/'.$name;
    }

    protected function deleteImage(string $path): void
    {
        // فقط فایل‌های زیر public حذف می‌شوند
        $full = public_path(ltrim($path, '/'));
        if (str_starts_with(realpath(dirname($full)) ?: '', realpath(public_path())) && is_file($full)) {
            @unlink($full);
        }
    }
}

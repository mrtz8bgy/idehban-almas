<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSlideRequest;
use App\Http\Requests\UpdateSlideRequest;
use App\Models\SiteSlide;
use App\Services\Cms\SlideService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SliderController extends Controller
{
    public function __construct(protected SlideService $service) {}

    public function index(): View
    {
        return view('admin.slider.index', [
            'slides' => SiteSlide::ordered()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.slider.create');
    }

    public function store(StoreSlideRequest $request): RedirectResponse
    {
        $slide = $this->service->create($this->payload($request), $request->file('image'));

        return redirect()->route('admin.slider.index')
            ->with('success', 'اسلاید «'.($slide->title ?? 'بدون عنوان').'» به اسلایدر اضافه شد.');
    }

    public function edit(SiteSlide $slide): View
    {
        return view('admin.slider.edit', ['slide' => $slide]);
    }

    public function update(UpdateSlideRequest $request, SiteSlide $slide): RedirectResponse
    {
        $this->service->update($slide, $this->payload($request), $request->file('image'));

        return redirect()->route('admin.slider.index')->with('success', 'اسلاید به‌روزرسانی شد.');
    }

    public function destroy(SiteSlide $slide): RedirectResponse
    {
        $title = $slide->title ?? 'بدون عنوان';
        $this->service->destroy($slide);

        return redirect()->route('admin.slider.index')->with('success', "اسلاید «{$title}» حذف شد.");
    }

    protected function payload(StoreSlideRequest|UpdateSlideRequest $request): array
    {
        $data = $request->safe()->except(['image']);

        if ($request->filled('image_path')) {
            $data['image_path'] = trim($request->input('image_path'));
        } else {
            unset($data['image_path']);
        }

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}

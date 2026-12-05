<form method="POST" action="{{ $action }}" class="form-grid" enctype="multipart/form-data">
    @csrf
    @if(isset($slide))
        @method('PUT')
    @endif
    <div class="card">
        <div class="card-h"><b>اسلاید اسلایدر صفحه اصلی</b></div>
        <div class="card-b grid-form">
            @if(isset($slide) && $slide->image_path)
                <div class="fg" style="grid-column:1/-1">
                    <label>تصویر فعلی</label>
                    <img src="{{ asset($slide->image_path) }}" alt="" style="width:280px;height:110px;object-fit:cover;border-radius:10px;border:1px solid #2A2F3A">
                </div>
            @endif
            <x-input name="image" type="file" label="{{ isset($slide) ? 'تصویر جدید (اختیاری)' : 'تصویر اسلاید' }}"
                     :required="!isset($slide)" accept="image/jpeg,image/png,image/webp"
                     hint="jpg / jpeg / png / webp — حداکثر ۲ مگابایت — ابعاد پیشنهادی ۱۴۰۰×۷۶۸"/>
            <x-input name="image_path" label="یا مسیر تصویر موجود در سایت" :value="$slide->image_path ?? ''"
                     hint="مثلاً /images/site/cooperation-network.jpg — در صورت آپلود فایل، اولویت با آن است"/>
            <x-input name="title" label="عنوان اسلاید (اختیاری)" :value="$slide->title ?? ''" hint="برچسب داخلی — به‌عنوان alt تصویر هم استفاده می‌شود"/>
            <x-input name="sort" type="number" label="ترتیب نمایش" :value="$slide->sort ?? 0" hint="عدد کوچک‌تر = جلوتر در اسلایدر"/>
            <label class="chk">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(($slide->is_active ?? true))>
                فعال است
            </label>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-gold">ذخیره</button>
        <a href="{{ route('admin.slider.index') }}" class="btn btn-sec">انصراف</a>
    </div>
</form>

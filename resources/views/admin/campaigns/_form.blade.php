<form method="POST" action="{{ $action }}" class="form-grid" style="max-width:640px">
    @csrf
    @if($campaign)
        @method('PUT')
    @endif
    <div class="fg">
        <label for="title">نام کمپین <span class="req">*</span></label>
        <input type="text" id="title" name="title" value="{{ old('title', $campaign->title ?? '') }}" required>
        @error('title')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="fg">
        <label for="slug">کد کمپین (نامک لاتین) <span class="req">*</span></label>
        <input type="text" id="slug" name="slug" dir="ltr" value="{{ old('slug', $campaign->slug ?? '') }}" placeholder="nowruz1405" required>
        @error('slug')<div class="err">{{ $message }}</div>@enderror
        <div class="hint">مشتری این کد را در فرم سفارش سایت (فیلد کد معرف) وارد می‌کند. مثال: ?ref=NOWRUZ1405</div>
    </div>
    <div class="fg">
        <label for="description">توضیحات</label>
        <textarea id="description" name="description" rows="3">{{ old('description', $campaign->description ?? '') }}</textarea>
    </div>
    <div class="fg" style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
        <div>
            <label for="starts_at">تاریخ شروع</label>
            <input type="date" id="starts_at" name="starts_at" value="{{ old('starts_at', $campaign->starts_at?->format('Y-m-d') ?? '') }}">
        </div>
        <div>
            <label for="ends_at">تاریخ پایان</label>
            <input type="date" id="ends_at" name="ends_at" value="{{ old('ends_at', $campaign->ends_at?->format('Y-m-d') ?? '') }}">
            @error('ends_at')<div class="err">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="fg">
        <label for="is_active">وضعیت</label>
        <select id="is_active" name="is_active">
            <option value="1" @selected(old('is_active', $campaign->is_active ?? 1) == 1)>فعال</option>
            <option value="0" @selected(old('is_active', $campaign->is_active ?? 1) == 0)>غیرفعال</option>
        </select>
    </div>
    <div>
        <button type="submit" class="btn btn-gold">ذخیره کمپین</button>
        <a href="{{ route('admin.campaigns.index') }}" class="btn btn-sec">انصراف</a>
    </div>
</form>

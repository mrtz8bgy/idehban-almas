<form method="POST" action="{{ $action ?? route('admin.products.store') }}" class="form-grid" style="max-width:720px">
    @csrf
    <div class="fg">
        <label for="name">نام محصول <span class="req">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $product->name ?? '') }}" required>
        @error('name')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="fg">
        <label for="slug">نامک لاتین (آدرس صفحه عمومی) <span class="req">*</span></label>
        <input type="text" id="slug" name="slug" dir="ltr" value="{{ old('slug', $product->slug ?? '') }}" placeholder="wordpress-shop" required>
        @error('slug')<div class="err">{{ $message }}</div>@enderror
        <div class="hint">فقط حروف انگلیسی کوچک، عدد و خط تیره — آدرس سایت عمومی: /products/{نامک}</div>
    </div>
    <div class="fg">
        <label for="category_id">دسته‌بندی</label>
        <select id="category_id" name="category_id">
            <option value="">— بدون دسته —</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id ?? '') == $cat->id)>{{ $cat->title }}</option>
            @endforeach
        </select>
    </div>
    <div class="fg">
        <label for="summary">خلاصه معرفی <small>(نمایش در کارت محصولات سایت)</small></label>
        <textarea id="summary" name="summary" rows="2">{{ old('summary', $product->summary ?? '') }}</textarea>
        @error('summary')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="fg">
        <label for="description">شرح کامل محصول</label>
        <textarea id="description" name="description" rows="7">{{ old('description', $product->description ?? '') }}</textarea>
    </div>
    <div class="fg" style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
        <div>
            <label for="execution_time_note">زمان اجرا</label>
            <input type="text" id="execution_time_note" name="execution_time_note" value="{{ old('execution_time_note', $product->execution_time_note ?? '') }}" placeholder="۳ تا ۵ هفته کاری">
        </div>
        <div>
            <label for="support_terms">شرایط پشتیبانی</label>
            <input type="text" id="support_terms" name="support_terms" value="{{ old('support_terms', $product->support_terms ?? '') }}" placeholder="۳ ماه پشتیبانی رایگان">
        </div>
    </div>
    <div class="fg" style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
        <div>
            <label for="is_published">انتشار در سایت عمومی <span class="req">*</span></label>
            <select id="is_published" name="is_published">
                <option value="1" @selected(old('is_published', $product->is_published ?? 0) == 1)>منتشرشده</option>
                <option value="0" @selected(old('is_published', $product->is_published ?? 0) == 0)>منتشرنشده</option>
            </select>
        </div>
        <div>
            <label for="sort">ترتیب نمایش</label>
            <input type="number" id="sort" name="sort" value="{{ old('sort', $product->sort ?? 0) }}" min="0">
        </div>
    </div>
    <div>
        <button type="submit" class="btn btn-gold">ذخیره محصول</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-sec">انصراف</a>
    </div>
</form>

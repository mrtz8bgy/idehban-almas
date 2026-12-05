@php $user = $user ?? null; @endphp
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="form-grid">
    @csrf
    @if($user)
        @method('PUT')
    @endif

    <div class="card">
        <div class="card-h"><b>اطلاعات اصلی</b></div>
        <div class="card-b grid-form">
            <x-input name="fullname" label="نام و نام خانوادگی" :value="$user->fullname ?? ''" required/>
            <x-input name="mobile" label="شماره موبایل" :value="$user->mobile ?? ''" hint="با ۰۹ شروع و ۱۱ رقم" required dir="ltr"/>
            <x-input name="email" label="ایمیل" type="email" :value="$user->email ?? ''" dir="ltr"/>
            <x-select name="status" label="وضعیت حساب" required :selected="$user->status ?? 'active'"
                      :options="['active' => 'فعال', 'inactive' => 'غیرفعال', 'blocked' => 'مسدود']"/>
            <x-input name="password" label="رمز عبور" type="password" dir="ltr"
                     :hint="isset($user) ? 'برای بدون تغییر ماندن، خالی بگذارید' : 'حداقل ۸ کاراکتر شامل حرف و رقم'"/>
        </div>
    </div>

    <div class="card">
        <div class="card-h"><b>اطلاعات تکمیلی</b></div>
        <div class="card-b grid-form">
            <x-select name="cooperation_type" label="نوع همکاری" required
                      :selected="$user->cooperation_type ?? 'none'"
                      :options="['none' => 'غیرکارمند (مشتری/بازاریاب)', 'full_time' => 'تمام‌وقت', 'part_time' => 'پاره‌وقت', 'contractor' => 'پیمانی']"/>
            <x-select name="department_id" label="واحد سازمانی" :options="$departments->pluck('title', 'id')->all()"
                      :selected="$user->department_id ?? null"/>
            @php $mgrOpts = $managers->pluck('fullname', 'id')->all(); @endphp
            <x-select name="manager_id" label="مدیر مستقیم" :options="$mgrOpts" :selected="$user->manager_id ?? null"/>
            <x-input name="joined_at" label="تاریخ عضویت" type="date" :value="$user?->joined_at?->format('Y-m-d')"/>
            <x-input name="city" label="شهر" :value="$user->city ?? ''"/>
            <x-textarea name="address" label="نشانی" :value="$user->address ?? ''" :rows="2"/>
            <x-textarea name="description" label="توضیحات" :value="$user->description ?? ''" :rows="2"/>
            <div class="fg">
                <label for="avatar">تصویر پروفایل</label>
                <input type="file" id="avatar" name="avatar" accept=".jpg,.jpeg,.png,.webp"
                       class="{{ $errors->has('avatar') ? 'is-invalid' : '' }}">
                <div class="hint">حداکثر ۲ مگابایت — jpg/png/webp</div>
                @error('avatar')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-h"><b>نقش‌ها و مجوزها</b></div>
        <div class="card-b">
            @if($user && $user->isSuperAdmin())
                <p class="muted">این کاربر مدیر کل است و دسترسی کامل دارد؛ نقش super-admin قابل تغییر نیست.</p>
            @else
                <div class="chk-grid">
                    @foreach($roles as $role)
                        <label class="chk">
                            <input type="checkbox" name="roles[]" value="{{ $role->id }}"
                                   @checked(in_array($role->id, $user?->roles->pluck('id')->all() ?? []))>
                            {{ $role->title }}
                        </label>
                    @endforeach
                </div>
                @error('roles')<div class="err">{{ $message }}</div>@enderror
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-h"><b>اطلاعات کارمندی <small>(اختیاری)</small></b></div>
        <div class="card-b grid-form">
            <x-input name="personnel_code" label="کد پرسنلی" :value="$user?->employeeProfile?->personnel_code"/>
            <x-input name="position_title" label="عنوان سمت" :value="$user?->employeeProfile?->position_title"/>
            <x-select name="employment_type" label="نوع استخدام"
                      :selected="$user?->employeeProfile?->employment_type"
                      :options="['full_time' => 'تمام‌وقت', 'part_time' => 'پاره‌وقت', 'contractor' => 'پیمانی']"/>
            <x-input name="hired_at" label="تاریخ استخدام" type="date" :value="$user?->employeeProfile?->hired_at?->format('Y-m-d')"/>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-gold">ذخیره</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-sec">انصراف</a>
    </div>
</form>

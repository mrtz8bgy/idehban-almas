@extends('layouts.admin')
@section('title', 'پروفایل من')

@section('content')
    <div class="page-h">
        <div><h1>پروفایل من</h1><p>ویرایش اطلاعات شخصی — نقش: {{ $user->roles->pluck('title')->implode('، ') ?: 'بدون نقش' }}</p></div>
    </div>

    <div class="grid2">
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="form-grid">
            @csrf @method('PUT')
            <div class="card">
                <div class="card-h"><b>اطلاعات شخصی</b></div>
                <div class="card-b grid-form">
                    <x-input name="fullname" label="نام و نام خانوادگی" :value="$user->fullname" required/>
                    <x-input name="mobile" label="شماره موبایل" :value="$user->mobile" dir="ltr" required/>
                    <x-input name="email" label="ایمیل" type="email" :value="$user->email" dir="ltr"/>
                    <x-input name="city" label="شهر" :value="$user->city"/>
                    <x-textarea name="address" label="نشانی" :value="$user->address" :rows="2"/>
                    <div class="fg">
                        <label for="avatar">تصویر پروفایل</label>
                        <input type="file" id="avatar" name="avatar" accept=".jpg,.jpeg,.png,.webp">
                        <div class="hint">حداکثر ۲ مگابایت</div>
                        @error('avatar')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-gold">ذخیره</button>
            </div>
        </form>

        <div>
            <div class="card">
                <div class="card-h"><b>تغییر رمز عبور</b></div>
                <div class="card-b">
                    <form method="POST" action="{{ route('profile.password') }}">
                        @csrf @method('PUT')
                        <div class="fg">
                            <label for="current_password">رمز فعلی <span class="req">*</span></label>
                            <input type="password" id="current_password" name="current_password" required dir="ltr">
                            @error('current_password')<div class="err">{{ $message }}</div>@enderror
                        </div>
                        <div class="fg">
                            <label for="password">رمز جدید <span class="req">*</span></label>
                            <input type="password" id="password" name="password" required dir="ltr">
                            <div class="hint">حداقل ۸ کاراکتر شامل حرف و رقم</div>
                            @error('password')<div class="err">{{ $message }}</div>@enderror
                        </div>
                        <div class="fg">
                            <label for="password_confirmation">تکرار رمز جدید <span class="req">*</span></label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required dir="ltr">
                        </div>
                        <button type="submit" class="btn btn-gold">تغییر رمز</button>
                    </form>
                </div>
            </div>

            <div class="card mt">
                <div class="card-h"><b>اطلاعات حساب</b></div>
                <table class="tbl">
                    <tbody>
                    <tr><td>تاریخ عضویت</td><td>{{ j_human($user->joined_at ?: $user->created_at) }}</td></tr>
                    <tr><td>آخرین ورود</td><td>{{ j_datetime($user->last_login_at) }}</td></tr>
                    <tr><td>واحد سازمانی</td><td>{{ $user->department?->title ?? '—' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

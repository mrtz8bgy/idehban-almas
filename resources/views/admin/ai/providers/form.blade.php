@extends('layouts.admin')
@section('title', $provider->exists ? 'ویرایش Provider' : 'Provider جدید')

@section('content')
    <div class="page-h"><div><h1>{{ $provider->exists ? 'ویرایش '.$provider->name : 'Provider جدید' }}</h1><p>کلید API فقط نوشتنی است؛ پس از ذخیره، فقط ۴ کاراکتر آخر آن نمایش داده می‌شود.</p></div></div>
    @include('admin.ai._nav')
    <div class="card"><div class="card-b">
        <form method="POST" action="{{ $provider->exists ? route('admin.ai.providers.update', $provider) : route('admin.ai.providers.store') }}" class="form-grid" style="max-width:640px" autocomplete="off">
            @csrf @if($provider->exists) @method('PUT') @endif
            <x-input name="name" label="نام" :value="$provider->name" required placeholder="OpenAI"/>
            <x-select name="driver" label="درایور" :options="$drivers" :selected="$provider->driver" no-placeholder required/>
            <div class="fg">
                <label for="api_key">کلید API @unless($provider->exists)<span class="req">*</span>@endunless</label>
                <input type="password" id="api_key" name="api_key" dir="ltr" autocomplete="new-password" value="" placeholder="{{ $provider->hasKey() ? 'ذخیره‌شده: '.$provider->maskedKey().' — برای تغییر، کلید جدید وارد کنید' : 'sk-…' }}" @unless($provider->exists) required @endunless>
                @error('api_key')<div class="err">{{ $message }}</div>@enderror
                @if($provider->exists && $provider->hasKey())<label class="chk mt"><input type="checkbox" name="remove_key" value="1"> حذف کلید ذخیره‌شده</label>@endif
            </div>
            <x-input name="base_url" label="آدرس پایه API (اختیاری)" :value="$provider->base_url" dir="ltr" placeholder="https://api.openai.com/v1" hint="برای پروکسی سازمانی یا سرویس سازگار با OpenAI. خالی = آدرس رسمی."/>
            <x-input name="organization" label="Organization ID (اختیاری)" :value="$provider->organization" dir="ltr"/>
            <x-input name="default_model" label="مدل پیش‌فرض" :value="$provider->setting('default_model')" dir="ltr" placeholder="{{ config('idehban-ai.default_model') }}" hint="خالی = مقدار AI_DEFAULT_MODEL در تنظیمات سرور"/>
            <div class="grid-form">
                <x-select name="is_active" label="وضعیت" :options="['1' => 'فعال', '0' => 'غیرفعال']" :selected="$provider->is_active ? '1' : '0'" no-placeholder/>
                <x-select name="is_default" label="Provider پیش‌فرض" :options="['1' => 'بله', '0' => 'خیر']" :selected="$provider->is_default ? '1' : '0'" no-placeholder/>
            </div>
            <div class="form-actions"><button class="btn btn-gold" type="submit">ذخیره</button><a href="{{ route('admin.ai.providers.index') }}" class="btn btn-sec">انصراف</a></div>
        </form>
    </div></div>
@endsection

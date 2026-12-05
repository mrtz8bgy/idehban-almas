@php $customer = $customer ?? null; @endphp
<form method="POST" action="{{ $action }}" class="form-grid">
    @csrf
    @if($customer)
        @method('PUT')
    @endif
    <div class="card">
        <div class="card-h"><b>مشخصات مشتری</b></div>
        <div class="card-b grid-form">
            <x-select name="type" label="نوع مشتری" required :selected="$customer->type ?? 'individual'"
                      :options="['individual' => 'شخص حقیقی', 'legal' => 'شخص حقوقی']"/>
            <x-input name="display_name" label="نام / نام شرکت" :value="$customer->display_name ?? ''" required/>
            <x-input name="mobile" label="موبایل (کلید ضدتکرار)" :value="$customer->mobile ?? ''" required dir="ltr"
                     hint="با ۰۹ شروع و ۱۱ رقم — یکتا"/>
            <x-input name="phone" label="تلفن" :value="$customer->phone ?? ''" dir="ltr"/>
            <x-input name="email" label="ایمیل" type="email" :value="$customer->email ?? ''" dir="ltr"/>
            <x-input name="website" label="وب‌سایت" :value="$customer->website ?? ''" dir="ltr"/>
            <x-input name="business_field" label="حوزه فعالیت" :value="$customer->business_field ?? ''"/>
            <x-input name="city" label="شهر" :value="$customer->city ?? ''"/>
            @if(isset($customer))
                <x-select name="status" label="وضعیت پرونده" required :selected="$customer->status"
                          :options="['active' => 'فعال', 'inactive' => 'غیرفعال', 'blocked' => 'مسدود']"/>
            @endif
            <x-select name="owner_user_id" label="مسئول پرونده"
                      :options="$users->pluck('fullname', 'id')->all()"
                      :selected="$customer->owner_user_id ?? auth()->id()"
                      @unless(auth()->user()->can('crm.customer.transfer')) no-placeholder @endunless/>
            <x-select name="referrer_user_id" label="بازاریاب معرف" :options="$users->pluck('fullname', 'id')->all()"/>
            <x-input name="acquisition_source" label="منبع جذب" :value="$customer->acquisition_source ?? ''"/>
        </div>
    </div>

    <div class="card">
        <div class="card-h"><b>اطلاعات تکمیلی</b></div>
        <div class="card-b grid-form">
            <x-input name="national_id" label="کد ملی / شناسه ملی" :value="$customer->national_id ?? ''" dir="ltr"/>
            <x-input name="economic_code" label="کد اقتصادی" :value="$customer->economic_code ?? ''" dir="ltr"/>
            <x-input name="registration_number" label="شماره ثبت" :value="$customer->registration_number ?? ''" dir="ltr"/>
            <x-textarea name="address" label="نشانی" :value="$customer->address ?? ''" :rows="2"/>
            <x-textarea name="description" label="نیازها و توضیحات مشتری" :value="$customer->description ?? ''" :rows="3"/>
            <div class="fg">
                <label>شبکه‌های اجتماعی <small>(اختیاری)</small></label>
                <input type="text" name="socials[instagram]" value="{{ $customer->socials['instagram'] ?? '' }}" placeholder="اینستاگرام" dir="ltr">
                <input type="text" name="socials[telegram]" value="{{ $customer->socials['telegram'] ?? '' }}" placeholder="تلگرام" dir="ltr" style="margin-top:6px">
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-gold">ذخیره</button>
        <a href="{{ route('admin.customers.index') }}" class="btn btn-sec">انصراف</a>
    </div>
</form>

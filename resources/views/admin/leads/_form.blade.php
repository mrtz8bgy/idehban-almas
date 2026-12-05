@php $lead = $lead ?? null; @endphp
<form method="POST" action="{{ $action }}" class="form-grid">
    @csrf
    @if($lead)
        @method('PUT')
    @endif
    <div class="card">
        <div class="card-h"><b>مشخصات سرنخ</b></div>
        <div class="card-b grid-form">
            <x-input name="full_name" label="نام و نام خانوادگی" :value="$lead->full_name ?? ''" required/>
            <x-input name="mobile" label="موبایل" :value="$lead->mobile ?? ''" required dir="ltr" hint="با ۰۹ شروع و ۱۱ رقم"/>
            <x-input name="phone" label="تلفن" :value="$lead->phone ?? ''" dir="ltr"/>
            <x-input name="email" label="ایمیل" type="email" :value="$lead->email ?? ''" dir="ltr"/>
            <x-select name="source_id" label="منبع جذب" :options="$sources->pluck('title', 'id')->all()"
                      :selected="$lead->source_id ?? null"/>
            <x-select name="owner_user_id" label="مسئول سرنخ"
                      :options="$users->pluck('fullname', 'id')->all()"
                      :selected="$lead->owner_user_id ?? auth()->id()"/>
            <x-select name="marketer_user_id" label="بازاریاب معرف" :options="$users->pluck('fullname', 'id')->all()"/>
            <x-input name="expected_amount" label="مبلغ مورد انتظار (تومان)" :value="$lead->expected_amount ?? ''" type="number"/>
            <x-input name="probability" label="احتمال موفقیت (٪)" :value="$lead->probability ?? ''" type="number" hint="۰ تا ۱۰۰"/>
            <x-input name="follow_up_at" label="پیگیری بعدی" type="datetime-local"
                     :value="$lead?->follow_up_at?->format('Y-m-d\TH:i')"/>
            <x-textarea name="description" label="نیازها و توضیحات" :value="$lead->description ?? ''" :rows="3"/>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-gold">ذخیره</button>
        <a href="{{ $lead ? route('admin.leads.show', $lead) : route('admin.leads.index') }}" class="btn btn-sec">انصراف</a>
    </div>
</form>

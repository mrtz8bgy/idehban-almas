<form method="POST" action="{{ $action }}" class="form-grid">
    @csrf
    @if(isset($jd))
        @method('PUT')
    @endif
    <div class="card">
        <div class="card-h"><b>شرح وظیفه</b></div>
        <div class="card-b grid-form">
            <x-input name="title" label="عنوان مسئولیت" :value="$jd->title ?? ''" required/>
            <x-select name="department_id" label="واحد مربوط" required
                      :options="$departments->pluck('title', 'id')->all()" :selected="$jd->department_id ?? null"/>
            <x-select name="role_id" label="نقش مرتبط (اختیاری)" :options="$roles->pluck('title', 'id')->all()"
                      :selected="$jd->role_id ?? null"/>
            <x-textarea name="body" label="شرح وظایف" :value="$jd->body ?? ''" :rows="5" required/>
            <x-input name="kpi_measure" label="شاخص ارزیابی" :value="$jd->kpi_measure ?? ''" hint="مثلاً: تعداد سفارش ماهانه"/>
            <x-input name="schedule_note" label="زمان‌بندی" :value="$jd->schedule_note ?? ''" hint="مثلاً: روزانه / هفتگی"/>
            <label class="chk">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(($jd->is_active ?? true))>
                فعال است
            </label>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-gold">ذخیره</button>
        <a href="{{ route('admin.job-descriptions.index') }}" class="btn btn-sec">انصراف</a>
    </div>
</form>

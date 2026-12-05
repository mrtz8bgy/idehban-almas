<form method="POST" action="{{ $action }}" class="form-grid">
    @csrf
    @if(isset($department))
        @method('PUT')
    @endif
    <div class="card">
        <div class="card-h"><b>اطلاعات واحد سازمانی</b></div>
        <div class="card-b grid-form">
            <x-input name="title" label="عنوان واحد" :value="$department->title ?? ''" required/>
            <x-input name="code" label="کد واحد" :value="$department->code ?? ''" required dir="ltr"
                     hint="حروف کوچک لاتین، عدد و زیرخط — مثل sales"/>
            <x-select name="parent_id" label="واحد والد" :options="$departments->pluck('title', 'id')->all()"
                      :selected="$department->parent_id ?? null"/>
            <x-select name="manager_id" label="مدیر واحد" :options="$users->pluck('fullname', 'id')->all()"
                      :selected="$department->manager_id ?? null"/>
            <label class="chk">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(($department->is_active ?? true))>
                واحد فعال است
            </label>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-gold">ذخیره</button>
        <a href="{{ route('admin.departments.index') }}" class="btn btn-sec">انصراف</a>
    </div>
</form>

@extends('layouts.admin')
@section('title', 'پروژه جدید')

@section('content')
    <div class="page-h"><div><h1>ایجاد پروژه</h1><p>از قرارداد فعال یا مستقل — وضعیت اولیه: برنامه‌ریزی</p></div></div>

    <div class="card" style="max-width:760px">
        <div class="card-b">
            <form method="POST" action="{{ route('admin.projects.store') }}" class="form-grid">
                @csrf
                <div class="fg">
                    <label>عنوان پروژه <span class="req">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" required>
                </div>
                <div class="fg">
                    <label>اتصال به قرارداد فعال <small>(اختیاری)</small></label>
                    <select name="contract_id">
                        <option value="">— مستقل —</option>
                        @foreach($contracts as $c)
                            <option value="{{ $c->id }}" @selected(old('contract_id') == $c->id)>{{ $c->code }} — {{ $c->order?->customer?->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="fg">
                    <label>مشتری <small>(برای پروژه مستقل)</small></label>
                    <select name="customer_id">
                        <option value="">— بدون مشتری —</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->display_name }} ({{ $c->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="fg">
                    <label>مدیر فنی پروژه</label>
                    <select name="manager_id">
                        @foreach($managers as $m)
                            <option value="{{ $m->id }}" @selected(old('manager_id', auth()->id()) == $m->id)>{{ $m->fullname }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="fg"><label>تاریخ شروع</label><input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}"></div>
                    <div class="fg"><label>مهلت پایان</label><input type="date" name="due_date" value="{{ old('due_date') }}"></div>
                </div>
                <div class="fg">
                    <label>اولویت</label>
                    <select name="priority">
                        <option value="low">کم</option>
                        <option value="medium" selected>متوسط</option>
                        <option value="high">زیاد</option>
                        <option value="critical">بحرانی</option>
                    </select>
                </div>
                <div class="fg">
                    <label>توضیحات</label>
                    <textarea name="description" rows="3">{{ old('description') }}</textarea>
                </div>
                <div>
                    <button type="submit" class="btn btn-gold">ایجاد پروژه</button>
                    <a href="{{ route('admin.projects.index') }}" class="btn btn-sec">انصراف</a>
                </div>
            </form>
        </div>
    </div>
@endsection

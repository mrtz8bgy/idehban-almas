@extends('layouts.portal')
@section('title', 'ثبت نیازمندی')

@section('content')
    <div class="page-h"><div><h1>ثبت نیازمندی جدید</h1><p>نیازمندی شما بررسی و برآورد می‌شود؛ اجرا پس از تأیید خودتان آغاز می‌گردد</p></div></div>

    <div class="card" style="max-width:720px">
        <div class="card-b">
            <form method="POST" action="{{ route('portal.requirements.store') }}" class="form-grid">
                @csrf
                <div class="fg">
                    <label>عنوان <span class="req">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" maxlength="150" required>
                </div>
                <div class="fg">
                    <label>توصیف کامل نیازمندی <span class="req">*</span></label>
                    <textarea name="description" rows="6" required>{{ old('description') }}</textarea>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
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
                        <label>تاریخ مورد انتظار</label>
                        <input type="date" name="expected_at" value="{{ old('expected_at') }}">
                    </div>
                </div>
                <div>
                    <button type="submit" class="btn btn-gold">ثبت نیازمندی</button>
                    <a href="{{ route('portal.requirements.index') }}" class="btn btn-sec">انصراف</a>
                </div>
            </form>
        </div>
    </div>
@endsection

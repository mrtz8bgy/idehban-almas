@extends('layouts.portal')
@section('title', 'ثبت تیکت جدید')

@section('content')
    <div class="page-h"><div><h1>ثبت تیکت جدید</h1><p>پاسخ‌گویی طبق قواعد SLA — اولویت را دقیق انتخاب کنید</p></div></div>

    <div class="card" style="max-width:720px">
        <div class="card-b">
            <form method="POST" action="{{ route('portal.tickets.store') }}" class="form-grid">
                @csrf
                <div class="fg">
                    <label>دسته <span class="req">*</span></label>
                    <select name="category_id" required>
                        <option value="">— انتخاب دسته —</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="fg">
                    <label>عنوان <span class="req">*</span></label>
                    <input type="text" name="subject" value="{{ old('subject') }}" maxlength="150" required>
                </div>
                <div class="fg">
                    <label>توضیحات کامل <span class="req">*</span></label>
                    <textarea name="body" rows="6" required>{{ old('body') }}</textarea>
                </div>
                <div>
                    <button type="submit" class="btn btn-gold">ثبت تیکت</button>
                    <a href="{{ route('portal.tickets.index') }}" class="btn btn-sec">انصراف</a>
                </div>
            </form>
        </div>
    </div>
@endsection

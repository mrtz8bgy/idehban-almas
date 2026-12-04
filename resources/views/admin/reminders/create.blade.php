@extends('layouts.admin')
@section('title', 'افزودن یادآور')

@section('content')
    <div class="page-h"><div><h1>ثبت یادآور جدید</h1></div></div>

    <form method="POST" action="{{ route('admin.reminders.store') }}" class="form-grid" style="max-width:560px">
        @csrf
        <div class="card">
            <div class="card-b grid-form" style="grid-template-columns:1fr">
                <x-input name="title" label="عنوان یادآور" required/>
                <x-textarea name="body" label="توضیحات" :rows="3"/>
                <x-input name="due_at" label="زمان یادآوری" type="datetime-local" required/>
                @if($customers->isNotEmpty() || $leads->isNotEmpty())
                    <div class="fg">
                        <label>اتصال به پرونده/سرنخ (اختیاری)</label>
                        <select name="ref">
                            <option value="">— بدون اتصال —</option>
                            @if($customers->isNotEmpty())
                                <optgroup label="مشتریان">
                                    @foreach($customers as $c)
                                        <option value="customer:{{ $c->id }}">{{ $c->code }} — {{ $c->display_name }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($leads->isNotEmpty())
                                <optgroup label="سرنخ‌ها">
                                    @foreach($leads as $l)
                                        <option value="lead:{{ $l->id }}">{{ $l->code }} — {{ $l->full_name }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>
                @endif
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-gold">ذخیره یادآور</button>
            <a href="{{ route('admin.reminders.index') }}" class="btn btn-sec">انصراف</a>
        </div>
    </form>
@endsection

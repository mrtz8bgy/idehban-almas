@extends('layouts.admin')
@section('title', 'تنظیمات')

@section('content')
    <div class="page-h">
        <div><h1>تنظیمات سیستم</h1><p>مقادیر پیش‌فرض سامانه — تغییرات در ممیزی ثبت می‌شود</p></div>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="form-grid">
        @csrf @method('PUT')
        @foreach($groups as $groupKey => $group)
            <div class="card">
                <div class="card-h"><b>{{ $group['title'] }}</b></div>
                <div class="card-b grid-form">
                    @foreach($group['settings'] as $key => $def)
                        @php $current = $values->get($key); @endphp
                        @if($def['type'] === 'bool')
                            <label class="chk wide">
                                <input type="hidden" name="{{ $key }}" value="0">
                                <input type="checkbox" name="{{ $key }}" value="1" @checked($current)>
                                {{ $def['title'] }}
                                @if(!empty($def['note']))<small class="muted block">{{ $def['note'] }}</small>@endif
                            </label>
                        @else
                            <x-input name="{{ $key }}" label="{{ $def['title'] }}" :value="$current"
                                     type="{{ $def['type'] === 'int' ? 'number' : 'text' }}"/>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="form-actions">
            @can('system.setting.manage')
                <button type="submit" class="btn btn-gold">ذخیره تنظیمات</button>
            @else
                <span class="muted">فقط مدیر کل می‌تواند تنظیمات را تغییر دهد.</span>
            @endcan
        </div>
    </form>
@endsection

@extends('layouts.admin')
@section('title', 'قواعد SLA')

@section('content')
    <div class="page-h">
        <div><h1>قواعد SLA</h1><p>تطابق: قاعده دسته+اولویت دقیق → دسته → اولویت → عمومی؛ مهلت‌ها به دقیقه</p></div>
    </div>

    @can('support.sla.manage')
        <div class="card" style="margin-bottom:16px">
            <div class="card-h"><b>افزودن قاعده</b></div>
            <div class="card-b">
                <form method="POST" action="{{ route('admin.support.sla-rules.store') }}" class="filters">
                    @csrf
                    <input type="text" name="title" placeholder="عنوان قاعده" required>
                    <select name="category_id">
                        <option value="">همه دسته‌ها</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->title }}</option>
                        @endforeach
                    </select>
                    <select name="priority">
                        <option value="">همه اولویت‌ها</option>
                        <option value="low">کم</option>
                        <option value="medium">متوسط</option>
                        <option value="high">زیاد</option>
                        <option value="critical">بحرانی</option>
                    </select>
                    <input type="text" name="first_response_minutes" dir="ltr" placeholder="پاسخ اول (دقیقه)" required>
                    <input type="text" name="resolve_minutes" dir="ltr" placeholder="حل (دقیقه)" required>
                    <button type="submit" class="btn btn-gold">افزودن</button>
                </form>
                @error('resolve_minutes')<div class="err" style="padding:0 18px">{{ $message }}</div>@enderror
            </div>
        </div>
    @endcan

    <div class="card">
        <table class="tbl">
            <thead><tr><th>عنوان</th><th>دسته</th><th>اولویت</th><th>پاسخ اول</th><th>حل</th><th>وضعیت</th></tr></thead>
            <tbody>
            @forelse($rules as $rule)
                <tr>
                    <td><b>{{ $rule->title }}</b></td>
                    <td>{{ $rule->category?->title ?? 'همه دسته‌ها' }}</td>
                    <td>{{ $rule->priority ? ['low' => 'کم', 'medium' => 'متوسط', 'high' => 'زیاد', 'critical' => 'بحرانی'][$rule->priority] : 'همه' }}</td>
                    <td>{{ to_fa($rule->first_response_minutes) }} دقیقه</td>
                    <td>{{ to_fa($rule->resolve_minutes) }} دقیقه</td>
                    <td><span class="bdg2 {{ $rule->is_active ? 'ok' : 'mut' }}">{{ $rule->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center;padding:24px">قاعده‌ای تعریف نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection

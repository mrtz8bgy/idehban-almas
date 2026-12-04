@extends('layouts.admin')
@section('title', 'دسته‌بندی تیکت‌ها')

@section('content')
    <div class="page-h">
        <div><h1>دسته‌بندی تیکت‌ها</h1><p>هر دسته می‌تواند قاعده SLA و اولویت پیش‌فرض داشته باشد</p></div>
    </div>

    @can('support.sla.manage')
        <div class="card" style="margin-bottom:16px">
            <div class="card-h"><b>افزودن دسته</b></div>
            <div class="card-b">
                <form method="POST" action="{{ route('admin.support.categories.store') }}" class="filters">
                    @csrf
                    <input type="text" name="title" placeholder="عنوان دسته" required>
                    <select name="default_priority">
                        <option value="low">اولویت کم</option>
                        <option value="medium" selected>اولویت متوسط</option>
                        <option value="high">اولویت زیاد</option>
                        <option value="critical">اولویت بحرانی</option>
                    </select>
                    <select name="sla_rule_id">
                        <option value="">قاعده SLA پیش‌فرض: خودکار</option>
                        @foreach($rules as $rule)
                            <option value="{{ $rule->id }}">{{ $rule->title }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-gold">افزودن</button>
                </form>
                @error('title')<div class="err" style="padding:0 18px">{{ $message }}</div>@enderror
            </div>
        </div>
    @endcan

    <div class="card">
        <table class="tbl">
            <thead><tr><th>عنوان</th><th>اولویت پیش‌فرض</th><th>قاعده SLA</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($categories as $c)
                <tr>
                    <td><b>{{ $c->title }}</b></td>
                    <td>{{ ['low' => 'کم', 'medium' => 'متوسط', 'high' => 'زیاد', 'critical' => 'بحرانی'][$c->default_priority] }}</td>
                    <td>{{ $c->slaRule?->title ?? 'خودکار (تطابق بهترین قاعده)' }}</td>
                    <td><span class="bdg2 {{ $c->is_active ? 'ok' : 'mut' }}">{{ $c->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
                    <td class="td-act">
                        @can('support.sla.manage')
                            <details>
                                <summary class="ict"><x-icon name="edit"/></summary>
                                <form method="POST" action="{{ route('admin.support.categories.update', $c) }}" class="filters" style="margin-top:10px">
                                    @csrf
                                    <input type="text" name="title" value="{{ $c->title }}" required>
                                    <select name="default_priority">
                                        @foreach(['low' => 'کم', 'medium' => 'متوسط', 'high' => 'زیاد', 'critical' => 'بحرانی'] as $pv => $pl)
                                            <option value="{{ $pv }}" @selected($c->default_priority === $pv)>{{ $pl }}</option>
                                        @endforeach
                                    </select>
                                    <select name="sla_rule_id">
                                        <option value="">قاعده SLA: خودکار</option>
                                        @foreach($rules as $rule)
                                            <option value="{{ $rule->id }}" @selected($c->sla_rule_id === $rule->id)>{{ $rule->title }}</option>
                                        @endforeach
                                    </select>
                                    <label class="chk"><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> فعال</label>
                                    <button type="submit" class="btn btn-sec">ذخیره</button>
                                </form>
                            </details>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">دسته‌ای تعریف نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection

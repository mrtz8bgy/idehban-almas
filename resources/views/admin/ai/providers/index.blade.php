@extends('layouts.admin')
@section('title', 'Provider و مدل‌ها')

@section('content')
    <div class="page-h">
        <div><h1>Provider و مدل‌ها</h1><p>کلید API رمزنگاری‌شده ذخیره می‌شود و هرگز نمایش داده نمی‌شود. نرخ‌ها را از صفحه رسمی قیمت‌گذاری Provider وارد کنید.</p></div>
        @can('ai.provider.manage')<a href="{{ route('admin.ai.providers.create') }}" class="btn btn-gold"><x-icon name="plus"/> Provider جدید</a>@endcan
    </div>
    @include('admin.ai._nav')

    <div class="card" style="margin-bottom:20px">
        <table class="tbl">
            <thead><tr><th>نام</th><th>درایور</th><th>کلید API</th><th>مدل پیش‌فرض</th><th>مدل‌ها</th><th>آخرین آزمایش</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($providers as $p)
                <tr>
                    <td><b>{{ $p->name }}</b>@if($p->is_default) <span class="bdg2 gld">پیش‌فرض</span>@endif @if($p->base_url)<small class="muted block" dir="ltr" style="text-align:right">{{ $p->base_url }}</small>@endif</td>
                    <td>{{ $drivers[$p->driver] ?? $p->driver }}</td>
                    <td dir="ltr" style="text-align:right">{{ $p->maskedKey() }}</td>
                    <td dir="ltr" style="text-align:right">{{ $p->setting('default_model') ?: '—' }}</td>
                    <td>{{ to_fa($p->models_count) }}</td>
                    <td>@if($p->last_tested_at)@include('admin.ai._status', ['s' => $p->last_test_status])<small class="muted block">{{ j_date($p->last_tested_at, 'Y/m/d H:i') }} — {{ Str::limit($p->last_test_message, 70) }}</small>@else — @endif</td>
                    <td>@include('admin.ai._status', ['s' => $p->is_active ? 'active' : 'disabled'])</td>
                    <td class="td-act"><div class="acts">
                        @can('ai.provider.manage')
                            <form method="POST" action="{{ route('admin.ai.providers.test', $p) }}">@csrf<button class="btn btn-sec" type="submit" title="فراخوانی واقعی API">آزمایش اتصال</button></form>
                            <form method="POST" action="{{ route('admin.ai.providers.sync', $p) }}">@csrf<button class="btn btn-sec" type="submit">همگام‌سازی مدل‌ها</button></form>
                            <a href="{{ route('admin.ai.providers.edit', $p) }}" class="ict" title="ویرایش"><x-icon name="edit"/></a>
                            <form method="POST" action="{{ route('admin.ai.providers.destroy', $p) }}" data-confirm="Provider و کلید آن حذف شود؟">@csrf @method('DELETE')<button type="submit" class="ict dgr" title="حذف"><x-icon name="trash"/></button></form>
                        @endcan
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty"><x-icon name="key"/><p>هنوز Provider تعریف نشده است. برای فعال شدن دستیار، چت‌بات و جست‌وجوی معنایی، یک Provider (مثلاً OpenAI) با کلید API ثبت کنید.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-h"><b>مدل‌ها و نرخ هزینه</b></div>
        <table class="tbl">
            <thead><tr><th>مدل</th><th>Provider</th><th>نرخ فعلی (هر یک میلیون توکن)</th><th>منبع نرخ</th><th>وضعیت</th>@can('ai.provider.manage')<th>ثبت نرخ جدید</th>@endcan</tr></thead>
            <tbody>
            @forelse($models as $m)
                @php $rate = $m->rates->first(fn ($r) => $r->effective_from->lte(now())); @endphp
                <tr>
                    <td dir="ltr" style="text-align:right"><b>{{ $m->model_id }}</b></td>
                    <td>{{ $m->provider?->name }}</td>
                    <td dir="ltr" style="text-align:right">@if($rate) in {{ rtrim(rtrim($rate->input_per_million, '0'), '.') }} / out {{ rtrim(rtrim($rate->output_per_million, '0'), '.') }} {{ $rate->currency }} <small class="muted">({{ j_date($rate->effective_from) }})</small>@else <span class="bdg2 warn">نرخ ثبت نشده</span>@endif</td>
                    <td class="muted">{{ $rate?->source_note ?: '—' }}</td>
                    <td>@can('ai.provider.manage')<form method="POST" action="{{ route('admin.ai.models.toggle', $m) }}">@csrf<button class="bdg2 {{ $m->is_active ? 'ok' : 'gld' }}" style="cursor:pointer" type="submit">{{ $m->is_active ? 'فعال' : 'غیرفعال' }}</button></form>@else @include('admin.ai._status', ['s' => $m->is_active ? 'active' : 'disabled']) @endcan</td>
                    @can('ai.provider.manage')
                        <td>
                            <details><summary class="muted" style="cursor:pointer">ثبت نرخ</summary>
                                <form method="POST" action="{{ route('admin.ai.models.rates.store', $m) }}" class="filters" style="border:0;padding:8px 0">
                                    @csrf
                                    <input type="number" step="0.000001" min="0" name="input_per_million" placeholder="ورودی" required style="width:90px" dir="ltr">
                                    <input type="number" step="0.000001" min="0" name="output_per_million" placeholder="خروجی" required style="width:90px" dir="ltr">
                                    <input type="text" name="currency" value="USD" maxlength="3" required style="width:60px" dir="ltr">
                                    <input type="date" name="effective_from" value="{{ now()->toDateString() }}" required>
                                    <input type="text" name="source_note" placeholder="منبع (مثلاً صفحه قیمت OpenAI)" style="width:200px">
                                    <button class="btn btn-gold" type="submit">ثبت</button>
                                </form>
                            </details>
                        </td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">مدلی ثبت نشده — پس از ثبت Provider «همگام‌سازی مدل‌ها» را بزنید.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection

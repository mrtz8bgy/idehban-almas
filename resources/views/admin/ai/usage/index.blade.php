@extends('layouts.admin')
@section('title', 'مصرف و هزینه')

@section('content')
    @php $purposes = ['chatbot' => 'چت‌بات', 'assistant' => 'دستیار مدیریتی', 'embedding' => 'نمایه‌سازی دانش', 'search' => 'جست‌وجوی دانش', 'test' => 'آزمایش']; @endphp
    <div class="page-h"><div><h1>مصرف و هزینه</h1><p>هزینه‌ها «برآوردی» و بر اساس نرخ‌های ثبت‌شده در «Provider و مدل‌ها» هستند؛ مرجع قطعی، صورت‌حساب Provider است.</p></div></div>
    @include('admin.ai._nav')

    <div class="card" style="margin-bottom:20px">
        <form method="GET" class="filters">
            <label class="muted">از</label><input type="date" name="from" value="{{ $from->toDateString() }}">
            <label class="muted">تا</label><input type="date" name="to" value="{{ $to->toDateString() }}">
            <button class="btn btn-sec" type="submit">نمایش</button>
            <span class="muted">{{ j_date($from) }} تا {{ j_date($to) }}</span>
        </form>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="chart"/></div><h3>درخواست‌ها</h3><div class="v">{{ to_fa($summary->requests) }}</div><p class="muted">{{ to_fa($summary->errors ?? 0) }} ناموفق</p></div>
        <div class="kpi"><div class="ic"><x-icon name="list"/></div><h3>توکن ورودی / خروجی</h3><div class="v small">{{ to_fa(number_format($summary->input)) }} / {{ to_fa(number_format($summary->output)) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="wallet"/></div><h3>هزینه برآوردی دوره</h3><div class="v small"><span dir="ltr">@forelse($costs as $cur => $c){{ number_format($c, 4) }} {{ $cur }}<br>@empty 0 @endforelse</div>@if($unrated)<p class="muted">{{ to_fa($unrated) }} درخواست بدون نرخ — در جمع لحاظ نشده</p>@endif</span></div>
        <div class="kpi"><div class="ic"><x-icon name="target"/></div><h3>ماه جاری / سقف</h3><div class="v small"><span dir="ltr">{{ number_format($monthCost, 2) }} / {{ $budget ? number_format($budget, 2) : '∞' }} {{ $currency }}</span></div>
            @if($budget)<div class="progress-wrap mt"><div class="progress-bar" style="width:{{ min(100, round($monthCost / max($budget, 0.0001) * 100)) }}%"></div></div>@endif</div>
    </div>

    <div class="ai-two">
        <div class="card"><div class="card-h"><b>بر اساس کاربرد</b></div>
            <table class="tbl"><thead><tr><th>کاربرد</th><th>درخواست</th><th>توکن</th><th>هزینه برآوردی</th></tr></thead><tbody>
                @forelse($byPurpose as $r)<tr><td>{{ $purposes[$r->purpose] ?? $r->purpose }}</td><td>{{ to_fa($r->n) }}</td><td>{{ to_fa(number_format($r->t)) }}</td><td dir="ltr">{{ $r->c !== null ? number_format($r->c, 4) : '—' }}</td></tr>
                @empty<tr><td colspan="4" class="muted" style="text-align:center">داده‌ای نیست.</td></tr>@endforelse
            </tbody></table>
        </div>
        <div class="card"><div class="card-h"><b>بر اساس مدل</b></div>
            <table class="tbl"><thead><tr><th>مدل</th><th>درخواست</th><th>ورودی</th><th>خروجی</th><th>هزینه</th></tr></thead><tbody>
                @forelse($byModel as $r)<tr><td dir="ltr">{{ $r->model_name }}</td><td>{{ to_fa($r->n) }}</td><td>{{ to_fa(number_format($r->i)) }}</td><td>{{ to_fa(number_format($r->o)) }}</td><td dir="ltr">{{ $r->c !== null ? number_format($r->c, 4).' '.$r->cur : 'بدون نرخ' }}</td></tr>
                @empty<tr><td colspan="5" class="muted" style="text-align:center">داده‌ای نیست.</td></tr>@endforelse
            </tbody></table>
        </div>
    </div>

    <div class="ai-two">
        <div class="card"><div class="card-h"><b>بیشترین مصرف کاربران</b></div>
            <table class="tbl"><thead><tr><th>کاربر</th><th>درخواست</th><th>توکن</th><th>هزینه</th></tr></thead><tbody>
                @forelse($byUser as $r)<tr><td>{{ $r->user?->fullname }}</td><td>{{ to_fa($r->n) }}</td><td>{{ to_fa(number_format($r->t)) }}</td><td dir="ltr">{{ $r->c !== null ? number_format($r->c, 4) : '—' }}</td></tr>
                @empty<tr><td colspan="4" class="muted" style="text-align:center">داده‌ای نیست (مصرف چت‌بات مهمان به کاربر منتسب نمی‌شود).</td></tr>@endforelse
            </tbody></table>
        </div>
        @can('ai.usage.manage')
            <div class="card"><div class="card-h"><b>سقف و هشدار مصرف</b></div><div class="card-b">
                <form method="POST" action="{{ route('admin.ai.usage.budget') }}" class="form-grid">
                    @csrf @method('PUT')
                    <div class="grid-form">
                        <x-input name="currency" label="واحد پول" :value="$currency" maxlength="3" dir="ltr" required hint="هم‌واحد با نرخ‌های ثبت‌شده (مثلاً USD)"/>
                        <x-input name="monthly_budget" type="number" step="0.01" min="0" label="سقف ماهانه" :value="$budget" dir="ltr" hint="خالی = بدون سقف"/>
                        <x-input name="alert_percent" type="number" min="10" max="100" label="هشدار در درصد" :value="$alertPct" required/>
                        <x-select name="hard_stop" label="پس از عبور از سقف" :options="['1' => 'توقف فراخوانی‌ها', '0' => 'فقط هشدار']" :selected="$hardStop ? '1' : '0'" no-placeholder/>
                    </div>
                    <div class="form-actions"><button class="btn btn-gold" type="submit">ذخیره</button></div>
                </form>
            </div></div>
        @endcan
    </div>

    <div class="card">
        <div class="card-h"><b>ریز درخواست‌ها</b>@if($errorCodes->isNotEmpty())<span class="muted">خطاها: @foreach($errorCodes as $code => $n)<code class="act" dir="ltr">{{ $code ?: 'unknown' }}</code> {{ to_fa($n) }} @endforeach</span>@endif</div>
        <table class="tbl">
            <thead><tr><th>زمان</th><th>کاربرد</th><th>مدل</th><th>کاربر</th><th>ورودی</th><th>خروجی</th><th>هزینه</th><th>تأخیر</th><th>وضعیت</th><th>کد پیگیری</th></tr></thead>
            <tbody>
            @forelse($logs as $l)
                <tr><td>{{ j_date($l->created_at, 'Y/m/d H:i') }}</td><td>{{ $purposes[$l->purpose] ?? $l->purpose }}</td><td dir="ltr">{{ $l->model_name }}</td><td>{{ $l->user?->fullname ?? '—' }}</td><td>{{ to_fa($l->input_tokens) }}</td><td>{{ to_fa($l->output_tokens) }}</td>
                    <td dir="ltr">{{ $l->estimated_cost !== null ? number_format($l->estimated_cost, 5).' '.$l->currency : '—' }}</td><td>{{ to_fa($l->latency_ms) }}ms</td><td>@include('admin.ai._status', ['s' => $l->status]) @if($l->error_code)<small class="muted block" dir="ltr">{{ $l->error_code }}</small>@endif</td><td dir="ltr">{{ $l->trace_id }}</td></tr>
            @empty
                <tr><td colspan="10" class="muted" style="text-align:center;padding:20px">در این بازه درخواستی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endsection

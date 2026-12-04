@extends('layouts.admin')
@section('title', 'نیازمندی‌ها')

@section('content')
    <div class="page-h">
        <div><h1>نیازمندی‌های مشتریان</h1><p>گردش: ثبت → بررسی → تحلیل → برآورد → تأیید مشتری → تخصیص → اجرا → تست → تحویل</p></div>
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-b">
            <div class="funnel">
                <a href="{{ route('admin.requirements.index') }}" class="funnel-chip {{ ! $filters['status'] ? 'on' : '' }}">
                    <span class="bdg2 gld">همه</span><b>{{ to_fa(array_sum($counts->all())) }}</b>
                </a>
                @foreach($statuses as $st)
                    <a href="{{ route('admin.requirements.index', ['status' => $st->value]) }}"
                       class="funnel-chip {{ $filters['status'] === $st->value ? 'on' : '' }}">
                        <span class="bdg2 {{ $st->color() }}">{{ $st->label() }}</span>
                        <b>{{ to_fa($counts[$st->value] ?? 0) }}</b>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: کد، عنوان، مشتری…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>کد</th><th>عنوان</th><th>مشتری</th><th>برآورد</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
            <tbody>
            @forelse($requirements as $r)
                <tr>
                    <td><a href="{{ route('admin.requirements.show', $r) }}"><code class="act">{{ $r->code }}</code></a></td>
                    <td><b>{{ $r->title }}</b></td>
                    <td>{{ $r->customer?->display_name ?? '—' }}</td>
                    <td>{{ $r->estimate_amount ? money_fa($r->estimate_amount, false).' تومان' : '—' }}</td>
                    <td><span class="bdg2 {{ $r->status->color() }}">{{ $r->status->label() }}</span></td>
                    <td>{{ j_date($r->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center;padding:24px">نیازمندی‌ای ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $requirements->links() }}
@endsection

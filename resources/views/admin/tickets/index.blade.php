@extends('layouts.admin')
@section('title', 'تیکت‌های پشتیبانی')

@section('content')
    <div class="page-h">
        <div><h1>تیکت‌های پشتیبانی</h1>
            <p>{{ $scoped ? 'محدوده شما: تیکت‌های تخصیص‌یافته' : 'نمای کامل همه تیکت‌ها' }}
                · {{ to_fa($breachedCount) }} تیکت تأخیردار SLA</p></div>
        <a href="{{ route('admin.support.report') }}" class="btn btn-sec"><x-icon name="chart"/> گزارش پشتیبانی</a>
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-b">
            <div class="funnel">
                <a href="{{ route('admin.tickets.index') }}" class="funnel-chip {{ ! $filters['status'] ? 'on' : '' }}">
                    <span class="bdg2 gld">همه</span><b>{{ to_fa(array_sum($counts->all())) }}</b>
                </a>
                @foreach($statuses as $st)
                    <a href="{{ route('admin.tickets.index', ['status' => $st->value]) }}"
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
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: کد، موضوع، مشتری…">
            <select name="priority">
                <option value="">همه اولویت‌ها</option>
                @foreach($priorities as $p)
                    <option value="{{ $p->value }}" @selected($filters['priority'] === $p->value)>{{ $p->label() }}</option>
                @endforeach
            </select>
            <select name="category">
                <option value="">همه دسته‌ها</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" @selected($filters['category'] == $c->id)>{{ $c->title }}</option>
                @endforeach
            </select>
            <label class="chk"><input type="checkbox" name="breached" value="1" @checked($filters['breached'])> فقط تأخیردار SLA</label>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>کد</th><th>موضوع</th><th>مشتری</th><th>دسته</th><th>اولویت</th><th>مسئول</th><th>مهلت حل</th><th>وضعیت</th></tr></thead>
            <tbody>
            @forelse($tickets as $t)
                <tr>
                    <td><a href="{{ route('admin.tickets.show', $t) }}"><code class="act">{{ $t->code }}</code></a></td>
                    <td><b>{{ $t->subject }}</b>
                        @if($t->sla_resolve_breached_at || $t->sla_response_breached_at)<span class="bdg2 dgr">تأخیر</span>@endif
                        @if($t->sla_warned_at && ! $t->sla_resolve_breached_at)<span class="bdg2 warn">نزدیک مهلت</span>@endif
                    </td>
                    <td>{{ $t->customer?->display_name ?? '—' }}</td>
                    <td>{{ $t->category?->title }}</td>
                    <td><span class="bdg2 {{ $t->priority->color() }}">{{ $t->priority->label() }}</span></td>
                    <td>{{ $t->assignee?->fullname ?? '—' }}</td>
                    <td>{{ $t->sla_resolve_due ? j_datetime($t->sla_resolve_due) : '—' }}</td>
                    <td><span class="bdg2 {{ $t->status->color() }}">{{ $t->status->label() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted" style="text-align:center;padding:24px">تیکتی در محدوده شما یافت نشد.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $tickets->links() }}
@endsection

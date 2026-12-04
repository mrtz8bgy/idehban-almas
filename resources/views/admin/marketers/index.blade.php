@extends('layouts.admin')
@section('title', 'بازاریابان')

@section('content')
    <div class="page-h">
        <div><h1>بازاریابان</h1><p>مدیریت پروفایل‌های بازاریابی و کدهای معرف</p></div>
        @can('mlm.network.manage')
            <a href="{{ route('admin.network.index') }}" class="btn btn-gold"><x-icon name="network"/> مدیریت درخت شبکه</a>
        @endcan
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: کد معرف، نام، موبایل…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                <option value="pending" @selected($filters['status'] === 'pending')>در انتظار تأیید</option>
                <option value="approved" @selected($filters['status'] === 'approved')>فعال</option>
                <option value="suspended" @selected($filters['status'] === 'suspended')>معلق</option>
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>کد معرف</th><th>بازاریاب</th><th>معرف (والد)</th><th>مستقیم‌ها</th><th>مجموع پورسانت</th><th>وضعیت</th><th>عضویت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($marketers as $m)
                <tr>
                    <td><a href="{{ route('admin.marketers.show', $m) }}"><code class="act" dir="ltr">{{ $m->code }}</code></a></td>
                    <td><b>{{ $m->user->fullname }}</b><small class="muted block">{{ $m->user->mobile }}</small></td>
                    <td>{{ $m->parent?->user->fullname ?? '—' }}</td>
                    <td>{{ to_fa($directCounts[$m->id] ?? 0) }}</td>
                    <td>{{ money_fa($commissionSums[$m->id] ?? 0, false) }}</td>
                    <td><span class="bdg2 {{ $m->status->color() }}">{{ $m->status->label() }}</span></td>
                    <td>{{ $m->joined_at ? j_date($m->joined_at) : '—' }}</td>
                    <td class="td-act">
                        <div class="acts">
                            @if($m->status->value === 'pending')
                                @can('mlm.marketer.approve')
                                    <form method="POST" action="{{ route('admin.network.marketers.approve', $m) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sec" style="font-size:11px;padding:5px 12px">تأیید</button>
                                    </form>
                                @endcan
                            @endif
                            @can('mlm.marketer.deactivate')
                                <form method="POST" action="{{ route('admin.network.marketers.suspend', $m) }}" class="confirm-form" data-confirm="{{ $m->status->value === 'suspended' ? 'فعال‌سازی مجدد؟' : 'معلق‌سازی این بازاریاب؟' }}">
                                    @csrf
                                    <button type="submit" class="ict {{ $m->status->value === 'suspended' ? 'ok' : 'warn' }}" title="{{ $m->status->value === 'suspended' ? 'فعال‌سازی' : 'معلق‌سازی' }}">
                                        <x-icon name="{{ $m->status->value === 'suspended' ? 'check' : 'lock' }}"/>
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted" style="text-align:center;padding:24px">بازاریابی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $marketers->links() }}
@endsection

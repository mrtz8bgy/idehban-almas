@extends('layouts.admin')
@section('title', 'بازاریاب '.$marketer->code)

@section('content')
    <div class="page-h">
        <div><h1>{{ $marketer->user->fullname }} <code class="act" dir="ltr">{{ $marketer->code }}</code></h1>
            <p>معرف: {{ $marketer->parent?->user->fullname ?? '— (ریشه شبکه)' }} ·
                وضعیت: <span class="bdg2 {{ $marketer->status->color() }}">{{ $marketer->status->label() }}</span></p></div>
        <div style="display:flex;gap:8px">
            @if($marketer->status->value === 'pending')
                @can('mlm.marketer.approve')
                    <form method="POST" action="{{ route('admin.network.marketers.approve', $marketer) }}">
                        @csrf
                        <button type="submit" class="btn btn-gold">تأیید بازاریاب</button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="eye"/></div><h3>بازدید لینک</h3><div class="v">{{ to_fa($stats['visits']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="target"/></div><h3>سفارش منتسب</h3><div class="v">{{ to_fa($stats['attributed']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="check"/></div><h3>انتساب قطعی</h3><div class="v">{{ to_fa($stats['confirmed']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="diamond"/></div><h3>مجموع پورسانت</h3><div class="v">{{ money_fa($stats['commissionTotal'], false) }}<small class="muted" style="font-size:11px"> تومان</small></div></div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start">
        <div style="display:flex;flex-direction:column;gap:16px">
            <div class="card">
                <div class="card-h"><b>مشخصات</b></div>
                <div class="card-b" style="font-size:12.5px;display:flex;flex-direction:column;gap:6px">
                    <div>موبایل: <span dir="ltr">{{ to_fa($marketer->user->mobile) }}</span></div>
                    <div>اطلاعات بانکی: {{ $marketer->bank_info ?? 'ثبت نشده' }}</div>
                    <div>تاریخ عضویت: {{ $marketer->joined_at ? j_date($marketer->joined_at) : '—' }}</div>
                    <div>تاریخ تأیید: {{ $marketer->approved_at ? j_datetime($marketer->approved_at) : '—' }}</div>
                </div>
            </div>
            <div class="card">
                <div class="card-h"><b>مستقیم‌ها</b></div>
                <div class="card-b">
                    @forelse($marketer->children as $child)
                        <div class="perm-row"><span>{{ $child->user->fullname }}</span><code dir="ltr">{{ $child->code }}</code><span class="bdg2 {{ $child->status->color() }}">{{ $child->status->label() }}</span></div>
                    @empty
                        <p class="muted">مستقیمی ندارد.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-h"><b>آخرین پورسانت‌ها</b></div>
            <div class="card-b">
                <table class="tbl">
                    <thead><tr><th>کد</th><th>سفارش</th><th>مبلغ</th><th>وضعیت</th></tr></thead>
                    <tbody>
                    @forelse($commissions as $c)
                        <tr>
                            <td><code class="act">{{ $c->code }}</code></td>
                            <td>{{ $c->order->code }}</td>
                            <td>{{ money_fa($c->amount, false) }}</td>
                            <td><span class="bdg2 {{ $c->status->color() }}">{{ $c->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted" style="text-align:center;padding:16px">پورسانتی ثبت نشده است.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

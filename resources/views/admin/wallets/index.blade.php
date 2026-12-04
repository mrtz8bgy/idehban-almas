@extends('layouts.admin')
@section('title', 'کیف پول‌ها')

@section('content')
    <div class="page-h">
        <div><h1>کیف پول‌ها</h1><p>مانده‌ها از دفتر تراکنش — مجموع: {{ money_fa($totals['sum']) }}</p></div>
    </div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>کاربر</th><th>مانده</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($wallets as $wallet)
                <tr>
                    <td><b>{{ $wallet->user->fullname }}</b><small class="muted block">{{ $wallet->user->mobile }}</small></td>
                    <td><b>{{ money_fa($wallet->balance) }}</b></td>
                    <td><span class="bdg2 {{ $wallet->status === 'active' ? 'ok' : 'dgr' }}">{{ $wallet->status === 'active' ? 'فعال' : 'مسدود' }}</span></td>
                    <td class="td-act">
                        <div class="acts">
                            <a href="{{ route('admin.wallets.show', $wallet) }}" class="ict" title="دفتر تراکنش"><x-icon name="list"/></a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted" style="text-align:center;padding:24px">کیف پولی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection

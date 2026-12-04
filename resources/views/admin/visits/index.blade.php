@extends('layouts.admin')
@section('title', 'بازدیدهای لینک معرف')

@section('content')
    <div class="page-h"><div><h1>بازدیدهای لینک معرف</h1><p>ترافیک ثبت‌شده از لینک‌ها و QR کدهای بازاریابان</p></div></div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="code" value="{{ $filters['code'] }}" placeholder="فیلتر کد معرف (مثل ALM-…)" dir="ltr">
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>
        <table class="tbl">
            <thead><tr><th>کد معرف</th><th>بازاریاب</th><th>زمان</th><th>اثر انگشت IP</th></tr></thead>
            <tbody>
            @forelse($visits as $v)
                <tr>
                    <td><code class="act" dir="ltr">{{ $v->code }}</code></td>
                    <td>{{ $v->marketer?->user->fullname ?? 'کد کمپین/نامعتبر' }}</td>
                    <td>{{ j_datetime($v->visited_at) }}</td>
                    <td dir="ltr" class="muted">{{ substr($v->ip_hash, 0, 12) }}…</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted" style="text-align:center;padding:24px">بازدیدی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $visits->links() }}
@endsection

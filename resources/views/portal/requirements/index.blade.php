@extends('layouts.portal')
@section('title', 'نیازمندی‌های من')

@section('content')
    <div class="page-h">
        <div><h1>نیازمندی‌های من</h1><p>ثبت نیاز جدید → بررسی → برآورد → تأیید شما → اجرا</p></div>
        <a href="{{ route('portal.requirements.create') }}" class="btn btn-gold"><x-icon name="plus"/> ثبت نیازمندی</a>
    </div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>کد</th><th>عنوان</th><th>اولویت</th><th>برآورد</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
            <tbody>
            @forelse($requirements as $r)
                <tr>
                    <td><a href="{{ route('portal.requirements.show', $r) }}"><code class="act">{{ $r->code }}</code></a></td>
                    <td><b>{{ $r->title }}</b></td>
                    <td><span class="bdg2 {{ $r->priority === 'critical' ? 'dgr' : ($r->priority === 'high' ? 'warn' : 'new') }}">{{ ['low' => 'کم', 'medium' => 'متوسط', 'high' => 'زیاد', 'critical' => 'بحرانی'][$r->priority] }}</span></td>
                    <td>
                        @if($r->estimate_amount)
                            {{ money_fa($r->estimate_amount, false) }} تومان · {{ to_fa(rtrim(rtrim((string) $r->estimate_hours, '0'), '.')) }} ساعت
                        @else
                            —
                        @endif
                    </td>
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

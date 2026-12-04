@extends('layouts.portal')
@section('title', 'قراردادهای من')

@section('content')
    <div class="page-h"><div><h1>قراردادهای من</h1><p>{{ to_fa($contracts->total()) }} قرارداد</p></div></div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>کد</th><th>موضوع</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ امضا</th></tr></thead>
            <tbody>
            @forelse($contracts as $c)
                <tr>
                    <td><code class="act">{{ $c->code }}</code></td>
                    <td>{{ $c->title ?? 'قرارداد' }}</td>
                    <td><b>{{ money_fa($c->final_amount ?? $c->total_amount) }}</b></td>
                    <td><span class="bdg2 {{ $c->status->color() }}">{{ $c->status->label() }}</span></td>
                    <td>{{ $c->signed_at ? j_date($c->signed_at) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">قراردادی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $contracts->links() }}
@endsection

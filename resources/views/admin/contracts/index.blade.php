@extends('layouts.admin')
@section('title', 'قراردادها')

@section('content')
    <div class="page-h"><div><h1>قراردادها</h1><p>قراردادهای فروش با اقساط و پرداخت‌های مرتبط</p></div></div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: کد قرارداد، عنوان، مشتری…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>کد</th><th>عنوان</th><th>مشتری</th><th>سفارش</th><th>مبلغ</th><th>اقساط</th><th>وضعیت</th><th>امضا</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($contracts as $contract)
                <tr>
                    <td><code class="act">{{ $contract->code }}</code></td>
                    <td>{{ $contract->title }}</td>
                    <td>{{ $contract->customer->display_name }}</td>
                    <td>{{ $contract->order?->code ?? '—' }}</td>
                    <td>{{ money_fa($contract->total_amount) }}</td>
                    <td>{{ to_fa($contract->installments()->count()) }}</td>
                    <td>
                        <span class="bdg2 {{ $contract->status === \App\Enums\ContractStatus::Active ? 'ok' : ($contract->status === \App\Enums\ContractStatus::Terminated ? 'dgr' : 'gld') }}">
                            {{ $contract->status->label() }}
                        </span>
                    </td>
                    <td>{{ $contract->signed_at ? j_date($contract->signed_at) : '—' }}</td>
                    <td class="td-act">
                        <div class="acts">
                            <a href="{{ route('admin.contracts.show', $contract) }}" class="ict" title="جزئیات"><x-icon name="eye"/></a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted" style="text-align:center;padding:24px">قراردادی در محدوده شما موجود نیست.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $contracts->links() }}
@endsection

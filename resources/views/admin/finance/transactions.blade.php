@extends('layouts.admin')
@section('title', 'دفتر کل مالی')

@section('content')
    <div class="page-h">
        <div><h1>دفتر کل مالی</h1><p>تمام درآمدها و هزینه‌ها — تراکنش‌های منبع‌دار خودکار + دستی؛ append-only (بدون حذف)</p></div>
    </div>


    @if($errors->any())<div class="toast dgr">{{ $errors->first() }}</div>@endif

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="chart"/></div><h3>درآمد بازه</h3><div class="v">{{ money_fa($summary['income']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="bank"/></div><h3>هزینه بازه</h3><div class="v">{{ money_fa($summary['expense']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="diamond"/></div><h3>خالص</h3><div class="v" style="color: {{ $summary['net'] >= 0 ? 'var(--ok,#3dba7c)' : 'var(--danger,#e25843)' }}">{{ money_fa($summary['net']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="list"/></div><h3>تعداد تراکنش</h3><div class="v">{{ to_fa($summary['count']) }}</div></div>
    </div>

    @can('finance.expense.create')
        <div class="card">
            <div class="card-h"><b>ثبت دستی درآمد/هزینه عمومی</b></div>
            <form method="POST" action="{{ route('admin.finance.transactions.store') }}" class="filters" style="align-items:flex-end">
                @csrf
                <label>نوع
                    <select name="type" required>
                        <option value="expense">هزینه</option>
                        <option value="income">درآمد</option>
                    </select>
                </label>
                <label>دسته
                    <select name="category_id">
                        <option value="">— بدون دسته —</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->type === \App\Enums\FinancialType::Income ? '[درآمد] ' : '[هزینه] ' }}{{ $c->title }}</option>
                        @endforeach
                    </select>
                </label>
                <label>عنوان <input type="text" name="title" required maxlength="200"></label>
                <label>مبلغ (تومان) <input type="number" name="amount" required min="1" step="1"></label>
                <label>تاریخ <input type="date" name="occurred_at" required value="{{ now()->toDateString() }}"></label>
                <label>توضیح <input type="text" name="description" maxlength="500"></label>
                <button type="submit" class="btn btn-gold"><x-icon name="plus"/> ثبت</button>
            </form>
        </div>
    @endcan

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجوی عنوان/توضیح">
            <select name="type">
                <option value="">همه انواع</option>
                @foreach($types as $t)
                    <option value="{{ $t->value }}" @selected($filters['type'] === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
            <select name="category">
                <option value="">همه دسته‌ها</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" @selected((string) $filters['category'] === (string) $c->id)>{{ $c->title }}</option>
                @endforeach
            </select>
            <select name="ref">
                <option value="">همه منابع</option>
                <option value="payment" @selected($filters['ref'] === 'payment')>پرداخت</option>
                <option value="project_cost" @selected($filters['ref'] === 'project_cost')>هزینه پروژه</option>
                <option value="payout" @selected($filters['ref'] === 'payout')>تسویه برداشت</option>
                <option value="manual" @selected($filters['ref'] === 'manual')>دستی</option>
            </select>
            <label>از <input type="date" name="from" value="{{ $filters['from'] }}"></label>
            <label>تا <input type="date" name="to" value="{{ $filters['to'] }}"></label>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>تاریخ</th><th>نوع</th><th>عنوان</th><th>دسته</th><th>مبلغ</th><th>منبع</th><th>ثبت‌کننده</th><th style="width:90px"></th></tr></thead>
            <tbody>
            @forelse($transactions as $t)
                <tr>
                    <td>{{ j_date($t->occurred_at) }}</td>
                    <td><span class="bdg2 {{ $t->type->color() }}">{{ $t->type->label() }}</span></td>
                    <td><b>{{ $t->title }}</b>@if($t->description)<br><small class="muted">{{ $t->description }}</small>@endif</td>
                    <td>{{ $t->category?->title ?? '—' }}</td>
                    <td><b>{{ money_fa($t->amount) }}</b></td>
                    <td>
                        @if($t->ref_type === 'payment')<span class="bdg2 new">پرداخت</span>
                        @elseif($t->ref_type === 'project_cost')<span class="bdg2 gld">هزینه پروژه</span>
                        @elseif($t->ref_type === 'payout')<span class="bdg2 mut">برداشت</span>
                        @else<span class="bdg2 mut">دستی</span>
                        @endif
                    </td>
                    <td>{{ $t->creator?->fullname ?? 'سیستم' }}</td>
                    <td>
                        @if(!$t->ref_type)
                            @can('finance.expense.edit')
                                <details class="inline-edit">
                                    <summary class="btn btn-sec">ویرایش</summary>
                                    <form method="POST" action="{{ route('admin.finance.transactions.update', $t) }}" class="filters" style="margin-top:8px">
                                        @csrf @method('PUT')
                                        <input type="text" name="title" value="{{ $t->title }}" required maxlength="200">
                                        <select name="category_id">
                                            <option value="">— بدون دسته —</option>
                                            @foreach($categories as $c)
                                                <option value="{{ $c->id }}" @selected($t->category_id === $c->id)>{{ $c->title }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="description" value="{{ $t->description }}" maxlength="500" placeholder="توضیح">
                                        <button type="submit" class="btn btn-gold">ذخیره</button>
                                    </form>
                                </details>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted" style="text-align:center;padding:24px">تراکنشی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $transactions->links() }}
@endsection

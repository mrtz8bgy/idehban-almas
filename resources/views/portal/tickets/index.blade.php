@extends('layouts.portal')
@section('title', 'تیکت‌های پشتیبانی')

@section('content')
    <div class="page-h">
        <div><h1>تیکت‌های پشتیبانی</h1><p>{{ to_fa($tickets->total()) }} تیکت ثبت‌شده برای پرونده شما</p></div>
        <a href="{{ route('portal.tickets.create') }}" class="btn btn-gold"><x-icon name="plus"/> تیکت جدید</a>
    </div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>کد</th><th>موضوع</th><th>دسته</th><th>اولویت</th><th>وضعیت</th><th>آخرین پاسخ</th><th>تاریخ</th></tr></thead>
            <tbody>
            @forelse($tickets as $t)
                <tr>
                    <td><a href="{{ route('portal.tickets.show', $t) }}"><code class="act">{{ $t->code }}</code></a></td>
                    <td><b>{{ $t->subject }}</b></td>
                    <td>{{ $t->category?->title }}</td>
                    <td><span class="bdg2 {{ $t->priority->color() }}">{{ $t->priority->label() }}</span></td>
                    <td><span class="bdg2 {{ $t->status->color() }}">{{ $t->status->label() }}</span></td>
                    <td>{{ $t->first_response_at ? j_datetime($t->first_response_at) : '—' }}</td>
                    <td>{{ j_date($t->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">هنوز تیکتی ندارید — برای ارتباط با پشتیبانی «تیکت جدید» بزنید.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $tickets->links() }}
@endsection

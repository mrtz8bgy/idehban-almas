@extends('layouts.portal')
@section('title', 'پروژه من')

@section('content')
    <div class="page-h"><div><h1>پروژه‌های من</h1><p>پیشرفت زنده پروژه‌ها و تأیید تحویل</p></div></div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>کد</th><th>عنوان</th><th>مدیر پروژه</th><th>پیشرفت</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
            <tbody>
            @forelse($projects as $p)
                <tr>
                    <td><a href="{{ route('portal.projects.show', $p) }}"><code class="act">{{ $p->code }}</code></a></td>
                    <td><b>{{ $p->title }}</b></td>
                    <td>{{ $p->manager?->fullname }}</td>
                    <td>
                        <div class="progress-wrap"><div class="progress-bar" style="width: {{ $p->progress_percent }}%"></div></div>
                        <small class="muted">{{ to_fa($p->progress_percent) }}٪</small>
                    </td>
                    <td><span class="bdg2 {{ $p->status->color() }}">{{ $p->status->label() }}</span></td>
                    <td>{{ j_date($p->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center;padding:24px">پروژه‌ای برای پرونده شما ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection

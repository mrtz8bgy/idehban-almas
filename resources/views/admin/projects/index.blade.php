@extends('layouts.admin')
@section('title', 'پروژه‌ها')

@section('content')
    <div class="page-h">
        <div><h1>پروژه‌ها</h1>
            <p>{{ $scoped ? 'محدوده شما: پروژه‌های مدیریت‌شده یا عضو' : 'نمای کامل همه پروژه‌ها' }}</p></div>
        @can('project.project.create')
            <a href="{{ route('admin.projects.create') }}" class="btn btn-gold"><x-icon name="plus"/> پروژه جدید</a>
        @endcan
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: کد، عنوان، مشتری…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>کد</th><th>عنوان</th><th>مشتری</th><th>قرارداد</th><th>مدیر</th><th>پیشرفت</th><th>مهلت</th><th>وضعیت</th></tr></thead>
            <tbody>
            @forelse($projects as $p)
                <tr>
                    <td><a href="{{ route('admin.projects.show', $p) }}"><code class="act">{{ $p->code }}</code></a></td>
                    <td><b>{{ $p->title }}</b></td>
                    <td>{{ $p->customer?->display_name ?? '—' }}</td>
                    <td>{{ $p->contract?->code ?? 'مستقل' }}</td>
                    <td>{{ $p->manager?->fullname }}</td>
                    <td>
                        <div class="progress-wrap"><div class="progress-bar" style="width: {{ $p->progress_percent }}%"></div></div>
                        <small class="muted">{{ to_fa($p->progress_percent) }}٪</small>
                    </td>
                    <td>{{ $p->due_date ? j_date($p->due_date) : '—' }}</td>
                    <td><span class="bdg2 {{ $p->status->color() }}">{{ $p->status->label() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted" style="text-align:center;padding:24px">پروژه‌ای ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $projects->links() }}
@endsection

@extends('layouts.admin')
@section('title', 'وظایف')

@section('content')
    <div class="page-h">
        <div><h1>وظایف</h1><p>{{ $scoped ? 'وظایف تخصیصی/ایجادشده شما یا پروژه‌های عضو' : 'نمای کامل' }}</p></div>
        @can('task.task.create')
            <button type="button" class="btn btn-gold" onclick="document.getElementById('task-modal').classList.add('open')"><x-icon name="plus"/> وظیفه جدید</button>
        @endcan
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-b">
            <div class="funnel">
                @foreach($statuses as $st)
                    <a href="{{ route('admin.tasks.index', ['status' => $st->value]) }}"
                       class="funnel-chip {{ $filters['status'] === $st->value ? 'on' : '' }}">
                        <span class="bdg2 {{ $st->color() }}">{{ $st->label() }}</span>
                        <b>{{ to_fa($counts[$st->value] ?? 0) }}</b>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو عنوان…">
            <select name="project">
                <option value="">همه پروژه‌ها</option>
                @foreach($projects as $p)
                    <option value="{{ $p->id }}" @selected($filters['project'] == $p->id)>{{ $p->code }} — {{ $p->title }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>عنوان</th><th>پروژه</th><th>مجری</th><th>مهلت</th><th>پیشرفت</th><th>وضعیت</th><th>اولویت</th></tr></thead>
            <tbody>
            @forelse($tasks as $t)
                <tr>
                    <td><a href="{{ route('admin.tasks.show', $t) }}"><b>{{ $t->title }}</b>
                        @if($t->needs_approval && $t->status !== 'done')<span class="bdg2 gld">در انتظار تأیید</span>@endif
                        @if($t->status === 'blocked')<small class="muted block">{{ $t->blocked_reason }}</small>@endif</a></td>
                    <td>{{ $t->project?->code ?? '—' }}</td>
                    <td>{{ $t->assignee?->fullname ?? '—' }}</td>
                    <td>{{ $t->due_date ? j_date($t->due_date) : '—' }}</td>
                    <td>{{ to_fa($t->progress) }}٪</td>
                    <td><span class="bdg2 {{ $t->status->color() }}">{{ $t->status->label() }}</span></td>
                    <td><span class="bdg2 {{ $t->priority === 'critical' ? 'dgr' : ($t->priority === 'high' ? 'warn' : 'new') }}">{{ ['low' => 'کم', 'medium' => 'متوسط', 'high' => 'زیاد', 'critical' => 'بحرانی'][$t->priority] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">وظیفه‌ای در محدوده شما یافت نشد.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $tasks->links() }}

    @can('task.task.create')
        <div class="modal" id="task-modal">
            <div class="modal-box">
                <div class="modal-h"><b>وظیفه جدید</b><button type="button" class="toast-x" onclick="document.getElementById('task-modal').classList.remove('open')"><x-icon name="x"/></button></div>
                <form method="POST" action="{{ route('admin.tasks.store') }}" class="form-grid">
                    @csrf
                    <div class="fg"><label>عنوان <span class="req">*</span></label><input type="text" name="title" required></div>
                    <div class="fg">
                        <label>پروژه</label>
                        <select name="project_id">
                            <option value="">— بدون پروژه —</option>
                            @foreach($projects as $p)
                                <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div class="fg"><label>وزن (تخمین ساعت)</label><input type="text" name="estimate_hours" dir="ltr"></div>
                        <div class="fg"><label>مهلت</label><input type="date" name="due_date"></div>
                    </div>
                    <div><button type="submit" class="btn btn-gold">ایجاد</button></div>
                </form>
            </div>
        </div>
    @endcan
@endsection

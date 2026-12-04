@extends('layouts.admin')
@section('title', 'وظیفه: '.$task->title)

@section('content')
    <div class="page-h">
        <div><h1>{{ $task->title }}</h1>
            <p>پروژه: {{ $task->project?->code ?? '—' }} · مجری: <b>{{ $task->assignee?->fullname ?? '—' }}</b> ·
                وزن: {{ $task->estimate_hours ? to_fa(rtrim(rtrim((string) $task->estimate_hours, '0'), '.')).' ساعت' : '۱' }}</p></div>
        <span class="bdg2 {{ $task->status->color() }}" style="font-size:13px;padding:8px 16px">{{ $task->status->label() }}</span>
    </div>

    @if($task->status === \App\Enums\TaskStatus::Blocked && $task->blocked_reason)
        <div class="follow-box" style="margin-bottom:16px"><b>مانع ثبت‌شده:</b> {{ $task->blocked_reason }}</div>
    @endif

    <div style="display:grid;grid-template-columns:1.6fr 1fr;gap:16px;align-items:start">
        <div style="display:flex;flex-direction:column;gap:16px">
            <div class="card">
                <div class="card-h"><b>توضیح وظیفه</b></div>
                <div class="card-b" style="line-height:2">{!! $task->description ? nl2br(e($task->description)) : '<span class="muted">بدون توضیح</span>' !!}</div>
            </div>

            <div class="card">
                <div class="card-h"><b>گزارش‌های کار و گفتگو</b></div>
                <div class="card-b">
                    <div class="thread">
                        @forelse($comments as $c)
                            <div class="msg {{ $c->user_id === $task->assignee_id ? 'staff' : 'customer' }}">
                                <div class="m-h"><b>{{ $c->user->fullname }}</b><span>· {{ j_datetime($c->created_at) }}</span></div>
                                {!! nl2br(e($c->body)) !!}
                                @if($c->attachment_path)
                                    <a class="m-att" href="{{ route('admin.tasks.attachment', [$task, $c->id]) }}"><x-icon name="paperclip"/> {{ $c->attachment_name }}</a>
                                @endif
                            </div>
                        @empty
                            <p class="muted">گزارشی ثبت نشده است.</p>
                        @endforelse
                    </div>
                    <form method="POST" action="{{ route('admin.tasks.comments.store', $task) }}" enctype="multipart/form-data" class="form-grid" style="margin-top:14px">
                        @csrf
                        <div class="fg"><textarea name="body" rows="3" required placeholder="گزارش کار / یادداشت…"></textarea></div>
                        <div class="fg"><input type="file" name="attachment" accept=".jpg,.jpeg,.png,.gif,.pdf,.zip,.txt,.doc,.docx,.xls,.xlsx"></div>
                        <div><button type="submit" class="btn btn-sec">ثبت گزارش</button></div>
                    </form>
                </div>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
            <div class="card">
                <div class="card-h"><b>وضعیت و پیشرفت</b></div>
                <div class="card-b" style="display:flex;flex-direction:column;gap:10px">
                    <div>پیشرفت فعلی: <b>{{ to_fa($task->progress) }}٪</b>
                        @if($task->started_at)<small class="muted block">شروع: {{ j_datetime($task->started_at) }}</small>@endif
                        @if($task->completed_at)<small class="muted block">پایان: {{ j_datetime($task->completed_at) }}</small>@endif
                        @if($task->approver)<small class="muted block">تأییدکننده: {{ $task->approver->fullname }}</small>@endif
                    </div>
                    @can('task.task.edit', $task)
                        @if($task->status !== \App\Enums\TaskStatus::Done)
                            <form method="POST" action="{{ route('admin.tasks.progress', $task) }}" class="filters">
                                @csrf
                                <input type="text" name="progress" dir="ltr" value="{{ $task->progress }}" required>
                                <button type="submit" class="btn btn-sec">ثبت پیشرفت</button>
                            </form>
                        @endif
                        @if($nextStatuses->isNotEmpty() && $task->status !== \App\Enums\TaskStatus::Done)
                            <div class="acts" style="flex-wrap:wrap;gap:8px">
                                @foreach($nextStatuses as $st)
                                    @if($st === \App\Enums\TaskStatus::Blocked)
                                        <details><summary class="btn btn-danger" style="font-size:11.5px;padding:6px 12px">ثبت مانع</summary>
                                            <form method="POST" action="{{ route('admin.tasks.status', $task) }}" class="form-grid" style="margin-top:8px">
                                                @csrf
                                                <input type="hidden" name="status" value="blocked">
                                                <div class="fg"><textarea name="note" rows="2" placeholder="شرح مانع (الزامی)" required></textarea></div>
                                                <div><button type="submit" class="btn btn-danger">متوقف‌کردن</button></div>
                                            </form>
                                        </details>
                                    @else
                                        <form method="POST" action="{{ route('admin.tasks.status', $task) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="{{ $st->value }}">
                                            <button type="submit" class="btn btn-sec" style="font-size:11.5px;padding:6px 12px">{{ $st->label() }}</button>
                                        </form>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                        @if($task->status === \App\Enums\TaskStatus::InProgress)
                            <details><summary class="btn btn-gold w-full">درخواست تأیید (ارسال به بازبینی)</summary>
                                <form method="POST" action="{{ route('admin.tasks.requestApproval', $task) }}" class="form-grid" style="margin-top:8px">
                                    @csrf
                                    <div class="fg"><textarea name="note" rows="2" placeholder="گزارش تحویل…" required></textarea></div>
                                    <div><button type="submit" class="btn btn-gold">ارسال برای تأیید</button></div>
                                </form>
                            </details>
                        @endif
                    @endcan
                    @if($task->status === \App\Enums\TaskStatus::Review && $task->needs_approval)
                        @can('task.task.approve')
                            <form method="POST" action="{{ route('admin.tasks.approve', $task) }}" class="confirm-form" data-confirm="تأیید نهایی این وظیفه؟">
                                @csrf
                                <button type="submit" class="btn btn-gold w-full">تأیید و بستن وظیفه</button>
                            </form>
                        @endcan
                    @endif
                </div>
            </div>

            @if($task->project && auth()->user()->can('task.task.view_all'))
                <div class="card">
                    <div class="card-h"><b>تخصیص/ارجاع</b></div>
                    <div class="card-b">
                        <form method="POST" action="{{ route('admin.tasks.assign', $task) }}" class="filters">
                            @csrf
                            <select name="assignee_id" required>
                                <option value="">— انتخاب مجری —</option>
                                @foreach($members as $m)
                                    <option value="{{ $m->id }}" @selected($task->assignee_id === $m->id)>{{ $m->fullname }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-sec">تخصیص</button>
                        </form>
                    </div>
                </div>
            @endif

            @if($task->requirement)
                <div class="card">
                    <div class="card-h"><b>نیازمندی منبع</b></div>
                    <div class="card-b">
                        <a href="{{ route('admin.requirements.show', $task->requirement) }}"><code class="act">{{ $task->requirement->code }}</code> — {{ $task->requirement->title }}</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

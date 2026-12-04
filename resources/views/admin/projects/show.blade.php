@extends('layouts.admin')
@section('title', 'پروژه '.$project->code)

@section('content')
    <div class="page-h">
        <div><h1>پروژه <code class="act">{{ $project->code }}</code></h1>
            <p>{{ $project->title }} · مشتری: <b>{{ $project->customer?->display_name ?? '—' }}</b> ·
                قرارداد: {{ $project->contract?->code ?? 'مستقل' }} · مدیر: {{ $project->manager->fullname }}</p></div>
        <span class="bdg2 {{ $project->status->color() }}" style="font-size:13px;padding:8px 16px">{{ $project->status->label() }}</span>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="chart"/></div><h3>پیشرفت وزنی</h3>
            <div class="v">{{ to_fa($project->progress_percent) }}٪</div>
            <div class="progress-wrap" style="margin:6px 14px 0"><div class="progress-bar" style="width: {{ $project->progress_percent }}%"></div></div>
        </div>
        <div class="kpi"><div class="ic"><x-icon name="list"/></div><h3>وظایف</h3><div class="v">{{ to_fa($tasks->count()) }}<small class="muted" style="font-size:11px"> · {{ to_fa($tasks->where('status', 'done')->count()) }} انجام‌شده</small></div></div>
        <div class="kpi"><div class="ic"><x-icon name="users"/></div><h3>اعضا</h3><div class="v">{{ to_fa($project->members->count()) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="calendar"/></div><h3>مهلت</h3><div class="v small">{{ $project->due_date ? j_date($project->due_date) : '—' }}</div></div>
    </div>

    <div style="display:grid;grid-template-columns:1.6fr 1fr;gap:16px;align-items:start">
        <div style="display:flex;flex-direction:column;gap:16px">
            <div class="card">
                <div class="card-h"><b>وظایف پروژه</b>
                    @can('task.task.create')
                        <button type="button" class="btn btn-sec" style="font-size:11px;padding:5px 12px" onclick="document.getElementById('task-modal').classList.add('open')">+ وظیفه</button>
                    @endcan
                </div>
                <table class="tbl">
                    <thead><tr><th>عنوان</th><th>مجری</th><th>وزن (ساعت)</th><th>پیشرفت</th><th>وضعیت</th></tr></thead>
                    <tbody>
                    @forelse($tasks as $t)
                        <tr>
                            <td><a href="{{ route('admin.tasks.show', $t) }}">{{ $t->title }}
                                @if($t->needs_approval && $t->status !== 'done')<span class="bdg2 gld">در انتظار تأیید</span>@endif</a></td>
                            <td>{{ $t->assignee?->fullname ?? '—' }}</td>
                            <td>{{ $t->estimate_hours ? to_fa(rtrim(rtrim((string) $t->estimate_hours, '0'), '.')) : '۱' }}</td>
                            <td>{{ to_fa($t->progress) }}٪</td>
                            <td><span class="bdg2 {{ $t->status->color() }}">{{ $t->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted" style="text-align:center;padding:16px">وظیفه‌ای ثبت نشده است.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            @if($project->requirements->isNotEmpty())
                <div class="card">
                    <div class="card-h"><b>نیازمندی‌های متصل</b></div>
                    <div class="card-b">
                        @foreach($project->requirements as $r)
                            <div class="perm-row"><span>{{ $r->title }}</span><code dir="ltr">{{ $r->code }}</code><span class="bdg2 {{ $r->status->color() }}">{{ $r->status->label() }}</span></div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
            @if($nextStatuses->isNotEmpty() && $project->status !== \App\Enums\ProjectStatus::Closed)
                <div class="card">
                    <div class="card-h"><b>تغییر وضعیت</b></div>
                    <div class="card-b">
                        <div class="acts" style="flex-wrap:wrap;gap:8px">
                            @foreach($nextStatuses as $st)
                                <form method="POST" action="{{ route('admin.projects.status', $project) }}" class="confirm-form" @if($st === \App\Enums\ProjectStatus::Delivered) data-confirm="تحویل پروژه؟ همه وظایف باید انجام‌شده باشند." @endif>
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $st->value }}">
                                    <button type="submit" class="btn {{ $st === \App\Enums\ProjectStatus::Delivered ? 'btn-gold' : 'btn-sec' }}" style="font-size:11.5px;padding:6px 12px">{{ $st->label() }}</button>
                                </form>
                            @endforeach
                        </div>
                        <p class="muted" style="margin-top:10px;font-size:11.5px">تحویل (نیازمند مجوز deliver) پس از آن مشتری از پنل خود پروژه را می‌بندد.</p>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-h"><b>اعضا</b></div>
                <div class="card-b">
                    @foreach($project->members as $m)
                        <div class="perm-row">
                            <span>{{ $m->fullname }}</span>
                            <small class="muted">{{ $m->pivot->role_in_project }}</small>
                            @can('project.project.edit')
                                <form method="POST" action="{{ route('admin.projects.members.remove', [$project, $m]) }}">
                                    @csrf
                                    <button type="submit" class="ict dgr" title="حذف عضو"><x-icon name="x"/></button>
                                </form>
                            @endcan
                        </div>
                    @endforeach
                    @can('project.project.edit')
                        <form method="POST" action="{{ route('admin.projects.members.add', $project) }}" class="filters" style="margin-top:10px">
                            @csrf
                            <select name="user_id" required>
                                <option value="">— افزودن عضو —</option>
                                @foreach($candidates as $c)@continue($project->members->contains('id', $c->id))
                                    <option value="{{ $c->id }}">{{ $c->fullname }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="role_in_project" placeholder="نقش (اختیاری)">
                            <button type="submit" class="btn btn-sec">افزودن</button>
                        </form>
                    @endcan
                </div>
            </div>

            @if($project->customer_id && $requirements->isNotEmpty())
                <div class="card">
                    <div class="card-h"><b>اتصال نیازمندی</b></div>
                    <div class="card-b">
                        <form method="POST" action="{{ route('admin.projects.requirements.attach', $project) }}" class="filters">
                            @csrf
                            <select name="requirement_id" required>
                                <option value="">— نیازمندی تحویل‌شده مشتری —</option>
                                @foreach($requirements as $r)
                                    <option value="{{ $r->id }}">{{ $r->code }} — {{ $r->title }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-sec">اتصال</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- مودال وظیفه جدید --}}
    @can('task.task.create')
        <div class="modal" id="task-modal">
            <div class="modal-box">
                <div class="modal-h"><b>وظیفه جدید در {{ $project->code }}</b><button type="button" class="toast-x" onclick="document.getElementById('task-modal').classList.remove('open')"><x-icon name="x"/></button></div>
                <form method="POST" action="{{ route('admin.tasks.store') }}" class="form-grid">
                    @csrf
                    <input type="hidden" name="project_id" value="{{ $project->id }}">
                    <div class="fg"><label>عنوان <span class="req">*</span></label><input type="text" name="title" required></div>
                    <div class="fg"><label>توضیح</label><textarea name="description" rows="2"></textarea></div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div class="fg">
                            <label>مجری</label>
                            <select name="assignee_id">
                                <option value="">— بدون تخصیص —</option>
                                @foreach($candidates as $c)
                                    <option value="{{ $c->id }}">{{ $c->fullname }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="fg"><label>وزن (تخمین ساعت)</label><input type="text" name="estimate_hours" dir="ltr" placeholder="مثلاً ۸"></div>
                    </div>
                    <div><button type="submit" class="btn btn-gold">ایجاد وظیفه</button></div>
                </form>
            </div>
        </div>
    @endcan
    {{-- هزینه‌های پروژه — فاز ۷ --}}
    @can('finance.expense.view')
        <div class="card">
            <div class="card-h"><b>هزینه‌های پروژه (مستقیم/عمومی)</b>
                @can('finance.expense.create')
                    <button type="button" class="btn btn-gold" onclick="document.getElementById('cost-modal').classList.add('open')"><x-icon name="plus"/> ثبت هزینه</button>
                @endcan
            </div>
            <table class="tbl">
                <thead><tr><th>عنوان</th><th>دسته</th><th>مبلغ</th><th>نوع</th><th>تاریخ خرج</th><th>وضعیت</th></tr></thead>
                <tbody>
                @forelse($costs as $c)
                    <tr>
                        <td><b>{{ $c->title }}</b>@if($c->billable_to_customer) <span class="bdg2 gld">قابل صدور</span>@endif</td>
                        <td>{{ $c->category?->title }}</td>
                        <td><b>{{ money_fa($c->amount) }}</b></td>
                        <td><span class="bdg2 {{ $c->cost_type->color() }}">{{ $c->cost_type->label() }}</span></td>
                        <td>{{ j_date($c->spent_at) }}</td>
                        <td>@if($c->approved_by)<span class="bdg2 ok">تأییدشده</span>@else<span class="bdg2 dgr">در انتظار مالی</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted" style="text-align:center;padding:16px">هزینه‌ای برای این پروژه ثبت نشده است.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endcan

    {{-- مودال هزینه جدید --}}
    @can('finance.expense.create')
        <div class="modal" id="cost-modal">
            <div class="modal-box">
                <div class="modal-h"><b>ثبت هزینه برای {{ $project->code }}</b><button type="button" class="toast-x" onclick="document.getElementById('cost-modal').classList.remove('open')"><x-icon name="x"/></button></div>
                <form method="POST" action="{{ route('admin.costs.store') }}" class="form-grid">
                    @csrf
                    <input type="hidden" name="project_id" value="{{ $project->id }}">
                    <div class="fg"><label>عنوان <span class="req">*</span></label><input type="text" name="title" required maxlength="200"></div>
                    <div class="fg"><label>دسته هزینه</label>
                        <select name="category_id" required>
                            @foreach(\App\Models\FinancialCategory::where('type', 'expense')->where('is_active', true)->orderBy('title')->get() as $c)
                                <option value="{{ $c->id }}">{{ $c->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div class="fg"><label>مبلغ (تومان) <span class="req">*</span></label><input type="number" name="amount" required min="1" step="1"></div>
                        <div class="fg"><label>تاریخ خرج</label><input type="date" name="spent_at" required value="{{ now()->toDateString() }}"></div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div class="fg"><label>نوع هزینه</label>
                            <select name="cost_type">
                                <option value="direct">مستقیم</option>
                                <option value="overhead">عمومی</option>
                            </select>
                        </div>
                        <div class="fg"><label class="chk" style="margin-top:22px"><input type="checkbox" name="billable_to_customer" value="1"> قابل صدور به مشتری</label></div>
                    </div>
                    <div><button type="submit" class="btn btn-gold">ثبت هزینه</button></div>
                </form>
            </div>
        </div>
    @endcan
@endsection

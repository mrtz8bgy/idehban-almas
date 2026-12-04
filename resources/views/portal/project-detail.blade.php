@extends('layouts.portal')
@section('title', 'پروژه '.$project->code)

@section('content')
    <div class="page-h">
        <div><h1>پروژه <code class="act">{{ $project->code }}</code></h1><p>{{ $project->title }} · مدیر: {{ $project->manager?->fullname }}</p></div>
        <span class="bdg2 {{ $project->status->color() }}" style="font-size:13px;padding:8px 16px">{{ $project->status->label() }}</span>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="chart"/></div><h3>پیشرفت پروژه</h3>
            <div class="v">{{ to_fa($project->progress_percent) }}٪</div>
            <div class="progress-wrap" style="margin:6px 14px 0"><div class="progress-bar" style="width: {{ $project->progress_percent }}%"></div></div>
        </div>
        <div class="kpi"><div class="ic"><x-icon name="list"/></div><h3>وظایف</h3><div class="v">{{ to_fa($tasks->count()) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="calendar"/></div><h3>مهلت تحویل</h3><div class="v small">{{ $project->due_date ? j_date($project->due_date) : '—' }}</div></div>
    </div>

    <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:16px;align-items:start">
        <div class="card">
            <div class="card-h"><b>وظایف پروژه</b></div>
            <table class="tbl">
                <thead><tr><th>عنوان</th><th>پیشرفت</th><th>وضعیت</th></tr></thead>
                <tbody>
                @forelse($tasks as $t)
                    <tr>
                        <td>{{ $t->title }}</td>
                        <td>{{ to_fa($t->progress) }}٪</td>
                        <td><span class="bdg2 {{ $t->status->color() }}">{{ $t->status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted" style="text-align:center;padding:16px">وظیفه‌ای ثبت نشده است.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
            @if($project->status === \App\Enums\ProjectStatus::Delivered)
                <div class="card">
                    <div class="card-h"><b>تحویل پروژه</b></div>
                    <div class="card-b">
                        <p class="muted">پروژه توسط مدیر فنی تحویل شده است. آیا تحویل را تأیید می‌کنید؟</p>
                        <div>زمان تحویل: {{ $project->delivered_at ? j_datetime($project->delivered_at) : '—' }}</div>
                        <form method="POST" action="{{ route('portal.projects.approveDelivery', $project) }}" class="confirm-form" data-confirm="تأیید تحویل و بستن پروژه؟" style="margin-top:10px">
                            @csrf
                            <button type="submit" class="btn btn-gold w-full">تأیید تحویل پروژه</button>
                        </form>
                    </div>
                </div>
            @elseif($project->status === \App\Enums\ProjectStatus::Closed)
                <div class="card"><div class="card-b">
                    <span class="bdg2 ok">پروژه بسته‌شده</span>
                    @if($project->customer_approved_at)
                        <p class="muted" style="margin-top:8px">تأیید شما: {{ j_datetime($project->customer_approved_at) }}</p>
                    @endif
                </div></div>

                {{-- نظرسنجی رضایت — یک‌بار پس از بسته‌شدن (فاز ۸) --}}
                <div class="card">
                    <div class="card-h"><b>نظرسنجی رضایت</b></div>
                    <div class="card-b">
                        @if($feedback)
                            <div>امتیاز شما:
                                @for($i = 1; $i <= 5; $i++)
                                    <x-icon name="star" style="{{ $i <= $feedback->rating ? 'color:var(--gold-2);width:16px;height:16px' : 'color:var(--t500);width:16px;height:16px' }}"/>
                                @endfor
                                <b class="muted">({{ to_fa($feedback->rating) }} از ۵)</b>
                            </div>
                            @if($feedback->comment)<p class="muted" style="margin-top:6px">{{ $feedback->comment }}</p>@endif
                            <p class="muted" style="margin-top:6px">نظر شما ثبت شد — سپاسگزاریم.</p>
                        @else
                            <p class="muted">تجربه خود از این پروژه را ثبت کنید:</p>
                            @if($errors->has('rating'))<div class="toast dgr">{{ $errors->first('rating') }}</div>@endif
                            <form method="POST" action="{{ route('portal.projects.feedback', $project) }}" style="margin-top:8px">
                                @csrf
                                <div class="fg"><label>امتیاز</label>
                                    <div style="display:flex;gap:10px">
                                        @for($i = 1; $i <= 5; $i++)
                                            <label class="chk"><input type="radio" name="rating" value="{{ $i }}" @selected(false) required> {{ to_fa($i) }}★</label>
                                        @endfor
                                    </div>
                                </div>
                                <div class="fg" style="margin-top:8px"><label>نظر (اختیاری)</label>
                                    <textarea name="comment" rows="2" maxlength="500"></textarea>
                                </div>
                                <button type="submit" class="btn btn-gold" style="margin-top:8px">ثبت نظر</button>
                            </form>
                        @endif
                    </div>
                </div>
            @elseif($project->status === \App\Enums\ProjectStatus::Qa)
                <div class="card"><div class="card-b"><p class="muted">پروژه در مرحله کنترل کیفیت است؛ پس از تأیید نهایی مدیر فنی برای تأیید تحویل اطلاع داده می‌شود.</p></div></div>
            @endif
        </div>
    </div>
@endsection

@extends('layouts.admin')
@section('title', 'تیکت '.$ticket->code)

@section('content')
    <div class="page-h">
        <div><h1>تیکت <code class="act">{{ $ticket->code }}</code></h1>
            <p>{{ $ticket->subject }} · مشتری: <b>{{ $ticket->customer?->display_name ?? '—' }}</b> ·
                بازکننده: {{ $ticket->opener->fullname }} ·
                <span class="bdg2 {{ $ticket->priority->color() }}">{{ $ticket->priority->label() }}</span></p></div>
        <span class="bdg2 {{ $ticket->status->color() }}" style="font-size:13px;padding:8px 16px">{{ $ticket->status->label() }}</span>
    </div>

    <div style="display:grid;grid-template-columns:1.7fr 1fr;gap:16px;align-items:start">
        <div style="display:flex;flex-direction:column;gap:16px">
            <div class="card">
                <div class="card-h"><b>گفتگو</b><span class="muted">یادداشت‌های خصوصی فقط برای کارکنان</span></div>
                <div class="card-b">
                    <div class="thread">
                        @forelse($messages as $m)
                            <div class="msg {{ $m->sender_role }} {{ $m->is_private ? 'private' : '' }}">
                                <div class="m-h">
                                    <b>{{ $m->sender->fullname }}</b>
                                    <span>{{ $m->sender_role === 'staff' ? 'پشتیبانی' : 'مشتری' }}</span>
                                    @if($m->is_private)<span class="bdg2 warn">یادداشت خصوصی</span>@endif
                                    <span>· {{ j_datetime($m->created_at) }}</span>
                                </div>
                                {!! nl2br(e($m->body)) !!}
                                @if($m->attachment_path)
                                    <a class="m-att" href="{{ route('admin.tickets.attachment', [$ticket, $m->id]) }}"><x-icon name="paperclip"/> {{ $m->attachment_name }}</a>
                                @endif
                            </div>
                        @empty
                            <p class="muted">پیامی وجود ندارد.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            @if($ticket->status !== \App\Enums\TicketStatus::Closed)
                <div class="card">
                    <div class="card-h"><b>پاسخ کارشناس</b></div>
                    <div class="card-b">
                        <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" enctype="multipart/form-data" class="form-grid">
                            @csrf
                            <div class="fg">
                                <textarea name="body" rows="4" required placeholder="متن پاسخ به مشتری…"></textarea>
                                @error('body')<div class="err">{{ $message }}</div>@enderror
                            </div>
                            <div class="fg">
                                <label><x-icon name="paperclip"/> پیوست (حداکثر ۲MB)</label>
                                <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.gif,.pdf,.zip,.txt,.doc,.docx,.xls,.xlsx">
                            </div>
                            <label class="chk"><input type="checkbox" name="is_private" value="1"> یادداشت خصوصی (مشتری نمی‌بیند)</label>
                            <div><button type="submit" class="btn btn-gold">ثبت پاسخ</button></div>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
            <div class="card">
                <div class="card-h"><b>SLA</b></div>
                <div class="card-b" style="font-size:12.5px;display:flex;flex-direction:column;gap:7px">
                    <div>مهلت پاسخ اول: {{ $ticket->sla_first_response_due ? j_datetime($ticket->sla_first_response_due) : '—' }}
                        @if($ticket->sla_response_breached_at)<span class="bdg2 dgr">نقض</span>@endif</div>
                    <div>مهلت حل: {{ $ticket->sla_resolve_due ? j_datetime($ticket->sla_resolve_due) : '—' }}
                        @if($ticket->sla_resolve_breached_at)
                            <span class="bdg2 dgr">نقض</span>
                        @elseif($ticket->sla_warned_at && $ticket->isOpen())
                            <span class="bdg2 warn">نزدیک مهلت</span>
                        @endif
                    </div>
                    <div>پاسخ اول: {{ $ticket->first_response_at ? j_datetime($ticket->first_response_at) : '—' }}</div>
                    <div>زمان حل: {{ $ticket->resolved_at ? j_datetime($ticket->resolved_at) : '—' }}</div>
                    @if($ticket->satisfaction_rating)<div>رضایت مشتری: {{ to_fa($ticket->satisfaction_rating) }}/۵ {{ $ticket->satisfaction_note ? '— '.$ticket->satisfaction_note : '' }}</div>@endif
                </div>
            </div>

            @can('support.ticket.assign')
                <div class="card">
                    <div class="card-h"><b>تخصیص به کارشناس</b></div>
                    <div class="card-b">
                        <form method="POST" action="{{ route('admin.tickets.assign', $ticket) }}" class="form-grid">
                            @csrf
                            <div class="fg">
                                <select name="assignee_id" required>
                                    <option value="">— کارشناس —</option>
                                    @foreach($agents as $a)
                                        <option value="{{ $a->id }}" @selected($ticket->assignee_id === $a->id)>{{ $a->fullname }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="fg"><input type="text" name="note" placeholder="یادداشت تخصیص (اختیاری)"></div>
                            <div><button type="submit" class="btn btn-sec">ثبت تخصیص</button></div>
                        </form>
                    </div>
                </div>
            @endcan

            @if($nextStatuses->isNotEmpty() && $ticket->status !== \App\Enums\TicketStatus::Closed)
                <div class="card">
                    <div class="card-h"><b>تغییر وضعیت</b></div>
                    <div class="card-b">
                        <div class="acts" style="flex-wrap:wrap;gap:8px">
                            @foreach($nextStatuses as $st)
                                <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $st->value }}">
                                    <button type="submit" class="btn btn-sec" style="font-size:11.5px;padding:6px 12px">{{ $st->label() }}</button>
                                </form>
                            @endforeach
                        </div>
                        <p class="muted" style="margin-top:10px;font-size:11.5px">بستن تیکت نیازمند مجوز اختصاصی است؛ گذارهای نامعتبر مسدودند.</p>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-h"><b>تاریخچه</b></div>
                <div class="card-b">
                    <div class="hist">
                        @foreach($ticket->histories as $h)
                            <div class="hist-item">
                                <b>{{ \App\Enums\TicketStatus::tryFrom($h->to_status)?->label() ?? $h->to_status }}</b>
                                @if($h->note)<span class="muted"> — {{ $h->note }}</span>@endif
                                <div class="muted" style="font-size:11px">{{ $h->user?->fullname ?? 'سیستم' }} · {{ j_datetime($h->created_at) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@extends('layouts.portal')
@section('title', 'تیکت '.$ticket->code)

@section('content')
    <div class="page-h">
        <div><h1>تیکت <code class="act">{{ $ticket->code }}</code></h1>
            <p>{{ $ticket->subject }} · دسته: {{ $ticket->category?->title }} ·
                <span class="bdg2 {{ $ticket->priority->color() }}">{{ $ticket->priority->label() }}</span></p></div>
        <span class="bdg2 {{ $ticket->status->color() }}" style="font-size:13px;padding:8px 16px">{{ $ticket->status->label() }}</span>
    </div>

    <div style="display:grid;grid-template-columns:1.6fr 1fr;gap:16px;align-items:start">
        <div style="display:flex;flex-direction:column;gap:16px">
            {{-- گفتگو --}}
            <div class="card">
                <div class="card-h"><b>گفتگو</b><span class="muted">{{ to_fa(count($messages)) }} پیام</span></div>
                <div class="card-b">
                    <div class="thread">
                        @forelse($messages as $m)
                            <div class="msg {{ $m->sender_role }}">
                                <div class="m-h">
                                    <b>{{ $m->sender->fullname }}</b>
                                    <span>{{ $m->sender_role === 'staff' ? 'پشتیبانی' : 'شما' }}</span>
                                    <span>· {{ j_datetime($m->created_at) }}</span>
                                </div>
                                {!! nl2br(e($m->body)) !!}
                                @if($m->attachment_path)
                                    <a class="m-att" href="{{ route('portal.tickets.attachment', [$ticket, $m->id]) }}"><x-icon name="paperclip"/> {{ $m->attachment_name }}</a>
                                @endif
                            </div>
                        @empty
                            <p class="muted">پیامی وجود ندارد.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- پاسخ جدید --}}
            @if($ticket->status !== \App\Enums\TicketStatus::Closed)
                <div class="card">
                    <div class="card-h"><b>پاسخ جدید</b></div>
                    <div class="card-b">
                        <form method="POST" action="{{ route('portal.tickets.reply', $ticket) }}" enctype="multipart/form-data" class="form-grid">
                            @csrf
                            <div class="fg">
                                <textarea name="body" rows="4" required placeholder="متن پاسخ…"></textarea>
                                @error('body')<div class="err">{{ $message }}</div>@enderror
                            </div>
                            <div class="fg">
                                <label><x-icon name="paperclip"/> پیوست (اختیاری — حداکثر ۲MB)</label>
                                <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.gif,.pdf,.zip,.txt,.doc,.docx,.xls,.xlsx">
                            </div>
                            <div><button type="submit" class="btn btn-gold">ارسال پاسخ</button></div>
                        </form>
                    </div>
                </div>
            @else
                <div class="card"><div class="card-b"><p class="muted">این تیکت بسته‌شده است.</p></div></div>
            @endif
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
            <div class="card">
                <div class="card-h"><b>وضعیت رسیدگی</b></div>
                <div class="card-b" style="font-size:12.5px;display:flex;flex-direction:column;gap:7px">
                    <div>وضعیت فعلی: <span class="bdg2 {{ $ticket->status->color() }}">{{ $ticket->status->label() }}</span></div>
                    <div>مهلت اولین پاسخ: {{ $ticket->sla_first_response_due ? j_datetime($ticket->sla_first_response_due) : '—' }}</div>
                    <div>مهلت حل: {{ $ticket->sla_resolve_due ? j_datetime($ticket->sla_resolve_due) : '—' }}</div>
                    @if($ticket->first_response_at)<div>پاسخ اول: {{ j_datetime($ticket->first_response_at) }}</div>@endif
                    @if($ticket->resolved_at)<div>زمان حل: {{ j_datetime($ticket->resolved_at) }}</div>@endif
                    @if($ticket->sla_resolve_breached_at)<div class="err" style="border:none;padding:0">⚠ این تیکت از مهلت حل گذشته است.</div>@endif
                </div>
            </div>

            @if(in_array($ticket->status, [\App\Enums\TicketStatus::Resolved, \App\Enums\TicketStatus::Closed]))
                <div class="card">
                    <div class="card-h"><b>رضایت شما</b></div>
                    <div class="card-b">
                        @if($ticket->satisfaction_rating)
                            <div class="rate-stars">
                                @for($i = 1; $i <= 5; $i++)
                                    <label class="{{ $i <= $ticket->satisfaction_rating ? 'on' : '' }}">★</label>
                                @endfor
                            </div>
                            @if($ticket->satisfaction_note)<p class="muted" style="margin-top:8px">{{ $ticket->satisfaction_note }}</p>@endif
                        @elseif($ticket->status === \App\Enums\TicketStatus::Resolved)
                            <form method="POST" action="{{ route('portal.tickets.rate', $ticket) }}" class="form-grid">
                                @csrf
                                <div class="fg rate-stars">
                                    @for($i = 1; $i <= 5; $i++)
                                        <input type="radio" name="rating" value="{{ $i }}" id="r{{ $i }}" @checked(old('rating') == $i)><label for="r{{ $i }}">★</label>
                                    @endfor
                                </div>
                                <div class="fg">
                                    <textarea name="note" rows="2" placeholder="نظر شما (اختیاری)…"></textarea>
                                </div>
                                <div><button type="submit" class="btn btn-gold">ثبت رضایت</button></div>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

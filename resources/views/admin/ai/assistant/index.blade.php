@extends('layouts.admin')
@section('title', 'دستیار مدیریتی')

@section('content')
    <div class="page-h">
        <div><h1>دستیار مدیریتی</h1><p>دستیار فقط با مجوزهای خود شما به ابزارها دسترسی دارد؛ عملیات حساس به «درخواست تأیید» تبدیل می‌شود.</p></div>
        <a href="{{ route('admin.ai.assistant.index') }}" class="btn btn-sec"><x-icon name="plus"/> مکالمه جدید</a>
    </div>
    @include('admin.ai._nav')

    @unless($available)
        <div class="toast dgr static"><x-icon name="alert"/><span>دستیار در دسترس نیست: زیرساخت AI یا دستیار غیرفعال است، یا Provider فعالی با کلید API تعریف نشده است.</span></div>
    @endunless

    <div class="grid2">
        <div class="card">
            <div class="card-b">
                <div id="ai-log" style="min-height:320px;max-height:60vh;overflow:auto">
                    @if($conversation)
                        @foreach($conversation->messages as $m)
                            @continue($m->role === 'tool' || ($m->role === 'assistant' && blank($m->content)))
                            <div class="ai-msg {{ $m->role }}"><span class="meta">{{ $m->role === 'user' ? 'شما' : 'دستیار' }}</span>{{ $m->content }}</div>
                        @endforeach
                    @else
                        <div class="empty"><x-icon name="chat"/><p>مثلاً بپرسید: «آمار سفارش‌های این ماه چطور است؟» یا «تیکت‌های باز با اولویت بالا را نشان بده».</p></div>
                    @endif
                </div>
                <form id="ai-form" class="form-grid mt" @unless($available) inert @endunless>
                    <div class="fg"><textarea id="ai-input" rows="3" maxlength="4000" placeholder="پیام خود را بنویسید… (Ctrl+Enter برای ارسال)" required></textarea></div>
                    <div class="form-actions"><button class="btn btn-gold" type="submit" id="ai-send">ارسال</button><span class="muted" id="ai-state"></span></div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-h"><b>مکالمات من</b></div>
            <div class="card-b">
                @forelse($conversations as $c)
                    <a href="{{ route('admin.ai.assistant.index', ['c' => $c->id]) }}" class="block" style="padding:6px 0;border-bottom:1px solid var(--bd);{{ $conversation?->id === $c->id ? 'font-weight:800' : '' }}">{{ $c->title ?: 'بدون عنوان' }}<small class="muted block">{{ $c->last_message_at ? j_date($c->last_message_at, 'Y/m/d H:i') : j_date($c->created_at, 'Y/m/d H:i') }}</small></a>
                @empty
                    <p class="muted">هنوز مکالمه‌ای ندارید.</p>
                @endforelse
            </div>
        </div>
    </div>

    <script>
    (function () {
        const form = document.getElementById('ai-form'), input = document.getElementById('ai-input'), log = document.getElementById('ai-log');
        const state = document.getElementById('ai-state'), send = document.getElementById('ai-send');
        const url = @json(route('admin.ai.assistant.message'));
        const token = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());
        const statusLabels = {success: 'موفق', pending_approval: 'در انتظار تأیید', denied: 'رد دسترسی', error: 'خطا', validation_error: 'ورودی نامعتبر', not_found: 'یافت نشد'};
        let conversationId = @json($conversation?->id);

        function add(role, text, meta) {
            log.querySelector('.empty')?.remove();
            const div = document.createElement('div');
            div.className = 'ai-msg ' + role;
            const m = document.createElement('span');
            m.className = 'meta';
            m.textContent = meta || (role === 'user' ? 'شما' : 'دستیار');
            div.appendChild(m);
            div.appendChild(document.createTextNode(text));
            log.appendChild(div);
            log.scrollTop = log.scrollHeight;
        }

        input.addEventListener('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) form.requestSubmit(); });
        form.addEventListener('submit', async e => {
            e.preventDefault();
            const text = input.value.trim();
            if (!text) return;
            add('user', text);
            input.value = ''; send.disabled = true; state.textContent = 'در حال پردازش…';
            try {
                const res = await fetch(url, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest'}, body: JSON.stringify({message: text, conversation_id: conversationId})});
                const data = await res.json().catch(() => ({}));
                if (!res.ok) { add('assistant', data.message || 'خطا در ارتباط با سرور (' + res.status + ').'); return; }
                conversationId = data.conversation_id || conversationId;
                (data.tools || []).forEach(t => add('tool', t.approval ? 'درخواست تأیید ' + t.approval + ' ثبت شد — از بخش «درخواست‌های تأیید» بررسی کنید.' : (statusLabels[t.status] || t.status), 'ابزار ' + t.name));
                add('assistant', data.reply || '', data.trace_id ? 'دستیار — کد پیگیری ' + data.trace_id : 'دستیار');
                if (conversationId && !location.search.includes('c=')) history.replaceState(null, '', '?c=' + conversationId);
            } catch (err) {
                add('assistant', 'ارتباط با سرور برقرار نشد.');
            } finally { send.disabled = false; state.textContent = ''; input.focus(); }
        });
    })();
    </script>
@endsection

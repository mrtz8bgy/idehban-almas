{{-- چت‌بات مشتریان — دکمه شناور RTL، بدون وابستگی خارجی. آدرس‌ها از Named Route ساخته می‌شوند (مستقل از دامنه/مسیر نصب). --}}
<div id="icb" class="icb" dir="rtl" data-open="0">
    <button type="button" class="icb-fab" id="icb-fab" aria-label="گفتگو با {{ $chatbotSettings['title'] }}" aria-expanded="false" aria-controls="icb-panel">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    </button>
    <section class="icb-panel" id="icb-panel" role="dialog" aria-label="{{ $chatbotSettings['title'] }}" hidden>
        <header class="icb-h">
            <b>{{ $chatbotSettings['title'] }}</b>
            <div>
                <button type="button" class="icb-ic" id="icb-new" title="گفتگوی جدید" aria-label="گفتگوی جدید">↻</button>
                <button type="button" class="icb-ic" id="icb-close" title="بستن" aria-label="بستن">✕</button>
            </div>
        </header>
        <div class="icb-log" id="icb-log" aria-live="polite"></div>
        <div class="icb-quick" id="icb-quick">
            <button type="button" data-kind="consultation">درخواست مشاوره</button>
            <button type="button" data-kind="demo">درخواست دمو</button>
            <button type="button" data-kind="support">پشتیبانی</button>
            <button type="button" data-kind="handoff">گفتگو با کارشناس</button>
        </div>
        <form class="icb-lead" id="icb-lead" hidden novalidate>
            <b id="icb-lead-title">ثبت درخواست</b>
            <input type="hidden" name="kind" value="consultation">
            <input name="full_name" placeholder="نام و نام خانوادگی *" maxlength="150" required autocomplete="name">
            <input name="mobile" placeholder="موبایل * (۰۹…)" maxlength="11" inputmode="numeric" dir="ltr" required autocomplete="tel">
            <input name="email" placeholder="ایمیل (اختیاری)" maxlength="190" dir="ltr" type="email" autocomplete="email">
            <input name="business_name" placeholder="نام کسب‌وکار (اختیاری)" maxlength="150">
            <select name="product_id"><option value="">محصول مورد نظر (اختیاری)</option></select>
            <input name="preferred_contact_time" placeholder="زمان مناسب تماس (اختیاری)" maxlength="100">
            <textarea name="message" rows="2" maxlength="1000" placeholder="توضیح کوتاه (اختیاری)"></textarea>
            <label class="icb-consent"><input type="checkbox" name="consent" value="1" required> <span id="icb-consent-text">{{ $chatbotSettings['consent'] }}</span></label>
            <div class="icb-err" id="icb-lead-err" role="alert"></div>
            <div class="icb-row"><button type="submit" class="icb-btn">ثبت درخواست</button><button type="button" class="icb-btn sec" id="icb-lead-cancel">انصراف</button></div>
        </form>
        <form class="icb-f" id="icb-form">
            <textarea id="icb-input" rows="1" maxlength="{{ (int) config('idehban-ai.chatbot.max_message_length', 1500) }}" placeholder="پیام خود را بنویسید…" aria-label="پیام"></textarea>
            <button type="submit" class="icb-send" id="icb-send" aria-label="ارسال">➤</button>
        </form>
        <small class="icb-note">پاسخ‌ها توسط هوش مصنوعی و بر اساس اطلاعات سایت تولید می‌شوند. برای قیمت قطعی و تعهد، با کارشناس هماهنگ کنید.</small>
    </section>
</div>
<style>
    .icb{position:fixed;bottom:20px;left:20px;z-index:9990;font-family:inherit}
    .icb-fab{width:58px;height:58px;border-radius:50%;border:0;cursor:pointer;background:var(--gold-grad,linear-gradient(135deg,#d4af37,#b8860b));color:#1a1405;box-shadow:0 8px 24px rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center;transition:transform .2s}
    .icb-fab:hover{transform:scale(1.06)}
    .icb[data-open="1"] .icb-fab{display:none}
    .icb-panel{position:absolute;bottom:0;left:0;width:370px;max-width:calc(100vw - 24px);height:560px;max-height:calc(100vh - 40px);display:flex;flex-direction:column;background:var(--panel,#16130d);color:var(--t900,#f3ead2);border:1px solid var(--bd-gold-soft,rgba(212,175,55,.3));border-radius:18px;box-shadow:0 18px 50px rgba(0,0,0,.45);overflow:hidden}
    .icb-panel[hidden]{display:none}
    .icb-h{display:flex;justify-content:space-between;align-items:center;padding:12px 16px;background:rgba(212,175,55,.08);border-bottom:1px solid var(--bd,rgba(255,255,255,.08))}
    .icb-ic{background:none;border:0;color:inherit;cursor:pointer;font-size:16px;padding:2px 6px;opacity:.75}
    .icb-ic:hover{opacity:1}
    .icb-log{flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:8px}
    .icb-m{max-width:86%;padding:9px 12px;border-radius:14px;font-size:13px;line-height:1.9;white-space:pre-wrap;word-break:break-word}
    .icb-m.user{align-self:flex-start;background:var(--panel-2,#221d14);border:1px solid var(--bd,rgba(255,255,255,.08))}
    .icb-m.assistant{align-self:flex-end;background:rgba(212,175,55,.1);border:1px solid var(--bd-gold-soft,rgba(212,175,55,.3))}
    .icb-m.system{align-self:center;background:rgba(61,186,124,.12);border:1px solid rgba(61,186,124,.3);font-size:12px;text-align:center}
    .icb-m.error{align-self:center;background:rgba(226,88,67,.12);border:1px solid rgba(226,88,67,.3);font-size:12px}
    .icb-src{display:block;font-size:11px;opacity:.7;margin-top:4px}
    .icb-typing{align-self:flex-end;font-size:12px;opacity:.7}
    .icb-quick{display:flex;flex-wrap:wrap;gap:6px;padding:0 14px 8px}
    .icb-quick button{font:inherit;font-size:11.5px;border:1px solid var(--bd-gold-soft,rgba(212,175,55,.3));background:transparent;color:inherit;border-radius:999px;padding:4px 10px;cursor:pointer}
    .icb-quick button:hover{background:rgba(212,175,55,.1)}
    .icb-lead{display:flex;flex-direction:column;gap:6px;padding:10px 14px;border-top:1px solid var(--bd,rgba(255,255,255,.08));max-height:62%;overflow-y:auto}
    .icb-lead[hidden]{display:none}
    .icb-lead input,.icb-lead select,.icb-lead textarea,.icb-f textarea{font:inherit;font-size:12.5px;border:1px solid var(--bd,rgba(255,255,255,.12));border-radius:9px;padding:7px 10px;background:var(--panel-2,#221d14);color:inherit;width:100%;box-sizing:border-box}
    .icb-consent{display:flex;gap:6px;align-items:flex-start;font-size:11.5px;line-height:1.7}
    .icb-err{color:#e25843;font-size:12px;min-height:0}
    .icb-row{display:flex;gap:6px}
    .icb-btn{font:inherit;font-size:12.5px;font-weight:700;border:0;border-radius:9px;padding:8px 14px;cursor:pointer;background:var(--gold-grad,linear-gradient(135deg,#d4af37,#b8860b));color:#1a1405}
    .icb-btn.sec{background:transparent;color:inherit;border:1px solid var(--bd,rgba(255,255,255,.15))}
    .icb-f{display:flex;gap:6px;padding:10px 14px;border-top:1px solid var(--bd,rgba(255,255,255,.08));align-items:flex-end}
    .icb-f textarea{resize:none;max-height:110px}
    .icb-send{width:40px;height:38px;flex-shrink:0;border:0;border-radius:10px;cursor:pointer;background:var(--gold-grad,linear-gradient(135deg,#d4af37,#b8860b));color:#1a1405;transform:scaleX(-1)}
    .icb-send:disabled{opacity:.5;cursor:wait}
    .icb-note{display:block;font-size:10.5px;opacity:.55;padding:0 14px 10px;line-height:1.6}
    @media(max-width:480px){.icb{bottom:12px;left:12px}.icb-panel{height:calc(100vh - 24px)}}
</style>
<script>
(function () {
    'use strict';
    const urls = {
        session: @json(parse_url(route('ai.chatbot.session'), PHP_URL_PATH)),
        message: @json(parse_url(route('ai.chatbot.message'), PHP_URL_PATH)),
        lead: @json(parse_url(route('ai.chatbot.lead'), PHP_URL_PATH)),
        reset: @json(parse_url(route('ai.chatbot.reset'), PHP_URL_PATH)),
    };
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());
    const welcome = @json($chatbotSettings['welcome']);
    const root = document.getElementById('icb'), panel = document.getElementById('icb-panel'), log = document.getElementById('icb-log');
    const form = document.getElementById('icb-form'), input = document.getElementById('icb-input'), send = document.getElementById('icb-send');
    const leadForm = document.getElementById('icb-lead'), leadErr = document.getElementById('icb-lead-err'), quick = document.getElementById('icb-quick');
    const fab = document.getElementById('icb-fab');
    let loaded = false, busy = false, kinds = {};

    function el(role, text, sources) {
        const d = document.createElement('div');
        d.className = 'icb-m ' + role;
        d.textContent = text;
        if (sources && sources.length) {
            const s = document.createElement('span');
            s.className = 'icb-src';
            s.textContent = 'منابع: ' + sources.map(x => x.title).join('، ');
            d.appendChild(s);
        }
        log.appendChild(d);
        log.scrollTop = log.scrollHeight;
        return d;
    }

    async function api(url, method, body) {
        const res = await fetch(url, {
            method, credentials: 'same-origin',
            headers: Object.assign({'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, body ? {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf} : {}),
            body: body ? JSON.stringify(body) : undefined,
        });
        const data = await res.json().catch(() => ({}));
        return {ok: res.ok, status: res.status, data};
    }

    async function load() {
        if (loaded) return;
        loaded = true;
        try {
            const {ok, data} = await api(urls.session, 'GET');
            if (!ok || !data.enabled) { el('error', 'چت‌بات در حال حاضر در دسترس نیست.'); form.hidden = true; quick.hidden = true; return; }
            kinds = data.kinds || {};
            const sel = leadForm.querySelector('[name="product_id"]');
            (data.products || []).forEach(p => { const o = document.createElement('option'); o.value = p.id; o.textContent = p.name; sel.appendChild(o); });
            if (data.user) {
                leadForm.full_name.value = data.user.name || '';
                leadForm.mobile.value = data.user.mobile || '';
                leadForm.email.value = data.user.email || '';
            }
            el('assistant', data.welcome || welcome);
            (data.history || []).forEach(m => el(m.role, m.content, m.sources));
        } catch (e) { el('error', 'ارتباط برقرار نشد. لطفاً دوباره تلاش کنید.'); loaded = false; }
    }

    function toggle(open) {
        root.dataset.open = open ? '1' : '0';
        panel.hidden = !open;
        fab.setAttribute('aria-expanded', String(open));
        if (open) { load(); setTimeout(() => input.focus(), 50); } else { fab.focus(); }
    }

    fab.addEventListener('click', () => toggle(true));
    document.getElementById('icb-close').addEventListener('click', () => toggle(false));
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && root.dataset.open === '1') toggle(false); });

    document.getElementById('icb-new').addEventListener('click', async () => {
        if (busy) return;
        await api(urls.reset, 'POST', {});
        log.innerHTML = '';
        el('assistant', welcome);
    });

    input.addEventListener('input', () => { input.style.height = 'auto'; input.style.height = Math.min(input.scrollHeight, 110) + 'px'; });
    input.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); } });

    form.addEventListener('submit', async e => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text || busy) return;
        busy = true; send.disabled = true;
        el('user', text);
        input.value = ''; input.style.height = 'auto';
        const typing = document.createElement('div');
        typing.className = 'icb-typing'; typing.textContent = 'در حال نوشتن…';
        log.appendChild(typing); log.scrollTop = log.scrollHeight;
        try {
            const {ok, data} = await api(urls.message, 'POST', {message: text});
            typing.remove();
            if (!ok) { el('error', data.message || (data.errors && Object.values(data.errors)[0][0]) || 'خطا در دریافت پاسخ.'); return; }
            el('assistant', data.reply, data.sources);
            if (data.error === 'session_limit') quick.hidden = false;
        } catch (err) {
            typing.remove(); el('error', 'ارتباط برقرار نشد. لطفاً دوباره تلاش کنید.');
        } finally { busy = false; send.disabled = false; input.focus(); }
    });

    quick.addEventListener('click', e => {
        const k = e.target.closest('[data-kind]')?.dataset.kind;
        if (!k) return;
        leadForm.kind.value = k;
        document.getElementById('icb-lead-title').textContent = kinds[k] || e.target.textContent;
        leadErr.textContent = '';
        leadForm.hidden = false; quick.hidden = true; form.hidden = true;
        leadForm.full_name.focus();
    });
    document.getElementById('icb-lead-cancel').addEventListener('click', () => { leadForm.hidden = true; quick.hidden = false; form.hidden = false; });

    leadForm.addEventListener('submit', async e => {
        e.preventDefault();
        if (busy) return;
        const fd = Object.fromEntries(new FormData(leadForm).entries());
        fd.mobile = (fd.mobile || '').replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
        if (!fd.consent) { leadErr.textContent = 'برای ثبت درخواست، موافقت با تماس الزامی است.'; return; }
        busy = true; leadErr.textContent = '';
        try {
            const {ok, status, data} = await api(urls.lead, 'POST', fd);
            if (!ok) {
                leadErr.textContent = status === 422 && data.errors ? Object.values(data.errors).map(v => v[0]).join(' ') : (data.message || 'ثبت درخواست ناموفق بود.');
                return;
            }
            leadForm.hidden = true; form.hidden = false; quick.hidden = false;
            leadForm.message.value = ''; leadForm.consent.checked = false;
            el('system', data.message);
        } catch (err) { leadErr.textContent = 'ارتباط برقرار نشد.'; } finally { busy = false; }
    });
})();
</script>

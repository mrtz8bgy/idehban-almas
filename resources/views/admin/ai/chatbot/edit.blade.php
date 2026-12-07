@extends('layouts.admin')
@section('title', 'تنظیمات چت‌بات')

@section('content')
    <div class="page-h"><div><h1>تنظیمات چت‌بات و دستیار</h1><p>چت‌بات مشتریان هیچ ابزار مدیریتی ندارد و فقط از پایگاه دانش عمومی و جدول تعرفه فعال پاسخ می‌دهد.</p></div></div>
    @include('admin.ai._nav')

    @unless($serverEnabled)
        <div class="toast dgr static"><x-icon name="alert"/><span>چت‌بات در تنظیمات سرور خاموش است (AI_CHATBOT_ENABLED=false)؛ تا روشن شدن آن، دکمه شناور در سایت نمایش داده نمی‌شود.</span></div>
    @endunless

    <form method="POST" action="{{ route('admin.ai.chatbot.update') }}">
        @csrf @method('PUT')
        <div class="ai-two">
            <div class="card"><div class="card-h"><b>چت‌بات مشتریان</b></div><div class="card-b form-grid">
                <x-select name="chatbot_enabled" label="وضعیت" :options="['1' => 'فعال', '0' => 'غیرفعال']" :selected="$values['chatbot.enabled'] ? '1' : '0'" no-placeholder/>
                <x-select name="chatbot_model" label="مدل" :options="$models" :selected="$values['chatbot.model']" placeholder="مدل پیش‌فرض Provider"/>
                <x-input name="chatbot_title" label="عنوان پنجره" :value="$values['chatbot.title']" required/>
                <x-textarea name="chatbot_welcome" label="پیام خوشامد" :value="$values['chatbot.welcome']" rows="2" required/>
                <x-textarea name="chatbot_fallback_message" label="پاسخ در نبود اطلاعات کافی" :value="$values['chatbot.fallback_message']" rows="2" required/>
                <x-textarea name="chatbot_consent_text" label="متن رضایت ثبت اطلاعات تماس" :value="$values['chatbot.consent_text']" rows="2" required/>
                <x-textarea name="chatbot_extra_instructions" label="دستورالعمل تکمیلی (لحن، محدوده)" :value="$values['chatbot.extra_instructions']" rows="3" hint="قوانین ایمنی پایه (عدم ارائه قیمت/تعهد ساختگی، عدم افشای داده) قابل حذف نیستند."/>
                <div class="grid-form">
                    <x-input name="chatbot_session_message_limit" type="number" label="سقف پیام هر گفتگو" :value="$values['chatbot.session_message_limit']" min="5" max="200" required/>
                    <x-input name="chatbot_daily_ip_limit" type="number" label="سقف پیام روزانه هر IP" :value="$values['chatbot.daily_ip_limit']" min="10" max="5000" required/>
                    <x-select name="chatbot_show_prices" label="اعلام قیمت" :options="['1' => 'از جدول تعرفه فعال', '0' => 'اعلام نشود — ارجاع به کارشناس']" :selected="$values['chatbot.show_prices'] ? '1' : '0'" no-placeholder/>
                </div>
            </div></div>
            <div class="card"><div class="card-h"><b>دستیار مدیریتی و پایگاه دانش</b></div><div class="card-b form-grid">
                <x-select name="assistant_enabled" label="دستیار مدیریتی داخل پنل" :options="['1' => 'فعال', '0' => 'غیرفعال']" :selected="$values['assistant.enabled'] ? '1' : '0'" no-placeholder/>
                <x-select name="assistant_model" label="مدل دستیار" :options="$models" :selected="$values['assistant.model']" placeholder="مدل پیش‌فرض Provider"/>
                <x-select name="knowledge_embedding_model" label="مدل Embedding پایگاه دانش" :options="$models" :selected="$values['knowledge.embedding_model']" placeholder="بدون Embedding — جست‌وجوی کلیدواژه‌ای"/>
                <p class="hint">پس از تغییر مدل Embedding، اسناد را دوباره پردازش کنید؛ بردارهای مدل قدیم نادیده گرفته می‌شوند. فهرست مدل‌ها از «Provider و مدل‌ها» همگام‌سازی می‌شود.</p>
            </div></div>
        </div>
        <div class="form-actions" style="margin-bottom:20px"><button class="btn btn-gold" type="submit">ذخیره تنظیمات</button></div>
    </form>

    <div class="card">
        <div class="card-h"><b>آخرین درخواست‌های ثبت‌شده از چت‌بات</b></div>
        <table class="tbl">
            <thead><tr><th>زمان</th><th>نوع</th><th>سرنخ</th><th>محصول</th><th>رضایت</th><th>خلاصه</th></tr></thead>
            <tbody>
            @forelse($leads as $l)
                <tr><td>{{ j_date($l->created_at, 'Y/m/d H:i') }}</td><td>{{ \App\AI\Chatbot\ChatbotLeadService::KINDS[$l->kind] ?? $l->kind }}</td>
                    <td>@if($l->lead)<a href="{{ route('admin.leads.show', $l->lead) }}">{{ $l->lead->code }} — {{ $l->lead->full_name }}</a>@else — @endif</td>
                    <td>{{ $l->product?->name ?? '—' }}</td><td>{{ $l->consent_at ? j_date($l->consent_at, 'Y/m/d H:i') : '—' }}</td><td class="muted">{{ Str::limit($l->summary, 80) }}</td></tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">هنوز درخواستی از چت‌بات ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection

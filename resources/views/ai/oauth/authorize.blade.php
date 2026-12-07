@extends('layouts.auth')
@section('title', 'اجازه دسترسی به دستیار هوش مصنوعی')

@section('content')
    <h2 class="auth-title">اجازه دسترسی</h2>

    <p style="line-height:2;margin-bottom:12px">
        برنامه <strong>«{{ $connection->name }}»</strong> درخواست دارد با حساب
        <strong>{{ $user->fullname }}</strong> به ابزارهای مجاز سامانه دسترسی داشته باشد.
    </p>

    <ul style="line-height:2;margin:0 0 14px;padding-right:18px;font-size:.92rem">
        <li>سطح دسترسی این اتصال: <strong>{{ $connection->allowsWrite() ? 'خواندن و نوشتن (با تأیید برای عملیات حساس)' : 'فقط خواندنی' }}</strong></li>
        <li>همه درخواست‌ها با <strong>مجوزهای نقش شما</strong> محدود می‌شوند؛ دسترسی بیشتر از نقش شما ممکن نیست.</li>
        <li>عملیات حساس (حذف، تغییر قیمت، انتشار، پاسخ به مشتری) فقط پس از تأیید صریح در پنل اجرا می‌شود.</li>
        @if(in_array('offline_access', $scopes, true))
            <li>اتصال تا زمان لغو از پنل یا انقضا حفظ می‌شود (Refresh Token).</li>
        @endif
        <li>نشانی منبع: <code dir="ltr" style="font-size:.8rem">{{ $resource }}</code></li>
    </ul>

    <form method="POST" action="{{ route('ai.oauth.approve') }}" class="auth-form">
        @csrf
        <input type="hidden" name="response_type" value="code">
        <input type="hidden" name="code_challenge_method" value="S256">
        <input type="hidden" name="client_id" value="{{ $params['client_id'] }}">
        <input type="hidden" name="redirect_uri" value="{{ $params['redirect_uri'] }}">
        <input type="hidden" name="code_challenge" value="{{ $params['code_challenge'] }}">
        <input type="hidden" name="scope" value="{{ $params['scope'] }}">
        <input type="hidden" name="resource" value="{{ $params['resource'] }}">
        @if($params['state'] !== null)
            <input type="hidden" name="state" value="{{ $params['state'] }}">
        @endif

        <div style="display:flex;gap:10px">
            <button type="submit" name="decision" value="approve" class="btn btn-gold w-full">اجازه می‌دهم</button>
            <button type="submit" name="decision" value="deny" class="btn btn-sec w-full">رد درخواست</button>
        </div>
    </form>

    <p style="font-size:.8rem;margin-top:14px;opacity:.75;line-height:1.9">
        پس از اتصال، می‌توانید هر زمان از مسیر «هوش مصنوعی ← اتصال‌ها و ChatGPT» دسترسی را لغو کنید.
    </p>
@endsection

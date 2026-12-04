@extends('layouts.admin')
@section('title', 'لینک‌های معرف من')

@section('content')
    <div class="page-h">
        <div><h1>لینک و کد معرف اختصاصی</h1>
            <p>کد شما: <code class="act" dir="ltr">{{ $marketer->code }}</code>
                · وضعیت: <span class="bdg2 {{ $marketer->status->color() }}">{{ $marketer->status->label() }}</span></p>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="eye"/></div><h3>بازدید لینک</h3><div class="v">{{ to_fa($visitCount) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="target"/></div><h3>سفارش منتسب‌شده</h3><div class="v">{{ to_fa($attributedCount) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="check"/></div><h3>انتساب قطعی (پرداخت‌دار)</h3><div class="v">{{ to_fa($confirmedCount) }}</div></div>
    </div>

    <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:16px;align-items:start">
        <div class="card">
            <div class="card-h"><b>لینک معرف شما</b></div>
            <div class="card-b">
                <p class="muted">این لینک را برای مشتریان ارسال کنید؛ هر سفارشِ ثبت‌شده از طریق لینک (تا {{ to_fa(setting('attribution_window_days', 30)) }} روز پس از کلیک) به شما تعلق می‌گیرد.</p>
                <div class="filters card-b" style="border:1px solid var(--bd);border-radius:11px;margin-top:10px">
                    <input type="text" id="ref-url" value="{{ $refUrl }}" dir="ltr" readonly style="flex:1">
                    <button type="button" class="btn btn-gold" onclick="navigator.clipboard.writeText(document.getElementById('ref-url').value); this.textContent='کپی شد ✓'">کپی لینک</button>
                </div>
                <p class="muted" style="margin-top:10px">لینک کوتاه با QR یکسان است و روی هر صفحه‌ای از سایت (مثلاً فرم سفارش محصول) هم کار می‌کند:</p>
                <code class="act" dir="ltr" style="font-size:12px;padding:6px 12px;display:inline-block">{{ $refUrl }}</code>

                @if($marketer->status->value === 'pending')
                    <div class="follow-box" style="margin-top:16px">
                        <b>حساب شما در انتظار تأیید مدیر بازاریابی است.</b>
                        <p>لینک شما پس از فعال‌سازی توسط مدیر برای محاسبه پورسانت معتبر می‌شود؛ اما همین حالا می‌توانید آن را منتشر کنید.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="card" style="text-align:center">
            <div class="card-h"><b>QR کد معرف</b></div>
            <div class="card-b" style="display:flex;flex-direction:column;gap:12px;align-items:center">
                <div style="background:#fff;padding:14px;border-radius:14px;border:1px solid var(--bd-gold);box-shadow:var(--glow);display:inline-block">
                    {!! $qrSvg !!}
                </div>
                <p class="muted">مناسب چاپ روی کارت ویزیت، بنر و پوستر فروشگاه</p>
            </div>
        </div>
    </div>
@endsection

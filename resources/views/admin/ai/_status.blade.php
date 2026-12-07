@php
    $map = [
        'success' => ['ok', 'موفق'], 'ok' => ['ok', 'موفق'], 'active' => ['ok', 'فعال'], 'ready' => ['ok', 'آماده'], 'executed' => ['ok', 'اجرا شد'],
        'approved' => ['ok', 'تأیید شد'], 'pending' => ['warn', 'در انتظار'], 'pending_approval' => ['warn', 'در انتظار تأیید'], 'executing' => ['new', 'در حال اجرا'],
        'processing' => ['new', 'در حال پردازش'], 'error' => ['dgr', 'خطا'], 'failed' => ['dgr', 'ناموفق'], 'denied' => ['dgr', 'رد دسترسی'],
        'validation_error' => ['warn', 'ورودی نامعتبر'], 'not_found' => ['warn', 'یافت نشد'], 'rate_limited' => ['warn', 'محدودیت نرخ'],
        'rejected' => ['dgr', 'رد شد'], 'expired' => ['gld', 'منقضی'], 'disabled' => ['gld', 'غیرفعال'], 'closed' => ['gld', 'بسته'],
        'handoff' => ['new', 'ارجاع به کارشناس'], 'handed_off' => ['new', 'ارجاع به کارشناس'], 'archived' => ['gld', 'بایگانی'],
    ];
    [$c, $l] = $map[$s] ?? ['gld', $s];
@endphp
<span class="bdg2 {{ $c }}">{{ $l }}</span>

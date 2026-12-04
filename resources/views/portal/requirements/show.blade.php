@extends('layouts.portal')
@section('title', 'نیازمندی '.$requirement->code)

@section('content')
    <div class="page-h">
        <div><h1>نیازمندی <code class="act">{{ $requirement->code }}</code></h1><p>{{ $requirement->title }}</p></div>
        <span class="bdg2 {{ $requirement->status->color() }}" style="font-size:13px;padding:8px 16px">{{ $requirement->status->label() }}</span>
    </div>

    <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:16px;align-items:start">
        <div style="display:flex;flex-direction:column;gap:16px">
            <div class="card">
                <div class="card-h"><b>توصیف نیازمندی</b></div>
                <div class="card-b" style="line-height:2">{!! nl2br(e($requirement->description)) !!}</div>
            </div>

            <div class="card">
                <div class="card-h"><b>گردش کار</b></div>
                <div class="card-b">
                    <div class="hist">
                        @foreach($requirement->histories as $h)
                            <div class="hist-item">
                                <b>{{ ['submitted' => 'ثبت‌شده', 'reviewing' => 'در بررسی', 'analyzed' => 'تحلیل‌شده', 'estimated' => 'برآورد‌شده', 'customer_approved' => 'تأیید مشتری', 'assigned' => 'تخصیص‌یافته', 'in_progress' => 'در حال اجرا', 'testing' => 'در تست', 'delivered' => 'تحویل‌شده', 'rejected' => 'رد‌شده'][$h->to_status] ?? $h->to_status }}</b>
                                @if($h->note)<span class="muted"> — {{ $h->note }}</span>@endif
                                <div class="muted" style="font-size:11px">{{ $h->user?->fullname ? $h->user->fullname.' · ' : '' }}{{ j_datetime($h->created_at) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
            @if($requirement->estimate_amount)
                <div class="card">
                    <div class="card-h"><b>برآورد رسمی</b></div>
                    <div class="card-b" style="font-size:13px;display:flex;flex-direction:column;gap:7px">
                        <div>ساعت کار: <b>{{ to_fa(rtrim(rtrim((string) $requirement->estimate_hours, '0'), '.')) }}</b></div>
                        <div>هزینه برآوردی: <b style="color:var(--gold-800)">{{ money_fa($requirement->estimate_amount) }}</b></div>
                        <div class="muted">تاریخ مورد انتظار شما: {{ $requirement->expected_at ? j_date($requirement->expected_at) : '—' }}</div>
                    </div>
                </div>
            @endif

            @if($canApprove)
                <div class="card">
                    <div class="card-h"><b>اقدام شما</b></div>
                    <div class="card-b">
                        <p class="muted">برآورد بالا را تأیید می‌کنید؟ پس از تأیید، اجرا آغاز می‌شود و مبلغ برآورد مبنای نهایی خواهد بود.</p>
                        <form method="POST" action="{{ route('portal.requirements.approve', $requirement) }}" class="confirm-form" data-confirm="تأیید برآورد و شروع اجرا؟">
                            @csrf
                            <button type="submit" class="btn btn-gold w-full">تأیید برآورد</button>
                        </form>
                    </div>
                </div>
            @endif

            @if($requirement->status === \App\Enums\RequirementStatus::Rejected)
                <div class="card"><div class="card-b">
                    <span class="bdg2 dgr">رد‌شده</span>
                    <p class="muted" style="margin-top:8px">دلیل: {{ $requirement->rejection_reason }}</p>
                </div></div>
            @endif
        </div>
    </div>
@endsection

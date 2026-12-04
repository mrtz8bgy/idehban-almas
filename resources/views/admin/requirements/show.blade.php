@extends('layouts.admin')
@section('title', 'نیازمندی '.$requirement->code)

@section('content')
    <div class="page-h">
        <div><h1>نیازمندی <code class="act">{{ $requirement->code }}</code></h1>
            <p>{{ $requirement->title }} · مشتری: <b>{{ $requirement->customer?->display_name ?? '—' }}</b></p></div>
        <span class="bdg2 {{ $requirement->status->color() }}" style="font-size:13px;padding:8px 16px">{{ $requirement->status->label() }}</span>
    </div>

    <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:16px;align-items:start">
        <div style="display:flex;flex-direction:column;gap:16px">
            <div class="card">
                <div class="card-h"><b>توصیف</b></div>
                <div class="card-b" style="line-height:2">{!! nl2br(e($requirement->description)) !!}</div>
            </div>

            <div class="card">
                <div class="card-h"><b>گردش کار</b></div>
                <div class="card-b">
                    <div class="hist">
                        @foreach($requirement->histories as $h)
                            <div class="hist-item">
                                <b>{{ \App\Enums\RequirementStatus::tryFrom($h->to_status)?->label() ?? $h->to_status }}</b>
                                @if($h->note)<span class="muted"> — {{ $h->note }}</span>@endif
                                <div class="muted" style="font-size:11px">{{ $h->user?->fullname ?? 'سیستم' }} · {{ j_datetime($h->created_at) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
            @if($requirement->estimate_amount)
                <div class="card">
                    <div class="card-h"><b>برآورد ثبت‌شده</b></div>
                    <div class="card-b" style="font-size:13px">
                        <div>ساعت: <b>{{ to_fa(rtrim(rtrim((string) $requirement->estimate_hours, '0'), '.')) }}</b> · مبلغ: <b style="color:var(--gold-800)">{{ money_fa($requirement->estimate_amount) }}</b></div>
                        <div class="muted" style="margin-top:6px">برآورد تومان ورودی → ریال ذخیره شده</div>
                    </div>
                </div>
            @endif

            @if($nextStatuses->isNotEmpty() && $requirement->status !== \App\Enums\RequirementStatus::Delivered)
                <div class="card">
                    <div class="card-h"><b>تغییر وضعیت</b></div>
                    <div class="card-b">
                        <div class="acts" style="flex-wrap:wrap;gap:8px">
                            @foreach($nextStatuses as $st)
                                @if($st === \App\Enums\RequirementStatus::Rejected)
                                    <details><summary class="btn btn-sec" style="font-size:11.5px;padding:6px 12px">رد (با دلیل)</summary>
                                        <form method="POST" action="{{ route('admin.requirements.reject', $requirement) }}" class="form-grid" style="margin-top:8px">
                                            @csrf
                                            <div class="fg"><textarea name="reason" rows="2" placeholder="دلیل رد…" required></textarea></div>
                                            <div><button type="submit" class="btn btn-danger">ثبت رد</button></div>
                                        </form>
                                    </details>
                                @else
                                    <form method="POST" action="{{ route('admin.requirements.status', $requirement) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $st->value }}">
                                        <button type="submit" class="btn btn-sec" style="font-size:11.5px;padding:6px 12px">{{ $st->label() }}</button>
                                    </form>
                                @endif
                            @endforeach
                        </div>
                        <p class="muted" style="margin-top:10px;font-size:11.5px">تخصیص فقط پس از «تأیید مشتری» ممکن است.</p>
                    </div>
                </div>
            @endif

            @if($requirement->status === \App\Enums\RequirementStatus::Analyzed || $requirement->status === \App\Enums\RequirementStatus::Estimated)
                @can('requirement.requirement.estimate')
                    <div class="card">
                        <div class="card-h"><b>ثبت/ویرایش برآورد</b></div>
                        <div class="card-b">
                            <form method="POST" action="{{ route('admin.requirements.estimate', $requirement) }}" class="form-grid">
                                @csrf
                                <div class="fg"><label>ساعت کار</label><input type="text" name="estimate_hours" dir="ltr" value="{{ old('estimate_hours', $requirement->estimate_hours) }}" required></div>
                                <div class="fg"><label>مبلغ برآورد (تومان)</label><input type="text" name="estimate_amount" dir="ltr" value="{{ old('estimate_amount') }}" required></div>
                                <div class="fg"><input type="text" name="note" placeholder="یادداشت برآورد (اختیاری)"></div>
                                <div><button type="submit" class="btn btn-gold">ثبت برآورد</button></div>
                            </form>
                            <p class="muted" style="margin-top:8px;font-size:11.5px">پس از ثبت برآورد، مشتری از پنل خود تأیید می‌کند.</p>
                        </div>
                    </div>
                @endcan
            @endif
        </div>
    </div>
@endsection

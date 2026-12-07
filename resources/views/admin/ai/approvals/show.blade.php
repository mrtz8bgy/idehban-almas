@extends('layouts.admin')
@section('title', 'درخواست '.$approval->code)

@section('content')
    <div class="page-h">
        <div><h1>درخواست تأیید <code class="act" dir="ltr">{{ $approval->code }}</code> @include('admin.ai._status', ['s' => $approval->status])</h1><p>{{ $tool?->title ?? $approval->tool_name }}</p></div>
        <a href="{{ route('admin.ai.approvals.index') }}" class="btn btn-sec">بازگشت</a>
    </div>
    @include('admin.ai._nav')

    <div class="ai-two">
        <div class="card"><div class="card-h"><b>جزئیات عملیات پیشنهادی</b></div><div class="card-b">
            <dl class="ai-kv">
                <dt>خلاصه</dt><dd><b>{{ $approval->summary }}</b></dd>
                <dt>ابزار</dt><dd dir="ltr" style="text-align:right">{{ $approval->tool_name }} @if($tool?->destructive)<span class="bdg2 dgr">مخرب</span>@endif</dd>
                <dt>درخواست‌کننده</dt><dd>{{ $approval->requester?->fullname }} — کانال {{ $approval->channel }} @if($approval->connection)({{ $approval->connection->name }})@endif</dd>
                <dt>زمان درخواست</dt><dd>{{ j_date($approval->created_at, 'Y/m/d H:i') }}</dd>
                <dt>انقضا</dt><dd>{{ j_date($approval->expires_at, 'Y/m/d H:i') }}</dd>
                @if($approval->decided_at)<dt>تصمیم</dt><dd>{{ $approval->decider?->fullname }} — {{ j_date($approval->decided_at, 'Y/m/d H:i') }} @if($approval->decision_note)<small class="muted block">{{ $approval->decision_note }}</small>@endif</dd>@endif
                @if($approval->executed_at)<dt>زمان اجرا</dt><dd>{{ j_date($approval->executed_at, 'Y/m/d H:i') }}</dd>@endif
                @if($approval->error_message)<dt>خطا</dt><dd class="muted">{{ $approval->error_message }}</dd>@endif
            </dl>
            <p class="muted mt">ورودی دقیق عملیات:</p>
            <pre class="ai-pre">{{ json_encode($approval->arguments, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
            @if($approval->result)<p class="muted mt">نتیجه:</p><pre class="ai-pre">{{ json_encode($approval->result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>@endif
        </div></div>

        <div class="card"><div class="card-h"><b>تصمیم</b></div><div class="card-b">
            @if($approval->status === 'pending' && $approval->expires_at->isFuture())
                @can('ai.approval.approve')
                    <form method="POST" action="{{ route('admin.ai.approvals.approve', $approval) }}" class="form-grid" data-confirm="این عملیات واقعاً اجرا می‌شود. ادامه؟">
                        @csrf
                        <label class="chk"><input type="checkbox" name="confirm" value="1" required> جزئیات و ورودی عملیات را بررسی کردم و اجرای آن را تأیید می‌کنم.</label>
                        @error('confirm')<div class="err">{{ $message }}</div>@enderror
                        <x-textarea name="note" label="یادداشت (اختیاری)" rows="2"/>
                        <p class="hint">اجرا با مجوزهای درخواست‌کننده و پس از بررسی مجدد دسترسی انجام می‌شود؛ اگر داده در این فاصله تغییر کرده باشد، ابزار ممکن است خطا دهد.</p>
                        <div class="form-actions"><button class="btn btn-gold" type="submit">تأیید و اجرا</button></div>
                    </form>
                    <form method="POST" action="{{ route('admin.ai.approvals.reject', $approval) }}" class="form-grid mt">
                        @csrf
                        <input type="text" name="note" placeholder="دلیل رد (اختیاری)" style="border:1px solid var(--bd);border-radius:9px;padding:8px 12px;background:var(--panel-2);color:var(--t900)">
                        <div class="form-actions"><button class="btn btn-danger" type="submit">رد درخواست</button></div>
                    </form>
                @else
                    <p class="muted">برای تأیید یا رد، مجوز ai.approval.approve لازم است.</p>
                @endcan
            @else
                <p class="muted">این درخواست دیگر قابل تصمیم‌گیری نیست.</p>
            @endif
        </div></div>
    </div>
@endsection

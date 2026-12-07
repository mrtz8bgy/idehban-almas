@extends('layouts.admin')
@section('title', $def->title)

@section('content')
    <div class="page-h">
        <div><h1>{{ $def->title }} <code class="act" dir="ltr">{{ $def->name }}</code></h1><p>{{ $group }} — نسخه {{ $def->version }}</p></div>
        <a href="{{ route('admin.ai.tools.index') }}" class="btn btn-sec">بازگشت</a>
    </div>
    @include('admin.ai._nav')

    <div class="ai-two">
        <div class="card"><div class="card-h"><b>مشخصات</b></div><div class="card-b">
            <dl class="ai-kv">
                <dt>توضیح برای مدل</dt><dd>{{ $setting?->description_override ?: $def->description }}</dd>
                <dt>نوع</dt><dd>{{ $def->readOnly ? 'فقط خواندنی' : ($def->sensitive ? 'نوشتن — حساس (همیشه نیازمند تأیید)' : 'نوشتن') }} @if($def->destructive)<span class="bdg2 dgr">مخرب</span>@endif</dd>
                <dt>مجوز(های) لازم</dt><dd @if($def->permissions()) dir="ltr" style="text-align:right" @endif>{{ implode(', ', $def->permissions()) ?: 'فقط دسترسی کانال (ai.mcp.access / ai.assistant.access)' }}</dd>
                <dt>نیاز به تأیید</dt><dd>{{ $approval ? 'بله' : 'خیر' }}</dd>
                <dt>وضعیت</dt><dd>@include('admin.ai._status', ['s' => $enabled ? 'active' : 'disabled'])</dd>
            </dl>
            <p class="muted mt">ورودی‌ها (JSON Schema):</p>
            <pre class="ai-pre">{{ json_encode(['type' => 'object', 'properties' => $def->properties() ?: new stdClass, 'required' => $def->required()], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        </div></div>

        <div>
            @can('ai.tool.manage')
                <div class="card" style="margin-bottom:14px"><div class="card-h"><b>تنظیمات</b></div><div class="card-b">
                    <form method="POST" action="{{ route('admin.ai.tools.update', $def->name) }}" class="form-grid">
                        @csrf @method('PUT')
                        <x-select name="is_enabled" label="وضعیت" :options="['1' => 'فعال', '0' => 'غیرفعال']" :selected="$enabled ? '1' : '0'" no-placeholder/>
                        @if(! $def->readOnly)
                            @if($def->sensitive)
                                <p class="hint">این ابزار حساس است و تأیید صریح انسانی برای آن قابل غیرفعال‌سازی نیست.</p>
                            @else
                                <x-select name="requires_approval" label="نیاز به تأیید مدیر پیش از اجرا" :options="['0' => 'خیر', '1' => 'بله']" :selected="$approval ? '1' : '0'" no-placeholder/>
                            @endif
                        @endif
                        <x-textarea name="description_override" label="توضیح سفارشی برای مدل (اختیاری)" :value="$setting?->description_override" rows="3" hint="توضیح بهتر باعث انتخاب درست‌تر ابزار توسط ChatGPT می‌شود."/>
                        <div class="form-actions"><button class="btn btn-gold" type="submit">ذخیره</button></div>
                    </form>
                </div></div>
                <div class="card"><div class="card-h"><b>اجرای آزمایشی (با مجوزهای شما)</b></div><div class="card-b">
                    <form method="POST" action="{{ route('admin.ai.tools.test', $def->name) }}" class="form-grid">
                        @csrf
                        <div class="fg"><label for="arguments">ورودی JSON</label><textarea id="arguments" name="arguments" rows="4" dir="ltr">{{ old('arguments', '{}') }}</textarea>
                            <div class="hint">اجرای واقعی است. ابزارهای نوشتنی که تأیید لازم دارند فقط درخواست تأیید می‌سازند.</div></div>
                        <div class="form-actions"><button class="btn btn-sec" type="submit">اجرا</button></div>
                    </form>
                    @if($testResult)<p class="muted mt">نتیجه:</p><pre class="ai-pre">{{ json_encode($testResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>@endif
                </div></div>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="card-h"><b>آخرین اجراها</b></div>
        <table class="tbl">
            <thead><tr><th>زمان</th><th>کانال</th><th>کاربر</th><th>اتصال</th><th>وضعیت</th><th>خلاصه</th><th>کد پیگیری</th></tr></thead>
            <tbody>
            @forelse($executions as $e)
                <tr><td>{{ j_date($e->created_at, 'Y/m/d H:i') }}</td><td>{{ $e->channel }}</td><td>{{ $e->user?->fullname }}</td><td>{{ $e->connection?->name ?? '—' }}</td><td>@include('admin.ai._status', ['s' => $e->status])</td><td class="muted">{{ Str::limit($e->result_summary ?: $e->error_message, 70) }}</td><td dir="ltr">{{ $e->trace_id }}</td></tr>
            @empty
                <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">اجرایی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection

@extends('layouts.admin')
@section('title', 'مکالمات')

@section('content')
    <div class="page-h"><div><h1>مکالمات</h1><p>گفتگوهای مشتریان با چت‌بات و مکالمات مدیران با دستیار، کاملاً جدا نگهداری می‌شوند</p></div></div>
    @include('admin.ai._nav')

    <div class="card">
        <div class="filters">
            <a href="{{ route('admin.ai.conversations.index', ['tab' => 'chatbot']) }}" class="btn {{ $tab === 'chatbot' ? 'btn-gold' : 'btn-sec' }}">چت‌بات مشتریان</a>
            <a href="{{ route('admin.ai.conversations.index', ['tab' => 'assistant']) }}" class="btn {{ $tab === 'assistant' ? 'btn-gold' : 'btn-sec' }}">دستیار مدیریتی</a>
        </div>
        @if($tab === 'chatbot')
            <table class="tbl">
                <thead><tr><th>شناسه</th><th>کاربر</th><th>پیام‌ها</th><th>سرنخ</th><th>پرچم امنیتی</th><th>آخرین پیام</th><th>وضعیت</th><th class="th-act"></th></tr></thead>
                <tbody>
                @forelse($sessions as $s)
                    <tr><td dir="ltr" style="text-align:right"><code class="act">{{ Str::limit($s->public_id, 10, '…') }}</code></td><td>{{ $s->user?->fullname ?? 'مهمان' }}</td><td>{{ to_fa($s->message_count) }}</td><td>{{ $s->lead?->code ?? '—' }}</td>
                        <td>@if($s->flagged_count)<span class="bdg2 dgr">{{ to_fa($s->flagged_count) }}</span>@else — @endif</td>
                        <td>{{ $s->last_message_at ? j_date($s->last_message_at, 'Y/m/d H:i') : '—' }}</td><td>@include('admin.ai._status', ['s' => $s->status])</td>
                        <td class="td-act"><a href="{{ route('admin.ai.conversations.chatbot', $s) }}" class="ict" title="مشاهده"><x-icon name="eye"/></a></td></tr>
                @empty
                    <tr><td colspan="8" class="muted" style="text-align:center;padding:20px">گفتگویی ثبت نشده است.</td></tr>
                @endforelse
                </tbody>
            </table>
        @else
            <table class="tbl">
                <thead><tr><th>عنوان</th><th>کاربر</th><th>پیام‌ها</th><th>مدل</th><th>آخرین پیام</th><th class="th-act"></th></tr></thead>
                <tbody>
                @forelse($conversations as $c)
                    <tr><td>{{ $c->title ?: 'بدون عنوان' }}</td><td>{{ $c->user?->fullname }}</td><td>{{ to_fa($c->messages_count) }}</td><td dir="ltr">{{ $c->model_name ?? '—' }}</td><td>{{ $c->last_message_at ? j_date($c->last_message_at, 'Y/m/d H:i') : '—' }}</td>
                        <td class="td-act"><a href="{{ route('admin.ai.conversations.show', $c) }}" class="ict" title="مشاهده"><x-icon name="eye"/></a></td></tr>
                @empty
                    <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">مکالمه‌ای ثبت نشده است.</td></tr>
                @endforelse
                </tbody>
            </table>
        @endif
    </div>
    {{ $tab === 'chatbot' ? $sessions->links() : $conversations->links() }}
@endsection

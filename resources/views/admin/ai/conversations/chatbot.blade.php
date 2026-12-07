@extends('layouts.admin')
@section('title', 'گفتگوی چت‌بات')

@section('content')
    <div class="page-h">
        <div><h1>گفتگوی چت‌بات @include('admin.ai._status', ['s' => $session->status])</h1><p>{{ $session->user?->fullname ?? 'مهمان' }} — شروع {{ j_date($session->created_at, 'Y/m/d H:i') }} — {{ to_fa($session->message_count) }} پیام</p></div>
        <div class="form-actions">
            @if($session->lead)<a href="{{ route('admin.leads.show', $session->lead) }}" class="btn btn-sec">سرنخ {{ $session->lead->code }}</a>@endif
            @can('ai.conversation.delete')<form method="POST" action="{{ route('admin.ai.conversations.chatbot.destroy', $session) }}" data-confirm="گفتگو حذف شود؟">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">حذف</button></form>@endcan
            <a href="{{ route('admin.ai.conversations.index') }}" class="btn btn-sec">بازگشت</a>
        </div>
    </div>
    @include('admin.ai._nav')
    <div class="card"><div class="card-b">
        @forelse($session->messages as $m)
            <div class="ai-msg {{ $m->role }}">
                <span class="meta">{{ $m->role === 'user' ? 'مشتری' : 'چت‌بات' }} — {{ j_date($m->created_at, 'H:i') }} @if($m->flagged)<span class="bdg2 dgr">تلاش برای دور زدن دستورها</span>@endif @if($m->error_code)<span class="bdg2 warn">{{ $m->error_code }}</span>@endif</span>{{ $m->content }}
                @if(! empty($m->sources))<span class="meta mt">منابع: {{ collect($m->sources)->pluck('title')->implode('، ') }}</span>@endif
            </div>
        @empty
            <p class="muted">پیامی وجود ندارد.</p>
        @endforelse
    </div></div>
@endsection

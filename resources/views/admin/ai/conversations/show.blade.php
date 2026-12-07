@extends('layouts.admin')
@section('title', 'مکالمه دستیار')

@section('content')
    <div class="page-h">
        <div><h1>{{ $conversation->title ?: 'مکالمه دستیار' }}</h1><p>{{ $conversation->user?->fullname }} — {{ j_date($conversation->created_at, 'Y/m/d H:i') }}</p></div>
        <div class="form-actions">
            @can('ai.conversation.delete')<form method="POST" action="{{ route('admin.ai.conversations.destroy', $conversation) }}" data-confirm="مکالمه حذف شود؟">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">حذف</button></form>@endcan
            <a href="{{ route('admin.ai.conversations.index', ['tab' => 'assistant']) }}" class="btn btn-sec">بازگشت</a>
        </div>
    </div>
    @include('admin.ai._nav')
    <div class="card"><div class="card-b">
        @foreach($conversation->messages as $m)
            @continue($m->role === 'assistant' && blank($m->content) && empty($m->tool_calls))
            <div class="ai-msg {{ $m->role }}">
                <span class="meta">{{ ['user' => 'مدیر', 'assistant' => 'دستیار', 'tool' => 'ابزار '.$m->tool_name][$m->role] ?? $m->role }} — {{ j_date($m->created_at, 'H:i') }} @if($m->tool_status) @include('admin.ai._status', ['s' => $m->tool_status]) @endif</span>@if($m->role === 'tool'){{ Str::limit($m->content, 600) }}@else{{ $m->content }}@endif
                @if($m->role === 'assistant' && ! empty($m->tool_calls))<span class="meta">فراخوانی: {{ collect($m->tool_calls)->pluck('function.name')->filter()->implode('، ') }}</span>@endif
            </div>
        @endforeach
    </div></div>
@endsection

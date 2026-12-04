@extends('layouts.admin')
@section('title', 'اعلان‌ها')

@section('content')
    <div class="page-h">
        <div><h1>اعلان‌ها</h1><p>{{ to_fa($unreadCount) }} اعلان خوانده‌نشده</p></div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button class="btn btn-sec">علامت‌گذاری همه به‌عنوان خوانده‌شده</button>
            </form>
        @endif
    </div>

    <div class="card">
        <div class="notif-list">
            @forelse($notifications as $notif)
                <div class="notif {{ $notif->unread() ? 'unread' : '' }}">
                    <x-icon name="bell"/>
                    <div class="notif-b">
                        <b>{{ $notif->data['title'] ?? 'اعلان' }}</b>
                        <p>{{ $notif->data['body'] ?? '' }}</p>
                        <small>{{ j_datetime($notif->created_at) }}</small>
                    </div>
                    @if($notif->unread())
                        <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                            @csrf
                            <button class="ict ok" title="خوانده شد"><x-icon name="check"/></button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="empty"><x-icon name="bell"/><p>اعلانی ندارید.</p></div>
            @endforelse
        </div>
        {{ $notifications->links('vendor.pagination.default') }}
    </div>
@endsection

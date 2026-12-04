@extends('layouts.admin')
@section('title', 'یادآورها')

@section('content')
    <div class="page-h">
        <div><h1>یادآورها</h1><p>یادآورهای شخصی شما — سررسیدشده‌ها اعلان می‌گیرند</p></div>
        @can('crm.reminder.create')
            <a href="{{ route('admin.reminders.create') }}" class="btn btn-gold"><x-icon name="plus"/> یادآور جدید</a>
        @endcan
    </div>

    <div class="card">
        <div class="notif-list">
            @forelse($reminders as $r)
                <div class="notif {{ $r->status->value === 'pending' && $r->due_at->isPast() ? 'unread' : '' }}">
                    <x-icon name="clock"/>
                    <div class="notif-b">
                        <b>{{ $r->title }}</b>
                        @if($r->body)<p>{{ $r->body }}</p>@endif
                        <small>سررسید: {{ j_datetime($r->due_at) }}
                            @if($r->remindable_type === \App\Models\Customer::class && $r->remindable)
                                · <a href="{{ route('admin.customers.show', $r->remindable) }}">پرونده {{ $r->remindable->code }}</a>
                            @elseif($r->remindable_type === \App\Models\Lead::class && $r->remindable)
                                · <a href="{{ route('admin.leads.show', $r->remindable) }}">سرنخ {{ $r->remindable->code }}</a>
                            @endif
                        </small>
                    </div>
                    <x-badge color="{{ $r->status->color() }}">{{ $r->status->label() }}</x-badge>
                    @if($r->status->value === 'pending')
                        <div class="acts">
                            <form action="{{ route('admin.reminders.done', $r) }}" method="POST">
                                @csrf
                                <button class="ict ok" title="انجام شد"><x-icon name="check"/></button>
                            </form>
                            <form action="{{ route('admin.reminders.cancel', $r) }}" method="POST" data-confirm="لغو این یادآور؟">
                                @csrf
                                <button class="ict warn" title="لغو"><x-icon name="x"/></button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="empty"><x-icon name="clock"/><p>یادآوری ثبت نشده است.</p></div>
            @endforelse
        </div>
        {{ $reminders->links('vendor.pagination.default') }}
    </div>
@endsection

@extends('layouts.admin')
@section('title', 'مجوزها')

@section('content')
    <div class="page-h">
        <div><h1>مجوزها</h1><p>مجموع {{ to_fa($total) }} مجوز تعریف‌شده — اتصال مجوز به نقش از صفحه نقش‌ها انجام می‌شود</p></div>
    </div>

    <div class="perm-groups">
        @foreach($grouped as $moduleKey => $group)
            <details class="perm-group" open>
                <summary>
                    {{ $group['title'] }}
                    <small class="muted">({{ to_fa(count($group['permissions'])) }} مجوز)</small>
                </summary>
                <div class="perm-list plain">
                    @foreach($group['permissions'] as $perm)
                        <div class="perm-row">
                            <span>{{ $perm['entity_title'] }} — {{ $perm['action_title'] }}</span>
                            <code class="act">{{ $perm['name'] }}</code>
                            <span class="muted">{{ to_fa($perm['roles_count']) }} نقش</span>
                        </div>
                    @endforeach
                </div>
            </details>
        @endforeach
    </div>
@endsection

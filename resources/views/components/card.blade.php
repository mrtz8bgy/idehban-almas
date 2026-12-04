@props(['title' => null, 'actions' => null])

<div class="card">
    @if($title)
        <div class="card-h">
            <b>{{ $title }}</b>
            @if($actions)<div class="card-actions">{{ $actions }}</div>@endif
        </div>
    @endif
    <div class="card-b">{{ $slot }}</div>
</div>

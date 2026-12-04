@props(['title', 'value', 'icon' => null, 'route' => null, 'trend' => null, 'trendDir' => null])

<div class="kpi">
    @if($icon)<div class="ic"><x-icon name="{{ $icon }}"/></div>@endif
    <h3>{{ $title }}</h3>
    <div class="v">{{ $value }}</div>
    @if($trend)
        <span class="tr {{ $trendDir === 'down' ? 'down' : 'up' }}">{{ $trendDir === 'down' ? '▼' : '▲' }} {{ $trend }}</span>
    @endif
</div>

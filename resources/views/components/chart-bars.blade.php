@props([
    'data' => [],        // [['label' => '…', 'value' => n], …]
    'legend' => null,    // متن راهنما
    'suffix' => '',
])
@php
    $max = max(1, collect($data)->max(fn ($d) => (int) $d['value']));
@endphp
<div class="chart-wrap">
    <div class="chart">
        @forelse($data as $d)
            @php $h = max(2, round(((int) $d['value']) / $max * 100)); @endphp
            <div class="chart-col" title="{{ $d['label'] }}: {{ to_fa($d['value']) }}{{ $suffix }}">
                <span class="v">{{ to_fa($d['value']) }}</span>
                <div class="chart-bar" style="height:{{ $h }}%"></div>
                <span class="l">{{ $d['label'] }}</span>
            </div>
        @empty
            <div class="chart-empty w-full">داده‌ای برای نمایش وجود ندارد.</div>
        @endforelse
    </div>
    @if($legend)
        <div class="chart-legend"><span><i style="background:var(--gold-grad)"></i>{{ $legend }}</span></div>
    @endif
</div>

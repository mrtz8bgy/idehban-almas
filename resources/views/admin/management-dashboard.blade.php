@extends('layouts.admin')
@section('title', 'داشبورد مدیریتی')

@section('content')
    <div class="page-h">
        <div><h1>داشبورد مدیریتی</h1>
            <p>{{ $isCeo ? 'نمای مدیر کل — همه خوشه‌ها' : 'خوشه‌های مجاز شما — داده بر پایه دسترسی' }}</p></div>
    </div>

    @forelse($sections as $key => $section)
        <div class="card">
            <div class="card-h"><b><x-icon name="{{ ['sales' => 'cart', 'marketing' => 'network', 'support' => 'life', 'tech' => 'briefcase', 'finance' => 'wallet'][$key] ?? 'dashboard' }}"/> خوشه {{ $section['title'] }}</b></div>
            <div class="kpis">
                @foreach($section['tiles'] as $tile)
                    <div class="kpi">
                        <h3>{{ $tile['label'] }}</h3>
                        <div class="v">{{ $tile['money'] ?? false ? money_fa($tile['value']) : to_fa($tile['value']) }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="card"><p class="muted" style="text-align:center;padding:24px">بخشی برای نقش شما تعریف نشده است.</p></div>
    @endforelse
@endsection

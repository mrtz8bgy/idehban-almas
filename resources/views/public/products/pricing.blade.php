@extends('layouts.public')
@section('title', 'تعرفه‌ها')

@section('content')
    <div class="page-hero">
        <div class="pub-container">
            <h1>تعرفه‌های <span class="gold">رسمی</span></h1>
            <p>قیمت‌های جاری و معتبر — بدون هزینه پنهان</p>
        </div>
    </div>

    <section class="section">
        <div class="pub-container">
            @forelse($rows as $row)
                <div style="margin-bottom:26px">
                    <h2 style="font-size:17px;font-weight:800;margin-bottom:12px;display:flex;align-items:center;gap:8px">
                        <x-icon name="diamond"/> {{ $row->product->name }}
                    </h2>
                    <table class="price-table">
                        <thead><tr><th>پلن / شرح</th><th>تصویر</th><th>مبلغ</th><th></th></tr></thead>
                        <tbody>
                            @if($row->plans->isNotEmpty())
                                @foreach($row->plans as $r)
                                    <tr>
                                        <td><b>{{ $r->plan->title }}</b>@if($r->plan->description)<small class="pub-muted block">{{ $r->plan->description }}</small>@endif</td>
                                        <td>@if($r->price?->image_path)<img src="{{ asset($r->price->image_path) }}" alt="{{ $r->plan->title }}" loading="lazy" style="width:64px;height:48px;object-fit:cover;border-radius:8px">@else — @endif</td>
                                        <td class="amount">{{ $r->amount ? money_fa($r->amount) : 'استعلام قیمت' }}</td>
                                        <td><a href="{{ route('public.order.show', $row->product->slug) }}" class="pub-btn pub-btn-sec">سفارش</a></td>
                                    </tr>
                                @endforeach
                            @elseif($row->basePrice)
                                <tr>
                                    <td><b>قیمت پایه</b></td>
                                    <td>@if($row->baseTariff?->image_path)<img src="{{ asset($row->baseTariff->image_path) }}" alt="تعرفه پایه {{ $row->product->name }}" loading="lazy" style="width:64px;height:48px;object-fit:cover;border-radius:8px">@else — @endif</td>
                                    <td class="amount">{{ money_fa($row->basePrice) }}</td>
                                    <td><a href="{{ route('public.order.show', $row->product->slug) }}" class="pub-btn pub-btn-sec">سفارش</a></td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            @empty
                <div class="success-box"><p>تعرفه‌ای برای نمایش وجود ندارد.</p></div>
            @endforelse
            <p class="price-note">* قیمت‌ها به تومان و بر اساس تعرفه فعال جاری است. قیمت نهایی پس از بررسی نیازها در پیش‌فاکتور رسمی اعلام می‌شود. امکان پرداخت اقساطی طبق قرارداد وجود دارد.</p>
        </div>
    </section>
@endsection

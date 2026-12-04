@extends('layouts.public')
@section('title', $product->name)

@section('content')
    <div class="page-hero">
        <div class="pub-container">
            <h1>{{ $product->name }}</h1>
            <p>{{ $product->summary }}</p>
        </div>
    </div>

    <section class="section">
        <div class="pub-container detail-grid">
            <div class="detail-card">
                @if($product->image_path)
                    <img class="detail-img" src="{{ asset($product->image_path) }}" alt="{{ $product->name }}" loading="lazy">
                @endif
                <h2>معرفی محصول</h2>
                <p>{!! nl2br(e($product->description ?? $product->summary)) !!}</p>

                @if($product->features->isNotEmpty())
                    <h2 style="margin-top:22px;font-size:16px">امکانات کلیدی</h2>
                    <ul class="feat-list">
                        @foreach($product->features as $f)
                            <li>{{ $f->title }}</li>
                        @endforeach
                    </ul>
                @endif

                @if($product->execution_time_note)
                    <div class="meta-line"><x-icon name="clock"/> زمان اجرا: {{ $product->execution_time_note }}</div>
                @endif
                @if($product->support_terms)
                    <div class="meta-line"><x-icon name="life"/> پشتیبانی: {{ $product->support_terms }}</div>
                @endif
            </div>

            <div class="order-box">
                <h3>تعرفه و ثبت سفارش</h3>
                @if($basePrice)
                    @if($basePrice->image_path)
                        <img src="{{ asset($basePrice->image_path) }}" alt="تصویر تعرفه پایه {{ $product->name }}" loading="lazy" style="width:100%;max-height:180px;object-fit:cover;border-radius:12px;margin-bottom:12px">
                    @endif
                    <div class="order-price">
                        {{ money_fa($basePrice->amount) }}
                        <small>شروع قیمت پایه — تعرفه نهایی بر اساس پلن انتخابی</small>
                    </div>
                @endif
                <div style="display:flex;flex-direction:column;gap:10px;margin-top:14px">
                    <a href="{{ route('public.order.show', $product->slug) }}@if(session('referral_code'))?ref={{ session('referral_code') }}@endif" class="pub-btn pub-btn-gold w-full">ثبت سفارش این محصول</a>
                    <a href="{{ route('public.pricing') }}" class="pub-btn w-full" style="background:rgba(255,255,255,.08);color:#fff;border:1px solid rgba(255,255,255,.2)">مشاهده همه تعرفه‌ها</a>
                </div>
                @if($plans->isNotEmpty())
                    <div style="margin-top:18px;border-top:1px solid rgba(255,255,255,.15);padding-top:14px">
                        @foreach($plans as $row)
                            <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:12.5px">
                                <span style="color:#c9c7bf">
                                    @if($row->price?->image_path)
                                        <img src="{{ asset($row->price->image_path) }}" alt="{{ $row->plan->title }}" loading="lazy" style="width:40px;height:40px;object-fit:cover;border-radius:8px;vertical-align:middle;margin-left:6px">
                                    @endif
                                    {{ $row->plan->title }}
                                </span>
                                <b style="color:var(--gold)">{{ $row->amount ? money_fa($row->amount, false) : 'استعلام' }}</b>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection

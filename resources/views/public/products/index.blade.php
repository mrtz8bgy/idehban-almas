@extends('layouts.public')
@section('title', 'محصولات')

@section('content')
    <div class="page-hero">
        <div class="pub-container">
            <h1>محصولات و راهکارهای <span class="gold">ایده‌بان الماس</span></h1>
            <p>راه‌حل‌های حرفه‌ای دیجیتال — با قیمت شفاف و قرارداد رسمی</p>
        </div>
    </div>

    <section class="section">
        <div class="pub-container">
            <div class="prod-grid">
                @forelse($products as $product)
                        <div class="prod-card">
                            <div class="prod-ico">@if($product->image_path)<img src="{{ asset($product->image_path) }}" alt="{{ $product->name }}" loading="lazy">@else<x-icon name="diamond"/>@endif</div>
                        <h3>{{ $product->name }}</h3>
                        <p>{{ $product->summary }}</p>
                        <div class="prod-price">
                            <div>
                                <b>{{ $product->min_price ? 'از '.money_fa($product->min_price, false) : 'استعلام قیمت' }}</b>
                                <span style="display:block">@if($product->min_price) تومان @endif</span>
                            </div>
                            <a href="{{ route('public.products.show', $product->slug) }}" class="pub-btn pub-btn-gold">جزئیات و سفارش</a>
                        </div>
                    </div>
                @empty
                    <div class="success-box"><p>به‌زودی محصولات جدید منتشر می‌شود.</p></div>
                @endforelse
            </div>
        </div>
    </section>
@endsection

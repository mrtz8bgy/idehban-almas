@extends('layouts.public')
@section('title', 'ثبت سفارش — '.$product->name)

@section('content')
    <div class="page-hero">
        <div class="pub-container">
            <h1>ثبت سفارش: <span class="gold">{{ $product->name }}</span></h1>
            <p>فرم را تکمیل کنید؛ کارشناسان ما برای نهایی‌سازی جزئیات با شما تماس می‌گیرند.</p>
        </div>
    </div>

    <section class="section">
        <div class="pub-container detail-grid">
            <form method="POST" action="{{ route('public.order.store', $product->slug) }}" class="pub-form pub-form-wide">
                @csrf
                <input type="hidden" name="ref" value="{{ $ref }}">
                <div class="form-row">
                    <div class="fg">
                        <label for="full_name">نام و نام خانوادگی <span class="req">*</span></label>
                        <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" required>
                        @error('full_name')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="fg">
                        <label for="mobile">شماره موبایل <span class="req">*</span></label>
                        <input type="text" id="mobile" name="mobile" value="{{ old('mobile') }}" dir="ltr" placeholder="09xxxxxxxxx" required>
                        @error('mobile')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="form-row">
                    <div class="fg">
                        <label for="email">ایمیل <small>(اختیاری)</small></label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" dir="ltr">
                        @error('email')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="fg">
                        <label for="city">شهر <small>(اختیاری)</small></label>
                        <input type="text" id="city" name="city" value="{{ old('city') }}">
                    </div>
                </div>
                @if($plans->isNotEmpty())
                    <div class="fg">
                        <label for="plan_id">پلن موردنظر <small>(اختیاری — قیمت پایه)</small></label>
                        <select id="plan_id" name="plan_id">
                            <option value="">— قیمت پایه محصول —</option>
                            @foreach($plans as $row)
                                <option value="{{ $row->plan->id }}" @selected(old('plan_id') == $row->plan->id)>
                                    {{ $row->plan->title }} — {{ $row->amount ? money_fa($row->amount) : 'استعلام' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="fg">
                    <label for="description">توضیح نیازها <small>(اختیاری)</small></label>
                    <textarea id="description" name="description" rows="4">{{ old('description') }}</textarea>
                </div>
                <div style="margin-top:14px">
                    <button type="submit" class="pub-btn pub-btn-gold pub-btn-lg w-full">ثبت سفارش</button>
                    <p class="pub-muted" style="margin-top:10px;text-align:center">با ثبت سفارش، کارشناس فروش حداکثر تا یک روز کاری با شما تماس می‌گیرد.</p>
                </div>
            </form>

            <div class="order-box">
                <h3>{{ $product->name }}</h3>
                @if($basePrice)
                    <div class="order-price">
                        {{ money_fa($basePrice->amount) }}
                        <small>قیمت پایه فعال — فاکتور رسمی پس از بررسی نیازها صادر می‌شود</small>
                    </div>
                @else
                    <p style="color:#b8b6ae;font-size:12.5px">برای این محصول قیمت پایه ثبت نشده؛ پس از تماس کارشناس، قیمت اعلام می‌شود.</p>
                @endif
                <ul class="feat-list" style="border-top:1px solid rgba(255,255,255,.15);padding-top:12px">
                    <li style="color:#c9c7bf;border-color:rgba(255,255,255,.1)">قرارداد رسمی با شرح دقیق خدمات</li>
                    <li style="color:#c9c7bf;border-color:rgba(255,255,255,.1)">امکان پرداخت اقساطی</li>
                    <li style="color:#c9c7bf;border-color:rgba(255,255,255,.1)">پنل مشتری برای پیگیری پروژه</li>
                </ul>
            </div>
        </div>
    </section>
@endsection

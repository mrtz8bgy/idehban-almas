@extends('layouts.public')
@section('title', 'سفارش ثبت شد')

@section('content')
    <section class="section" style="padding-top:64px">
        <div class="pub-container">
            <div class="success-box">
                <div class="ok-ico"><x-icon name="check"/></div>
                <h1 style="font-size:20px;font-weight:800">سفارش شما با موفقیت ثبت شد 🎉</h1>
                <p class="pub-muted" style="margin-top:8px">کد پیگیری سفارش شما:</p>
                <span class="order-code-chip">{{ $order->code }}</span>
                <p class="pub-muted" style="line-height:2">
                    محصول: <b>{{ $order->items->first()?->product_name }}</b><br>
                    مبلغ پایه: <b>{{ money_fa($order->final_amount) }}</b><br>
                    کارشناس فروش حداکثر تا یک روز کاری با شما تماس می‌گیرد؛
                    پس از بررسی، پیش‌فاکتور رسمی برای شما صادر می‌شود.
                </p>
                <div style="display:flex;gap:10px;justify-content:center;margin-top:18px;flex-wrap:wrap">
                    <a href="{{ route('public.products.index') }}" class="pub-btn pub-btn-sec">بازگشت به محصولات</a>
                    <a href="{{ route('public.consult') }}" class="pub-btn pub-btn-gold">درخواست مشاوره</a>
                </div>
            </div>
        </div>
    </section>
@endsection

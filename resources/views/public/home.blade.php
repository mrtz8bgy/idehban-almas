@extends('layouts.public')
@section('title', setting('site_name', 'ایده‌بان الماس'))

@section('content')
    {{-- ============ Hero سینمایی با اسلایدر تصاویر ============ --}}
    <section class="hero">
        <div class="hero-slider" aria-hidden="true">
            @forelse($slides as $slide)
                <div class="hero-slide {{ $loop->first ? 'on' : '' }}"><img src="{{ asset($slide->image_path) }}" alt="{{ $slide->title ?? '' }}" @if(! $loop->first) loading="lazy" @endif></div>
            @empty
                {{-- بدون اسلاید فعال — پس‌زمینه پیش‌فرض Hero حفظ می‌شود --}}
            @endforelse
        </div>
        @if($slides->count() > 1)
            <div class="hero-dots" role="tablist" aria-label="تصاویر اسلایدر">
                @foreach($slides as $slide)
                    <button type="button" {{ $loop->first ? 'class="on"' : '' }} aria-label="اسلاید {{ to_fa($loop->iteration) }}"></button>
                @endforeach
            </div>
        @endif
        <div class="hero-in">
            <svg class="diamond" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                <defs>
                    <linearGradient id="heroGold" x1="0" y1="0" x2="64" y2="64" gradientUnits="userSpaceOnUse">
                        <stop offset="0" stop-color="#F5DB7D"/><stop offset=".5" stop-color="#D4AF37"/><stop offset="1" stop-color="#9C7B1E"/>
                    </linearGradient>
                </defs>
                <path d="M14 8h36l12 16-30 34L2 24 14 8z" fill="url(#heroGold)"/>
                <path d="M14 8h36l12 16H2L14 8z" fill="#FBEBB4" opacity=".9"/>
                <path d="M2 24h60M32 58 22 24l10-16 10 16L32 58zM22 24 14 8M42 24l8-16" stroke="#7A5F16" stroke-width="1" opacity=".5" fill="none"/>
                <ellipse cx="32" cy="60" rx="22" ry="3" fill="#D4AF37" opacity=".28"/>
            </svg>
            <h1>{{ setting('site_name', 'ایده‌بان الماس') }}</h1>
            <h2>{{ setting('site_tagline', 'همراه مطمئن شما در مسیر رشد و تحول دیجیتال') }}</h2>
            <p>ما در ایده‌بان الماس با ارائه راهکارهای نوین فناوری، طراحی و توسعه نرم‌افزار، فروشگاه‌های اینترنتی و سامانه‌های اختصاصی، به کسب‌وکارها کمک می‌کنیم فعالیت‌های خود را هوشمندتر، سریع‌تر و حرفه‌ای‌تر مدیریت کنند.</p>
            <div class="hero-cta">
                <a href="{{ route('public.products.index') }}" class="pub-btn pub-btn-gold pub-btn-lg">مشاهده محصولات</a>
                <a href="{{ route('public.consult') }}" class="pub-btn pub-btn-lg pub-btn-sec">درخواست مشاوره رایگان</a>
            </div>
        </div>
        <div class="hero-glowline"></div>
    </section>

    {{-- ============ کارت‌های مزیت (شیشه‌ای روی Hero) ============ --}}
    <div class="features">
        <div class="pub-container">
            <div class="feat-cards">
                <div class="feat-card">
                    <div class="ic"><x-icon name="target"/></div>
                    <b>بازاریابی و فروش هوشمند</b>
                    <small>با استراتژی‌های نوین</small>
                    <span class="go">‹</span>
                </div>
                <div class="feat-card">
                    <div class="ic"><x-icon name="diamond"/></div>
                    <b>محصولات متنوع</b>
                    <small>متناسب با نیاز شما</small>
                    <span class="go">‹</span>
                </div>
                <div class="feat-card">
                    <div class="ic"><x-icon name="shield"/></div>
                    <b>امنیت و اعتماد</b>
                    <small>اطمینان در هر قدم</small>
                    <span class="go">‹</span>
                </div>
                <div class="feat-card">
                    <div class="ic"><x-icon name="clock"/></div>
                    <b>سرعت و کیفیت</b>
                    <small>تحول در کوتاه‌ترین زمان</small>
                    <span class="go">‹</span>
                </div>
                <div class="feat-card">
                    <div class="ic"><x-icon name="life"/></div>
                    <b>پشتیبانی حرفه‌ای</b>
                    <small>همیشه در کنار شما هستیم</small>
                    <span class="go">‹</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ محصولات + پنل آمار ============ --}}
    <section class="section deep">
        <div class="pub-container">
            <div class="home-mid">
                <div>
                    <div style="margin-bottom:24px">
                        <span class="tag" style="display:inline-flex;align-items:center;gap:8px;font-size:12px;color:var(--gold-2);border:1px solid var(--bd-gold);border-radius:999px;padding:4px 16px;background:rgba(212,175,55,.07)">◆ راه‌حل‌های حرفه‌ای برای کسب‌وکار شما</span>
                        <h2 style="font-size:22px;font-weight:800;margin-top:10px;background:var(--gold-grad);-webkit-background-clip:text;background-clip:text;color:transparent">محصولات و راهکارهای ایده‌بان الماس</h2>
                    </div>
                    <div class="prod-grid">
                        @forelse($products->take(3) as $product)
                            <div class="prod-card">
                                <div class="prod-thumb">@if($product->image_path)<img src="{{ asset($product->image_path) }}" alt="{{ $product->name }}" loading="lazy">@else<x-icon name="diamond"/>@endif</div>
                                <h3>{{ $product->name }}</h3>
                                <p>{{ $product->summary }}</p>
                                <div class="prod-price">
                                    <div>
                                        <b>{{ $product->min_price ? 'از '.money_fa($product->min_price, false) : 'استعلام قیمت' }}</b>
                                        <span>@if($product->min_price)تومان @endif</span>
                                    </div>
                                    <a href="{{ route('public.products.show', $product->slug) }}" class="pub-btn pub-btn-gold">مشاهده جزئیات</a>
                                </div>
                            </div>
                        @empty
                            <div class="detail-card"><p>به‌زودی محصولات جدید منتشر می‌شود.</p></div>
                        @endforelse
                    </div>
                    <div style="margin-top:18px">
                        <a href="{{ route('public.products.index') }}" class="pub-btn pub-btn-sec">مشاهده همه محصولات ←</a>
                    </div>
                </div>

                {{-- آمار واقعی سامانه از دیتابیس --}}
                <aside class="stat-panel">
                    <h3><x-icon name="diamond"/> آمار {{ setting('site_name', 'ایده‌بان الماس') }}</h3>
                    <div class="sub">داده‌های واقعی سامانه — به‌روز</div>
                    <div class="stat-grid">
                        <div class="stat-box">
                            <div class="n">{{ to_fa($stats['customers']) }}</div>
                            <div class="l">مشتری ثبت‌شده</div>
                        </div>
                        <div class="stat-box">
                            <div class="n">{{ to_fa($stats['orders']) }}</div>
                            <div class="l">سفارش ثبت‌شده</div>
                        </div>
                        <div class="stat-box">
                            <div class="n">{{ to_fa($stats['products']) }}</div>
                            <div class="l">محصول و خدمت فعال</div>
                        </div>
                        <div class="stat-box">
                            <div class="n">{{ to_fa($stats['paidToman']) }}<small> تومان</small></div>
                            <div class="l">فروش تأییدشده</div>
                        </div>
                    </div>
                    <p class="note">آمار به‌صورت زنده از سامانه محاسبه می‌شود و شامل سفارش‌های تأییدشده مالی است.</p>
                    <a href="{{ route('public.consult') }}" class="pub-btn pub-btn-gold w-full" style="justify-content:center;margin-top:14px">شروع همکاری</a>
                </aside>
            </div>
        </div>
    </section>

    {{-- ============ بخش همکاری (محتوای رسمی شرکت) ============ --}}
    <section class="section">
        <div class="pub-container">
            <div class="detail-card" style="display:flex;gap:20px;align-items:center;flex-wrap:wrap;text-align:right">
                <img src="{{ asset('images/site/cooperation-network.jpg') }}" alt="رشد و شبکه همکاری ایده‌بان الماس" loading="lazy" style="flex:1 1 280px;min-width:250px;max-width:420px;border-radius:14px;border:1px solid var(--bd);box-shadow:0 12px 32px rgba(0,0,0,.4)">
                <div style="flex:1.3 1 300px;min-width:260px">
                    <h2 style="font-size:20px;font-weight:800">به خانواده همکاران و بازاریابان ایده‌بان الماس بپیوندید.</h2>
                    <p class="muted" style="margin:10px auto;max-width:640px">با معرفی راهکارهای ایده‌بان الماس، از پورسانت فروش موفق بهره‌مند شوید؛ لینک معرفی اختصاصی، پنل شفاف عملکرد و تسویه منظم.</p>
                    <div style="display:flex;gap:10px;justify-content:flex-start;flex-wrap:wrap;margin-top:8px">
                        <a href="{{ route('public.consult') }}" class="pub-btn pub-btn-gold">شروع همکاری</a>
                        <a href="{{ route('public.contact') }}" class="pub-btn pub-btn-sec">تماس با ما</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ بخش تماس (محتوای رسمی شرکت) ============ --}}
    <section class="section deep">
        <div class="pub-container">
            <div class="detail-card" style="text-align:center">
                <img class="detail-img" src="{{ asset('images/site/hero-bg.jpg') }}" alt="ایده‌بان الماس" loading="lazy" style="max-width:680px;margin:6px auto 16px">
                <h2 style="font-size:20px;font-weight:800">برای رشد کسب‌وکار خود با ما در ارتباط باشید.</h2>
                <p class="muted" style="margin:10px auto;max-width:640px">کارشناسان ما درخواست مشاوره شما را بررسی و در سریع‌ترین زمان پاسخ می‌دهند.</p>
                <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:8px">
                    <a href="{{ route('public.consult') }}" class="pub-btn pub-btn-gold">درخواست مشاوره رایگان</a>
                    <a href="{{ route('public.contact') }}" class="pub-btn pub-btn-sec">اطلاعات تماس</a>
                </div>
            </div>
        </div>
    </section>
@endsection
@push('scripts')
<script>
    (() => {
        const slides = [...document.querySelectorAll('.hero-slide')],
              dots   = [...document.querySelectorAll('.hero-dots button')];
        if (slides.length < 2) return;
        let i = 0, t;
        const go = n => {
            slides[i].classList.remove('on'); dots[i]?.classList.remove('on');
            i = (n + slides.length) % slides.length;
            slides[i].classList.add('on'); dots[i]?.classList.add('on');
        };
        const auto = () => { t = setInterval(() => go(i + 1), 6000); };
        dots.forEach((d, n) => d.addEventListener('click', () => { clearInterval(t); go(n); auto(); }));
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) auto();
    })();
</script>
@endpush

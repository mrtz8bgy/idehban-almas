@extends('layouts.public')
@section('title', setting('site_name', 'ایده‌بان الماس'))

@section('content')
    {{-- ============ Hero سینمایی با اسلایدر تصاویر (مدیریتی از پنل) ============ --}}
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
            <h1>{{ setting('site_name', 'ایده‌بان الماس') }}</h1>
            <h2>{{ setting('site_tagline', 'همراه مطمئن شما در مسیر رشد و تحول دیجیتال') }}</h2>
            <p>ارائه‌دهنده راه‌حل‌های نوین وب، بازاریابی دیجیتال و راه‌اندازی کسب‌وکارهای آنلاین با کیفیت برتر و اهرم‌های کلیدی رشد</p>
            <div class="hero-cta">
                <a href="{{ route('public.products.index') }}" class="pub-btn pub-btn-gold pub-btn-lg">مشاهده محصولات</a>
            </div>
        </div>
        <div class="hero-glowline"></div>
    </section>

    {{-- ============ کارت‌های مزیت (شیشه‌ای روی Hero) ============ --}}
    <div class="features">
        <div class="pub-container">
            <div class="feat-cards">
                <div class="feat-card">
                    <div class="ic"><x-icon name="clock"/></div>
                    <b>سرعت و کیفیت</b>
                    <small>تحول در کوتاه‌ترین زمان</small>
                    <span class="go">‹</span>
                </div>
                <div class="feat-card">
                    <div class="ic"><x-icon name="shield"/></div>
                    <b>امنیت و اعتماد</b>
                    <small>اطمینان در هر قدم</small>
                    <span class="go">‹</span>
                </div>
                <div class="feat-card">
                    <div class="ic"><x-icon name="diamond"/></div>
                    <b>محصولات متنوع</b>
                    <small>متناسب با نیاز شما</small>
                    <span class="go">‹</span>
                </div>
                <div class="feat-card">
                    <div class="ic"><x-icon name="chart"/></div>
                    <b>بازاریابی و فروش هوشمند</b>
                    <small>با استراتژی‌های نوین</small>
                    <span class="go">‹</span>
                </div>
                <div class="feat-card">
                    <div class="ic"><x-icon name="phone"/></div>
                    <b>پشتیبانی حرفه‌ای</b>
                    <small>همیشه در کنار شما هستیم</small>
                    <span class="go">‹</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ محصولات + پنل آمار (طبق قالب مصوب) ============ --}}
    <section class="section deep">
        <div class="pub-container">
            <div class="home-mid">
                <div>
                    <div class="home-head">
                        <div>
                            <h2><x-icon name="diamond"/> محصولات و راهکارهای {{ setting('site_name', 'ایده‌بان الماس') }}</h2>
                            <p class="muted">راه‌حل‌های حرفه‌ای برای کسب‌وکار شما</p>
                        </div>
                        <a href="{{ route('public.products.index') }}" class="pub-btn pub-btn-sec">مشاهده همه محصولات ←</a>
                    </div>
                    <div class="prod-grid home-prods">
                        @forelse($products->take(3) as $product)
                            <div class="hprod-card">
                                <div class="hprod-top">
                                    <div class="hprod-img">@if($product->image_path)<img src="{{ asset($product->image_path) }}" alt="{{ $product->name }}" loading="lazy">@else<x-icon name="diamond"/>@endif</div>
                                    <div class="hprod-body">
                                        <h3>{{ $product->name }}</h3>
                                        <p>{{ $product->summary }}</p>
                                    </div>
                                </div>
                                <div class="hprod-price">
                                    @if($product->min_price)
                                        شروع از <b>{{ money_fa($product->min_price, false) }} تومان</b>
                                    @else
                                        <b>استعلام قیمت</b>
                                    @endif
                                </div>
                                <a href="{{ route('public.products.show', $product->slug) }}" class="pub-btn pub-btn-gold hprod-btn">مشاهده جزئیات</a>
                            </div>
                        @empty
                            <div class="detail-card"><p>به‌زودی محصولات جدید منتشر می‌شود.</p></div>
                        @endforelse
                    </div>
                </div>

                {{-- پنل اعتبار برند (طبق قالب مصوب) --}}
                <aside class="stat-panel">
                    <div class="band-grid">
                        <div class="band-stat">
                            <div class="ic"><x-icon name="users"/></div>
                            <div class="n">+{{ to_fa(100) }}</div>
                            <div class="l">همکار و بازاریاب</div>
                        </div>
                        <div class="band-stat">
                            <div class="ic"><x-icon name="users"/></div>
                            <div class="n">+{{ to_fa(5000) }}</div>
                            <div class="l">مشتری راضی</div>
                        </div>
                        <div class="band-stat">
                            <div class="ic"><x-icon name="star"/></div>
                            <div class="n">+{{ to_fa(98) }}٪</div>
                            <div class="l">رضایت مشتریان</div>
                        </div>
                        <div class="band-stat">
                            <div class="ic"><x-icon name="diamond"/></div>
                            <div class="n">+{{ to_fa(15) }}</div>
                            <div class="l">سال تجربه درخشان</div>
                        </div>
                    </div>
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

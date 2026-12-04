# گزارش تحویل فاز ۴ — شبکه بازاریابی، انتساب، پورسانت، کیف پول و برداشت

> تاریخ: ۱۴۰۵/۰۹/۱۳ — نسخه ۱.۰
> وضعیت: ✅ تکمیل با تست‌های خودکار (۱۴۶ پاس / ۵۴۶ ادعا) + تست E2E روی سرور زنده + بررسی امنیتی

## ۱. نام مرحله

فاز ۴ — شبکه بازاریابی (MLM): لینک/کد/QR معرف، درخت شبکه، انتساب با پنجره ۳۰ روزه، موتور پورسانت، کیف پول دفتری، درخواست برداشت درون‌برنامه‌ای

## ۲. هدف مرحله

- هر بازاریاب لینک اختصاصی (`/r/ALM-XXXXXX`)، کد معرف و QR داشته باشد
- بازدید لینک‌ها با هش IP ثبت شود؛ کد در نشست/کوکی با پنجره قابل‌تنظیم (پیش‌فرض ۳۰ روز) بماند
- سفارش‌های ثبت‌شده با کد معرف، به بازاریاب منتسب شوند؛ انتساب با اولین پرداخت تأییدشده «قطعی» و با لغو سفارش «ابطال» شود
- موتور پورسانت مستقل: درآمد فقط از پرداخت تأییدشده واقعی؛ فروش مستقیم و چندسطحی تفکیک‌شده؛ قواعد نسخه‌دار/تاریخ‌دار؛ بدون تکرار؛ دوره نگه‌داشت؛ هر رکورد با شرح کامل (پرداخت، سفارش، مشتری، بازاریاب، سطح، قاعده، مبلغ)
- کیف پول دفتری تغییرناپذیر؛ اصلاح فقط با برگشت/اصلاحیه
- برداشت با ۶ وضعیت و تسویه بانکی دستی مدیر مالی (بدون درگاه شبیه‌سازی‌شده)
- هویت بصری بازطراحی‌شده (تیره/طلایی، RTL فارسی) در همه ویوهای جدید

## ۳. امکانات پیاده‌سازی‌شده

| بخش | امکانات |
|---|---|
| لینک و QR | لینک کوتاه `/r/{code}` با throttle، ثبت بازدید (کد، هش sha256 آی‌پی، UA)، کوکی `ref_code` با عمر = `attribution_window_days`، صفحه «لینک‌های من» با دکمه کپی و QR SVG واقعی (پکیج bacon/bacon-qr-code) |
| انتساب | captureRef واحد در همه صفحات عمومی (query > نشست > کوکی)، سفارش عمومی با کد بازاریاب → `marketer_user_id` + رکورد attribution؛ کد کمپین همچنان به کمپین وصل می‌شود؛ انتساب/اصلاح دستی با مجوز `mlm.attribution.override` و ممیزی |
| درخت شبکه | صفحه درختی باز/بسته‌شونده با CSS/JS خام؛ مدیر شبکه کل شبکه، بازاریاب فقط زیرمجموعه خودش؛ افزودن بازاریاب از کاربران موجود با تعیین والد؛ تأیید/معلق‌سازی |
| موتور پورسانت | سرویس مستقل `CommissionEngine`؛ هک آگاه از تأیید پرداخت (`PaymentService::confirm`)؛ سطح ۰ = فروش مستقیم، سطوح ۱..N فقط با تنظیم `mlm_multi_level_enabled` (پیش‌فرض خاموش) و قاعده فعال؛ Snapshot نرخ/مبنا/قاعده در رکورد؛ `UNIQUE(payment_id, level)`؛ دوره نگه‌داشت از تنظیمات؛ فرمان Scheduler `commission:release-holds` |
| تأیید مالی | «معلق» → (پایان نگه‌داشت) → «تأییدشده» → تأیید مدیر مالی → «قابل‌پرداخت» + واریز خودکار به کیف پول؛ تأیید گروهی |
| برگشت | لغو سفارش → همه پورسانت‌های مرتبط «برگشتی»؛ اگر قبلاً واریز شده، با تراکنش reversal از کیف پول برمی‌گردد؛ انتساب ابطال می‌شود |
| کیف پول | دفتر تغییرناپذیر با Snapshot مانده؛ انواع commission_credit / withdrawal_hold / reversal / adjustment؛ اصلاحیه دستی فقط مدیر مالی با دلیل؛ recalcBalance برای بازسازی؛ کد WT-YYMM-NNNN |
| برداشت | درخواست بازاریاب با حداقل/حداکثر/مانده؛ ۶ وضعیت pending→approved→processing→paid، رد و لغو؛ تأیید = مسدودسازی وجه؛ ثبت شماره پیگیری بانکی واقعی؛ کد WD-YYMM-NNNN |
| سرنخ عمومی | درخواست مشاوره با کد معرف → تخصیص `marketer_user_id` به سرنخ |
| اعلان/ممیزی | ممیزی کامل (قبل/بعد) برای ایجاد بازاریاب، تأیید، انتساب دستی، قطعی‌شدن، ابطال، محاسبه/تأیید/برگشت پورسانت، تراکنش کیف پول، همه گذارهای برداشت |

## ۴. فایل‌های ایجادشده

```
app/Enums/CommissionStatus.php (pending/approved/payable/paid/returned)، WithdrawalStatus.php (۶ وضعیت + allowedTransitions)، MarketerStatus.php
app/Models/Marketer(+generateCode, parent, children)، ReferralVisit، Attribution، CommissionRule(+activeFor)، Commission، Wallet(+recalcBalance)، WalletTransaction، WithdrawalRequest
app/Services/Mlm/AttributionService.php (captureRef/attributeFromCode/attach/manualAttribute/markConfirmed/voidForOrder)
app/Services/Mlm/CommissionEngine.php (calculateForPayment/createFor/releaseHolds/approve/returnForOrder)
app/Services/Sales/WalletService.php (ensureWallet/credit/debit/adjust — DB transaction)
app/Services/Sales/WithdrawalService.php (request/approve/markProcessing/markPaid/reject/cancel)
app/Console/Commands/ReleaseCommissionHolds.php
app/Http/Controllers/Admin/{Network,Marketer,MarketerLink,Commission,Wallet,Withdrawal}Controller.php
app/Http/Requests/StoreWithdrawalRequest.php
app/Policies/{Marketer,Commission,Wallet,WithdrawalRequest}Policy.php
database/migrations/2026_01_04_000001_create_mlm_tables.php
database/seeders/MlmDemoSeeder.php
resources/views/admin/network/{index,_tree_nodes}.blade.php
resources/views/admin/marketers/{index,show}.blade.php
resources/views/admin/marketer/{links,visits,commissions,wallet}.blade.php
resources/views/admin/commissions/{index,show}.blade.php
resources/views/admin/attributions/index.blade.php
resources/views/admin/visits/index.blade.php
resources/views/admin/wallets/{index,show}.blade.php
resources/views/admin/withdrawals/{index,show}.blade.php
tests/Feature/MlmTest.php (۲۵ تست)
```

## ۵. فایل‌های تغییرکرده

```
app/Models/User.php — + marketer() و wallet() hasOne
app/Services/Sales/PaymentService.php — هک موتور پورسانت بعد از تأیید پرداخت
app/Services/Sales/OrderService.php — تشخیص کد بازاریاب قبل از کمپین؛ marketer_user_id در سفارش عمومی؛ attributeFromCode؛ لغو → برگشت پورسانت + ابطال انتساب
app/Http/Controllers/PublicSite/PageController.php — consultShow با captureRef، متد referral (/r/{code})، تخصیص سرنخ به بازاریاب
app/Http/Controllers/PublicSite/PublicOrderController.php — captureRef واحد (کوکی/نشست) در show و store
routes/web.php — ۲۸ روت جدید با permission middleware + /r/{code}
config/modules.php — اکشن create برای withdrawal.request (مجوز ثبت درخواست)
config/settings.php — withdrawal_max_amount (۰ = بی‌سقف)
config/menu.php — گروه «شبکه بازاریابی» (۷ آیتم) و «کیف پول» (۳ آیتم)
routes/console.php — Schedule روزانه commission:release-holds
database/seeders/DatabaseSeeder.php — + MlmDemoSeeder
.env — APP_PHASE=4
public/assets/css/app.css — استایل‌های درخت (.mtree*)
resources/views/admin/payments/create.blade.php — رفع باگ @json چندخطی (کامپایلر Blade)
```

## ۶. جداول ایجادشده (۸)

```
marketers (user_id UNIQUE، parent_marketer_id خود-ارجاع، code UNIQUE، status، bank_info، approved_at، joined_at)
referral_visits (marketer_id، code، ip_hash، user_agent، visited_at — بدون timestamps)
attributions (order_id UNIQUE، marketer_id، code، source link|qr|manual، status attributed|confirmed|void، confirmed_at، created_by)
commission_rules (title، level 0=مستقیم..N، rate decimal(6,2)، valid_from/valid_to، is_active، note)
commissions (code UNIQUE، marketer/order/payment/customer/rule، level+rate+base_amount+amount Snapshot، status، hold_until، payable_at، paid_at، approved_by، reason، UNIQUE(payment_id, level))
wallets (user_id UNIQUE، balance، status)
wallet_transactions (code، wallet، type، direction credit|debit، amount، balance_after، reference_type/id، description، created_by — تغییرناپذیر)
withdrawal_requests (code، user/wallet، amount، status ۶گانه، bank_info، bank_reference، reason، reviewed_by/at، paid_at)
```

نکته: ستون‌های `marketer_user_id` و `attribution_id` روی `orders` از فاز ۳ پیش‌بینی‌شده بود و همین‌جا متصل شد.

## ۷. منطق کلیدی

- **انتساب سه‌لایه:** query → نشست → کوکی (پنجره ۳۰ روزه قابل‌تنظیم)؛ کد معرف بازاریاب و کد کمپین هم‌زمان پشتیبانی می‌شوند (اول بازاریاب، بعد کمپین)
- **پورسانت فقط از پول واقعی:** زنجیره تأیید پرداخت (مدیر مالی) → محاسبه → نگه‌داشت (پیش‌فرض ۱۴ روز؛ ضدchargback) → تأیید مالی → واریز خودکار
- **چندسطحی تحت کنترل:** تنظیم `mlm_multi_level_enabled` خاموش + قواعد سطوح ۱ و ۲ seedشده اما غیرفعال — فعال‌سازی دو مرحله دارد (تنظیم + قاعده) و نیازمند مجوز حقوقی طبق مصوبه
- **تغییرناپذیری:** دفتر کیف پول فقط INSERT؛ مانده همیشه از دفتر بازسازی‌پذیر؛ برگشت‌ها رکورد جدید reversal
- **قاعده نسخه‌دار:** `CommissionRule::activeFor(level)` = فعال + در بازه اعتبار + آخرین valid_from؛ نرخ در رکورد پورسانت Snapshot می‌شود

## ۸. صفحات ایجادشده (متصل به Backend)

| صفحه | مسور | مجوز |
|---|---|---|
| درخت شبکه | admin/network | mlm.network.view |
| بازاریابان | admin/marketers | mlm.marketer.view |
| لینک‌های من (QR) | admin/my-links | mlm.referral.view |
| بازدیدهای من | admin/my-visits | mlm.visit.view |
| انتساب‌ها (+اصلاح دستی) | admin/attributions | mlm.attribution.view |
| پورسانت‌ها (+تأیید گروهی) | admin/commissions | commission.calculation.view |
| بازدیدهای لینک معرف | admin/referral-visits | mlm.visit.view |
| کیف پول من | admin/my-wallet | wallet.wallet.view |
| کیف پول‌ها + اصلاحیه | admin/wallets | wallet.wallet.view(_all) |
| برداشت‌ها (+فرم درخواست) | admin/withdrawals | withdrawal.request.view |
| پروفایل بازاریاب | admin/marketers/{id} | mlm.marketer.view |
| لینک کوتاه عمومی | /r/{code} | عمومی + throttle ۳۰/دقیقه |

## ۹. تست‌های اجراشده

- **۲۵ تست ویژه فاز ۴** (`tests/Feature/MlmTest.php`): لینک کوتاه و کوکی، ثبت بازدید، ref نامعتبر/تزریق، انتساب سفارش عمومی، کمپین بدون بازاریاب، انتساب دستی، پورسانت مستقیم با Snapshot، یکتایی per payment، بدون انتساب = بدون پورسانت، چندسطحی فقط با تنظیم، فرمان آزادسازی، تأیید مالی + واریز، منع تأیید قبل از نگه‌داشت، ۴۰۳ غیرمالی، لغو سفارش → برگشت + ابطال، recalcBalance، چرخه کامل برداشت، حداقل/حداکثر/مانده، رد/لغو، محدوده افقی پورسانت و کیف پول، صفحه QR، دامنه درخت، وجود مجوزهای رجیستری
- **مجموعه کامل:** ۱۴۶ پاس / ۵۴۶ ادعا (۱۲۱ قبلی + ۲۵ جدید) — همه سبز
- **migrate:fresh --seed:** سبز — ۱۵۵ مجوز، ۴ بازاریاب دمو با درخت دو سطحی، ۳ قاعده پورسانت

## ۱۰. نتیجه تست‌های E2E زنده (curl)

```
/r/ALM-6YFAUY → 302 به خانه + رکورد بازدید ✓
سفارش عمومی با ref → ORD-2612-0001، ref_code، marketer_user_id=5، attribution(link/attributed) ✓
ثبت پرداخت ۴۰M ریال → تأیید مالی → CM-2612-0001 (سطح ۰، ۱۰٪، ۴۰M، pending) + انتساب confirmed ✓
commission:release-holds → ۱ پورسانت آزاد ✓
تأیید مالی از UI → payable + کیف پول ۴۰M + WT-2612-0001 credit ✓
پنل بازاریاب: my-links (QR SVG ✓)، my-wallet، my-commissions، my-visits، network(خودش) همه 200 ✓
درخواست برداشت ۴M تومان → WD-2612-0001 pending → تأیید مالی → مسدودی (کیف ۰، WT-2612-0002 debit) → در حال واریز → paid با مرجع BNK-E2E-77 ✓
ممیزی: ۸ رکورد withdrawal*/wallet*/commission* ✓
منوی ادمین: درخت شبکه، انتساب‌ها، برداشت‌ها، کیف پول من ✓
```

### امنیت (چک زنده)

```
مشتری (بدون مجوز): network/commissions/my-links/wallets همه 403 ✓
مدیر مالی: commissions و withdrawals 200؛ network 403 (خارج از حیطه) ✓
مدیر بازاریابی: network/attributions/visits 200؛ my-links بدون پروفایل بازاریاب 403 ✓
پورسانت ناموجود: 404 ✓
بازاریاب فقط پورسانت/کیف پول خودش؛ کیف پول دیگران برای بازاریاب نامرئی ✓ (تست خودکار)
throttle روی /r/{code}؛ regex کد [A-Za-z0-9\-]{3,30}؛ ref تزریقی ignore ✓
CSRF روی همه POST ها (بدون توکن → 419) ✓
```

## ۱۱. خطاهای شناسایی‌شده و رفع‌شده

| خطا | علت | رفع |
|---|---|---|
| پورسانت ایجاد نمی‌شد | مقایسه `$payment->status !== 'confirmed'` روی enum | مقایسه با `->value` |
| «Undefined variable $byParent» در درخت | بستار `use (&$render)` بدون $byParent | اضافه به use |
| 403 در همه POST های برداشت | قانون Laravel: نام پالیسی باید از نام مدل پیروی کند — `WithdrawalRequest` → `WithdrawalRequestPolicy` (نه WithdrawalPolicy) | تغییر نام کلاس/فایل |
| درخواست برداشت بی‌اجازه | اکشن `create` در رجیستری withdrawal نبود | اضافه به config/modules.php + seed مجدد |
| خطای ValidationException در تست‌های approve | bulk update در releaseHolds مدل درون‌حافظه را رفرش نمی‌کند | refresh در تست‌ها |
| 500 در payments/create | `@json` چندخطی در Blade به PHP خراب کامپایل می‌شد (باگ قدیمی فاز ۳ که فقط با کامپایل کامل ویوها فعال می‌شد) | انتقال محاسبه به @php + @json تک‌خطی |
| درخت شبکه 500 | `whereDoesntHave('marketer')` بدون رابطه در User | + marketer()/wallet() در مدل User |

## ۱۲. اصلاحات انجام‌شده

- تمیزکاری AttributionService (import بلااستفاده و متد خالی حذف شد)
- مهاجرت + seed کامل سبز روی SQLite؛ ویوکش بازسازی شد
- همه POST ها با Form Request / validate سرور؛ مبالغ ورودی تومان → ریال با toman_to_rial

## ۱۳. مشکلات باقی‌مانده / محدودیت‌ها

- تسویه برداشت **دستی** است (ثبت شماره پیگیری) — تا داشتن مجوز/درگاه واقعی، هیچ API بانکی شبیه‌سازی نمی‌شود (طبق مصوبه)
- پورسانت چندسطحی پیش‌فرض خاموش است؛ فعال‌سازی نیازمند تصمیم حقوقی/اقتصادی و سپس روشن‌کردن تنظیم + قاعده در پنل تنظیمات/دیتابیس است
- اعلان ایمیلی به بازاریاب هنوز فقط درون‌برنامه‌ای است (ایمیلی در فاز ۸)
- گزارش تحلیلی شبکه (درآمد هر نسل و ...) به فاز ۷ (گزارش‌های مدیریتی) موکول شد
- محیط sandbox: بدون intl؛ Jalali با morilog/jalali v3.5.0 — بدون تغییر

## ۱۴. آماده‌سازی فاز بعد (فاز ۵ — پنل مشتری و پشتیبانی)

- جداول پایه موجود: users با نقش customer، مشتریان CRM، سفارش‌ها/قراردادها/اقساط، اعلان‌ها (DB notifications از فاز ۱ فعال)
- پنل مشتری می‌تواند روی auth guards فعلی سوار شود (جداسازی مسیرها با middleware role)، تیکت/SLA نیازمند مهاجرت جدید (فاز ۵)
- تنظیمات SLA و شماره تیکت TT-YYMM-NNNN طبق قرارداد کدگذاری
- هیچ تغییر Schema مخربی لازم نیست؛ ارجاع مشتری ↔ user از طریق `customers.user_id` در صورت نیاز اضافه می‌شود

## ۱۵. رعایت مصوبات کاربر

- درآمد پورسانت فقط از پرداخت تأییدشده واقعی؛ بدون پورسانت از سرنخ/کمپین
- فروش مستقیم فعال؛ چندسطحی جدا و پیش‌فرض خاموش تا تأیید حقوقی
- قواعد نسخه‌دار/تاریخ‌دار؛ محاسبات گذشته تغییرناپذیر؛ ۵ وضعیت پورسانت دقیقاً طبق مصوبه (معلق/تأییدشده/قابل‌پرداخت/پرداخت‌شده/برگشتی)
- هر رکورد پورسانت دارای شرح، سفارش، پرداخت، مشتری، بازاریاب، سطح، قاعده و مبلغ Snapshot
- برگشت سفارش → اصلاح محاسبات و کیف پول
- کیف پول دفتری تغییرناپذیر با شناسه یکتا، جهت، مرجع، تاریخ و ثبت‌کننده
- برداشت ۶ وضعیتی، تسویه دستی مدیر مالی، حداقل/حداکثر از تنظیمات
- هویت بصری بازطراحی (تیره/طلایی RTL) در تمام ۱۴ ویوی جدید حفظ شد

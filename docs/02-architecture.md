# سند ۰۲ — معماری نرم‌افزار و استانداردهای فنی

**پروژه:** سامانه جامع ایده‌بان الماس — مرحله صفر
**محدوده:** تصمیم‌های فناوری، لایه‌ها، ساختار پوشه‌ها، قراردادهای نام‌گذاری، امنیت، تست

---

## ۱. تصمیم‌های فناوری

| موضوع | انتخاب | دلیل |
|---|---|---|
| فریم‌ورک | Laravel 12 | طبق سند اصلی |
| PHP | 8.3 | الزام Laravel 12 |
| دیتابیس هدف | MySQL 8 / MariaDB 10.11+ | طبق سند اصلی؛ استقرار نهایی |
| دیتابیس تست | SQLite in-memory | اجرای سریع تست خودکار؛ محدودیت محیط توسعه فعلی (بدون دسترسی root برای MariaDB) — به‌صورت شفاف اعلام شده |
| View | Blade (فقط) | بدون React/Vue/Angular |
| CSS/JS | خالص، فایل‌های استاتیک در `public/assets` | بدون npm و build pipeline؛ سادگی استقرار |
| فونت | Vazirmatn (فایل محلی، بدون CDN) | فارسی/RTL؛ هسته به سرویس خارجی وابسته نمی‌شود |
| تاریخ | ذخیره میلادی؛ تبدیل شمسی فقط در نمایش | صحت داده؛ تبدیل با سرویس داخلی + کتابخانه تبدیل مستقل از فریم‌ورک |
| پول | عدد صحیح ریال (BIGINT)؛ نمایش تومان | حذف خطای اعشاری؛ فرمت‌کننده واحد |
| صف | Laravel Queue با درایور database | اجرای محلی `php artisan queue:work` بدون سرویس بیرونی |
| زمان‌بند | Laravel Scheduler | اجرای محلی `php artisan schedule:work`؛ در سرور با cron |
| کش و نشست | database / file | بدون وابستگی Redis در نسخه اول |
| فایل | دیسک محلی خصوصی (`storage/app/private`) + دانلود با URL امضاشده | محافظت از اسناد خصوصی |
| احراز هویت | سفارشی (بدون starter kit) | کنترل کامل روی throttling، وضعیت کاربر، ورود با موبایل/ایمیل |
| RBAC | سفارشی (جداول roles/permissions + Gate/Policy) | پویایی کامل؛ بدون وابستگی به پکیج شخص ثالث |

## ۲. سیاست وابستگی پکیج‌ها

فقط پکیج‌های ضروری؛ پیش از نصب، سازگاری با Laravel 12 و PHP 8.3 بررسی می‌شود. هسته به هیچ سرویس پولی/خارجی وابسته نیست.

| پکیج | نقش | وضعیت |
|---|---|---|
| laravel/framework ^12.0 | هسته | الزامی |
| morilog/jalali | تبدیل تاریخ شمسی (کتابخانه مستقل) | الزامی — پیش از نصب بررسی نسخه |
| bacon/bacon-qr-code | تولید QR لینک بازاریاب (PHP خالص) | فاز ۴ — بررسی پیش از نصب |
| barryvdh/laravel-dompdf | PDF پیش‌فاکتور/قرارداد | اختیاری فاز ۳ — در صورت ناسازگاری، خروجی چاپ HTML جایگزین می‌شود |
| laravel/pint, laravel/tinker, mockery | ابزار توسعه | dev فقط |

**سیاست:** اگر پکیجی با Laravel 12 سازگار نبود، قابلیت به‌صورت داخلی پیاده‌سازی می‌شود و در گزارش فاز اعلام می‌گردد.

## ۳. معماری لایه‌ای و جریان درخواست

```
HTTP Request
   → Middleware (auth → active.user → permission:{x})
   → FormRequest (اعتبارسنجی + مجوز authorize)
   → Controller (نازک؛ فقط ترجمه HTTP)
   → Service (منطق تجاری؛ تراکنش دیتابیس اینجا)
   → Model / Query (داده؛ Global Scope برای محدوده افقی)
   → Response (Blade / JSON)
```

**قواعد لایه‌ها:**
- Controller فقط: دریافت ورودی، فراخوانی Service، بازگرداندن View/ریدایرکت. **منطق تجاری ممنوع.**
- Serviceها واحد محاسبات مالی/گردش کار را با `DB::transaction` محافظت می‌کنند.
- رویدادها (`Events`) برای اثرهای بین‌ماژولی: مثلاً `PaymentConfirmed` → Job محاسبه پورسانت؛ `OrderRegistered` → ساخت/اتصال پرونده مشتری + اعلان.
- کارهای سنگین (محاسبه دسته‌ای پورسانت، خروجی گزارش، انقضای انتساب‌ها) در `Jobs` با صف database اجرا می‌شوند.
- وظایف زمان‌بندی‌شده: یادآورها، انقضای انتساب ۳۰ روزه، اقساط overdue، هشدار SLA، انتقال پورسانت pending→approved پس از دوره نگه‌داشت.

## ۴. ساختار پوشه‌ها (سازمان ماژولار روی اسکلت استاندارد Laravel)

```
idehban-almas/
├── app/
│   ├── Enums/                      # وضعیت‌ها: OrderStatus, CommissionStatus, WalletTxType, ...
│   ├── Events/                     # PaymentConfirmed, OrderRegistered, WithdrawalRequested, ...
│   ├── Jobs/                       # CalculateCommissions, ExpireAttributions, CheckSlaBreaches, ...
│   ├── Listeners/
│   ├── Models/                     # Eloquent + Global Scope های محدوده افقی
│   ├── Observers/                  # ثبت Audit برای مدل‌های حساس
│   ├── Policies/                   # کنترل دسترسی افقی و عمودی هر مدل
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/              # پنل مدیریت (CRM, Sales, Mlm, Finance, Support, Org, Settings)
│   │   │   ├── Marketer/           # پنل بازاریاب
│   │   │   ├── Customer/           # پنل مشتری
│   │   │   ├── Staff/              # پنل کارشناسان (پشتیبانی/فنی/مالی)
│   │   │   └── PublicSite/         # سایت عمومی + ردیابی /ref/{code}
│   │   ├── Middleware/             # EnsureActiveUser, PermissionAccess, TrackReferralVisit
│   │   └── Requests/               # FormRequest به تفکیک ماژول
│   ├── Services/
│   │   ├── Core/                   # SettingsService, AuditService, JalaliDate, Money, NotificationService
│   │   ├── Crm/                    # CustomerService, LeadService, DeduplicationService
│   │   ├── Sales/                  # OrderService, QuotationService, ContractService, PaymentService
│   │   ├── Mlm/                    # NetworkService, ReferralService, AttributionService
│   │   ├── Commissions/            # CommissionEngine (موتور مستقل), RuleResolver
│   │   ├── Wallet/                 # WalletService (Ledger), WithdrawalService
│   │   ├── Support/                # TicketService, SlaService
│   │   ├── Projects/               # ProjectService, TaskService
│   │   └── Finance/                # FinanceService, ProfitCalculator
│   └── Support/                    # helperهای عمومی
├── config/                         # modules.php (نقشه مجوزها)، settings.php، ...
├── database/
│   ├── migrations/                 # به ترتیب دامنه‌ها (سند ۰۳)
│   ├── seeders/                    # roles, permissions, admin, demo data (اختیاری با فلگ)
│   └── factories/
├── lang/fa/                        # تمام متن‌های UI فارسی؛ بدون متن هاردکد انگلیسی
├── public/assets/
│   ├── css/ (app.css, rtl, components)
│   ├── js/  (app.js, charts.js, table.js — JS خالص)
│   ├── fonts/ (Vazirmatn woff2)
│   └── images/
├── resources/views/
│   ├── layouts/  (admin.blade, marketer.blade, customer.blade, public.blade, auth.blade)
│   ├── components/  (blade components: card, stat, table, form-control, badge, modal, breadcrumb, ...)
│   ├── admin/  marketer/  customer/  staff/  public/  auth/
├── routes/
│   ├── web.php (عمومی + ردیابی)
│   ├── admin.php  marketer.php  customer.php  staff.php  auth.php
├── storage/app/private/            # اسناد و فایل‌های خصوصی
├── tests/Feature/  tests/Unit/
└── docs/                           # همین اسناد + مستندات هر فاز
```

## ۵. قراردادهای نام‌گذاری و کدنویسی

| مورد | قرارداد | مثال |
|---|---|---|
| جدول | plural snake_case | `commission_calculations` |
| مدل | singular PascalCase | `CommissionCalculation` |
| کنترلر | `{Entity}Controller` + نام روت `area.module.entity.action` | `admin.crm.customers.index` |
| مجوز | `module.entity.action` (لاتین snake) | `crm.customer.view`, `finance.withdrawal.pay` |
| Enum وضعیت | string در DB + Enum PHP با label فارسی در lang | `OrderStatus::UnderReview = 'under_review'` |
| FormRequest | `{Action}{Entity}Request` | `StoreCustomerRequest` |
| Service متد | فعل + اسم | `convertLeadToCustomer()`, `recalculateForPayment()` |
| View | `area/module/action.blade.php` | `admin/crm/customers/index.blade.php` |
| ستون‌های پول | پسوند `_amount` و نوع BIGINT (ریال) | `final_amount` |
| تاریخ‌ها | ستون‌های timestamp/date میلادی؛ نمایش با `JalaliDate::format()` | `paid_at` |

**قراردادهای پاسخ و خطا:** پیام‌های موفقیت/خطا از `lang/fa`؛ خطای 403 برای دسترسی، 422 اعتبارسنجی، 429 throttle؛ هرگز جزئیات داخلی در پیام خطا افشا نمی‌شود.

## ۶. مدیریت پول، تاریخ و اعداد

- **پول:** همه محاسبات با عدد صحیح ریال. `Money::toToman($rial)` فقط نمایش. پورسانت: `floor(amount × percent / 100)` تا ریال (رُند محافظه‌کارانه) — مستند در سند ۰۳.
- **تاریخ:** ستون‌ها میلادی؛ `created_at` با `Asia/Tehran`. تبدیل شمسی فقط در ViewModel/helper نمایش. تست مرزی سال کبیسه شمسی الزامی.
- **اعداد:** نمایش فارسی اعداد در UI (`toPersianDigits`).

## ۷. معماری امنیت

| لایه | پیاده‌سازی |
|---|---|
| احراز هویت | ورود با موبایل/ایمیل + رمز (bcrypt)، throttle ۵ تلاش/دقیقه بر اساس IP+نام کاربری، قفل تدریجی، session regenerite پس از ورود |
| نشست | `sameSite=lax`، انقضا ۱۲۰ دقیقه، خروج همه‌جا در غیرفعال‌سازی کاربر |
| CSRF | توکن پیش‌فرض Laravel روی همه فرم‌ها |
| SQL Injection | فقط Eloquent/Query Builder با binding؛ بدون raw ورودی کاربر |
| XSS | escape پیش‌فرض Blade (`{{ }}`)؛ ورودی HTML فقط در فیلدهای مشخص‌شده با whitelist پاک‌سازی |
| مجوز | Middleware `permission:` + Policy هر مدل + `Gate::before` مدیر کل؛ تست دسترسی برای هر ماژول |
| دسترسی افقی | Global Scope در مدل‌ها بر اساس مالک/مشتری/بازاریاب + Policy؛ تست «کاربر دیگر» برای هر ماژول |
| آپلود فایل | whitelist mime/extension (تصویر، pdf، zip)، سقف حجم، نام تصادفی، ذخیره خارج public، دانلود فقط با بررسی مجوز و URL امضاشده |
| Rate Limiting | ورود، فرم‌های عمومی سایت (سفارش/مشاوره)، ثبت تیکت |
| اطلاعات مالی | جداول مالی بدون soft delete و بدون مسیر حذف در UI؛ Audit اجباری؛ درخواست‌های دوگانه با unique index مسدود |
| ممیزی | `AuditService` + Observer روی مدل‌های حساس (سند ۰۳ بخش K) — ثبت user، زمان، عملیات، before/after |
| Backup | دستور `php artisan backup:run` سفارشی (mysqldump + فایل‌ها) + مستند بازیابی — فاز ۸ |

## ۸. رویدادها، صف و زمان‌بندی (نقشه اولیه)

| رویداد/وظیفه | مکانیزم | فاز |
|---|---|---|
| ثبت سفارش عمومی | Event `OrderRegistered` → ساخت پرونده/اتصال + اعلان فروش | ۳ |
| تأیید پرداخت | Event `PaymentConfirmed` → Job `CalculateCommissions` (فقط اگر انتساب فعال و ماژول پورسانت فعال) | ۴.۲ |
| انتقال pending→approved→payable | Scheduler روزانه بر اساس `hold_days` قانون | ۴.۲ |
| انقضای انتساب‌ها | Scheduler روزانه `ExpireAttributions` | ۴.۱ |
| اقساط overdue | Scheduler روزانه | ۳/۷ |
| هشدار SLA تیکت | Scheduler هر ۱۵ دقیقه + نمایش در داشبورد پشتیبانی | ۵ |
| یادآورها | Scheduler هر ساعت → اعلان | ۲ |
| خروجی گزارش‌های سنگین | Job صف | ۷ |

**اجرای محلی:** `php artisan serve` + `php artisan queue:work` + `php artisan schedule:work` در سه ترمینال؛ مستند در راهنمای راه‌اندازی.

## ۹. استراتژی تست

| نوع | ابزار | پوشش الزامی |
|---|---|---|
| Unit | PHPUnit | Money، JalaliDate، CommissionEngine (سناریوهای ریاضی مرجع)، RuleResolver |
| Feature | PHPUnit + SQLite in-memory | CRUD هر ماژول، گردش وضعیت‌ها، دسترسی (نقش مجاز/غیرمجاز/افقی)، صحت مالی (موجودی=Σ تراکنش‌ها)، جلوگیری تکراری |
| یکپارچگی بین‌ماژولی | Feature چندمرحله‌ای | سفارش→CRM→داشبورد→گزارش بازاریاب در یک تست |
| امنیت | Feature | SQLi (binding)، XSS (escape)، CSRF (توکن)، دسترسی مستقیم URL، آپلود غیرمجاز، دستکاری مبلغ |

**محدودیت صریح (طبق اصل سند):** در محیط توسعه فعلی MariaDB قابل اجرا نیست (بدون دسترسی root)؛ تست‌ها روی SQLite اجرا می‌شوند و این محدودیت در گزارش هر فاز تکرار می‌شود. Migrationها portable نوشته می‌شوند تا روی MySQL/MariaDB (استقرار نهایی) بدون تغییر اجرا شوند؛ ویژگی‌های خاص MySQL (مثل ایندکس FULLTEXT) استفاده نمی‌شود.

## ۱۰. پیکربندی محیط (.env کلیدی)

```
APP_LOCALE=fa          APP_TIMEZONE=Asia/Tehran
APP_FAKER_LOCALE=fa_IR
DB_CONNECTION=mysql    # در تست‌ها: sqlite (phpunit.xml)
QUEUE_CONNECTION=database
SESSION_DRIVER=database
CACHE_STORE=database
FILESYSTEM_DISK=local  + دیسک خصوصی documents
MLM_MULTI_LEVEL_ENABLED=false   # پرچم انطباق حقوقی — فقط مدیر کل
ATTRIBUTION_WINDOW_DAYS=30
COMMISSION_DEFAULT_HOLD_DAYS=14
```

## ۱۱. معیار پذیرش معماری (برای همه فازها)

1. هیچ منطق تجاری در Controller نیست (بازبینی).
2. هر عملیات تغییر داده در Service با تراکنش است.
3. هر مدل حساس Policy و تست دسترسی دارد.
4. هر صفحه به Backend واقعی متصل است — صفحه نمایشی ممنوع.
5. متن‌ها از `lang/fa` می‌آیند.
6. `php artisan test` سبز قبل از تحویل فاز.

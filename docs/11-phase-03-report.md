# گزارش تحویل فاز ۳ — محصولات، تعرفه نسخه‌دار، سایت عمومی، سفارش آنلاین، پیش‌فاکتور، قرارداد و پرداخت

> تاریخ: ۱۴۰۵/۰۹/۱۳ — نسخه ۱.۰
> وضعیت: ✅ تکمیل و تأیید با تست‌های خودکار + تست E2E روی سرور زنده

## ۱. نام مرحله

فاز ۳ — فروش و کاتالوگ: محصولات، تعرفه نسخه‌دار، سایت عمومی، سفارش آنلاین، پیش‌فاکتور، قرارداد، پرداخت

## ۲. هدف مرحله

پیاده‌سازی کامل چرخه فروش از دید مشتری و کارشناس:
- کاتالوگ محصولات با تعرفه **نسخه‌دار** (تغییر قیمت هرگز سفارش قبلی را تغییر نمی‌دهد — Snapshot)
- سایت عمومی با صفحه اصلی، محصولات، تعرفه‌ها، فرم سفارش آنلاین، درخواست مشاوره، درباره ما و تماس
- ثبت سفارش عمومی با کد معرف خام (`orders.ref_code`) برای انتساب در فاز ۴
- گردش کار کامل: سفارش → پیش‌فاکتور نسخه‌دار → قرارداد → پرداخت با تأیید مدیر مالی
- ماشین وضعیت سفارش با ۱۱ وضعیت و گذارهای کنترل‌شده

## ۳. امکانات پیاده‌سازی‌شده

| بخش | امکانات |
|---|---|
| کاتالوگ | دسته‌بندی، محصول (کد/نامک/شرح/زمان اجرا/پشتیبانی)، امکانات محصول، پلن‌ها، تعرفه نسخه‌دار با تأییدکننده، کمپین با کد کمپین |
| سایت عمومی | صفحه اصلی (Hero/محصولات/مزایا/CTA)، فهرست و جزئیات محصول، جدول تعرفه‌ها، فرم سفارش با انتخاب پلن، صفحه موفقیت با کد پیگیری، فرم مشاوره (ثبت سرنخ)، درباره/تماس |
| سفارش | ثبت عمومی و دستی، Snapshot قیمت، افزودن/حذف قلم، تخفیف مدیریتی ممیزی‌شده، ماشین وضعیت با تاریخچه، کد معرف و کمپین |
| پیش‌فاکتور | صدور نسخه‌دار (هر صدور مجدد نسخه +۱)، ارسال/پذیرش/رد، انقضای خودکار (Scheduler)، برگ قابل چاپ |
| قرارداد | ایجاد از سفارش با اقلام Snapshot، امضا → سفارش «قرارداد امضا شد»، خاتمه/فسخ با دلیل، اقساط چندگانه |
| پرداخت | ثبت با وضعیت «در انتظار تأیید»، تأیید انحصاری مدیر مالی، اتصال به قسط، جلوگیری از تأیید تکراری، به‌روزرسانی خودکار وضعیت سفارش (پرداخت جزئی/کامل) |
| امنیت | RBAC سراسری، محدوده افقی مالک/همه، audit با before/after، اعتبارسنجی سرور، rate limit روی فرم‌های عمومی |
| اعلان | اعلان دیتابیسی «سفارش جدید» به مدیران فروش |

## ۴. فایل‌های ایجادشده

```
app/Enums/OrderStatus.php, QuotationStatus.php, PaymentStatus.php, ContractStatus.php
app/Models/Product.php(+code, currentPrice, minPrice, orders), ProductCategory, ProductFeature,
app/Models/ProductPlan, ProductPrice, Discount, Campaign, Order, OrderItem, OrderStatusHistory,
app/Models/Quotation, Contract(+creator), ContractItem, Payment(+creator), PaymentInstallment(+payment)
app/Services/Sales/CatalogService.php (تعرفه نسخه‌دار + تأیید)
app/Services/Sales/OrderService.php (عمومی/دستی، Snapshot، ماشین وضعیت، تخفیف، refreshAfterPayment)
app/Services/Sales/QuotationService.php (نسخه‌گذاری، ارسال/پذیرش/رد)
app/Services/Sales/ContractService.php (ایجاد از سفارش، امضا، اقساط)
app/Services/Sales/PaymentService.php (ثبت/تأیید/رد، قسط، بدون تکرار)
app/Http/Controllers/Admin/{Product,Price,Campaign,Order,Quotation,Contract,Payment}Controller.php
app/Http/Controllers/PublicSite/{Home,PublicProduct,PublicOrder,Page}Controller.php
app/Http/Requests/PublicOrderRequest, ConsultRequest, StoreProductRequest, UpdateProductRequest,
app/Http/Requests/StorePriceRequest, StoreCampaignRequest, CreateQuotationRequest,
app/Http/Requests/CreateContractRequest, StorePaymentRequest
app/Policies/{Order,Quotation,Contract,Payment}Policy.php
app/Notifications/NewOrderNotification.php
app/Console/Commands/ExpireQuotations.php, MarkOverdueInstallments.php
database/migrations/2026_01_03_000001_create_catalog_tables.php
database/migrations/2026_01_03_000002_create_sales_tables.php
database/seeders/CatalogDemoSeeder.php (۳ محصول ۴۰/۸۰/۴۰M + پلن‌ها + تعرفه + کمپین)
resources/views/layouts/public.blade.php + public/{home,about,contact,consult}.blade.php
resources/views/public/products/{index,show,pricing}.blade.php
resources/views/public/order/{form,success}.blade.php
resources/views/admin/products/{index,_form,create,edit,show}.blade.php
resources/views/admin/prices/{index,create}.blade.php
resources/views/admin/campaigns/{index,_form,create,edit}.blade.php
resources/views/admin/orders/{index,create,show}.blade.php
resources/views/admin/quotations/{index,show}.blade.php
resources/views/admin/contracts/{index,show}.blade.php
resources/views/admin/payments/{index,create,show}.blade.php
public/assets/css/public.css (هویت برند مشکی/طلایی، RTL، ریسپانسیو)
tests/Feature/{CatalogTest,PublicOrderTest,OrderWorkflowTest,QuotationContractTest,PaymentTest}.php
```

## ۵. فایل‌های تغییرکرده

- `routes/web.php` — ۱۰ روت عمومی (با throttle) + ۳۳ روت ادمین با `permission:`
- `routes/console.php` — انقضای پیش‌فاکتور و اقساط overdue (روزانه)
- `app/Support/helpers.php` — `money_fa()` (ریال→تومان فارسی) و `toman_to_rial()`
- `app/Support/…` — رجیستری مجوزها از قبل آماده بود (catalog.* / sales.*)
- `config/menu.php` — گروه «محصولات» (تعرفه‌ها/کمپین‌ها) و «فروش» (پیش‌فاکتورها/پرداخت‌ها)
- `.env` — `APP_PHASE=3`
- `database/seeders/DatabaseSeeder.php` (+CatalogDemoSeeder)
- `database/seeders/RolesAndPermissionsSeeder.php` — sales-manager: `crm.* sales.* catalog.*`؛ sales-agent: +`sales.order.edit/cancel, sales.contract.view, catalog.product/price.view`؛ finance-manager: +`sales.order.view(_all), sales.contract.view(_all)`
- `public/assets/css/app.css` — بدون تغییر (استفاده مشترک)

## ۶. جداول ایجادشده (۱۴)

`product_categories`, `products`, `product_features`, `product_plans`, `product_prices`, `discounts`, `campaigns`
`orders`, `order_status_histories`, `order_items`, `quotations`, `contracts`, `contract_items`, `payments`, `payment_installments`

مبالغ در همه جداول به **ریال** ذخیره می‌شوند؛ نمایش تومان با `money_fa()`.

## ۷. روابط کلیدی و منطق نسخه‌دار

- `ProductPrice` (نسخه‌دار): رکورد جدید با `valid_from`؛ رکورد قبلی `is_active=false` و `valid_to=now()`؛ بدون حذف. تعرفه محصول و تعرفه پلن جدا هستند.
- `OrderItem` Snapshot: `product_name`, `plan_title`, `unit_price` ذخیره می‌شوند — تغییر تعرفه/حذف محصول اثر ندارد (`restrictOnDelete`).
- `Quotation` نسخه‌دار per order (`version`++).
- `Contract.items` از Snapshot سفارش ساخته می‌شود.
- `Order::confirmedPaid()` فقط پرداخت‌های `confirmed` را می‌شمارد.
- گذارهای وضعیت: `OrderStatus::allowedTransitions()`؛ «ازدست‌رفته/لغوشده» علت الزامی.

## ۸. صفحات ایجادشده (متصل به Backend)

**عمومی (۱۰ صفحه):** `/` خانه · `/products` · `/products/{slug}` · `/pricing` · `/order/{slug}` · `/order/success/{code}` · `/consult` · `/about-us` · `/contact-us` + فرم‌های CSRF با throttle `10,1`

**پنل (۱۷ صفحه):** محصولات (۴) · تعرفه‌ها (۲) · کمپین‌ها (۳) · سفارش‌ها (۳) · پیش‌فاکتورها (۲) · قراردادها (۲) · پرداخت‌ها (۳)

## ۹. تست‌های اجراشده

| فایل | تعداد | پوشش |
|---|---|---|
| CatalogTest | 11 | سایت عمومی، پنهان‌سازی منتشرنشده، دسترسی پنل، CRUD محصول، نسخه‌دار تعرفه، تأیید تعرفه |
| PublicOrderTest | 8 | فرم عمومی، قیمت سرور، کد معرف/کمپین، اتصال مشتری تکراری، رد پلن بی‌تعرفه، صفحه موفقیت |
| OrderWorkflowTest | 10 | سفارش دستی، Snapshot پس از تغییر تعرفه، ماشین وضعیت، علتِ lost، تخفیف، دسترسی افقی |
| QuotationContractTest | 9 | نسخه‌گذاری، send/accept/reject، محدودیت قرارداد، امضا→وضعیت سفارش، اقساط، دسترسی افقی |
| PaymentTest | 10 | pending، تأیید مدیر مالی، جزئی/کامل، تأیید دوباره، رد، قسط، بدون رگرسیون قرارداد امضاشده |
| مجموع فاز ۳ | **48** | + تست‌های قبلی ۶۷ |

تست E2E با curl روی سرور زنده: ثبت سفارش عمومی (ref=NOWRUZ1405)، ورود ادمین، تغییر وضعیت، صدور/ارسال/پذیرش پیش‌فاکتور، ایجاد و امضای قرارداد، ثبت اقساط، ثبت پرداخت، تأیید توسط مدیر مالی، و ۴۰۳ برای کارشناس پشتیبانی روی همه مسیرهای فروش + نادیده‌گرفتن `amount` دستکاری‌شده.

## ۱۰. نتیجه تست‌ها

- **php artisan test: 121 passed (440 assertions) — 0 failed** (۶۷ تست فازهای ۱–۲ + ۴۸ تست فاز ۳ + ۶ تست قبلی پایه)
- `migrate:fresh --seed` سبز — ۳ محصول، ۶ پلن، ۹ تعرفه، ۱ کمپین، ۱۵۴ مجوز
- E2E زنده: سفارش `ORD-2612-0001` (۶۰M تومان، پلن حرفه‌ای، کد معرف NOWRUZ1405 → کمپین)، پیش‌فاکتور `QTN-2612-0001` پذیرش‌شده، قرارداد `CTR-2612-0001` امضاشده، پرداخت `PAY-2612-0001` تأیید مدیر مالی، قسط ۱ «پرداخت‌شده»
- ممیزی: order.created / order.status_changed / quotation.* / contract.* / payment.registered / payment.confirmed با before/after

## ۱۱. خطاهای شناسایی‌شده و رفع‌شده

| خطا | ریشه | رفع |
|---|---|---|
| Seeder: «no column name» | جدول‌ها `title` بودند نه `name` | تطبیق Seeder/کنترلرها با اسکیما |
| «no column updated_at» | product_plans/features بدون timestamps | `$timestamps=false` در مدل |
| missing ProductFeature model | مدل نوشته نشده بود | ایجاد مدل |
| 500 در فهرست محصولات | رابطه `orders()` مستقیم روی orders | `hasManyThrough` از order_items |
| Snapshot خراب؟ — قیمت جدید ۹۰M به‌جای ۹۰۰M | StorePriceRequest تبدیل تومان→ریال نداشت | تبدیل در کنترلر |
| پرداخت قسط ۲۰M ثبت شد نه ۲۰۰M | StorePaymentRequest بدون تبدیل تومان→ریال | تبدیل در prepareForValidation |
| 500 در show سفارش/پرداخت/قرارداد | روابط creator و allowedTransitions (array→collection) | رفع مدل/کنترلر |
| 403 مدیر مالی روی قرارداد | نبود مجوز view(view_all) قرارداد/سفارش | افزودن مجوزهای فقط‌خواندنی به نقش مدیر مالی |
| تست‌ها با مبلغ اشتباه (math تست) | تومان/ریال در انتظار تست | اصلاح انتظار تست |

## ۱۲. اصلاحات انجام‌شده

- `money_fa()` کاما فارسی (٫) دارد و واحد تومان می‌گذارد — ورودی همه فرم‌های مالی تومان است، ذخیره ریال.
- منوی پنل با `APP_PHASE=3` فعال شد.
- تعرفه بدون تأیید، `is_active=false` می‌ماند؛ تأیید با مجوز `catalog.price.approve`.
- پرداختِ سفارشِ لغوشده/ازدست‌رفته مسدود؛ تأییدِ پرداختِ سفارشِ «قرارداد امضا شد» وضعیت را عقب نمی‌برد.

## ۱۳. مشکلات باقی‌مانده / محدودیت‌ها

- کد معرف فقط خام ذخیره می‌شود (`orders.ref_code`) — تبدیل به بازاریاب/انتساب طبق تعریف فاز ۴.
- تخفیف `discounts` و `campaign` تنها به‌صورت ثبت/مدیریت است؛ اعمال تخفیف روی اقلام در فاز ۴ با موتور پورسانت تکمیل می‌شود.
- درگاه پرداخت آنلاین واقعی نداریم (طبق محدودیت پروژه بدون سرویس خارجی) — پرداخت «ثبت دستی + تأیید مالی» است.
- تاریخ‌های input قرارداد/اقساط میلادی هستند؛ نمایش Jalali در همه UI انجام شده، ورود Jalali در فاز ۵+ (ابزار تقویم) اضافه می‌شود.

## ۱۴. پیش‌نیاز فاز بعد (فاز ۴ — شبکه بازاریابی و پورسانت)

- `orders.ref_code` و `orders.attribution_id` آماده — جدول attributions/marketers/visits ساخته شود و کد به بازاریاب تبدیل شود (پنجره پیش‌فرض ۳۰ روز).
- `orders.campaign_id` برای کمپین‌ها پر می‌شود — آمار کمپین در گزارش بازاریابی استفاده می‌شود.
- نقش‌های marketer / sales-representative / marketing-manager با مجوزهای mlm.* از قبل تعریف شده‌اند.
- مشتری با `owner_user_id` و اعلان‌های دیتابیسی زنجیره اعلان بازاریاب را ممکن می‌کند.
- موتور پورسانت مستقل، کیف پول دفتری و برداشت ۶-وضعیتی بر اساس `payments.confirmed` محاسبه می‌شود (فقط فروش واقعی).

## ۱۵. بازطراحی هویت بصری (طبق تصویر مرجع کاربر)

- تم لوکس مشکی/سرمه‌ای/طلایی در **همه لایه‌ها**: سایت عمومی، پنل ادمین، صفحات ورود/ثبت‌نام — با همان نام کلاس‌ها (بدون شکستن ویوها).
- **سایت عمومی:** نوار بالای تماس (از تنظیمات `site_phone`/`site_email` قابل ویرایش در پنل)، هدر سه‌بخشی با لوگوی الماس مرکزی، Hero سینمایی با افکت نور و الماس SVG، ۵ کارت مزیت شیشه‌ای، شبکه محصولات با قیمت واقعی، پنل آمار زنده از دیتابیس (مشتریان/سفارش‌ها/محصولات/فروش تأییدشده — بدون داده ساختگی)، نوار CTA و فوتر طلایی.
- **پنل ادمین:** سایدبار تیره با هایلایت طلایی فعال، کارت‌های KPI با گرادیان طلایی و hover، جدول‌ها/فرم‌ها/مودال/توست تیره، انیمیشن fadeUp و افکت glow کنترل‌شده.
- **داشبورد مدیریتی:** +KPIهای فروش (سفارش فعال/فروش تأییدشده/پرداخت در انتظار)، نمودار ستونی SVG فارسی ۶ ماه اخیر (کامپوننت `x-chart-bars` — vanilla، بدون فریم‌ورک)، جدول آخرین سفارش‌ها — همه از دیتابیس واقعی.
- تنظیمات جدید: `site_phone` و `site_email` در گروه «عمومی» (تنظیمات → عمومی).
- نمودار پورسانت و درخت شبکه بازاریابان با همین زبان بصری در فاز ۴ پیاده می‌شود.
- تست پس از بازطراحی: **121 passed / 440 assertions** — بدون شکست.

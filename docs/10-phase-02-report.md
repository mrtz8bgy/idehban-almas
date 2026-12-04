# گزارش تحویل — فاز ۲: CRM و مدیریت مشتریان (M01)

**پروژه:** سامانه جامع ایده‌بان الماس
**تاریخ:** ۶ آذر ۱۴۰۵ (۵ دسامبر ۲۰۲۶)
**وضعیت:** ✅ **تکمیل‌شده و تست‌شده** — ۶۷ تست سبز (۲۳۴ assertion) + سناریوی E2E واقعی با curl

---

## ۱. نام مرحله
فاز ۲ — CRM: پرونده یکتای مشتری، سرنخ و قیف فروش قابل تنظیم، فعالیت‌ها و پیگیری، یادآورها با اعلان، تبدیل سرنخ با ضدتکرار، انتقال مالکیت با ممیزی، گزارش نرخ تبدیل.

## ۲. هدف مرحله
پیاده‌سازی کامل ماژول M01 طبق سند ۰۷ با معیارهای پذیرش تعیین‌شده، روی هسته RBAC فاز ۱.

## ۳. امکانات پیاده‌سازی‌شده

1. **پرونده مشتری تب‌بندی‌شده:** اطلاعات تماس/کسب‌وکار، مخاطبین، فعالیت‌ها، یادداشت‌ها (با حفظ خصوصی‌بودن فقط برای صاحبش)، تب سفارش‌ها (آماده فاز ۳)، کد یکتای خودکار `CUST-YYYY-NNNN`، پشتیبانی از شخص حقیقی/حقوقی (کد ملی/اقتصادی/شماره ثبت)، شبکه‌های اجتماعی، منبع جذب و بازاریاب معرف.
2. **تشخیص مشتری تکراری:** موبایل UNIQUE + چک سرویس با پیام واضح؛ اعتبارسنجی سمت سرور.
3. **سرنخ و قیف فروش قابل تنظیم:** جدول `lead_statuses` با ۱۲ مرحله seed سند اصلی + منابع جذب؛ همه گذارها با تاریخچه `lead_histories` (از ← به ← ثبت‌کننده ← یادداشت)؛ **علت ازدست‌رفتن برای وضعیت lost الزامی**؛ پیگیری بعدی قابل تنظیم.
4. **گزارش نرخ تبدیل:** چیپ‌های قیف روی فهرست سرنخ‌ها با شمارش هر مرحله + محاسبه و نمایش نرخ تبدیل (نسبت «فروش موفق» به کل) — مقادیر فارسی با ممیز فارسی.
5. **تبدیل سرنخ به مشتری:** یک‌کلیک؛ اگر پرونده با همان موبایل موجود باشد **اتصال** انجام می‌شود نه ایجاد رکورد؛ idempotent؛ ثبت ممیزی `lead.converted` با نشانگر existing/new؛ اتصال دوسویه lead↔customer.
6. **انتقال مالکیت:** فقط با مجوز `crm.customer.transfer`؛ ممیزی با نام و شناسه مالک قبلی/جدید.
7. **فعالیت‌ها:** تماس/جلسه/پیامک/ایمیل/یادداشت با نتیجه مذاکره و «پیگیری بعدی»؛ اعتبارسنجی زمان گذشته/آینده.
8. **یادآورها:** شخصی، قابل اتصال به پرونده/سرنخ، وضعیت pending/done/canceled؛ **دستور Scheduler** (`crm:send-reminder-notifications` هر ساعت) اعلان درون‌برنامه‌ای می‌فرستد و با `notified_at` از ارسال تکراری جلوگیری می‌کند.
9. **محدوده افقی:** کارشناس فروش فقط پرونده‌ها/سرنخ‌های خودش (ایندکس، نمایش، ویرایش، حذف، تبدیل)؛ مدیر با `view_all` همه را می‌بیند؛ تست‌شده با URL مستقیم → 403.
10. **جست‌وجوی سراسری** توسعه یافت: مشتریان + سرنخ‌ها + کاربران بر اساس مجوز.
11. **داشبورد نقش‌محور:** KPI مشتریان/سرنخ فعال/سرنخ جدید ماه + ویجت «پیگیری‌ها و یادآورهای امروز» با لینک مستقیم به پرونده.
12. **منو و فازبندی:** `APP_PHASE=2` → گروه منوی CRM فعال شد (مشتریان/سرنخ‌ها/یادآورها)؛ Breadcrumbهای جدید.

## ۴. فایل‌های ایجادشده

**Migration:** `2026_01_02_000001_create_crm_tables` (۹ جدول)
**Models (9):** Customer، CustomerContact، CustomerNote، CustomerActivity، Lead، LeadStatus، LeadSource، LeadHistory، Reminder
**Enums (3):** CustomerType، ActivityType، ReminderStatus
**Services (3):** `Crm\{CustomerService، LeadService، ReminderService}`
**Policies (2):** CustomerPolicy، LeadPolicy (محدوده افقی + اقدام‌ها)
**Requests (8):** Store/UpdateCustomer، Store/UpdateLead، LeadStatus، StoreReminder، StoreCustomerActivity
**Controllers (3):** Admin\{CustomerController (با storeContact/storeNote/storeActivity)، LeadController (با setStatus/convert)، ReminderController}
**Console:** `SendReminderNotifications` + `app/Notifications/ReminderDueNotification` + ثبت Schedule در `routes/console.php`
**Routes:** ۱۷ مسیر جدید با Middleware permission
**Views (11):** customers (index/create/edit/_form/show تب‌بندی‌شده)، leads (index با قیف/create/edit/show با تاریخچه)، reminders (index/create)
**Seeders:** `LeadFunnelSeeder` (۱۲ مرحله + ۸ منبع)
**Tests (3):** CustomerTest (۱۲)، LeadTest (۱۰)، ReminderTest (۴)
**Assets:** CSS (tabs/فیف/timeline/modal/follow-box) و JS (تب‌ها و مودال‌ها)

## ۵. فایل‌های تغییرکرده
`routes/web.php` (importها + روت‌های CRM)، `config/menu.php` (گروه CRM + عناوین)، `DatabaseSeeder` (+LeadFunnelSeeder)، `app/Http/Controllers/Admin/{DashboardController، SearchController}`، `resources/views/admin/{dashboard، search}`، `.env` (APP_PHASE=2)، `public/assets/{css/app.css، js/app.js}`، `README.md` (جدول وضعیت).

## ۶. جداول ایجادشده (۹)
customers، customer_contacts، customer_notes، customer_activities، lead_sources، lead_statuses، leads، lead_histories، reminders

## ۷. روابط دیتابیس
customers→users (owner/rereferrer/panel UNIQUE)، customers UNIQUE mobile، leads→lead_statuses/source/users + converted_customer_id→customers (nullOnDelete) + converted_customer_id/converted_at، lead_histories→leads + از/به وضعیت، customer_*→customers CASCADE، reminders→users + nullableMorphs remindable؛ ایندکس‌های عملیاتی: (owner_user_id, status)، (user_id, next_follow_up_at)، (customer_id, occurred_at)، follow_up_at.

## ۸. صفحات ایجادشده (متصل به Backend)
فهرست مشتریان + فیلتر/جست‌وجو، ایجاد/ویرایش، **پرونده مشتری با ۵ تب** (اطلاعات، فعالیت‌ها+فرم ثبت، مخاطبین+فرم، یادداشت‌ها+فرم، سفارش‌ها placeholder)، مودال انتقال مالکیت؛ فهرست سرنخ‌ها با **نوار قیف فروش و نرخ تبدیل**، ایجاد/ویرایش، جزئیات سرنخ (تاریخچه + فرم تغییر مرحله + دکمه تبدیل)، یادآورها (فهرست با اقدام‌ها + ایجاد با اتصال به پرونده/سرنخ).

## ۹. تست‌های اجراشده
**PHPUnit (۶۷ تست کل؛ ۲۵ تست جدید فاز ۲):**
- CRUD مشتری + کد خودکار + **رد موبایل تکراری** + ممیزی ایجاد/ویرایش/حذف نرم
- **محدوده افقی:** کارشناس فقط مال خودش (ایندکس)، URL مستقیم پرونده دیگر → 403 برای show/edit/update/destroy، مدیر با view_all همه
- انتقال مالکیت: بدون مجوز → 403؛ با مجوز → ممیزی با owner_id قبل/بعد
- مخاطب/یادداشت/فعالیت + **رد فعالیت با زمان آینده**
- سرنخ: کد خودکار + وضعیت اول «جدید» + تاریخچه ثبت، تغییر وضعیت با از/به، **علت ازدست‌رفتن الزامی**، تبدیل → ایجاد پرونده، تبدیل با پرونده موجود → اتصال بدون رکورد جدید، **idempotent بودن تبدیل**، بدون مجوز تبدیل → 403، قیف و نرخ تبدیل در صفحه
- یادآور: ایجاد/انجام، **تغییر یادآور کاربر دیگر مسدود**، **Scheduler: اعلان + notified_at + بدون اعلان تکراری**، رد سررسید گذشته

**تست دود واقعی (curl روی سرور):** ایجاد مشتری با کد خودکار، ایجاد سرنخ، تغییر وضعیت به دمو (۲ ردیف تاریخچه)، تبدیل → پرونده جدید متصل، ممیزی ثبت‌شده، **403 افقی برای کارشناس روی پرونده مدیر**، همه ۷ صفحه CRM → 200، منوی CRM ظاهر شد.

## ۱۰. نتیجه تست‌ها
✅ ۶۷ تست سبز / ۲۳۴ assertion؛ `migrate:fresh --seed` سبز؛ سناریوی E2E کامل سبز.

## ۱۱. خطاهای شناسایی‌شده و رفع‌شده
1. `$this->authorize()` بدون trait در CustomerController/LeadController → افزودن `AuthorizesRequests`.
2. عدم import `Illuminate\Http\Request` در ReminderController → رفع (نام کلاس به namespace کنترلر رزولوو می‌شد).
3. فرمت نرخ تبدیل با ممیز انگلیسی → ممیز فارسی «٫» در view اعمال شد.
4. تست مالکیت یادآور با کاربر بدون مجوز CRM به 403 می‌رسید پیش از چک مالکیت → تست با کاربر دارای مجوز اصلاح شد (رفتار سامانه صحیح بود).

## ۱۲. اصلاحات انجام‌شده
تمام موارد بند ۱۱ + افزودن «no-placeholder» برای انتخاب مسئول پرونده در فرم مشتریان توسط کاربران بدون مجوز transfer.

## ۱۳. مشکلات باقی‌مانده / محدودیت‌ها
1. رابط کشیدنی (drag&drop) قیف فعلاً چیپ‌محور است؛ Kanban کشیدنی در فاز ۸ (بهبود UI) قابل افزودن است — قواعد وضعیت سمت سرور مستقل از UI است.
2. تب سفارش‌ها/قراردادها در پرونده مشتری placeholder است و در فاز ۳ پر می‌شود.
3. اعلان یادآور درون‌برنامه‌ای است (بدون پیامک — طبق دامنه نسخه اول).
4. SQLite در محیط توسعه/پیش‌نمایش؛ استقرار نهایی MySQL (بدون تغییر Migration).

## ۱۴. پیش‌نیاز فاز بعد (فاز ۳ — محصولات، تعرفه، سفارش، قرارداد، پرداخت پایه)
1. تأیید کارفرما برای شروع فاز ۳.
2. Migrationهای دامنه C و D: product_categories/products/product_features/product_plans/product_prices/discounts/campaigns + orders/order_items/quotations/contracts/contract_items/payments/payment_installments.
3. صفحه عمومی سایت + ردیابی اولیه پارامتر ref (پیوند به فاز ۴).
4. بدون پکیج جدید (در صورت انتخاب خروجی PDF پیش‌فاکتور، بارryvdh/laravel-dompdf پیش از نصب از نظر سازگاری بررسی می‌شود؛ جایگزین: خروجی چاپ HTML).

### وضعیت مرحله
**تکمیل‌شده و تست‌شده** — آماده بازبینی؛ پس از تأیید، فاز ۳ آغاز می‌شود.

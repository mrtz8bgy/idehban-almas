# گزارش فاز صفر ماژول هوش مصنوعی — شناخت سامانه و نقشه اجرایی

> پروژه: ایده‌بان الماس · نسخه بررسی‌شده: مخزن گیت `HEAD = 100974c (fix-error-admin-panel)`
> تاریخ: ۱۴۰۵/۰۹/۱۳ · وضعیت: **فقط بررسی — هیچ کد، جدول یا تنظیمی تغییر نکرده است.** تنها فایل اضافه‌شده همین گزارش است.

---

## ۰. خلاصه مدیریتی

| موضوع | نتیجه |
|---|---|
| سلامت سامانه فعلی | ✅ همه ۲۲۱ تست موجود (۹۶۶ assertion) پاس شدند؛ صفحات عمومی و پنل پاسخ 200 می‌دهند. |
| آمادگی معماری | ✅ مناسب. لایه Service، Form Request، Policy، رجیستری مجوز متمرکز و AuditService وجود دارد و ابزارهای AI می‌توانند مستقیم روی همین‌ها سوار شوند. |
| API / توکن | ❌ سامانه هیچ API، Sanctum یا Passport ندارد. سرور OAuth باید از صفر اضافه شود. |
| مدیریت محتوا (صفحه/مقاله/دسته/برچسب/رسانه) | ❌ **وجود ندارد.** صفحات عمومی Blade ثابت هستند. ۱۴ ابزار محتوا و رسانه فعلاً «پیاده‌سازی‌نشده» گزارش می‌شوند. |
| سازگاری با مسیر `/almas` | ⚠️ تقریباً سازگار است. **یک باگ واقعی پیدا شد:** layout پنل مشتری مسیر CSS را hardcode کرده است (§۷). |
| **مانع ۱ — دسترسی ChatGPT به سرور** | ⛔ `usecode.ir` روی سرور ParsVDS در ایران (کرج) است و از بیرون ایران در دسترس نبود (پس از ۳۰ ثانیه timeout شد). ChatGPT از سرورهای OpenAI در خارج ایران به MCP وصل می‌شود، پس نمی‌تواند به این سرور برسد. |
| **مانع ۲ — فراخوانی OpenAI API از سرور** | ⛔ ایران در فهرست رسمی کشورهای پشتیبانی‌شده OpenAI نیست. فراخوانی‌ها با خطای `403 unsupported_country_region_territory` رد می‌شوند و طبق متن رسمی OpenAI ممکن است حساب کاربری مسدود شود. |
| **مانع ۳ — پلن ChatGPT** | ⚠️ اتصال MCP سفارشی با ابزارهای نوشتنی فقط در پلن‌های Business، Enterprise و Edu کامل است. پلن Pro فقط ابزارهای خواندنی را پشتیبانی می‌کند. ChatGPT کلید API ثابت هم نمی‌پذیرد و فقط OAuth یا «بدون احراز هویت» را قبول می‌کند. |

**جمع‌بندی:** پیاده‌سازی فنی شدنی است و معماری فعلی آن را پشتیبانی می‌کند. اما **«اتصال واقعی ChatGPT» و «چت‌بات مبتنی بر OpenAI» روی میزبان فعلی در ایران عملاً شدنی نیستند.** قبل از فاز ۲ و ۴ باید درباره محل میزبانی تصمیم گرفته شود (§۸).

---

## ۱. روش بررسی

- کد مخزن کلون‌شده خط‌به‌خط در این بخش‌ها بررسی شد: `composer.json`، `bootstrap/app.php`، همه Routeها (`route:list`)، ۵۹ مدل، ۲۴ سرویس، ۱۴ Policy، ۲ Middleware، `config/modules.php`، `config/menu.php`، `config/settings.php`، ۱۷ migration و ۱۳۸ view.
- ساختار دیتابیس از SQLite محلی خوانده شد (۷۰ جدول). dump تولیدی `database/edehban.sql` هم بررسی شد.
- مجموعه کامل تست‌ها اجرا شد.
- مستندات رسمی و جاری بررسی شد: مشخصات MCP نسخه 2026-07-28، راهنمای اتصال MCP سفارشی در ChatGPT، فهرست کشورهای پشتیبانی‌شده OpenAI، و نسخه‌های پکیج‌های رسمی Laravel در Packagist و GitHub.
- دسترسی‌پذیری دامنه فعلی از شبکه بین‌المللی آزموده شد (فقط DNS و HTTP).

---

## ۲. مشخصات فنی استخراج‌شده از پروژه

| مورد | مقدار واقعی |
|---|---|
| Laravel | **12.75.0** (`laravel/framework ^12.0`) |
| PHP | قید composer: `^8.2` · اجرای محلی: **8.3.32** |
| اکستنشن‌های مهم موجود | curl, openssl, mbstring, zip, xml, dom, fileinfo, gd, pdo_mysql, pdo_sqlite, sodium **ندارد** (لازم هم نیست) |
| پکیج‌های جانبی | `morilog/jalali`، `bacon/bacon-qr-code` (فقط همین‌ها؛ وابستگی سبک است) |
| دیتابیس توسعه | SQLite |
| دیتابیس عملیاتی (از روی dump) | **MariaDB 10.4.32** (این نسخه نوع داده VECTOR ندارد؛ VECTOR از MariaDB 11.7 اضافه شد) |
| Session / Cache / Queue | هر سه با درایور `database` · جدول‌های `jobs` و `failed_jobs` موجودند |
| Mail | درایور `log` |
| Frontend | **Blade + CSS اختصاصی** (`public/assets/css/app.css` و `public.css`)، JS ساده (`app.js`) و فونت محلی Vazirmatn. React، Vue و Vite build استفاده نمی‌شوند. |
| Route سلامت | `/up` (پیش‌فرض Laravel) |
| زمان‌بندی | ۶ فرمان در `routes/console.php` (یادآور، پیش‌فاکتور، اقساط، پورسانت، SLA، بکاپ روزانه ۲ بامداد) |
| بکاپ | `backup:run` و `backup:restore` → `storage/app/backups/backup-{stamp}/` |
| Proxy | `trustProxies(at: '*')` (همه پروکسی‌ها معتبر فرض می‌شوند؛ §۷) |

---

## ۳. ساختار کد

```
app/
├─ Console/Commands      7 فرمان (Backup، SLA، Reminder، …)
├─ Enums                 19 Enum وضعیت
├─ Http/Controllers      Admin(38) · Auth(4) · Customer(4) · PublicSite(4) · Profile · Notification
├─ Http/Middleware       EnsurePermission (permission:x.y.z) · EnsureActiveUser (active)
├─ Http/Requests         33 Form Request
├─ Models                59 مدل
├─ Notifications         4 اعلان (database channel)
├─ Policies              14 Policy (مالکیت + view_all)
├─ Services              Cms · Core(Audit, Settings) · Crm · Finance · Mlm · Org · Project · Sales · Support
└─ Support               PermissionRegistry · helpers.php
```

**الگوی واقعی پروژه:** Controller لاغر → Form Request → Service داخل `DB::transaction` → `AuditService::record()` (قبل/بعد) → Policy/Gate.
ماژول AI هم باید دقیقاً همین الگو را دنبال کند.

**استثناهای مهم** (منطق تجاری داخل کنترلر است و در سرویس نیست). این موارد برای استفاده در ابزارهای MCP اهمیت دارند:

| محل | منطق | اثر بر ماژول AI |
|---|---|---|
| `Admin/ProductController` | ایجاد، ویرایش، حذف، انتشار و ویژگی‌های محصول | برای ابزارهای create/update/delete_product باید به سرویس منتقل شود |
| `Admin/DashboardController`، `ManagementDashboardController` | آمار داشبورد با محدودسازی بر اساس مجوز | برای get_dashboard، get_sales_summary و … |
| `Admin/SupportReportController` | گزارش پشتیبانی | برای get_ticket_statistics |
| `Admin/FinanceReportController` | گزارش مالی (بخشی از آن در FinanceService است) | برای گزارش فروش و مالی |
| `Admin/SearchController` | جستجوی سراسری | برای search_site |
| `PublicSite/PageController@consultStore` | ثبت سرنخ از فرم مشاوره | برای ثبت سرنخ از چت‌بات |

> طبق قانون «منطق تجاری تکرار نشود»، این منطق‌ها باید **بدون تغییر رفتار** به سرویس منتقل شوند و هم کنترلر فعلی و هم ابزار AI از همان سرویس استفاده کنند. این کار تغییر در ماژول قدیمی است و تأیید شما را لازم دارد (§۱۲، بند C3 تا C5).

---

## ۴. احراز هویت، نقش‌ها و مجوزها

- **ورود:** موبایل + رمز عبور با Session (`/login`). صفحه جداگانه `/admin/login` وجود ندارد. ثبت‌نام، فراموشی رمز و قفل پس از تلاش ناموفق (از تنظیمات امنیت) موجود است.
- **نقش‌ها (۱۳):** super-admin (۱۵۷ مجوز)، sales-manager (۶۵)، finance-manager (۳۶)، sales-agent (۲۴)، tech-manager (۲۱)، content-manager (۲۰)، marketing-manager (۱۹)، support-manager (۱۲)، marketer (۷)، sales-representative (۶)، support-agent (۵)، developer (۳)، customer (۳).
- **مجوزها:** ۱۵۷ مجوز با قالب `module.entity.action` که از `config/modules.php` تولید می‌شوند (تنها منبع تعریف). هر مجوز به‌صورت پویا Gate تعریف می‌شود و `Gate::before` همه دسترسی‌ها را به super-admin می‌دهد.
- **محدوده داده:** Policyها مالکیت را بررسی می‌کنند (`owner_user_id`). مجوز `*.view_all` محدودیت مالکیت را برمی‌دارد.
- **ممیزی:** جدول `audit_logs` با old/new، IP و User-Agent ثبت می‌شود.

**پیامد برای MCP:** هر توکن OAuth به یک کاربر واقعی تعلق می‌گیرد. دسترسی نهایی هر ابزار از اشتراک این سه مورد به دست می‌آید:

```
مجوز RBAC کاربر  ∩  Scopeهای اتصال  ∩  فعال‌بودن ابزار در پنل AI
```

به این ترتیب همان Policyهای فعلی (مثلاً «فقط مشتریان خودم») در ChatGPT هم اعمال می‌شوند و منطق مجوز تکرار نمی‌شود.

---

## ۵. نقشه ماژول‌ها و قابلیت‌های واقعی

| ماژول | جداول اصلی | سرویس | وضعیت |
|---|---|---|---|
| سازمان (کاربر، نقش، واحد، شرح وظایف) | users, roles, permissions, departments, job_* | UserService, RoleService, DepartmentService | ✅ کامل |
| CRM (مشتری، سرنخ، فعالیت، یادداشت، یادآور) | customers, leads, lead_*, customer_*, reminders | CustomerService, LeadService, ReminderService | ✅ کامل |
| کاتالوگ (محصول، پلن، ویژگی، تعرفه، تخفیف، کمپین) | products, product_*, discounts, campaigns | CatalogService (فقط تعرفه) + ProductController | ✅ کامل (منطق محصول در کنترلر است) |
| فروش (سفارش، پیش‌فاکتور، قرارداد، پرداخت، اقساط) | orders, order_*, quotations, contracts, payments, payment_installments | OrderService, QuotationService, ContractService, PaymentService | ✅ کامل |
| شبکه بازاریابی و پورسانت | marketers, attributions, referral_visits, commissions, commission_rules | AttributionService, CommissionEngine | ✅ کامل |
| کیف پول و برداشت | wallets, wallet_transactions, withdrawal_requests | WalletService, WithdrawalService | ✅ کامل |
| پشتیبانی (تیکت، SLA، دسته) | tickets, ticket_*, sla_rules | TicketService | ✅ کامل · **تیکت مهمان ممکن نیست** (`opener_id` اجباری است) |
| نیازمندی و پروژه و وظایف | requirements, projects, tasks, … | RequirementService, ProjectService, TaskService | ✅ کامل |
| مالی | financial_*, project_costs | FinanceService, ProjectCostService | ✅ کامل |
| پنل مشتری | — | Portal* controllers | ✅ کامل |
| سیستم (تنظیمات، اسلایدر، ممیزی) | system_settings, site_slides, audit_logs | SettingsService, SlideService, AuditService | ✅ کامل |
| **مدیریت محتوا (صفحه، مقاله، دسته، برچسب، رسانه)** | — | — | ❌ **وجود ندارد** (نقش content-manager هست، اما ماژول CMS نیست) |
| **سؤالات متداول (FAQ)** | — | — | ❌ وجود ندارد (در پایگاه دانش AI پوشش داده می‌شود) |
| **آنالیتیکس بازدید سایت** | فقط referral_visits | — | ⚠️ فقط بازدیدهای لینک معرف |
| **تنظیمات اعلان** | — | — | ❌ وجود ندارد (اعلان‌ها ثابت و database-channel هستند) |

**وضعیت داده دیتابیس فعلی کلون:** ۱۴ کاربر و ۳ محصول. مشتری، سرنخ، سفارش و تیکت **صفر** است، پس در فاز ۲ تست واقعی گزارش‌ها روی داده خالی انجام می‌شود. داده تست فقط داخل تست‌های خودکار (Factory) ساخته می‌شود و در دیتابیس عملیاتی هیچ داده ساختگی ثبت نمی‌شود.

---

## ۶. نگاشت ابزارهای درخواستی MCP به قابلیت‌های واقعی

راهنما: ✅ قابلیت واقعی موجود است · ⚠️ ناقص است یا پیش‌نیاز دارد · ❌ موجود نیست (ساخته نمی‌شود و گزارش می‌شود) · 🔒 عملیات حساس است و تأیید مدیر لازم دارد · **ف** = فاز پیشنهادی

### ۶.۱ عمومی و داشبورد
| ابزار | وضعیت | منبع واقعی | ف |
|---|---|---|---|
| get_site_info | ✅ | SettingsService (general) + APP_URL | 2 |
| get_site_status | ✅ | `/up`، اتصال DB، صف | 2 |
| get_dashboard | ✅ | منطق DashboardController/ManagementDashboard ← انتقال به سرویس | 2 |
| get_system_health | ✅ | DB، cache، صف، فضای دیسک، آخرین بکاپ | 2 |
| get_available_modules | ✅ | PermissionRegistry::grouped() | 2 |
| get_available_tools | ✅ | رجیستری ابزار AI (فیلترشده بر اساس مجوز کاربر) | 2 |
| search_site | ✅ | منطق SearchController ← انتقال به سرویس | 2 |

### ۶.۲ مدیریت محتوا
| ابزار | وضعیت |
|---|---|
| list/get/create/update/delete/publish_page، list/create/update/publish_article، manage_categories، manage_tags | ❌ **ماژول CMS وجود ندارد.** ساخت این ابزارها بدون ساخت ماژول CMS، ابزار ساختگی می‌شود. پیشنهاد: پروژه مستقل «ماژول وبلاگ/صفحات» بعد از تأیید شما. |
| upload_media / search_media | ❌ کتابخانه رسانه عمومی وجود ندارد (فقط آپلود تصویر محصول و اسلاید هست). |
| «ایجاد پیش‌نویس مقاله» | ❌ تا وقتی ماژول مقاله ساخته نشده، شدنی نیست. |

### ۶.۳ محصولات و خدمات
| ابزار | وضعیت | منبع | ف |
|---|---|---|---|
| list_products / get_product | ✅ | Product + plans + features + قیمت فعال | 2 |
| list_pricing | ✅ | ProductPrice (قیمت‌گذاری snapshot، وضعیت تأیید) | 2 |
| create_product / update_product | ✅ | ProductController ← انتقال به ProductService | 3 |
| update_product_status (انتشار) | ✅ 🔒 | togglePublish | 3 |
| delete_product | ✅ 🔒 | soft delete | 3 |
| update_pricing | ✅ 🔒 | CatalogService::createPrice → گردش‌کار تأیید موجود (approvePrice) | 3 |
| list_services / manage_service_details | ⚠️ موجودیت مستقلی به نام «خدمت» وجود ندارد. خدمات همان محصولات + پلن‌ها + `extra_services` هستند. پیشنهاد: list_services نامی دیگر برای خواندن پلن‌ها و خدمات جانبی باشد. ابزار جدا برای manage_service ساخته نمی‌شود. | 2/3 |

### ۶.۴ سفارش‌ها و فروش
| ابزار | وضعیت | منبع | ف |
|---|---|---|---|
| list_orders / get_order / search_orders / get_order_status | ✅ | Order + OrderPolicy | 2 |
| get_payment_status | ✅ | Payment + اقساط + PaymentPolicy | 2 |
| get_sales_summary / get_sales_report | ✅ | منطق ManagementDashboard و FinanceReport ← سرویس گزارش | 2 |
| «سفارش‌های پرداخت‌نشده» | ✅ | فیلتر وضعیت پرداخت روی Order | 2 |

### ۶.۵ مشتریان و CRM
| ابزار | وضعیت | منبع | ف |
|---|---|---|---|
| list/get/search_customers | ✅ | CustomerPolicy (مالکیت/view_all) | 2 |
| create_customer / update_customer | ✅ | CustomerService::create/update (کنترل یکتایی موبایل موجود است) | 3 |
| list_leads / create_lead / update_lead | ✅ | LeadService | 3 |
| get_customer_history | ✅ | activities + notes + orders + tickets | 2 |
| create_followup / list_followups | ✅ | ReminderService + CustomerService::addActivity | 3 |

### ۶.۶ پشتیبانی
| ابزار | وضعیت | منبع | ف |
|---|---|---|---|
| list_tickets / get_ticket | ✅ | TicketPolicy | 2 |
| create_ticket | ✅ | TicketService::create (کانال admin) | 3 |
| update_ticket (وضعیت) | ✅ | TicketService::changeStatus | 3 |
| reply_to_ticket | ✅ 🔒 | TicketService::reply (پیام به مشتری ارسال می‌شود، پس تأیید لازم دارد) | 3 |
| assign_ticket | ✅ | TicketService::assign | 3 |

### ۶.۷ کاربران و دسترسی‌ها
| ابزار | وضعیت | ف |
|---|---|---|
| list_users / get_user | ✅ (بدون رمز، توکن یا اطلاعات بانکی) | 2 |
| list_roles / list_permissions | ✅ | 2 |
| get_activity_logs | ✅ (audit_logs؛ مقادیر حساس پوشانده می‌شوند) | 2 |
| تغییر نقش کاربران | 🔒 در فهرست ابزارها نیست و پیشنهاد هم نمی‌شود. اگر بخواهید، فقط با تأیید مدیر. | — |

### ۶.۸ تنظیمات
| ابزار | وضعیت |
|---|---|
| get_site_settings | ✅ گروه general |
| get_business_settings | ✅ گروه mlm (پنجره انتساب، پله‌های پورسانت، سقف برداشت) |
| get_notification_settings | ❌ تنظیمات اعلان در سامانه وجود ندارد |

### ۶.۹ گزارش و تحلیل
| ابزار | وضعیت |
|---|---|
| get_sales_statistics / get_customer_statistics / get_product_statistics / get_lead_statistics (قیف سرنخ: LeadService::funnelCounts) | ✅ |
| get_marketer_performance | ✅ (انتساب، فروش، پورسانت). دسترسی فقط با مجوز mlm |
| get_marketing_report | ⚠️ بر اساس کمپین‌ها، انتساب‌ها و بازدیدهای معرف (آنالیتیکس عمومی سایت وجود ندارد) |
| get_analytics | ⚠️ آنالیتیکس بازدید سایت وجود ندارد. فقط داده‌های داخلی سامانه گزارش می‌شوند |

### ۶.۱۰ عملیات فنی
| ابزار | وضعیت |
|---|---|
| get_application_health / get_storage_status | ✅ |
| get_queue_status | ✅ (jobs و failed_jobs) |
| get_backup_status | ✅ (پوشه backups: تعداد، آخرین نسخه، حجم) |
| get_scheduler_status | ⚠️ زمان‌بندی تعریف شده اما «آخرین اجرا» جایی ثبت نمی‌شود. یک heartbeat سبک لازم است |
| get_deployment_information | ⚠️ نسخه Laravel/PHP/محیط ✅؛ commit فقط اگر پوشه .git روی سرور باشد |
| get_error_logs | ⚠️ 🔒 فقط خلاصه پاک‌سازی‌شده از `storage/logs/laravel.log` (بدون stack trace، مسیر و credential) و فقط برای super-admin. دسترسی آزاد به فایل داده نمی‌شود |

**آمار کل:** از **۷۷ ابزار** درخواستی:
- **۵۵ ابزار** قابلیت واقعی کامل دارند.
- **۶ ابزار** ناقص‌اند یا پیش‌نیاز دارند: list_services، get_marketing_report، get_analytics، get_scheduler_status، get_deployment_information و get_error_logs.
- **۱۶ ابزار** **ساخته نمی‌شوند**، چون قابلیت پشتیبان آن‌ها در سامانه وجود ندارد: ۱۴ ابزار محتوا و رسانه، get_notification_settings و manage_service_details.

---

## ۷. سازگاری با دامنه و مسیر نصب (`/almas`)

### نتایج بررسی کد
| مورد | وضعیت |
|---|---|
| تولید URL در layoutهای admin، public و auth | ✅ همه با `asset()` و `route()` |
| مسیر تصاویر اسلاید و محصول (`/images/...` در DB) | ✅ با `asset()` رندر می‌شوند و Laravel اسلش ابتدای مسیر را حذف می‌کند، پس زیرپوشه درست کار می‌کند |
| لینک معرف بازاریاب | ✅ `url('/')` |
| فونت‌ها در CSS | ✅ مسیر نسبی `../fonts/` |
| دامنه `usecode.ir` یا `/almas` در کد | ✅ هیچ‌جا hardcode نشده است |
| **`resources/views/layouts/portal.blade.php` خط ۸ و ۹** | ❌ **باگ:** `href="/assets/css/app.css"` و `/assets/images/favicon.svg`. زیر `/almas` به ریشه دامنه اشاره می‌کنند، پس **احتمالاً پنل مشتری در سایت فعلی بدون استایل نمایش داده می‌شود.** اصلاح: دو خط، تبدیل به `asset()` |
| `trustProxies(at: '*')` | ⚠️ هر پروکسی، حتی جعلی، می‌تواند Host و Scheme را تغییر دهد. برای OAuth، که issuer و resource به URL وابسته‌اند، خطر امنیتی دارد. پیشنهاد: `TRUSTED_PROXIES` و `TRUSTED_HOSTS` قابل تنظیم در `.env` (پیش‌فرض توسعه بدون تغییر بماند) |
| Session cookie path | ✅ از `SESSION_PATH` قابل تنظیم است |

### طراحی پیشنهادی برای ماژول AI
- **همه مسیرها در `config/idehban-ai.php`** تعریف می‌شوند (`AI_API_PREFIX`، `AI_MCP_PATH`، …) و همه URLها فقط با `route()` ساخته می‌شوند.
- **URL مرجع OAuth/MCP** (issuer، resource و آدرس metadata) از `APP_URL` و مسیر پیکربندی‌شده به دست می‌آید. در Queue و CLI هم از `APP_URL` استفاده می‌شود، نه از Request.
- **تشخیص تغییر آدرس:** آدرس MCP هنگام ساخت هر اتصال ذخیره می‌شود. اگر با آدرس جاری فرق کند، پنل AI هشدار «آدرس تغییر کرده؛ اتصال ChatGPT را Refresh یا دوباره ایجاد کنید» نمایش می‌دهد. توکن‌های قبلی هم چون audience آن‌ها آدرس قبلی است، به‌صورت کنترل‌شده نامعتبر می‌شوند.
- **تست‌های خودکار** برای شش سناریو: `/almas`، مسیر جدید، ریشه دامنه، ساب‌دامین، دامنه جدید و پشت Reverse Proxy. این تست‌ها APP_URL و هدرهای Forwarded را تغییر می‌دهند و همه URLهای AI و metadata OAuth را بررسی می‌کنند.

---

## ۸. یافته‌های زیرساخت — موانع حیاتی

### مانع ۱: ChatGPT به سرور فعلی دسترسی ندارد
- `usecode.ir → 87.107.10.74` · میزبان `box401.parsvds.com` · **کرج، ایران** (AS208161).
- آزمون از شبکه بین‌المللی (سندباکس توسعه): درخواست HTTPS به `https://usecode.ir/almas` بعد از ۳۰ ثانیه **timeout** شد.
- طبق مستندات OpenAI، ChatGPT از سرورهای OpenAI به MCP وصل می‌شود و **endpoint باید HTTPS عمومی و قابل دسترس از اینترنت** باشد. گزینه دیگر Secure MCP Tunnel است، اما آن هم به اتصال خروجی سرور به OpenAI نیاز دارد که با مانع ۲ برخورد می‌کند.

### مانع ۲: OpenAI API از ایران پشتیبانی نمی‌شود
- طبق صفحه رسمی OpenAI، ایران در فهرست کشورهای پشتیبانی‌شده نیست. پاسخ این درخواست‌ها `403 unsupported_country_region_territory` است. متن رسمی OpenAI هم می‌گوید دسترسی یا ارائه دسترسی از خارج فهرست «ممکن است به مسدودشدن حساب منجر شود».
- این مانع روی چت‌بات مشتریان، Embedding پایگاه دانش و تست اتصال Provider اثر می‌گذارد.
- **من راهکار دورزدن محدودیت (پروکسی/VPN روی سرور) پیشنهاد نمی‌کنم**، چون خلاف شرایط OpenAI است و حساب و کلید API را در خطر می‌گذارد.

### مانع ۳: محدودیت پلن و روش احراز هویت در ChatGPT
- MCP کامل (خواندن + نوشتن): **Business / Enterprise / Edu** · پلن Pro: فقط ابزارهای خواندنی · Plus، Go و Free در مستندات رسمی برای MCP سفارشی ذکر نشده‌اند.
- ChatGPT **فیلدی برای کلید API یا هدر ثابت ندارد** و فقط OAuth یا No-Auth را قبول می‌کند. چون No-Auth برای داده‌های مدیریتی قابل قبول نیست، **OAuth 2.1 با PKCE (S256) اجباری است.** ChatGPT ثبت کلاینت را با CIMD یا DCR انجام می‌دهد و برای ماندگاری اتصال، refresh token لازم است.
- ابزارهایی که `readOnlyHint` ندارند در ChatGPT «نوشتنی» حساب می‌شوند و ChatGPT پیش از اجرای آن‌ها از کاربر تأیید می‌گیرد. این تأیید جدا از تأیید مدیر در سامانه ما است.

### گزینه‌های پیشنهادی (نیازمند تصمیم شما)
| گزینه | توضیح | ارزیابی |
|---|---|---|
| **الف) انتقال کل سامانه به سرور خارج از ایران** در یکی از کشورهای پشتیبانی‌شده (مثلاً آلمان یا هلند) | ساده‌ترین مسیر سازگار. MCP، چت‌بات و RAG همه مستقیم کار می‌کنند | ✅ **پیشنهاد اصلی** · تأثیر: سرعت سایت برای کاربران داخل ایران و نیاز به ارزی/پرداخت هاست خارجی |
| ب) سایت اصلی در ایران + ماژول AI غیرفعال (`AI_ENABLED=false`) و نسخه دوم روی سرور خارجی | کد یکی است و فقط محل اجرا فرق می‌کند. همگام‌سازی داده بین دو سرور، پیچیدگی و ریسک جدی دارد | ⚠️ توصیه نمی‌شود |
| ج) توسعه و تست روی محیط سندباکس فعلی (خارج از ایران، HTTPS عمومی) و استقرار نهایی بعد از تصمیم میزبانی | تست واقعی ChatGPT و OpenAI در همین محیط شدنی است (به حساب ChatGPT با پلن مناسب و کلید OpenAI شما نیاز دارد) | ✅ **برای ادامه توسعه پیشنهاد می‌شود**، هم‌زمان با الف |

> ساختار Provider چندگانه طراحی می‌شود تا در آینده بتوان Provider دیگری اضافه کرد. اما طبق دستور شما فاز اول فقط OpenAI است، و هر Provider دیگری هم باید از نظر قانونی و دسترسی از سرور شما مجاز باشد.

---

## ۹. معماری پیشنهادی ماژول AI

### ۹.۱ پکیج‌ها (همه رسمی و سازگار با Laravel 12 و PHP 8.3؛ بررسی‌شده در Packagist)
| پکیج | نسخه | دلیل |
|---|---|---|
| `laravel/mcp` | ^1.3 (انتشار ۲۰۲۶/۱۱/۲۴؛ نیازمند Laravel ^12.41.1) | پکیج **رسمی Laravel** برای MCP. از مشخصات **2026-07-28** (stateless، server/discover) و نسخه‌های 2025 (initialize) پشتیبانی می‌کند. Streamable HTTP، Schema ورودی و خروجی، annotation (readOnlyHint) و مسیرهای OAuth (metadata و DCR) دارد |
| `laravel/passport` | ^13 | سرور OAuth 2.1 رسمی Laravel: PKCE، refresh token، scope، لغو توکن و ذخیره hash. laravel/mcp به‌طور رسمی با آن یکپارچه است |
| `smalot/pdfparser` | ^2.14 (فاز ۵) | استخراج متن PDF با PHP خالص، بدون نیاز به باینری سرور |
| — (بدون پکیج) | — | OpenAI با `Http` خود Laravel فراخوانی می‌شود (پکیج openai-php هنوز 0.x است). DOCX با `ZipArchive` موجود خوانده می‌شود |

### ۹.۲ ساختار پوشه‌ها
```
app/AI/
├─ Contracts/        AiProvider, EmbeddingProvider, McpToolContract
├─ Providers/        OpenAiProvider (Http client، timeout، retry، نگاشت خطا)
├─ Services/         AiGateway (درگاه واحد فراخوانی مدل + ثبت مصرف) · UsageService · ApprovalService
├─ MCP/              IdehbanServer (laravel/mcp) · ToolRegistry · ToolAuthorizer (RBAC ∩ Scope ∩ Enabled)
├─ Tools/            Dashboard/ Catalog/ Sales/ Crm/ Support/ Org/ Settings/ Reports/ Ops/
├─ Chatbot/          ChatbotService · ChatbotPolicy (whitelist ابزار عمومی) · HandoffService
├─ Knowledge/        DocumentIngestor · TextExtractor · Chunker · Retriever · PromptGuard
├─ Security/         Redactor (پوشاندن داده حساس) · IdempotencyGuard · InjectionFilter
├─ DTO/              ToolResult, UsageRecord, …
└─ Exceptions/       ProviderUnavailable, QuotaExceeded, ToolForbidden … (همراه کد پیگیری)

app/Services/Reports/   ← منطق گزارش منتقل‌شده از کنترلرها (برای پنل فعلی و ابزارها، مشترک)
app/Http/Controllers/Admin/Ai/   ← پنل مدیریت AI
app/Http/Controllers/PublicSite/ChatbotController.php
resources/views/admin/ai/*  ·  resources/views/public/partials/chatbot.blade.php
config/idehban-ai.php  ·  routes/ai.php
```

### ۹.۳ جریان یک فراخوانی MCP
```
ChatGPT ──HTTPS POST /{AI_MCP_PATH}──► Rate limit (به ازای اتصال) ──► Passport: اعتبار توکن + audience
   ──► بررسی فعال‌بودن اتصال و کاربر ──► ToolAuthorizer (RBAC ∩ Scope ∩ Enabled)
   ──► اعتبارسنجی Schema ──► [عملیات حساس؟ → ai_approval_requests + پاسخ «در انتظار تأیید مدیر»]
   ──► فراخوانی Service موجود (همان Policy و Transaction) ──► Redactor ──► پاسخ ساختاریافته
   ──► ai_tool_executions + audit_logs (قبل/بعد)
```

### ۹.۴ الگوی عملیات حساس (حذف، تغییر قیمت، انتشار، پاسخ به مشتری، …)
1. ابزار اجرا نمی‌شود و یک **پیشنهاد عملیات** ثبت می‌کند. پیشنهاد شامل جزئیات کامل، مقدار قبل و بعد، کلید یکتای idempotency و زمان انقضا است.
2. مدیر اصلی پیشنهاد را در پنل «مدیریت هوش مصنوعی ← تأییدها» می‌بیند و **صریحاً** تأیید یا رد می‌کند. این مرحله CSRF و Session مدیر را لازم دارد.
3. با تأیید، عملیات **یک بار** اجرا می‌شود (قفل اتمی cache + وضعیت یک‌طرفه). تکرار درخواست، اجرای دوباره ایجاد نمی‌کند.
4. نتیجه در audit_logs و ai_tool_executions ثبت می‌شود و ChatGPT با ابزار `get_approval_status` می‌تواند وضعیت را بپرسد.

### ۹.۵ چت‌بات مشتریان (کاملاً جدا از دستیار مدیریتی)
- مسیر، کنترلر، سرویس و Rate limit جداگانه دارد. **به MCP و ابزارهای مدیریتی هیچ دسترسی ندارد.**
- whitelist ثابت در کد: خواندن محصولات **منتشرشده**، تعرفه‌های **تأییدشده** و پایگاه دانش **عمومی**، ثبت سرنخ و ارجاع به کارشناس.
- **ثبت سرنخ:** از LeadService استفاده می‌شود (منبع «چت‌بات وب‌سایت» و همان مسیر فرم مشاوره، که به سرویس منتقل می‌شود). فیلدهایی که در جدول leads نیستند (نام کسب‌وکار، نوع نیاز، زمان مناسب تماس، زمان رضایت و خلاصه گفتگو) در جدول جانبی `ai_chatbot_leads` با کلید `lead_id` نگهداری می‌شوند. **جدول leads تغییر نمی‌کند.**
- **پشتیبانی:** برای مهمان، تیکت ساختنی نیست (`opener_id` اجباری است)، پس درخواست پشتیبانی مهمان به‌صورت سرنخ با برچسب «پشتیبانی» + اعلان به مدیر پشتیبانی ثبت می‌شود. برای مشتری واردشده، از TicketService و کانال جدید `chatbot` استفاده می‌شود.
- **رضایت:** قبل از دریافت اطلاعات شخصی، متن اطلاع‌رسانی نمایش داده می‌شود و تأیید صریح کاربر لازم است. زمان رضایت ذخیره می‌شود.
- **قیمت‌ها و قابلیت‌ها** فقط از دیتابیس و پایگاه دانش خوانده می‌شوند. اگر منبعی نباشد، چت‌بات پاسخ ثابت «نیاز به بررسی کارشناس» می‌دهد.
- **UI:** دکمه شناور + پنل RTL در layout عمومی، با Blade + CSS + JS ساده و هماهنگ با تم تیره/طلایی. **بدون React و Vue.**

### ۹.۶ پایگاه دانش و RAG (متناسب با MariaDB 10.4 و هاست فعلی)
- Embeddingها در جدول `ai_knowledge_chunks` (باینری float32) ذخیره می‌شوند. **جستجوی cosine در PHP** انجام می‌شود و پیش‌فیلتر دسته و فعال‌بودن دارد. این روش تا حدود ده‌ها هزار قطعه کافی و بدون زیرساخت اضافه است.
- **حالت پشتیبان:** اگر Provider در دسترس نباشد، جستجوی کلیدواژه‌ای (LIKE یا FULLTEXT) انجام می‌شود تا چت‌بات بی‌پاسخ نماند.
- **مسیر ارتقای آینده** (پیش‌فرض نیست): MariaDB 11.7+ (VECTOR)، PostgreSQL + pgvector یا Qdrant.
- **ضد Prompt Injection:** متن اسناد داخل بلوک «داده» به مدل داده می‌شود. دستورالعمل سیستم صریحاً می‌گوید محتوای اسناد دستور نیست. خروجی مدل هرگز مستقیم عملیات اجرا نمی‌کند و ابزارهای چت‌بات whitelist ثابت دارند.

### ۹.۷ مصرف و هزینه
- توکن ورودی و خروجی از پاسخ واقعی API (`usage`) ثبت می‌شود.
- **OpenAI API عمومی برای قیمت ندارد.** نرخ هر مدل را مدیر از صفحه رسمی قیمت‌گذاری در پنل وارد می‌کند (با تاریخ اعتبار و واحد پول قابل تنظیم). هزینه‌ها همیشه با برچسب **«برآورد بر اساس نرخ ثبت‌شده»** نمایش داده می‌شوند.
- تطبیق با هزینه قطعی (OpenAI Costs API با Admin Key سازمان) به‌عنوان قابلیت اختیاری بعدی پیشنهاد می‌شود.
- **نام مدل‌ها hardcode نمی‌شوند.** فهرست مدل‌ها با `GET /v1/models` از همان کلید خوانده می‌شود.

### ۹.۸ پایداری
- همه فراخوانی‌های AI timeout قابل تنظیم و retry محدود دارند. خطاها به پیام فارسی + کد پیگیری تبدیل می‌شوند و stack trace فقط در لاگ سرور ثبت می‌شود.
- ماژول AI با `AI_ENABLED=false` کاملاً خاموش می‌شود (route، منو و دکمه چت‌بات ثبت نمی‌شوند). **سایت اصلی هیچ وابستگی به AI ندارد.**
- پردازش اسناد و Embedding در Queue (درایور database موجود) انجام می‌شود. روی هاست اشتراکی، `queue:work --stop-when-empty` با cron اجرا می‌شود.

---

## ۱۰. طراحی دیتابیس پیشنهادی (بعد از مقایسه با ساختار موجود)

### جداولی که ساخته **نمی‌شوند** (پرهیز از تکرار)
| پیشنهاد پرامپت | تصمیم | دلیل |
|---|---|---|
| ai_tokens | ❌ | جدول‌های استاندارد Passport (`oauth_access_tokens`، `oauth_refresh_tokens`، …) همین کار را با ذخیره امن انجام می‌دهند |
| ai_audit_logs | ❌ | `audit_logs` و `AuditService` موجود با `module = 'ai'` استفاده می‌شوند |
| ai_settings | ❌ | تنظیمات غیرمحرمانه در `system_settings` با گروه جدید `ai` (whitelist در config/settings.php) ذخیره می‌شوند |
| ai_cost_logs | ❌ (ادغام) | هزینه برآوردی ستونی از `ai_usage_logs` است |
| ai_connection_scopes، ai_tool_permissions | ❌ (ادغام) | در `ai_connection_tools` ادغام می‌شوند. هر ابزار، مجوز RBAC لازمش را از رجیستری موجود می‌گیرد |

### جداول جدید پیشنهادی (پیشوند `ai_`)
| جدول | کاربرد | نکات |
|---|---|---|
| ai_providers | Provider، کلید API **رمزنگاری‌شده** (cast `encrypted`)، وضعیت | کلید هرگز به Frontend نمی‌رود؛ فقط ۴ کاراکتر آخر نمایش داده می‌شود |
| ai_models | مدل‌های همگام‌شده از API، نقش (chat، analysis، embedding)، پیش‌فرض | |
| ai_model_rates | نرخ ورودی و خروجی، واحد پول، تاریخ اعتبار | |
| ai_connections | اتصال‌ها (ChatGPT، …)، کاربر مالک، OAuth client، محدودیت نرخ، انقضا، آدرس ثبت‌شده، وضعیت | soft delete |
| ai_connection_tools | ابزارهای مجاز هر اتصال (Scope) | FK + unique |
| ai_tools | رجیستری ابزار: فعال/غیرفعال، نسخه، نیاز به تأیید، توضیح سفارشی | |
| ai_tool_executions | هر فراخوانی: ابزار، اتصال، کاربر، ورودی پاک‌سازی‌شده، وضعیت، مدت، کد خطا، trace id | سیاست نگهداری: ۹۰ روز (قابل تنظیم) |
| ai_approval_requests | پیشنهاد عملیات حساس، payload، idempotency key، وضعیت، تأییدکننده، انقضا | |
| ai_conversations / ai_messages | مکالمات دستیار **مدیریتی** | آرشیو + حذف طبق سیاست |
| ai_chatbot_sessions / ai_chatbot_messages | مکالمات **مشتریان** (جدا از مدیریتی) | IP به‌صورت hash؛ نگهداری محدود |
| ai_chatbot_leads | فیلدهای تکمیلی سرنخ چت‌بات + رضایت | FK به leads |
| ai_usage_logs | توکن ورودی/خروجی، مدل، Provider، کاربر/جلسه، هزینه برآوردی | ایندکس تاریخ برای گزارش روزانه و ماهانه |
| ai_knowledge_categories / ai_knowledge_documents / ai_knowledge_chunks | پایگاه دانش، وضعیت پردازش، سطح دسترسی (عمومی/داخلی) | soft delete روی اسناد |
| + جدول‌های Passport | `oauth_clients`، `oauth_auth_codes`، `oauth_access_tokens`، `oauth_refresh_tokens`، `oauth_device_codes` | migration رسمی Passport |

همه جداول FK، ایندکس و timestamp دارند، migration جدا برای هر فاز ساخته می‌شود، و Factory فقط برای تست‌ها تعریف می‌شود. **هیچ Seeder داده ساختگی ساخته نمی‌شود.**

### مجوزهای جدید (افزودنی به `config/modules.php`، ماژول `ai`)
`ai.dashboard.view` · `ai.provider.view|manage` · `ai.connection.view|manage` · `ai.tool.view|manage` · `ai.approval.view|approve` · `ai.conversation.view|delete` · `ai.usage.view` · `ai.knowledge.view|manage` · `ai.chatbot.manage` · `ai.mcp.access` (کاربری که اجازه دارد ChatGPT را به حساب خود وصل کند)

پیش‌فرض: همه مجوزها فقط برای super-admin. بقیه نقش‌ها تغییری نمی‌کنند.

---

## ۱۱. ریسک‌ها

| # | ریسک | شدت | کاهش |
|---|---|---|---|
| R1 | میزبان ایرانی (موانع ۱ و ۲) | بحرانی | تصمیم میزبانی (§۸) |
| R2 | پلن ChatGPT نامناسب | بالا | استعلام پلن. با Pro فقط ابزارهای خواندنی |
| R3 | تغییر مشخصات MCP و رفتار ChatGPT | متوسط | استفاده از پکیج رسمی laravel/mcp و پشتیبانی هم‌زمان از نسخه‌های 2025 و 2026 |
| R4 | نشت داده به Provider خارجی | بالا | Redactor (پوشاندن موبایل، کد ملی، شبا و …)، ارسال حداقلی داده، چت‌بات فقط با داده عمومی |
| R5 | Prompt Injection از اسناد یا پیام کاربر | بالا | جداسازی داده از دستور، whitelist ابزار، تأیید مدیر برای عملیات حساس |
| R6 | انتقال منطق از کنترلرها به سرویس (Refactor) | متوسط | انتقال بدون تغییر رفتار؛ ۲۲۱ تست موجود باید سبز بمانند و تست جدید اضافه می‌شود |
| R7 | هاست اشتراکی بدون worker دائمی | متوسط | Queue با cron و `--stop-when-empty` |
| R8 | ورود هزینه برآوردی به‌جای هزینه قطعی | پایین | برچسب صریح «برآورد» و نرخ با تاریخ اعتبار |

---

## ۱۲. تغییرات لازم در بخش‌های موجود (هر کدام نیازمند تأیید شما)

| کد | تغییر | علت | تأثیر | فاز |
|---|---|---|---|---|
| C1 | `layouts/portal.blade.php`: دو مسیر hardcode به `asset()` تبدیل شود | باگ واقعی زیر `/almas` | فقط ظاهر پنل مشتری اصلاح می‌شود؛ بدون اثر جانبی | 1 |
| C2 | `bootstrap/app.php`: `trustProxies` و `trustHosts` از `.env` خوانده شوند | امنیت OAuth و Host Header | پیش‌فرض توسعه همان `*` می‌ماند؛ در production مقدار دقیق تنظیم می‌شود | 1 |
| C3 | انتقال منطق آماری Dashboard، ManagementDashboard، SupportReport و Search به `app/Services/Reports` | جلوگیری از تکرار منطق | کنترلرها همان خروجی را از سرویس می‌گیرند؛ رفتار تغییر نمی‌کند | 2 |
| C4 | انتقال منطق ایجاد، ویرایش، حذف و انتشار محصول از ProductController به ProductService | استفاده مشترک پنل و MCP | رفتار و ممیزی بدون تغییر | 3 |
| C5 | انتقال ثبت سرنخ فرم مشاوره به `LeadService::createFromWebsite` | استفاده مشترک فرم و چت‌بات | رفتار بدون تغییر | 4 |
| C6 | افزودن ماژول `ai` به `config/modules.php`، بخش «هوش مصنوعی» به `config/menu.php` و گروه `ai` به `config/settings.php` | ثبت مجوزها، منو و تنظیمات | فقط افزودنی؛ بعد از استقرار، اجرای seeder مجوزها لازم است | 1/3 |
| C7 | افزودن trait `HasApiTokens` (Passport) به مدل User و guard جدید `mcp` در `config/auth.php` | احراز هویت OAuth | ورود Session فعلی بدون تغییر می‌ماند | 2 |
| C8 | افزودن کانال `chatbot` به تیکت‌ها (فقط مقدار جدید در ستون channel) | تیکت مشتری واردشده از چت‌بات | جدول تغییر ساختاری ندارد | 4 |
| C9 | composer: `laravel/mcp`، `laravel/passport`، (فاز ۵) `smalot/pdfparser` | §۹.۱ | `composer.lock` تغییر می‌کند | 1/2/5 |
| C10 | include partial چت‌بات در `layouts/public.blade.php` (شرطی و فقط در صورت فعال‌بودن) | دکمه شناور | با `AI_CHATBOT_ENABLED=false` هیچ خروجی‌ای ندارد | 4 |
| C11 | ثبت heartbeat سبک برای زمان‌بند (یک کلید cache در هر اجرای schedule) | ابزار get_scheduler_status | بدون اثر روی وظایف فعلی | 6 |

---

## ۱۳. نقشه اجرایی فازها

> هر فاز: کد → اجرای کامل تست‌ها (قدیم + جدید) → زنده‌سنجی → گزارش در `docs/` → **توقف برای تأیید شما**.

| فاز | محتوا | خروجی قابل آزمون | تست‌های کلیدی |
|---|---|---|---|
| **۱. هسته AI** | config/idehban-ai.php و env؛ Provider Contract و OpenAiProvider (Http)؛ کلید رمزنگاری‌شده؛ AiGateway؛ ai_usage_logs و نرخ‌ها؛ همگام‌سازی مدل‌ها از API؛ کدهای خطا و پیگیری؛ C1، C2 و C6 (مجوزها) | با `AI_ENABLED=false` سایت دقیقاً مثل قبل است؛ تست اتصال Provider (Http fake در تست، کلید واقعی در محیط مجاز) | Unit: provider، نگاشت خطا (401، 403 کشور، 429، timeout)؛ رمزنگاری کلید؛ نبود کلید در لاگ و پاسخ؛ تست‌های تغییر مسیر و دامنه |
| **۲. MCP و اتصال ChatGPT** | laravel/mcp + Passport (OAuth 2.1، PKCE، refresh، DCR و CIMD در حد پشتیبانی پکیج)؛ صفحه تأیید OAuth فارسی؛ ToolAuthorizer؛ حداقل ابزارهای خواندنی: site_info، site_status، dashboard، system_health، available_tools، products، pricing، orders، order_status، payment_status، sales_summary و sales_report، customers، tickets؛ Rate limit؛ ai_tool_executions؛ C3 و C7؛ راهنمای اتصال ChatGPT | Discovery، OAuth و فراخوانی ابزار با کلاینت MCP مستقل روی URL عمومی سندباکس، و **اتصال واقعی ChatGPT** (با حساب شما) | بدون توکن، توکن نامعتبر، منقضی یا لغوشده، audience اشتباه، ابزار خارج از Scope، کاربر عادی و ابزار مدیریتی، مشتری دیگر (Policy)، Rate limit، pagination |
| **۳. پنل مدیریت AI** | داشبورد AI، Provider و مدل‌ها، اتصال‌ها (ساخت، لغو، چرخش، Scope، انقضا، محدودیت)، ابزارها (فعال/غیرفعال، نسخه، تست، تأیید)، صف تأیید عملیات حساس، مصرف و هزینه با نمودار SVG/CSS، لاگ‌ها؛ ابزارهای نوشتنی CRM، محصول و تیکت؛ C4 | پنل RTL و واکنش‌گرا، هماهنگ با تم | Authorization همه routeها، CSRF، تأیید یک‌باره (Replay)، Idempotency، Responsive (بررسی view در عرض موبایل) |
| **۴. چت‌بات مشتریان** | ویجت شناور، Session مهمان، پاسخ از دانش و کاتالوگ، ثبت سرنخ با رضایت، ارجاع به کارشناس، تیکت مشتری واردشده؛ C5، C8 و C10 | چت‌بات فعال روی سایت | جداسازی کامل از MCP، عدم دسترسی به داده دیگران، نساختن قیمت، Rate limit مهمان، XSS در پیام‌ها، قطع Provider (پاسخ جایگزین) |
| **۵. پایگاه دانش و RAG** | دسته، متن، پرسش و پاسخ، PDF، DOCX، TXT؛ استخراج، پاک‌سازی، تقسیم و Embedding در Queue؛ بازیابی معنایی + کلیدواژه؛ نمایش منبع؛ بازسازی Embedding | چت‌بات با استناد به منبع | خطای فایل، فایل مخرب و حجیم، Prompt Injection داخل سند، دقت بازیابی روی اسناد واقعی شرکت |
| **۶. گزارش و سخت‌سازی** | گزارش مصرف، هزینه، ابزار، مکالمه و خطا؛ سیاست نگهداری (پاک‌سازی زمان‌بندی‌شده)؛ C11؛ ابزارهای عملیات فنی؛ بهینه‌سازی؛ بازبینی امنیتی کامل؛ مستندات نهایی (نصب، env، Provider، ChatGPT، MCP، ابزارها، چت‌بات، دانش، امنیت، Backup، رفع خطا، API، تغییر دامنه) | نسخه پایدار | مجموعه کامل سناریوهای امنیتی و عملیاتی §۱۷ پرامپت |

---

## ۱۴. اطلاعات و تصمیم‌هایی که از شما لازم است

1. **محل میزبانی** (§۸): گزینه الف (انتقال به سرور خارج از ایران) را می‌پذیرید؟ آیا موافقید توسعه و تست تا آن زمان روی محیط سندباکس فعلی (گزینه ج) انجام شود؟
2. **پلن ChatGPT** شما چیست (Plus، Pro، Business، Enterprise یا Edu)؟ این پلن تعیین می‌کند ابزارهای نوشتنی در ChatGPT قابل استفاده باشند یا نه.
3. **کلید OpenAI API:** آیا حساب OpenAI Platform با کلید و اعتبار دارید؟ (کلید فقط از طریق پنل یا `.env` سرور وارد می‌شود و هرگز در چت یا مخزن قرار نمی‌گیرد.)
4. **ماژول محتوا (CMS):** ۱۴ ابزار محتوا و رسانه بدون ماژول CMS ساخته نمی‌شوند. آیا ساخت ماژول «صفحات و مقالات» را به‌عنوان پروژه جداگانه بعدی می‌خواهید، یا فعلاً از این ابزارها صرف‌نظر می‌شود؟
5. **تأیید تغییرات C1 تا C11** (§۱۲)، به‌خصوص Refactorهای C3، C4 و C5 (انتقال منطق از کنترلر به سرویس، بدون تغییر رفتار).
6. **مدیر اصلی تأییدکننده** عملیات حساس: فقط super-admin، یا نقش‌های دیگر هم؟
7. **سیاست نگهداری داده:** پیشنهاد من ۹۰ روز برای لاگ اجرای ابزار و ۱۸۰ روز برای مکالمات چت‌بات است. موافقید؟

---

## ۱۵. وضعیت پایانی فاز صفر

- **کد، دیتابیس و تنظیمات: بدون هیچ تغییری.** فقط همین فایل (`docs/19-ai-phase-00-discovery-report.md`) اضافه شد.
- تست‌های پایه: **۲۲۱ / ۲۲۱ پاس (۹۶۶ assertion)** در ۳۳ ثانیه.
- وضعیت working tree از قبل (دست‌نخورده): `database/seeders/CatalogDemoSeeder.php` (نگاشت تصاویر؛ uncommitted) و تصاویر untracked در `public/images/slides/`.
- **یافته جانبی:** تست `SliderAdminTest` در هر اجرا ۴ فایل واقعی در `public/images/slides/` می‌نویسد. SlideService مستقیم در `public_path` ذخیره می‌کند و تست آن را fake نمی‌کند، پس پس از دو بار اجرای تست ۸ فایل اضافه جمع شده است. پیشنهاد (بعد از تأیید): پاک‌سازی این فایل‌ها در tearDown همان تست. کد اصلی تغییری لازم ندارد.
- منابع رسمی بررسی‌شده: مشخصات MCP 2026-07-28 (modelcontextprotocol.io)؛ راهنمای «Connecting custom MCP servers in ChatGPT» در OpenAI Help Center و «Add custom MCP server» در OpenAI Developers؛ «OpenAI API – Supported Countries and Territories»؛ مستندات Laravel MCP 12.x؛ Packagist (laravel/mcp 1.3.0، laravel/passport 13.12، smalot/pdfparser 2.14).

**منتظر تأیید شما برای شروع فاز ۱ هستم.**

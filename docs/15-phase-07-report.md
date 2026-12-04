# گزارش تحویل فاز ۷ — مالی و گزارش‌های مدیریتی (M09 + M10)

**تاریخ:** آذر ۱۴۰۵ · **فاز:** ۷ از ۸ · **پیش‌نیاز:** فاز ۶ (تأیید کاربر)

## ۱. نام مرحله
فاز ۷ — مالی کامل (دفتر کل، هزینه‌ها، سود قرارداد تفکیکی، گزارش ماهانه/سالانه، خروجی CSV) و گزارش‌های مدیریتی (داشبورد نقش‌محور خوشه‌ای) طبق سند ۰۷ §۹، سند ۰۳ دامنه H، سند ۰۵ §۹ و سند ۰۱ (M09+M10).

## ۲. هدف مرحله
1. دسته‌های مالی درختی (درآمد/هزینه) + دفتر کل تجمیعی append-only که تراکنش‌هایش **از منابع اصلی تولید می‌شوند** (بدون چند منبع حقیقت).
2. هزینه مستقیم/عمومی پروژه با گردش تأیید مدیر مالی؛ هزینه مستقیم تأییدشده ورودی «سود قابل تقسیم».
3. سود تفکیکی هر قرارداد: **وصولی − هزینه مستقیم تأییدشده − پورسانت‌های نهایی** (سند ۰۵ §۹).
4. اقساط کامل: Scheduler علامت‌گذاری overdue + اعلان به مدیر مالی + مانده قرارداد درست.
5. گزارش ماهانه/سالانه جلالی + خروجی CSV با مجوز اختصاصی.
6. داشبورد مدیریتی خوشه‌ای (فروش/بازاریابی/پشتیبانی/فنی/مالی/مدیر کل) مطابق ماتریس دسترسی سند ۰۴.

## ۳. امکانات پیاده‌سازی‌شده
- **دسته‌های مالی**: ساخت/ویرایش/فعال‌سازی/حذف (حذف فقط برای دسته بلااستفاده)؛ والد باید هم‌نوع باشد؛ ۱۳ دسته پیش‌فرض Seeder.
- **دفتر کل تجمیعی**: تولید خودکار و idempotent از سه منبع — تأیید پرداخت (income)، تأیید هزینه پروژه (expense)، تسویه برداشت (expense) — با UNIQUE(ref_type, ref_id) ضدتکرار؛ ثبت دستی درآمد/هزینه عمومی (ref_type=null)؛ ویرایش متادیتای رکورد دستی؛ **هیچ مسیر حذف/تغییر مبلغی وجود ندارد (append-only)**.
- **هزینه‌های پروژه**: ثبت (مستقیم/عمومی، قابل صدور به مشتری) → تأیید مالی → ورود خودکار به دفتر کل؛ پس از تأیید قطعی (ویرایش/حذف مسدود)؛ حذف فقط پیش از تأیید.
- **سود قرارداد تفکیکی**: کارت روی صفحه هر قرارداد + جدول «سود قراردادها» در گزارش مالی؛ اجزای مبلغ قرارداد/وصولی/مانده/هزینه/پورسانت و جمع = سود.
- **گزارش مالی**: بازه ماه شمسی یا کل سال؛ کارت‌های درآمد/هزینه/خالص؛ تفکیک دسته‌ای؛ نمودار میله‌ای ۱۲ ماه (HTML/CSS خالص)؛ جدول سود قراردادها؛ خروجی CSV (BOM UTF-8، سازگار اکسل فارسی) با مجوز `finance.report.export`.
- **اقساط**: ارتقای `sales:mark-overdue-installments` — علامت‌گذاری + **اعلان یکتا** (بدون تکرار با dedup روی installment_id) به مدیر مالی.
- **داشبورد مدیریتی** (`/admin/management-dashboard`، مجوز `report.dashboard.view`): خوشه‌های فروش، بازاریابی، پشتیبانی، فنی، مالی — هر مدیر فقط خوشه مجاز خود را می‌بیند؛ مدیر کل همه را؛ همه KPIها با کوئری واقعی DB.
- **اتصال داده‌ای جدید**: پرداخت‌های ثبت‌شده قبل از صدور قرارداد هنگام ایجاد قرارداد از سفارش به آن متصل می‌شوند؛ پرداخت بعدی روی سفارشِ قرارداد‌دار نیز خودکار به قرارداد متصل می‌شود (اصلاح شکاف واقعی: قبلاً وصولی/مانده قرارداد در UI همیشه صفر می‌شد).

## ۴. فایل‌های ایجادشده
- `database/migrations/2026_01_07_000001_create_finance_tables.php` — ۳ جدول دامنه H
- `app/Enums/FinancialType.php`، `app/Enums/CostType.php`
- `app/Models/FinancialCategory.php`، `FinancialTransaction.php`، `ProjectCost.php`
- `app/Services/Finance/FinanceService.php` — دسته‌ها، تولید idempotent تراکنش، ledgerSummary، jalaliRange/jalaliMonths، contractProfit، csvResponse
- `app/Services/Finance/ProjectCostService.php` — create/update/approve/delete با قطعیت پس از تأیید
- `app/Http/Controllers/Admin/FinanceCategoryController.php`، `FinanceTransactionController.php`، `ProjectCostController.php`، `FinanceReportController.php`، `ManagementDashboardController.php`
- `app/Notifications/InstallmentOverdueNotification.php`
- `database/seeders/FinanceDemoSeeder.php` — فقط ساختار (دسته‌ها)، بدون داده دمو
- `tests/Feature/FinanceReportTest.php` — ۱۰ تست / ۶۵ ادعا
- نماها: `admin/finance/{categories,transactions,reports}`، `admin/costs/index`، `admin/management-dashboard`

## ۵. فایل‌های تغییرکرده
- `app/Services/Sales/PaymentService.php` — تأیید پرداخت → تراکنش درآمد دفتر کل + اتصال پرداخت به قرارداد سفارش
- `app/Services/Sales/WithdrawalService.php` — markPaid → تراکنش هزینه payout
- `app/Services/Sales/ContractService.php` — createFromOrder → اتصال پرداخت‌های قبلی سفارش به قرارداد
- `app/Console/Commands/MarkOverdueInstallments.php` — اعلان مدیر مالی با dedup
- `app/Models/Project.php` — رابطه costs
- `app/Http/Controllers/Admin/ProjectController.php`، `ContractController.php` — داده پنل هزینه/کارت سود
- نماها: `admin/projects/show` (پنل هزینه + مودال ثبت)، `admin/contracts/show` (کارت سود تفکیکی)
- `config/modules.php` — حذف اکشن delete از finance.expense (مستندسازی append-only؛ مجوزها ۱۵۵ → ۱۵۴)
- `database/seeders/RolesAndPermissionsSeeder.php` — tech-manager: finance.expense.view/create (خوشه پروژه)
- `database/seeders/DatabaseSeeder.php` — FinanceDemoSeeder
- `config/menu.php` — گروه مالی (گزارش مالی، دفتر کل، هزینه‌های پروژه، دسته‌های مالی) + breadcrumb ها
- `routes/web.php` — ۱۶ روت جدید + use ها
- `.env` — APP_PHASE=7 · `README.md` — جدول فازها

## ۶. جداول ایجادشده (۳)
| جدول | نکات |
|---|---|
| `financial_categories` | parent_id خودارجاع، type(income\|expense)، is_active؛ حذف فقط بلااستفاده |
| `financial_transactions` | type، category_id، amount BIGINT ریال، occurred_at، ref_type/ref_id nullable، created_by؛ **UNIQUE(ref_type, ref_id)**، append-only |
| `project_costs` | project/contract/order/category FK، amount، spent_at، cost_type(direct\|overhead)، billable_to_customer، approved_by، created_by |

## ۷. منطق کلیدی
- **سود قرارداد** (FinanceService::contractProfit): `received = Σ payments confirmed (contract_id)` · `direct_costs = Σ project_costs (cost_type=direct, approved_by≠null, متصل به قرارداد مستقیم یا از طریق پروژه)` · `commissions = Σ commissions (وضعیت ∉ {pending, returned} برای پرداخت‌های قرارداد)` · `profit = received − direct_costs − commissions` · تصفیه‌شده‌ها immutable هستند (همان اصل فاز ۴).
- **Idempotency**: `ensureSourceTransaction` ابتدا با (ref_type, ref_id) جست‌وجو می‌کند؛ یونیک ایندکس DB سطح دوم حفاظ است (تست سه‌بار فراخوانی → ۱ رکورد).
- **Append-only**: بدون route حذف برای دفتر کل (تست فهرست RouteCollection)؛ مبلغ تراکنش حتی برای رکورد دستی تغییرناپذیر؛ هزینه تأییدشده ویرایش/حذف مسدود؛ DELETE روی هزینه تأییدشده با ValidationException رد می‌شود.
- **Scope گزارش‌ها** (docs/04): دفتر کل و گزارش مالی = فقط مدیر مالی/مدیر کل؛ هزینه‌ها = مدیر فنی فقط پروژه‌های خودش (مدیر/عضو)؛ CSV = مجوز export جدا + همان scope.
- **تقویم**: بازه‌های شمسی با `CalendarUtils::toGregorian` محاسبه می‌شوند (طول ماه‌های شمسی ۲۹–۳۱ روز دقیق رعایت شده، نه addMonth میلادی).

## ۸. صفحات ایجادشده (متصل به Backend)
| صفحه | روت | مجوز |
|---|---|---|
| دسته‌های مالی (درخت + فرم) | admin.finance.categories.* | finance.category.view / manage |
| دفتر کل (KPI + فیلتر + ثبت دستی + ویرایش متادیتا) | admin.finance.transactions.* | finance.report.view / expense.create / expense.edit |
| هزینه‌های پروژه (فیلتر + ثبت + تأیید + ویرایش) | admin.costs.* | finance.expense.view/create/edit (خوشه‌ای) |
| گزارش مالی (ماه/سال + نمودار + سود قراردادها) | admin.finance.reports | finance.report.view |
| خروجی CSV | admin.finance.reports.export | finance.report.export |
| داشبورد مدیریتی خوشه‌ای | admin.management-dashboard | report.dashboard.view |
| پنل هزینه در صفحه پروژه + مودال ثبت | admin.costs.store | finance.expense.view/create |
| کارت سود تفکیکی در صفحه قرارداد | admin.contracts.show | finance.report.view |

## ۹. تست‌های اجراشده
**مجموعه کامل: ۱۸۴ پاس / ۷۴۲ ادعا** (فاز ۶: ۱۷۴/۶۷۷ + فاز ۷: ۱۰ تست/۶۵ ادعا). نگاشت معیارهای پذیرش سند ۰۷ §۹:
1. **سناریو مرجع عددی** — قرارداد ۴۰م (وردپرس) + پرداخت ۱۵م+۲۵م + هزینه مستقیم ۵م + پورسانت مستقیم ۱۰٪ → سود = **۳۱۰٬۰۰۰٬۰۰۰ ریال دقیقاً** (تست `test_reference_scenario_contract_profit_is_exact_and_parts_sum`).
2. **تفکیک اجزا** — اجزای وصولی/هزینه/پورسانت غیرصفر و `received − costs − commissions == profit` در همان تست.
3. **اقساط overdue** — گذار unpaid→overdue با `sales:mark-overdue-installments`، اعلان یکتا به مدیر مالی (دو اجرای مجدد → ۱ اعلان)، مانده = ۳۰۰م پس از پرداخت قسط اول (تست `test_installments_marked_overdue_by_scheduler_with_correct_remaining`).
4. **CSV** — بدون `finance.report.export` → ۴۰۳؛ خروجی شامل هدر فارسی و فقط داده مجاز؛ تعداد خطوط دیتا = تعداد تراکنش‌ها (تست `test_csv_export_requires_permission_and_contains_only_visible_data`).
5. **داشبورد مدیر کل** — همه بخش‌ها حاضر؛ وصولی/درآمد ماه/هزینه ماه/سود/مطالبات/پورسانت قابل پرداخت هر کدام == کوئری مستقیم DB در تست (`test_management_dashboard_numbers_match_direct_db_queries`).
6. **append-only** — هیچ مسیر DELETE برای دفتر کل وجود ندارد؛ رندر گزارش تعداد رکوردها را تغییر نمی‌دهد (`test_financial_transactions_have_no_delete_route_and_report_never_loses_rows`).
تست‌های تکمیلی: idempotency تولید، قطعیت هزینه تأییدشده، قواعد دسته‌ها (والد هم‌نوع/حذف استفاده‌شده مسدود)، ویرایش متادیتای دستی، عدم ویرایش رکورد منبع‌دار، payout برداشت، scope صفحه‌ها.

## ۱۰. نتیجه تست‌های E2E زنده (curl)
سناریوی دمو روی DB واقعی (fin-demo.php): سفارش با انتساب → ۲ پرداخت تأیید → **۲ تراکنش درآمد خودکار** → قرارداد CTR-2612-0001 فعال ۴۰م → پرداخت‌های قبلی خودکار متصل → ۳ قسط → پورسانت ۴۰م نهایی → پروژه PRJ-2612-0001 → هزینه مستقیم ۵م تأیید → **تراکنش هزینه خودکار** → سود قرارداد ۳۱۰م → برداشت تسویه‌شده → تراکنش payout → Scheduler → قسط overdue + اعلان.
- صفحات گزارش مالی/دفتر کل/دسته‌ها/هزینه‌ها/داشبورد مدیریتی برای مدیر مالی: 200
- کارت سود قرارداد: نمایش دقیق «۳۱٫۰۰۰٫۰۰۰ تومان»؛ جدول سود در گزارش مالی با CTR-2612-0001
- فرم‌های زنده: ایجاد دسته «هزینه آژانس دیجیتال» ✓؛ ثبت هزینه دستی ۵م تومان → رکورد ریالی ۵۰م در DB ✓؛ تأیید هزینه در انتظار → تراکنش خودکار ✓؛ تلاش تأیید مجدد → رد و بدون رکورد تکراری ✓
- CSV: 200 با Content-Type صحیح، هدر فارسی، ۶ ردیف دیتا = تعداد تراکنش‌ها، BOM UTF-8
- حذف مالی: `DELETE admin/finance/transactions/{id}` → **405 Method Not Allowed**
- داشبورد مدیریتی مدیر کل: ۵ خوشه (فروش/بازاریابی/پشتیبانی/فنی/مالی)
- اعلان قسط overdue در صفحه اعلان‌های مدیر مالی ✓

## ۱۱. امنیت — ماتریس تست‌شده زنده
| سناریو | نتیجه |
|---|---|
| مشتری → گزارش مالی/هزینه‌ها/داشبورد/CSV | 403 |
| توسعه‌دهنده/مدیر فنی → دفتر کل | 403 (بدون finance.report.view) |
| مدیر فنی → هزینه‌ها (خوشه پروژه خود) | 200 |
| مدیر فنی → خروجی CSV | 403 |
| POST بدون CSRF token | 419 |
| DELETE دفتر کل | 405 (مسیر تعریف نشده — append-only) |
| تأیید مجدد هزینه تأییدشده | رد اعتبارسنجی، بدون رکورد تکراری |

## ۱۲. خطاهای شناسایی‌شده و رفع‌شده
| # | خطا | علت | رفع |
|---|---|---|---|
| ۱ | `Undefined array key "year"` از morilog | `Jalalian::fromFormat('Y-n-d', ...)` با ماه تک‌رقمی پایدار نیست | بازنویسی با `CalendarUtils::toGregorian` + پایان ماه شمسی واقعی (نه addMonth میلادی) |
| ۲ | `Class FinancialType not found` در ProjectCostService | import جا مانده (الگوی شناخته‌شده فاز ۶) | افزودن use |
| ۳ | `Class Jalalian not found` در ManagementDashboardController | همان الگو | افزودن use |
| ۴ | `Undefined property $finance` | در کنترلر داشبورد بدون تزریق سرویس به `$this->finance` ارجاع شده بود | تزریق در سازنده |
| ۵ | `if:` خراب در Blade | اسکریپت perl حذف `@if(session('success'))` را ناقص اجرا کرد | حذف خط خراب در ۳ نما + view:clear |
| ۶ | وصولی/مانده قرارداد صفر | پرداخت‌های قبل از صدور قرارداد contract_id نداشتند — شکاف واقعی داده‌ای | اتصال در createFromOrder + اتصال خودکار در register (قابل تست) |
| ۷ | `where('ref_type', null)` رکورد دستی را نمی‌یافت | معادل `= NULL` است نه `IS NULL` | `whereNull('ref_type')` در تست و فیلتر «دستی» |
| ۸ | UNIQUE wallets.user_id در دموی زنده | کیف پول بازاریاب قبلاً از تأیید پورسانت ساخته شده بود | firstOrDefault در اسکریپت دمو |
| ۹ | NOT NULL owner_user_id در تست مستقل | Customer بدون مالک | owner_user_id=1 در تست |
| ۱۰ | قرارداد از سفارش پرداخت‌نشده ساخته نمی‌شد | گارد وضعیت سفارش | شبیه‌سازی وضعیت quotation_sent در تست اقساط |

## ۱۳. مشکلات باقی‌مانده / محدودیت‌ها
- **gantt پروژه** تعمداً به فاز ۸ موکول شد (در گزارش فاز ۶ اعلام شده بود).
- **خوشه فروش/بازاریابی** به‌جای صفحه مالی جداگانه، KPIهای خوشه‌ای را در داشبورد مدیریتی می‌بینند (مطابق سطر «گزارش‌های مدیریتی» ماتریس سند ۰۴) — صفحه تفصیلی هزینه خوشه فروش در صورت درخواست در فاز ۸ اضافه می‌شود.
- **اصلاح رکورد مالی اشتباه**: طبق append-only، رکورد دستی فقط متادیتایش ویرایش‌پذیر است؛ سند معکوس (برگشت پرداخت) از فاز ۳ موجود است و رکوردهای منبع‌دار با لغو منبع اصلاح می‌شوند.
- دموهای UI (kanban کشیدن‌وس предметов، نمودار تعاملی JS) خارج از محدوده؛ نمودار سالانه با HTML/CSS خالص پیاده شد (بدون کتابخانه).

## ۱۴. آماده‌سازی فاز بعد (فاز ۸ — تکمیل، امنیت، انتشار)
- چک‌لیست امنیتی کامل بخش ۲۹ سند ۰۷؛ تست یکپارچگی ۸ مرحله‌ای سند ۰۵ §۱۰
- تست عملکرد فهرست‌ها با seed ۱۰هزار ردیفی + بهینه‌سازی کوئری + اندازه‌گیری ثبت‌شده (< ۲ ثانیه)
- Backup/Restore سفارشی + cron؛ مستندات نهایی (نصب، نقش‌ها، تنظیم پورسانت، مالی، شبکه MLM، امنیت)
- باقی‌مانده‌های کوچک اعلامی: gantt، اعلان‌های DB برای تأیید پروژه (فاز ۶)، صفحه تفصیلی خوشه فروش

## ۱۵. رعایت مصوبات کاربر
- Blade خالص + CSS موجود (کلاس‌های استاندارد kpis/kpi/card-h/card-b/tbl/filters/toast) — بدون فریم‌ورک فرانت
- همه مبالغ DB ریال؛ ورودی تومان با `toman_to_rial`؛ نمایش `money_fa`
- منطق تجاری در سرویس‌لایه؛ فرم‌ریکوئست/validate سرور؛ Policy/permission middleware روی همه ۱۶ روت
- Audit برای همه تغییرات (category.created/updated/deleted، transaction.{manual,updated,payment,project_cost,payout}، cost.created/updated/approved/deleted)
- append-only با تصمیم مستند حذف اکشن delete از رجیستری مجوزها (۱۵۴ مجوز)
- بدون سرویس/پکیج خارجی جدید؛ CSV با stream بومی

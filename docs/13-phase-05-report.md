# گزارش تحویل فاز ۵ — پنل مشتری، تیکت با SLA، نیازمندی‌ها

> تاریخ: ۱۴۰۵/۰۹/۱۳ — نسخه ۱.۰
> وضعیت: ✅ تکمیل با تست‌های خودکار (۱۶۲ پاس / ۶۲۳ ادعا) + تست E2E روی سرور زنده + بررسی امنیتی

## ۱. نام مرحله

فاز ۵ — پنل مشتری و پشتیبانی: داشبورد و صفحات مشتری، تیکت با گردش ۸ وضعیتی، دسته‌بندی، قواعد SLA با هشدار ۷۵٪ و تأخیر، رضایت‌سنجی، نیازمندی با گردش تأیید مشتری

## ۲. هدف مرحله

- مشتری با حساب پنل (اتصال `customers.user_id`) فقط داده خود را ببیند: سفارش‌ها، قراردادها، پرداخت‌ها، تیکت‌ها، نیازمندی‌ها و پروفایل
- تیکت با گردش سند ۰۵: جدید → در انتظار بررسی → تخصیص‌یافته → در حال انجام → حل‌شده → بسته‌شده + شاخه‌های منتظر مشتری/منتظر واحد فنی؛ گذارهای نامعتبر مسدود
- SLA قاعده‌مند: `sla_rules` بر اساس دسته/اولویت؛ مهلت پاسخ اول و حل در لحظه ایجاد؛ Scheduler هر ۱۵ دقیقه: هشدار ۷۵٪ + علامت تأخیر؛ اولین پاسخ کارشناس ثبت می‌شود
- یادداشت خصوصی کارشناس (مشتری نمی‌بیند)، پیوست فایل با اعتبارسنجی سخت‌گیرانه، رضایت‌سنجی پس از حل
- نیازمندی: ثبت → بررسی → تحلیل → برآورد (زمان/هزینه) → **تأیید مشتری** → تخصیص → اجرا → تست → تحویل؛ رد فقط پیش از تأیید مشتری؛ تخصیص تا تأیید مشتری ممنوع
- هویت بصری تیره/طلایی RTL در همه ویوهای جدید (پنل مشتری + پنل پشتیبانی)

## ۳. امکانات پیاده‌سازی‌شده

| بخش | امکانات |
|---|---|
| پنل مشتری | داشبورد (KPI + آخرین سفارش/تیکت/نیازمندی)، سفارش‌ها با پرداخت تأییدشده، قراردادها، پرداخت‌ها، پروفایل؛ layout اختصاصی `portal` با همان CSS؛ همه کوئری‌ها با `customer_id` پرونده متصل (محدوده افقی کامل) |
| تیکت | کد TT-YYMM-NNNN؛ ایجاد از پنل مشتری و پنل مدیریت؛ ماشین وضعیت با تاریخچه؛ تخصیص به کارشناس با ثبت رکورد تخصیص؛ گفتگوی دوطرفه؛ یادداشت خصوصی؛ پیوست (jpg/png/pdf/zip/… حداکثر ۲MB، ذخیره در disk `local`، دانلود فقط با مجوز) |
| SLA | `sla_rules` (دسته + اولویت، دقیقه) با اولویت تطابق دقیق → دسته → اولویت → عمومی؛ محاسبه due در ایجاد؛ فرمان `support:check-sla` در Scheduler هر ۱۵ دقیقه؛ هشدار ۷۵٪ → اعلان دیتابیسی به کارشناس مسئول؛ نقض پاسخ اول و نقض حل با timestamp ممیزی |
| رضایت‌سنجی | فقط پس از حل‌شدن، فقط صاحب پرونده، فقط یک‌بار؛ میانگین در گزارش پشتیبانی |
| گزارش پشتیبانی | میانگین اولین پاسخ، میانگین زمان حل، نرخ رعایت SLA، عملکرد هر کارشناس (تعداد/حل‌شده/تأخیردار/رضایت)، میانگین رضایت، تیکت باز و تأخیردار |
| دسته و قواعد | CRUD دسته‌ها و قواعد SLA با مجوز `support.sla.manage` |
| نیازمندی | کد REQ-YYMM-NNNN؛ ثبت از پنل مشتری/مدیریت؛ ماشین وضعیت ۱۰ حالته؛ برآورد ساعت + مبلغ (ورودی تومان → ریال) با مجوز estimate؛ تأیید فقط توسط مشتریِ صاحب پرونده از پنل؛ تاریخچه کامل با یادداشت |
| اعلان‌ها | SlaWarningNotification (DB) به کارشناس مسئول |
| ممیزی | ایجاد/پاسخ/تخصیص/گذار تیکت، همه گذارها و برآورد و تأیید نیازمندی با action ممیزی |

## ۴. فایل‌های ایجادشده

```
app/Enums/TicketStatus.php (۸ وضعیت + allowedTransitions)، TicketPriority.php، RequirementStatus.php (۱۰ وضعیت)
app/Models/{Ticket, TicketCategory, SlaRule(+resolveFor), TicketMessage, TicketStatusHistory, TicketAssignment, Requirement, RequirementHistory}
app/Services/Support/TicketService.php (create/reply/assign/changeStatus/rate/checkSla)
app/Services/Support/RequirementService.php (create/transition/estimate/customerApprove/reject)
app/Http/Controllers/Admin/{Ticket, SupportSetting, SupportReport, Requirement}Controller.php
app/Http/Controllers/Customer/{PortalController, PortalTicketController, PortalRequirementController}.php
app/Notifications/SlaWarningNotification.php
app/Policies/{TicketPolicy, RequirementPolicy}.php
app/Console/Commands/CheckSupportSla.php
database/migrations/2026_01_05_000001_create_support_tables.php
database/seeders/SupportDemoSeeder.php (۴ دسته + ۴ قاعده SLA)
resources/views/layouts/portal.blade.php (پنل مشتری)
resources/views/portal/{dashboard, orders, contracts, payments, profile}.blade.php
resources/views/portal/tickets/{index, create, show}.blade.php
resources/views/portal/requirements/{index, create, show}.blade.php
resources/views/admin/tickets/{index, show}.blade.php
resources/views/admin/support/{categories, sla-rules, report}.blade.php
resources/views/admin/requirements/{index, show}.blade.php
tests/Feature/SupportPortalTest.php (۱۶ تست)
```

## ۵. فایل‌های تغییرکرده

```
app/Models/User.php — + assignedTickets()
app/Models/SlaRule.php — + category()
routes/web.php — ۲۷ روت جدید (پشتیبانی + پورتال مشتری) — پورتال خارج از پیشوند admin
routes/console.php — Schedule::command('support:check-sla')->everyFifteenMinutes()
config/menu.php — گروه «پشتیبانی» (۴ آیتم) و «نیازمندی‌ها»
resources/views/components/icon.blade.php — + chat، star، paperclip
public/assets/css/app.css — استایل پنل مشتری (.portal-sidebar، .thread/.msg، .rate-stars، .hist)
.env — APP_PHASE=5
```

## ۶. جداول ایجادشده (۸)

```
ticket_categories (title، department_id، default_priority، sla_rule_id بدون FK — حل وابستگی دوری، is_active)
sla_rules (title، category_id FK، priority null، first_response_minutes، resolve_minutes، is_active)
tickets (code UNIQUE، customer_id، opener_id، channel، category_id، priority، status ۸گانه، subject، body،
         sla_first_response_due، sla_resolve_due، first_response_at، resolved_at، closed_at،
         sla_warned_at، sla_response_breached_at، sla_resolve_breached_at، satisfaction_rating، assignee_id؛
         ایندکس status، (assignee_id, status))
ticket_messages (ticket_id CASCADE، sender_id، sender_role، body، is_private، attachment_path/name، created_at)
ticket_status_histories (ticket_id CASCADE، from/to، user_id، note، created_at)
ticket_assignments (ticket_id CASCADE، assignee_id، assigned_by، note، created_at)
requirements (code UNIQUE، customer_id، project_id بدون FK (متصل در فاز ۶)، title، description، priority،
              expected_at، reviewer_id، estimate_hours، estimate_amount ریال، status ۱۰گانه، rejection_reason، created_by)
requirement_histories (requirement_id CASCADE، from/to، user_id، note، created_at)
```

## ۷. منطق کلیدی

- **اتصال مشتری↔پنل:** ستون `customers.user_id` (از فاز ۲ پیش‌بینی‌شده) — پنل فقط با اتصال فعال می‌شود؛ بدون اتصال ۴۰۳
- **SLA سه‌مرحله‌ای:** due در ایجاد → هشدار ۷۵٪ (اعلان به مسئول) → نقض (timestamp)؛ تایمر حل با شاخه‌های انتظار طبق سند متوقف نمی‌شود
- **اولین پاسخ:** فقط پاسخ غیرخصوصی کارشناس `first_response_at` را ثبت می‌کند
- **بازگشت از انتظار:** پاسخ مشتری روی «منتظر مشتری» → خودکار به «در حال انجام» با تاریخچه
- **دروازه تأیید مشتری:** `assigned` فقط از `customer_approved`؛ رد فقط تا `estimated`
- **امنیت پیوست:** ذخیره در disk `local` (خارج از public)، دانلود با کنترل مالکیت/مجوز، یادداشت خصوصی فقط برای کارشناس

## ۸. صفحات ایجادشده (متصل به Backend)

| صفحه | مسیر | مجوز |
|---|---|---|
| داشبورد مشتری | /portal | customer-portal.portal.access |
| سفارش‌ها/قراردادها/پرداخت‌ها/پروفایل من | /portal/… | همان |
| تیکت‌های من + جدید + گفتگو + رضایت | /portal/tickets… | همان |
| نیازمندی‌های من + جدید + تأیید برآورد | /portal/requirements… | همان |
| تیکت‌ها (فانل وضعیت + فیلترها) | admin/tickets | support.ticket.view |
| گفتگوی تیکت + پاسخ/تخصیص/گذار | admin/tickets/{id} | support.ticket.view/respond |
| دسته‌بندی و قواعد SLA | admin/support/… | support.sla.view(+manage) |
| گزارش پشتیبانی | admin/support/report | support.report.view |
| نیازمندی‌ها + گردش + برآورد | admin/requirements… | requirement.requirement.view(+edit/estimate) |

## ۹. تست‌های اجراشده

- **۱۶ تست ویژه فاز ۵:** داشبورد فقط داده خود، ۴۰۳ بدون اتصال پرونده، ۴۰۳ مشتری روی ادمین، ایجاد تیکت با SLA قاعده‌مند (دقیق تا ±۱ دقیقه)، ۴۰۳ افقی تیکت/نیازمندی، گذار نامعتبر مسدود، ثبت اولین پاسخ، بازگشت از انتظار مشتری، محدوده کارشناس (فقط تخصیصی)، یادداشت خصوصی نامرئی برای مشتری و فیلد is_private مشتری نادیده، resolve→close و مجوز close، رضایت یک‌بار/پس از حل، Scheduler هشدار ۷۵٪ + اعلان + نقض پاسخ/حل + عدم نقض تیکت حل‌شده، گردش کامل نیازمندی با دروازه تأیید مشتری و تومان→ریال، مسیر رد پیش از تأیید، صفحات تنظیم و گزارش، پیوست با محافظت افقی
- **مجموعه کامل:** ۱۶۲ پاس / ۶۲۳ ادعا — همه سبز (۱۴۶ قبلی + ۱۶ جدید)
- **migrate:fresh --seed:** سبز — ۱۵۵ مجوز، ۴ دسته، ۴ قاعده SLA

## ۱۰. نتیجه تست‌های E2E زنده (curl)

```
/portal برای مشتری متصل → 200 با CUST-1405-0001 و ORD-2612-0001 ✓
ثبت تیکت از پنل → TT-2612-0001، critical (پیش‌فرض دسته)، SLA: پاسخ ۶۰ دقیقه/حل ۲۴۰ دقیقه ✓
تخصیص → assigned؛ پاسخ کارشناس → first_response_at ثبت ✓؛ منتظر مشتری → پاسخ مشتری → in_progress ✓
حل‌شده → بسته‌شده (resolved_at/closed_at ثبت) ✓
تیکت دوم + شبیه‌سازی زمان → support:check-sla: هشدار ۷۵٪ + اعلان به کارشناس + نقض پاسخ اول ✓
نیازمندی: REQ-2612-0001 ثبت → تخصیص زودهنگام مسدود → بررسی → تحلیل → برآورد ۵M تومان=۵۰M ریال →
  تأیید مشتری → تخصیص → اجرا → تست → تحویل ✓
ممیزی: ۱۹ رکورد ticket*/requirement* ✓
صفحات ادمین همه 200؛ منوی ادمین ۵ آیتم جدید ✓
```

### امنیت (چک زنده + خودکار)

```
مشتری → admin/tickets 403 ✓  کارشناس → sla-rules.store 403 ✓
مدیر پشتیبانی → /portal 403 ✓ (پورتال فقط مشتری + super-admin)
دانلود پیوست توسط مشتری دیگر 403 ✓  یادداشت خصوصی نامرئی برای مشتری ✓
CSRF روی همه POST (بدون توکن → 419) ✓  پیوست: whitelist پسوند + سقف ۲MB + disk local ✓
```

## ۱۱. خطاهای شناسایی‌شده و رفع‌شده

| خطا | علت | رفع |
|---|---|---|
| مهاجرت FAIL — `unsignedDecimal` نداریم | API Blueprint در Laravel 12 | `decimal(8,2)` |
| پورتال با پیشوند admin روت شده | جای‌گذاری گروه داخل گروه admin | انتقال گروه پورتال به سطح ریشه (خارج auth-group-اِدمین) |
| 500 در admin/tickets/show | `@endif` زودهنگام و `@elseif` یتیم در کارت SLA | اصلاح ساختار Blade |
| Error «TicketAssignment not found» | import جاافتاده در TicketService | اضافه کردن use |
| تست SLA: هشدار ثبت نمی‌شد | به‌روزرسانی `created_at` بدون forceFill بی‌اثر بود | forceFill در تست |
| تست‌های قدیمی Lead/PublicOrder شکست | سیدر جدید مشتری/سفارش دمو می‌ساخت و شمارش‌ها را به هم می‌زد | سیدر محدود به دسته‌ها+قواعد؛ داده پورتال داخل تست ساخته می‌شود |
| زمان‌های sqlite3 CLI با Laravel نمی‌خوانند | `datetime('now')` خط UTC می‌نویسد؛ app.timezone=Asia/Tehran | تنظیم زمان در E2E با PHP (not-a-code-bug؛ یادداشت ابزاری) |

## ۱۲. مشکلات باقی‌مانده / محدودیت‌ها

- اعلان‌ها درون‌برنامه‌ای (DB) است — ایمیل/پیامک در فاز ۸
- نیازمندی تا فاز ۶ به project متصل نمی‌شود (ستون آماده است)
- پروفایل مشتری فقط نمایشی است (ویرایش خودخدمتی به بعد)
- گزارش تحلیلی پیشرفته پشتیبانی (روند ماهانه) به فاز ۷ موکول شد
- فایل‌های پیوست روی disk محلی ذخیره می‌شوند؛ برای استقرار واقعی پشتیبان‌گیری آن‌ها لازم است (فاز ۸)

## ۱۳. آماده‌سازی فاز بعد (فاز ۶ — پروژه‌ها و عملیات داخلی)

- `requirements.project_id` آماده؛ جدول projects/project_members/tasks طبق ERD سند ۰۳
- گردش پروژه: planning → in_progress → qa → delivered → closed + suspended؛ پیشرفت وزنی وظایف
- نقش‌های فنی (tech-manager، developer) و مجوزهای project.*/task.* از فاز ۱ seed شده‌اند
- نیازمندیِ تأییدشده می‌تواند مستقیماً به پروژه/وظیفه تبدیل شود

## ۱۴. رعایت مصوبات کاربر

- محدوده افقی کامل: مشتری فقط داده خود؛ کارشناس فقط تیکت تخصیصی؛ تمام کوئری‌های پورتال با customer_id
- گردش تیکت و نیازمندی دقیقاً مطابق سند ۰۵؛ گذارهای نامعتبر مسدود و تست‌شده
- SLA قاعده‌مند/قابل‌مدیریت + هشدار ۷۵٪ + تأخیر، مطابق سند ۰۲ (Scheduler هر ۱۵ دقیقه)
- یادداشت خصوصی، پیوست اعتبارسنجی‌شده، رضایت‌سنجی پس از حل — مطابق سند ۰۱ (M07)
- Blade خالص، بدون فریم‌ورک فرانت، RTL فارسی، هویت تیره/طلایی حفظ شد

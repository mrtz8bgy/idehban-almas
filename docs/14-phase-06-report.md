# گزارش تحویل فاز ۶ — پروژه‌ها، اعضا، وظایف و عملیات داخلی

> تاریخ: ۱۴۰۵/۰۹/۱۳ — نسخه ۱.۰
> وضعیت: ✅ تکمیل با تست‌های خودکار (۱۷۴ پاس / ۶۷۷ ادعا) + تست E2E روی سرور زنده + بررسی امنیتی

## ۱. نام مرحله

فاز ۶ — پروژه از قرارداد، اعضا، وظایف با گزارش کار و پیوست، پیشرفت وزنی، موانع، QC، تحویل و تأیید مشتری، پنل کارمند

## ۲. هدف مرحله

- ایجاد پروژه متصل به **قرارداد فعال** (یا مستقل) با کد PRJ-YYMM-NNNN و مدیر فنی
- گردش پروژه سند ۰۵: planning → in_progress → qa → delivered → closed؛ شاخه suspended؛ گذارهای نامعتبر مسدود
- وظیفه: todo → in_progress → review → done؛ شاخه blocked فقط با ثبت شرح مانع؛ تخصیص/ارجاع توسط مدیر
- **پیشرفت وزنی** پروژه = Σ(پیشرفت×وزن) ÷ Σوزن با وزن تخمین ساعت — محاسبه خودکار از داده واقعی وظایف
- درخواست تأیید مجری (needs_approval) و تأیید مدیر (approved_by)؛ گزارش کار با پیوست
- تحویل نیازمند مجوز اختصاصی مدیر فنی + انجام‌شدن همه وظایف؛ بستن پروژه فقط با **تأیید مشتری از پنل**
- اتصال نیازمندی‌های تحویل‌شده مشتری به پروژه (requirements.project_id)
- پنل کارمند: وظایف تخصیصی، ثبت پیشرفت، گزارش کار با فایل، درخواست تأیید — محدوده افقی سخت

## ۳. امکانات پیاده‌سازی‌شده

| بخش | امکانات |
|---|---|
| پروژه | ایجاد از قرارداد فعال (با رد قرارداد غیرفعال) یا مستقل با مشتری؛ مدیر پروژه عضو خودکار؛ تاریخ شروع/مهلت/اولویت؛ فانل وضعیت و فیلترها |
| اعضا | افزودن/حذف عضو با نقش در پروژه؛ UNIQUE(project_id, user_id)؛ نمایش در داشبورد پروژه |
| وظیفه | با/بدون پروژه؛ وظیفه فرزند (parent_task_id)؛ وزن تخمین ساعت؛ تخصیص؛ ماشین وضعیت با تاریخچه ممیزی؛ پیشرفت دستی ۰..۱۰۰؛ done خودکار ۱۰۰ |
| مانع | ورود به blocked فقط با شرح مانع (رد اعتبارسنجی بدون آن)؛ رفع مانع → in_progress با پاک‌شدن مانع؛ نمایش در فهرست |
| تأیید | مجری: «درخواست تأیید» → review + needs_approval؛ مدیر (مجوز task.task.approve): تأیید → done + approved_by + completed_at |
| گزارش کار | کامنت‌های وظیفه با پیوست (whitelist پسوند + ۲MB + disk local)؛ دانلود با کنترل دسترسی |
| تحویل | qa → delivered با مجوز project.project.deliver + شرط «همه وظایف done»؛ delivered_at ثبت |
| تأیید مشتری | delivered → closed فقط با تأیید مشتریِ صاحب پروژه از پنل؛ customer_approved_at ثبت + ممیزی |
| اتصال نیازمندی | اتصال نیازمندی تحویل‌شدهِ همان مشتری به پروژه؛ رد نیازمندی مشتری دیگر |
| ممیزی | ایجاد/گذار/عضو/نیازمندی پروژه، ایجاد/تخصیص/گذار/تأیید/پیشرفت/کامنت وظیفه — همه با action |

## ۴. فایل‌های ایجادشده

```
app/Enums/ProjectStatus.php (۶ وضعیت + allowedTransitions)، TaskStatus.php (۵ وضعیت)
app/Models/{Project(+nextCode, +recalcProgress), ProjectMember, Task, TaskComment}
app/Services/Project/ProjectService.php (create/changeStatus/customerApproveDelivery/addMember/removeMember/attachRequirement)
app/Services/Project/TaskService.php (create/assign/changeStatus/requestApproval/approve/updateProgress/comment)
app/Http/Controllers/Admin/{ProjectController, TaskController}.php
app/Http/Controllers/Customer/PortalProjectController.php
app/Policies/{ProjectPolicy, TaskPolicy}.php
database/migrations/2026_01_06_000001_create_project_tables.php
resources/views/admin/projects/{index, create, show}.blade.php
resources/views/admin/tasks/{index, show}.blade.php
resources/views/portal/{project, project-detail}.blade.php
tests/Feature/ProjectTaskTest.php (۱۲ تست)
```

## ۵. فایل‌های تغییرکرده

```
routes/web.php — ۱۲ روت پروژه/وظیفه داخل گروه admin + ۳ روت پورتال (portal.projects.*)
config/menu.php — گروه «پروژه‌ها» (پروژه‌ها، وظایف من) — فاز ۶
resources/views/layouts/portal.blade.php — لینک «پروژه من»
resources/views/components/icon.blade.php — بدون تغییر (briefcase/list/chart موجود)
public/assets/css/app.css — استایل نوار پیشرفت (.progress-wrap/.progress-bar)
.env — APP_PHASE=6
```

## ۶. جداول ایجادشده (۴)

```
projects (code UNIQUE، customer_id، contract_id، manager_id، start_date، due_date،
          status ۶گانه، progress_percent، priority، description، delivered_at،
          customer_approved_at (افزودنی فاز ۶ برای ردپای تأیید مشتری)؛ ایندکس status و (customer_id, status))
project_members (project_id CASCADE، user_id، role_in_project، UNIQUE(project_id, user_id))
tasks (project_id CASCADE، requirement_id، parent_task_id self، title، description، assignee_id،
       creator_id، priority، status ۵گانه، due_date، started_at، completed_at، progress،
       estimate_hours (افزودنی فاز ۶ — وزن پیشرفت وزنی طبق docs/05 §۸)، blocked_reason،
       needs_approval، approved_by؛ ایندکس (project_id, status) و (assignee_id, status))
task_comments (task_id CASCADE، user_id، body، attachment_path/name، created_at)
```

نکته: `project_costs` طبق ERD در گروه «مالی عمومی» (H) است و در فاز ۷ با financial_categories ساخته می‌شود.

## ۷. منطق کلیدی

- **پیشرفت وزنی شفاف:** هیچ ورودی دستی برای درصد پروژه وجود ندارد؛ فقط از وظایف محاسبه می‌شود (معیار پذیرش ۳ با تست عددی: وظیفه ۵۰٪ وزن ۸ + وظیفه ۱۰۰٪ وزن ۲ → ۶۰٪)
- **دروازه‌های تحویل:** دو قفل پشت‌سرهم — تأیید مدیر فنی (مجوز deliver + همه وظایف done) و تأیید مشتری (فقط صاحب پرونده، فقط از پنل)
- **مانع اجباری:** متوقف‌کردن وظیفه بدون ثبت شرح مانع رد می‌شود؛ شرح در رکورد و فهرست نمایش داده می‌شود
- **محدوده افقی کارمند:** developer فقط وظایف خودش (تخصیصی/ایجادشده/عضو پروژه) را می‌بیند و ویرایش می‌کند؛ دیدن/ویرایش وظیفه دیگران ۴۰۳
- **اتصال نیازمندی:** فقط نیازمندیِ همان مشتری و وضعیت تحویل‌شده به پروژه متصل می‌شود

## ۸. صفحات ایجادشده (متصل به Backend)

| صفحه | مسیر | مجوز |
|---|---|---|
| پروژه‌ها (فانل + فیلتر) | admin/projects | project.project.view |
| ایجاد پروژه (از قرارداد فعال) | admin/projects/create | project.project.create |
| داشبورد پروژه (وظایف/اعضا/گذارها/نیازمندی‌ها) | admin/projects/{id} | project.project.view |
| وظایف (فانل وضعیت) | admin/tasks | task.task.view |
| صفحه وظیفه (گزارش کار/پیشرفت/گذار/تخصیص/تأیید) | admin/tasks/{id} | task.task.view |
| پروژه‌های من | portal/projects | customer-portal.portal.access |
| جزئیات پروژه + تأیید تحویل | portal/projects/{id} | همان + مالکیت |

## ۹. تست‌های اجراشده

- **۱۲ تست ویژه فاز ۶:** ایجاد از قرارداد فعال با اتصال مشتری و عضو خودکار، رد قرارداد غیرفعال، گذارهای نامعتبر مسدود، تحویل تا انجام‌شدن همه وظایف، پیشرفت وزنی عددی، مانع بدون شرح رد، افقی توسعه‌دهنده (دیدن/ویرایش)، چرخه تأیید وظیفه (needs_approval → approve → approved_by)، تحویل + تأیید مشتری → closed با ممیزی، افقی مشتری، اتصال نیازمندی فقط همان مشتری، گزارش کار با پیوست و دانلود افقی
- **مجموعه کامل:** ۱۷۴ پاس / ۶۷۷ ادعا — همه سبز (۱۶۲ قبلی + ۱۲ جدید)
- **migrate:fresh --seed:** سبز — ۲۴ مهاجرت، ۱۵۵ مجوز

## ۱۰. نتیجه تست‌های E2E زنده (curl)

```
ایجاد پروژه PRJ-2612-0001 (مدیر فنی) ✓
وظایف با وزن ۸ و ۲ ساعت ✓
پیشرفت وظیفه ۱ → ۵۰٪ → پیشرفت وزنی پروژه = ۴۰٪ ✓ (محاسبه زنده)
گردش وظیفه ۲: شروع → بازبینی → تأیید مدیر → ۱۰۰٪ → پروژه = ۶۰٪ ✓
گزارش کار ثبت ✓
تحویل با وظیفه انجام‌نشده → مسدود شد (قاعده کار می‌کند) ✓
تکمیل وظیفه ۱ → تحویل → delivered با delivered_at، پیشرفت ۱۰۰٪ ✓
تأیید مشتری از پنل → closed + customer_approved_at + رکورد ممیزی project.customer_approved ✓
پنل مشتری: portal/projects و جزئیات پروژه 200 ✓
ممیزی: ۱۵ رکورد project*/task* ✓
```

### امنیت (چک زنده + خودکار)

```
مشتری → admin/projects 403 ✓
توسعه‌دهنده → ویرایش وظیفه دیگران 403 / دانلود پیوست وظیفه دیگران 403 ✓
مشتری دیگر → جزئیات پروژه 403 ✓
مدیر فنی → tasks 200، تحویل با مجوز deliver ✓
گذار نامعتبر (planning→delivered) مسدود با خطای اعتبارسنجی ✓
CSRF روی همه POST (بدون توکن → 419) ✓
```

## ۱۱. خطاهای شناسایی‌شده و رفع‌شده

| خطا | علت | رفع |
|---|---|---|
| مهاجرت FAIL — unsignedDecimal | API Blueprint در Laravel 12 | `decimal(8,2)` |
| روت‌های پروژه بدون پیشوند admin | جای‌گذاری بلوک خارج از گروه | انتقال داخل گروه (اسکریپت بازآرایی خطا داد و دو نسخه پورتال تکرار شد → بازسازی دستی tail فایل و رفع کامل) |
| قرارداد غیرفعال تشخیص داده شد | مقایسه `$contract->status !== 'active'` روی enum | مقایسه با `->value` |
| مانع ذخیره نمی‌شد | note در گذار blocked در ستون نمی‌رفت | `$updates['blocked_reason']` در گذار |
| 500 در پیوست وظیفه | type-hint TaskComment بدون import در TaskController | اضافه کردن use |
| تست قرارداد: ValidationException | پاس‌دادن مدل کهنه به createFromOrder | `$order->fresh()` |
| تست عددی پیشرفت | خطای محاسبه انتظار در خود تست | تصحیح: (۵۰×۸+۰×۲)÷۱۰=۴۰ |

## ۱۲. مشکلات باقی‌مانده / محدودیت‌ها

- `project_costs` (هزینه مستقیم) و ورودی سود قابل تقسیم پورسانت — فاز ۷ (مالی) طبق ERD
- ویو کانبان جدولی — در صورت نیاز بصری بعداً Drag&Drop (JS خام) اضافه می‌شود
- اعلان درون‌برنامه‌ای برای «درخواست تأیید» فعلاً با ممیزی/فانل پوشش داده شده؛ اعلان DB در فاز ۸ تکمیل می‌شود
- گزارش گانت/تایم‌لاین به فاز ۷ (گزارش‌های مدیریتی) موکول شد

## ۱۳. آماده‌سازی فاز بعد (فاز ۷ — مالی و گزارش‌های مدیریتی)

- ساختار contract/payment/wallet آماده ورود هزینه‌ها؛ جدول financial_categories و financial_transactions و project_costs طبق ERD
- داده لازم برای داشبوردها (فروش، وصولی، پورسانت، SLA، پروژه) همه از فازهای قبل موجود است
- خروجی اکسل/CSV با پکیج معتبر یا خروجی ساده CSV بدون وابستگی — در طراحی فاز ۷

## ۱۴. رعایت مصوبات کاربر

- هر ۵ معیار پذیرش سند ۰۷ §۸ تست‌شده و سبز (قرارداد فعال، افقی توسعه‌دهنده، پیشرفت وزنی عددی، مانع اجباری، دوگانه تأیید تحویل)
- گردش‌ها دقیقاً سند ۰۵ §۸؛ بدون فریم‌ورک فرانت؛ Blade خالص RTL با هویت تیره/طلایی
- ممیزی کامل قبل/بعد همه گذارها؛ سرویس‌لایه مستقل؛ فرم‌ریکوئست/validate سرور

# گزارش تحویل — فاز ۱: زیرساخت و هسته (M00)

**پروژه:** سامانه جامع ایده‌بان الماس
**تاریخ:** ۵ آذر ۱۴۰۵ (۴ دسامبر ۲۰۲۶)
**وضعیت:** ✅ **تکمیل‌شده و تست‌شده** — ۴۲ تست سبز (۱۴۵ assertion) + تست دود کامل صفحات با curl

---

## ۱. نام مرحله
فاز ۱ — زیرساخت و هسته: نصب، احراز هویت، RBAC پویا، مدیریت کاربران، واحدهای سازمانی، شرح وظایف، تنظیمات، ممیزی، Layout برند و داشبورد اسکلت.

## ۲. هدف مرحله
فراهم‌کردن هسته امن و توسعه‌پذیر که همه ماژول‌های فازهای بعدی روی آن ساخته شوند — طبق معیارهای پذیرش سند ۰۷.

## ۳. امکانات پیاده‌سازی‌شده

1. **نصب و پیکربندی:** PHP 8.3.32 (static، فضای کاربر)، Composer 2.11، Laravel 12.75، morilog/jalali v3.5 — locale فارسی، timezone Tehran، فونت Vazirmatn محلی (بدون CDN).
2. **احراز هویت:** ورود با موبایل یا ایمیل، throttle بر اساس تنظیمات سیستم (پیش‌فرض ۵ تلاش با قفل ۱۲۰ثانیه‌ای)، بررسی وضعیت حساب، `session regenerate`، ثبت `last_login_at`، خروج، فراموشی/بازنشانی رمز (درایور mail=log)، ثبت‌نام مشتری با نقش خودکار + rate limit.
3. **RBAC پویا:** رجیستری مجوزها در `config/modules.php` (۱۵۴ مجوز، ۱۶ ماژول با فاز توسعه)، Seeder نقش‌ها/مجوزها، ماتریس دسترسی ۱۳ نقش، Middleware `permission:` روی همه روت‌ها + authorize در FormRequest، Gate پویا، `Gate::before` مدیر کل، حذف نقش با گارد وابستگی.
4. **مدیریت کاربران:** CRUD کامل با تمام فیلدهای سند (fullname، موبایل یکتا، ایمیل، آواتار، نشانی، شهر، وضعیت، نوع همکاری، واحد، مدیر مستقیم، توضیحات، تاریخ عضویت) + پروفایل کارمندی + کد پرسنلی؛ جست‌وجو/فیلتر نقش/وضعیت/واحد + pagination؛ تغییر وضعیت با **خروج اجباری از همه نشست‌ها**؛ حذف نرم با گاردها (خودِ کاربر / آخرین مدیر کل فعال)؛ پروفایل شخصی + تغییر رمز با تأیید رمز فعلی.
5. **واحدهای سازمانی:** CRUD درختی با واحد والد، مدیر واحد، گارد حذف (کاربر وابسته / زیرمجموعه).
6. **شرح وظایف و انتساب:** CRUD شرح وظیفه (واحد، نقش مرتبط، شاخص ارزیابی KPI، زمان‌بندی) + انتساب به کارمند با مدیر ناظر و بازه زمانی + بستن انتساب.
7. **تنظیمات سیستم:** whitelist از `config/settings.php` (عمومی/MLM/امنیت) با اعتبارسنجی نوعی — استفاده واقعی در throttle ورود؛ پرچم `mlm_multi_level_enabled` پیش‌فرض خاموش (ریسک حقوقی).
8. **ممیزی (Audit):** ثبت تغییرات حساس با قبل/بعد JSON، IP، User-Agent — پوشش: ایجاد/ویرایش/حذف کاربر، تغییر نقش، تغییر وضعیت، نقش جدید/حذف، تغییر مجوزهای نقش، واحدها، شرح وظایف/انتساب، تنظیمات، ثبت‌نام؛ صفحه مشاهده با فیلتر ماژول/عملیات/کاربر/تاریخ.
9. **اعلان‌ها:** زیرساخت database notifications + زنگ اعلان با شمارنده خوانده‌نشده + صفحه اعلان‌ها + خواندن/خواندن همه.
10. **جست‌وجوی سراسری:** فقط بخش‌های دارای مجوز (فاز ۱: کاربران).
11. **داشبورد نقش‌محور:** KPIها بر اساس مجوز کاربر + آخرین رخدادهای ممیزی + دسترسی سریع + جایگاه «وظایف امروز» برای فازهای بعد.
12. **Design System کامل:** Layout مشترک RTL (sidebar تیره قابل جمع‌شدن، header، breadcrumb خودکار، پروفایل dropdown)، کامپوننت‌های Blade (icon، badge، stat-card، card، input/select/textarea، pagination فارسی)، CSS برند (طلایی/مشکی/سفید) و JS خالص (drawer، dropdown، toast، confirm).
13. **منوی فازبندی‌شده:** آیتم‌های CRM/فروش/MLM/… در config موجودند ولی تا ارتقای `APP_PHASE` نمایش داده نمی‌شوند — ارتقای فاز = یک تغییر env.

## ۴. فایل‌های ایجادشده

**Config:** `config/modules.php`، `config/menu.php`، `config/settings.php`
**Migration:** `0001...users`(بازنویسی + departments)، `2026_01_01_000001 roles/permissions`، `000002 org`، `000003 system`، `000004 notifications`
**Models (10):** User، Role، Permission، Department، EmployeeProfile، JobDescription، JobAssignment، AuditLog، SystemSetting، Attachment
**Enums:** UserStatus، CooperationType
**Support:** `PermissionRegistry`، `helpers.php` (j_date، to_fa، menu_items، breadcrumb_items، audit، setting)
**Services:** `Core\{AuditService، SettingsService}`، `Org\{UserService، RoleService، DepartmentService}`
**Middleware:** `EnsureActiveUser`، `EnsurePermission` + ثبت در `bootstrap/app.php` با TrustProxies
**Requests (13):** Store/UpdateUser، Store/UpdateRole، Store/UpdateDepartment، Store/UpdateJobDescription، StoreJobAssignment، StoreSettings، ProfileUpdate، UpdatePassword، Register
**Controllers (15):** Auth (Login، Register، PasswordResetLink، NewPassword)، Profile، Notification، Admin (Dashboard، User، Role، Permission، Department، JobDescription، JobAssignment، Setting، AuditLog، Search)
**Routes:** `routes/web.php`، `routes/auth.php`
**Views (33):** layouts (admin، auth)، components (8)، صفحات auth (4)، admin (dashboard، users×3+partial، roles×3+partial، permissions، departments×4، job-descriptions×4، job-assignments×2، settings، audit، notifications، search)، profile، vendor/pagination
**Assets:** `app.css` (Design System کامل)، `app.js`، فونت Vazirmatn (۴ وزن)، favicon
**Seeders (5):** RolesAndPermissions، Departments، Settings، AdminUser، DemoUsers
**Lang:** `lang/fa/` کامل (validation ~۱۴۰ کلید، auth، passwords، pagination)
**Tests (7 فایل):** LoginTest (9)، RegistrationTest (5)، PermissionAccessTest (4)، UserManagementTest (8)، RoleManagementTest (6)، DepartmentTest (5)، SettingsAuditTest (5)
**README.md** با راهنمای نصب و استقرار MySQL.

## ۵. فایل‌های تغییرکرده
`composer.json` (autoload helpers)، `config/app.php` (timezone/phase)، `.env` (fa، TZ، APP_PHASE=1)، `phpunit.xml` (sqlite در حافظه)، `bootstrap/app.php`، `DatabaseSeeder`.

## ۶. جداول ایجادشده (۱۴)
users، departments، password_reset_tokens، sessions، roles، permissions، role_user، permission_role، employee_profiles، job_descriptions، job_assignments، audit_logs، system_settings، attachments، notifications — اجرای `migrate:fresh --seed` بدون خطا (SQLite توسعه؛ portable برای MySQL).

## ۷. روابط دیتابیس
FK واقعی: users→departments (nullOnDelete)، users→users (مدیر)، role_user/permission_role با primary مرکب و cascade، employee_profiles→users (unique)، job_descriptions→departments/roles، job_assignments→job_descriptions/users/supervisor، audit_logs→users + morphs، system_settings→users (updated_by)، attachments→morphs+uploader. ایندکس‌های وضعیت/ماژول/جست‌وجو طبق سند ۰۳.

## ۸. صفحات ایجادشده (واقعاً متصل به Backend)
ورود، ثبت‌نام، فراموشی/بازنشانی رمز، داشبورد، کاربران (فهرست/ایجاد/ویرایش)، نقش‌ها (فهرست/ایجاد/ویرایش)، مجوزها، واحدها (فهرست درختی/ایجاد/ویرایش)، شرح وظایف (×۳)، انتساب‌ها (×۲)، تنظیمات، ممیزی، اعلان‌ها، جست‌وجو، پروفایل — همه با CRUD عملیاتی، اعتبارسنجی، پیام فارسی و pagination.

## ۹. تست‌های اجراشده
- **PHPUnit:** ۴۲ تست / ۱۴۵ assertion — پوشش: ورود موفق/ناموفق/قفل ۵تلاشی/کاربر غیرفعال/خروج، ثبت‌نام+نقش مشتری+تکرار+throttle، **۱۰ مسیر بدون مجوز→403**، مدیر کل→200، ارسال HTTP مستقیم برای ساخت کاربر→403، CRUD کاربر+تکرار موبایل، **ممیزی تغییر نقش با قبل/بعد**، حذف نشست‌ها هنگام مسدودسازی، گاردهای حذف (خود/آخرین مدیر کل/نقش سیستمی/نقش وابسته)، CRUD نقش+اعتبارسنجی نام+ممیزی مجوزها، CRUD واحد+گارد، تنظیمات با whitelist+ممیزی+403 برای مدیر مالی، شرح وظیفه/انتساب، جست‌وجو.
- **تست دود HTTP واقعی (curl):** ورود مدیر→redirect داشبورد؛ ۱۲ صفحه → 200؛ 403 برای کارشناس فروش؛ CSRF بدون توکن→419؛ ثبت‌نام مشتری→ورود خودکار؛ منوی کاربران برای مشتری نمایش داده نمی‌شود؛ **سناریوی E2E تغییر نقش از UI→ ثبت ممیزی `user.roles_changed` با مقادیر قبل/بعد در دیتابیس**.

## ۱۰. نتیجه تست‌ها
✅ همه ۴۲ تست سبز؛ اجرای مجدد پس از هر اصلاح. `migrate:fresh --seed` سبز. سرور پیش‌نمایش فعال روی پورت ۸۰۰۰ با داده seed.

## ۱۱. خطاهای شناسایی‌شده و رفع‌شده
1. جدول notifications در بازنویسی migration پیش‌فرض حذف شده بود → migration جدید ساخته شد.
2. Helperها autoload نمی‌شدند → `composer dump-autoload`.
3. مدل Department دارای SoftDeletes بدون ستون → SoftDeletes حذف شد (طبق سند ۰۳).
4. regex نام نقش خط‌تیره نمی‌پذیرفت (نقش‌های seed دارای خط‌تیره) → regex اصلاح شد.
5. متغیر `$user` در فرم ایجاد کاربر تعریف‌نشده → مقداردهی پیش‌فرض null در partial.
6. import اشتباه فضای نام NotificationController در routes → اصلاح شد.

## ۱۲. اصلاحات انجام‌شده
همه موارد بند ۱۱ + افزودن `APP_PHASE` برای فازبندی منوها + whitelist تنظیمات برای جلوگیری از تزریق کلید دلخواه + گارد «آخرین مدیر کل فعال» در حذف کاربر.

## ۱۳. مشکلات باقی‌مانده / محدودیت‌های اعلام‌شده
1. **SQLite در محیط توسعه/پیش‌نمایش؛ استقرار نهایی روی MySQL** — مستند در README؛ Migrationها portable.
2. ایمیل بازنشانی رمز با درایور log است (سرویس ایمیل واقعی از scope نسخه اول).
3. `tinker` با باینری PHP استاتیک سازگار نیست (محدودیت ابزار؛ بی‌اثر بر سامانه).
4. Session driver در محیط اجرا database است؛ در تست‌ها array.
5. رمزهای seed موقت‌اند و باید در استقرار واقعی تغییر کنند.

## ۱۴. پیش‌نیاز فاز بعد (فاز ۲ — CRM)
1. تأیید کارفرما برای شروع فاز ۲.
2. اجرای Migrationهای دامنه CRM: customers، customer_contacts، customer_notes، customer_activities، lead_sources، lead_statuses (قیف ۱۲مرحله‌ای)، leads، lead_histories، reminders.
3. اتصال ثبت‌نام مشتری به ایجاد پرونده CRM (تبدیل حساب → پرونده).
4. نصب درصورت نیاز: هیچ پکیج جدیدی لازم نیست؛ صرفاً کد فاز ۲.

### وضعیت مرحله
**تکمیل‌شده و تست‌شده** — آماده بازبینی؛ پس از تأیید، فاز ۲ (CRM) آغاز می‌شود.

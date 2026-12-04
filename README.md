# سامانه جامع ایده‌بان الماس

سامانه یکپارچه CRM، مدیریت فروش، بازاریابی شبکه‌ای (MLM) و مدیریت کسب‌وکار — Laravel 12 / PHP 8.3 / Blade / RTL فارسی.

## وضعیت توسعه

| فاز | عنوان | وضعیت |
|---|---|---|
| ۰ | تحلیل، معماری و طراحی | ✅ تکمیل (docs/00 تا 08) |
| ۱ | زیرساخت و هسته | ✅ تکمیل و تست‌شده (docs/09-phase-01-report.md) |
| ۲ | CRM | ✅ تکمیل و تست‌شده (docs/10-phase-02-report.md) |
| ۳ | محصولات و تعرفه نسخه‌دار، سایت عمومی، سفارش آنلاین، پیش‌فاکتور، قرارداد، پرداخت | ✅ تکمیل و تست‌شده (docs/11-phase-03-report.md) |
| ۴ | شبکه بازاریابی، انتساب معرف، پورسانت، کیف پول، برداشت | ✅ تکمیل و تست‌شده (docs/12-phase-04-report.md) |
| ۵ | پنل مشتری، تیکت با SLA، نیازمندی‌ها | ✅ تکمیل و تست‌شده (docs/13-phase-05-report.md) |
| ۶ | پروژه از قرارداد، اعضا، وظایف، پیشرفت وزنی، تحویل و تأیید | ✅ تکمیل و تست‌شده (docs/14-phase-06-report.md) |
| ۷ | مالی (دفتر کل، هزینه، سود تفکیکی، گزارش ماهانه/سالانه، CSV) و داشبورد مدیریتی | ✅ تکمیل و تست‌شده (docs/15-phase-07-report.md) |
| ۸ | یکپارچگی، امنیت، عملکرد ۱۰هزار ردیفی، پشتیبان‌گیری، مستندات و انتشار | ✅ تکمیل و تست‌شده (docs/16-phase-08-report.md) |

## نصب و راه‌اندازی

### پیش‌نیازها
- PHP 8.3 با اکستنشن‌های: `pdo_sqlite` یا `pdo_mysql`، `mbstring`، `openssl`، `dom`، `xml`، `curl`، `fileinfo`، `gd`، `zip`
- Composer 2
- MySQL 8 / MariaDB 10.11+ (استقرار نهایی) یا SQLite (توسعه/تست)

### مراحل

```bash
composer install
cp .env.example .env   # در این مخزن .env آماده است
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve          # http://localhost:8000
```

برای صف و زمان‌بند در ترمینال‌های جدا:
```bash
php artisan queue:work
php artisan schedule:work
```

### حساب‌های پیش‌فرض (پس از seed)

| نقش | موبایل | رمز |
|---|---|---|
| مدیر کل | 09120000000 | `Admin@1405` |
| سایر نقش‌ها (فروش، بازاریابی، پشتیبانی، فنی، مالی، مشتری…) | 09120000001 تا 09120000010 | `User@1405` |

> ⚠️ در استقرار واقعی بلافاصله رمزها را تغییر دهید و `DemoUsersSeeder` را حذف کنید.

### استقرار روی MySQL

در `.env`:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=idehban_almas
DB_USERNAME=...
DB_PASSWORD=...
```
سپس `php artisan migrate --seed`. Migrationها portable نوشته شده‌اند و روی MySQL بدون تغییر اجرا می‌شوند (بدون ویژگی خاص SQLite).

## ساختار مستندات

- `docs/00…08` — اسناد مرحله صفر (تحلیل، معماری، ERD، RBAC، گردش کارها، Design System، برنامه، ریسک‌ها)
- `docs/09-phase-01-report.md` — گزارش تحویل فاز ۱
- `docs/12-phase-04-report.md` — گزارش تحویل فاز ۴ (شبکه بازاریابی و پورسانت)
- `docs/13-phase-05-report.md` — گزارش تحویل فاز ۵ (پنل مشتری، تیکت و SLA)
- `docs/14-phase-06-report.md` — گزارش تحویل فاز ۶ (پروژه‌ها و وظایف)
- `docs/15-phase-07-report.md` — گزارش تحویل فاز ۷ (مالی و گزارش‌های مدیریتی)
- `docs/16-phase-08-report.md` — گزارش تحویل فاز ۸ (یکپارچگی، امنیت، عملکرد، انتشار)
- `docs/17-operations-guide.md` — راهنمای عملیات (نصب، نقش‌ها، مالی، MLM، امنیت، پشتیبان)
- `docs/erd.html` — نمایش گرافیکی ERD
- `docs/design-system-preview.html` — پیش‌نمایش هویت بصری

## تست‌ها

```bash
php artisan test
```
(42 تست / 145 assertion — فاز ۱) تست‌ها روی SQLite in-memory اجرا می‌شوند.

## نکات معماری

- منطق تجاری در `app/Services/**` — Controller نازک
- مجوزها از `config/modules.php` (منبع یگانه) → Seeder → Gate؛ کنترل با Middleware `permission:` و FormRequest
- ممیزی حساس با `AuditService` / helper `audit()`
- تاریخ شمسی فقط در نمایش (helperهای `j_date`/`j_datetime`/`j_human`)؛ ذخیره میلادی
- فاز ماژول‌ها با `APP_PHASE` در `.env` کنترل می‌شود (منوهای فازهای بعدی خاموش‌اند)

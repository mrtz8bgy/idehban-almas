# ۲۴ — اجرای محلی روی XAMPP 8.2 و انتقال به Production

> **دامنه و محدودیت این سند (صادقانه):** همه آزمون‌های این سند روی **یک بازسازی لینوکسی از XAMPP 8.2** انجام شد
> (PHP **8.2.32-fpm**، MariaDB **10.4.32**، Apache **2.4**، نصب در زیرپوشه `htdocs/idehban-almas` با آدرس
> `http://localhost:8080/idehban-almas/public`)، نه روی خود ویندوز شما. موارد مخصوص ویندوز (مسیر `C:\xampp8.2`، `mysqldump.exe`،
> مجوز پوشه‌ها، symlink در `storage:link`، Apache ویندوز) با اسکریپت `scripts/xampp-verification/check-xampp-windows.ps1` باید
> روی سیستم خودتان بررسی شوند. **با کلید واقعی OpenAI پاسخ موفق گرفته نشد**؛ فقط مسیر خطا با OpenAI واقعی (کلید نامعتبر) و
> سیم‌کشی کامل با یک سرور ساختگی سازگار با OpenAI آزموده شد.

---

## ۱. پیش‌نیازهای XAMPP (ویندوز)

| مورد | مقدار لازم | نکته |
|---|---|---|
| PHP | 8.2.x (XAMPP 8.2.12 پشتیبانی می‌شود) | `composer.json` → `config.platform.php = 8.2.12` تا `composer.lock` بسته‌های نیازمند PHP 8.3 نیاورد |
| افزونه‌ها | `openssl pdo_mysql mbstring fileinfo curl zip gd intl bcmath` | در `C:\xampp8.2\php\php.ini` خطوط `extension=...` را از کامنت درآورید (`intl`، `zip`، `gd` معمولاً خاموش‌اند) |
| `curl.cainfo` / `openssl.cafile` | مسیر یک cacert معتبر | بدون آن اتصال به OpenAI با «SSL certificate problem» شکست می‌خورد. XAMPP فایل `C:\xampp8.2\apache\bin\curl-ca-bundle.crt` را دارد |
| `upload_max_filesize` / `post_max_size` | ≥ حجم سقف سند دانش (پیش‌فرض ۱۰MB) | |
| MariaDB | 10.4 (همراه XAMPP) | مشکلات خاص 10.4 در §۴ |
| Apache | `mod_rewrite` روشن، `AllowOverride All` برای `htdocs` | بدون آن `.htaccess` ریشه و `public` کار نمی‌کند |

بررسی خودکار (فقط خواندنی):

```powershell
cd C:\xampp8.2\htdocs\idehban-almas
powershell -ExecutionPolicy Bypass -File scripts\xampp-verification\check-xampp-windows.ps1
```

## ۲. نصب محلی

```powershell
cd C:\xampp8.2\htdocs\idehban-almas
copy .env.example .env
C:\xampp8.2\php\php.exe composer.phar install            # یا composer install
C:\xampp8.2\php\php.exe artisan key:generate
# .env:
#   APP_URL=http://localhost/idehban-almas/public       ← دقیقاً همان آدرسی که در مرورگر باز می‌کنید
#   DB_CONNECTION=mysql   DB_HOST=127.0.0.1   DB_PORT=3306   DB_DATABASE=idehban_almas   DB_USERNAME=root   DB_PASSWORD=
#   DB_MYSQLDUMP_PATH=C:\xampp8.2\mysql\bin\mysqldump.exe
C:\xampp8.2\php\php.exe artisan migrate --seed
C:\xampp8.2\php\php.exe artisan storage:link              # PowerShell «Run as Administrator» (symlink)
```

دیتابیس را با `utf8mb4_unicode_ci` بسازید (`CREATE DATABASE idehban_almas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`).

**`APP_URL` مهم است:** آدرس‌های OAuth (issuer)، آدرس MCP، لینک‌های ایمیل و آزمون‌ها از آن ساخته می‌شوند. ویجت چت‌بات اکنون مسیرها را
از خود route می‌سازد و در زیرپوشه هم کار می‌کند (§۶ مورد ۱۰).

### `.htaccess` ریشه پروژه (جدید)

در XAMPP کل پوشه پروژه زیر `htdocs` و قابل دسترسی وب است. پیش از این اصلاح، `/idehban-almas/.env`، `/.git/config` و
`/storage/logs/laravel.log` **مستقیم دانلود می‌شدند** (APP_KEY، رمز DB، توکن‌ها). `.htaccess` جدید ریشه:

- هر مسیر نقطه‌دار (`.env`، `.git/…`) → **404**
- هر مسیر دیگر بیرون از `public/` → ریدایرکت 302 به `public/`
- اگر `mod_rewrite` خاموش باشد → `Require all denied` (پیش‌فرض امن)

در Production هم document root را **مستقیم روی `public/`** بگذارید؛ این فایل فقط لایه دفاعی دوم است.

## ۳. اجرای آزمون‌ها روی MySQL/MariaDB

```powershell
php artisan test                                  # SQLite حافظه‌ای (پیش‌فرض phpunit.xml)
php vendor\bin\phpunit -c phpunit.mysql.xml       # روی MariaDB، دیتابیس جداگانه idehban_almas_test
```

`phpunit.mysql.xml` دیتابیس `idehban_almas_test` را **پاک و بازسازی می‌کند** — هرگز آن را به دیتابیس اصلی اشاره ندهید. افزونه
`tests/Support/MySql/ResetAutoIncrementExtension.php` شمارنده AUTO_INCREMENT را پس از هر آزمون صفر می‌کند (آزمون‌هایی که شناسه ثابت
فرض می‌کنند روی SQLite سبز و روی MySQL با خطای FK 1452 شکست می‌خوردند). `phpunit.xml` اکنون `APP_URL=http://localhost` را اجباری
می‌کند؛ قبلاً `APP_URL` زیرپوشه‌ای `.env` باعث 404 در ده‌ها آزمون می‌شد.

## ۴. نکات MariaDB 10.4

1. **خطای 1067 / ON UPDATE پنهان:** در 10.4 متغیر `explicit_defaults_for_timestamp` خاموش و فقط‌خواندنی است؛ اولین ستون
   `TIMESTAMP NOT NULL` بی‌پیش‌فرض، `DEFAULT current_timestamp() ON UPDATE current_timestamp()` می‌گیرد. نتیجه: خطای 1067 در
   مهاجرت‌ها و — بدتر — **۱۷ ستون که با هر UPDATE بی‌صدا به «اکنون» تغییر می‌کردند** (مثلاً تاریخ انقضا). اصلاح: ستون‌های
   `expires_at`/`consent_at` به `dateTime`، گارد `hasTable` در مهاجرت‌های 2026_12_05، و مهاجرت
   `2026_12_06_000001_remove_implicit_on_update_from_timestamps` که ON UPDATE ضمنی را روی دیتابیس‌های موجود برمی‌دارد.
2. **ستون `users.code` وجود ندارد:** شش کوئری پنل (`Admin/TicketController`، `Customer/PortalTicketController`،
   `Admin/TaskController`، `Admin/WithdrawalController`، `Admin/ProjectController`) آن را select می‌کردند؛ SQLite چشم‌پوشی می‌کرد ولی
   MySQL خطای 500 می‌داد. اصلاح شد.

### منطقه زمانی (timezone)

برنامه با `Asia/Tehran` کار می‌کند و MariaDB معمولاً با زمان سیستم/UTC. مقادیری که Laravel می‌نویسد (`created_at`، …) سازگارند، چون
همان رشته‌ای که نوشته شده خوانده می‌شود. ریسک فقط در **۱۶ ستونی است که `DEFAULT current_timestamp()` دارند** و مقدارشان را خود DB
می‌گذارد — این مقادیر به وقت سرور DB‌اند (تا ۳:۳۰ اختلاف).

- **نصب تازه (دیتابیس خالی):** در `.env` بگذارید `DB_TIMEZONE=+03:30` (ایران از ۱۴۰۱ ساعت تابستانی ندارد، پس آفست ثابت درست است).
- **دیتابیسی که داده دارد:** `DB_TIMEZONE` را **تغییر ندهید**. ستون‌های TIMESTAMP داخلی UTC ذخیره می‌شوند و با عوض‌شدن منطقه زمانی جلسه،
  همه مقادیر موجود ۳:۳۰ جابه‌جا خوانده می‌شوند. اگر لازم شد، ابتدا پشتیبان بگیرید و مهاجرت داده را آگاهانه انجام دهید.
- خالی‌بودن `DB_TIMEZONE` = رفتار قبلی (این گزینه اختیاری است و پیش‌فرض چیزی را عوض نمی‌کند).
- آزموده روی MariaDB 10.4: بدون گزینه `now()` دیتابیس ۳:۳۰ عقب‌تر از برنامه بود؛ با `DB_TIMEZONE=+03:30` هر دو یکسان شدند.

## ۵. پشتیبان‌گیری و بازیابی MySQL

`php artisan backup:run` برای MySQL بازنویسی شد (قبلاً `exec('mysqldump …')` بود که اگر mysqldump در PATH نبود **بی‌صدا یک فایل خالی
می‌ساخت** و موفقیت گزارش می‌کرد):

- مسیر باینری از `DB_MYSQLDUMP_PATH` (ویندوز: `C:\xampp8.2\mysql\bin\mysqldump.exe`)
- رمز DB فقط در یک فایل گزینه موقت با مجوز 0600 (نه در خط فرمان و فهرست پردازه‌ها)؛ بعد از اجرا حذف می‌شود
- `--single-transaction --quick --routines --triggers --no-tablespaces --default-character-set=utf8mb4`
- در خطا: پیام روشن، کد خروج غیرصفر، و حذف پوشه ناقص
- خروجی: `storage/app/backups/backup-YYYYmmdd-HHMMSS/database/database.sql` + فایل‌های storage + `manifest.json`

**کاربر پشتیبان با حداقل مجوز** (به‌جای root):

```sql
CREATE USER 'idehban_backup'@'127.0.0.1' IDENTIFIED BY '...';
GRANT SELECT, SHOW VIEW, TRIGGER, LOCK TABLES, EVENT ON idehban_almas.* TO 'idehban_backup'@'127.0.0.1';
-- اگر از --routines استفاده می‌شود و MariaDB قدیمی است: GRANT SELECT ON mysql.proc TO 'idehban_backup'@'127.0.0.1';
```

**بازیابی MySQL دستی است** (`backup:restore` فقط فایل‌های storage و SQLite را خودکار برمی‌گرداند و برای MySQL دستور را چاپ می‌کند):

```powershell
php artisan down
C:\xampp8.2\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 idehban_almas < storage\app\backups\backup-...\database\database.sql
php artisan backup:restore backup-...        # فایل‌های storage
php artisan migrate --force                  # اگر نسخه کد جدیدتر از پشتیبان است
php artisan optimize:clear
php artisan up
```

این مسیر روی بازسازی آزموده شد: پشتیبان → دیتابیس تازه → مقایسه شمارش ردیف همه جدول‌ها: **۰ اختلاف**.

## ۶. یافته‌های بررسی XAMPP (خلاصه)

| # | یافته | شدت | وضعیت |
|---|---|---|---|
| 1 | `composer.lock` به PHP ≥ 8.3 نیاز داشت | مسدودکننده | ✔ `platform.php=8.2.12`، lock بازسازی شد |
| 2 | MariaDB 10.4: خطای 1067 + ON UPDATE پنهان روی ۱۷ ستون | بالا | ✔ مهاجرت اصلاحی |
| 3 | اختلاف منطقه زمانی برای ۱۶ ستون DEFAULT CURRENT_TIMESTAMP | متوسط | ✔ گزینه اختیاری `DB_TIMEZONE` + §۴ |
| 4 | `.env`، `.git`، لاگ‌ها از وب قابل دانلود (نصب در htdocs) | **بحرانی** | ✔ `.htaccess` ریشه |
| 5 | `APP_URL` زیرپوشه‌ای ← 404 در آزمون‌ها | آزمون | ✔ `phpunit.xml` |
| 6 | آزمون‌ها روی MySQL: خطای FK 1452 (AUTO_INCREMENT) | آزمون | ✔ `phpunit.mysql.xml` + افزونه |
| 7 | ستون ناموجود `users.code` ← 500 در ۶ صفحه روی MySQL | بالا | ✔ |
| 8 | پشتیبان MySQL بی‌صدا خالی | بالا | ✔ بازنویسی + آزمون |
| 9 | ثبت‌نام، پرونده Customer نمی‌سازد و UI اتصال ندارد ← کاربر ثبت‌نامی نمی‌تواند تیکت بزند (چت‌بات به‌جای تیکت سرنخ می‌سازد) | متوسط (محصولی) | ✗ گزارش شد، تغییری داده نشد |
| 10 | **ویجت چت‌بات در هر نصب زیرپوشه‌ای خراب بود** (مسیر `/ai/chatbot/...` ثابت) | بالا | ✔ + آزمون رگرسیون |
| 11 | **پایگاه دانش DOCX معتبر را رد می‌کرد** — تشخیص MIME با libmagic همراه PHP 8.2.32 به ترتیب فایل‌های داخل ZIP حساس است؛ DOCX ساخته‌شده با python-docx، Google Docs، LibreOffice و … `application/octet-stream` شناخته می‌شد | بالا | ✔ اعتبارسنجی با امضای محتوا (پایین) |
| 12 | **استخراج DOCX متن پاراگراف‌های بدون صفت (`<w:p>`) را کامل حذف می‌کرد** ← «No extractable text» | بالا | ✔ + آزمون واحد |
| 13 | اسلاگ خالی محصول احتمالاً 500 می‌دهد (پیش از این کار وجود داشت) | کم | ✗ بررسی‌نشده |

### اعتبارسنجی فایل‌های پایگاه دانش (مورد ۱۱)

قاعده `mimes:pdf,docx,txt` جای خود را به `extensions:pdf,docx,txt` + بررسی محتوا داد
(`KnowledgeController::contentMatchesExtension`):

- **PDF:** امضای `%PDF-` در ۱۰۲۴ بایت اول
- **DOCX:** امضای ZIP (`PK\x03\x04`) و وجود `word/document.xml` (با ZipArchive)
- **TXT:** بدون بایت NUL (فایل باینری با پسوند txt رد می‌شود)

فایل‌های جعلی همچنان رد می‌شوند: PHP با پسوند pdf، متن با پسوند docx، `shell.php`، باینری با پسوند txt، و DOCX ارسال‌شده به‌عنوان نوع PDF.

## ۷. نتایج آزمون

| مجموعه | نتیجه |
|---|---|
| PHPUnit روی SQLite (PHP 8.3) | ۲۷۶ موفق + ۲ رد شده (۱۶۶۵ assertion) |
| PHPUnit روی MariaDB 10.4 (PHP 8.2.32، `phpunit.mysql.xml`) | ۲۷۳ آزمون، ۰ شکست؛ ۲ رد شده = `BackupMysqlTest` وقتی mysqldump در PATH نیست — با `DB_MYSQLDUMP_PATH` هر دو موفق. `BackupRestoreTest` (مخصوص SQLite) در این پیکربندی کنار گذاشته شده |
| `e2e_oauth_mcp.py` روی Apache | ۶۸/۶۸ |
| `e2e_user_code_bug.py` (صفحات پنل روی MySQL) | ۲۰۰/۲۰۰ پاسخ سالم |
| `e2e_panel_provider_chatbot_rag.py` روی Apache | ۶۹/۶۹ |

پوشش E2E پنل/چت‌بات/RAG: RBAC صفحات AI (۱۴ صفحه؛ 403 برای نقش‌های دیگر، ریدایرکت مهمان)؛ کلید Provider رمزنگاری‌شده، ماسک‌شده،
پیش‌پرنشده و بدون ثبت در لاگ؛ **OpenAI واقعی با کلید نامعتبر** ← خطای روشن با کد پیگیری در ~۰٫۴ ثانیه؛ timeout شبکه (~۱۰ ثانیه)؛
DNS ناموفق؛ رد آدرس غیر https؛ چت‌بات خاموش ← 503 و بدون ویجت؛ بدون CSRF ← 419؛ خطای Provider ← پاسخ مؤدبانه + `invalid_key` در
`ai_usage_logs`؛ سرنخ بدون رضایت ← 422؛ پشتیبانی از مشتری ← تیکت، از کاربر بی‌پرونده ← سرنخ؛ **سه لایه محدودیت**: throttle مسیر
(۱۲/دقیقه/IP)، سقف پیام هر گفتگو، سقف روزانه هر IP (با گفتگوی تازه هم دور زده نمی‌شود)؛ عدم نشت تاریخچه بین بازدیدکنندگان؛ چت‌بات
هیچ ابزاری ندارد؛ آپلود و استخراج فارسی PDF/DOCX/TXT؛ جست‌وجوی کلیدواژه و معنایی؛ اسناد «داخلی» نه در جست‌وجوی عمومی و نه در
زمینه ارسالی به مدل (عنوان، محتوا و کد محرمانه بررسی شد)؛ متن تزریق پرامپت داخل بلوک داده محصور می‌ماند؛ ارجاع به منبع.

## ۸. انتقال به Production (cPanel / VPS)

1. **کد:** `git pull` یا آپلود؛ `composer install --no-dev --optimize-autoloader` با PHP همان سرور؛ `public/build` را از محلی بیاورید
   (`npm run build`) یا روی سرور بسازید.
2. **`.env` تولید:** `APP_ENV=production`، `APP_DEBUG=false`، `APP_URL=https://دامنه` (بدون `/public`)، اطلاعات DB سرور،
   `DB_MYSQLDUMP_PATH` (معمولاً `mysqldump` در PATH است)، تنظیمات ایمیل. **`APP_KEY` را از محلی کپی کنید** اگر داده محلی (به‌ویژه
   کلید Provider رمزنگاری‌شده و توکن‌ها) را منتقل می‌کنید؛ با `APP_KEY` جدید کلیدهای رمزنگاری‌شده خوانا نیستند و باید دوباره وارد شوند.
3. **Document root → `public/`.** اگر cPanel اجازه نمی‌دهد، `.htaccess` ریشه همین پروژه را نگه دارید (لایه دفاعی).
4. **داده:**
   ```bash
   # روی سیستم محلی
   php artisan backup:run          # یا: mysqldump --single-transaction --routines --triggers --default-character-set=utf8mb4 idehban_almas > dump.sql
   # روی سرور (دیتابیس خالی با utf8mb4_unicode_ci)
   mysql -u USER -p --default-character-set=utf8mb4 DBNAME < database.sql
   php artisan migrate --force
   ```
   پوشه `storage/app` (فایل‌های آپلودی، اسناد دانش) را جداگانه منتقل کنید. منطقه زمانی: §۴ — اگر داده منتقل می‌کنید `DB_TIMEZONE` را
   همان مقدار محلی نگه دارید.
5. **بعد از استقرار:**
   ```bash
   php artisan storage:link
   php artisan optimize          # config/route/view cache
   php artisan queue:restart     # اگر صف فعال است
   ```
   Cron: `* * * * * php /path/artisan schedule:run >> /dev/null 2>&1`
6. **AI در Production:** کلید OpenAI واقعی را از پنل (هوش مصنوعی ← Providerها) وارد کنید، «آزمون اتصال» و «همگام‌سازی مدل‌ها» را بزنید،
   مدل چت‌بات و embedding را انتخاب و اسناد را «پردازش مجدد» کنید (embeddingها به Provider وابسته‌اند). آدرس MCP و OAuth با
   `APP_URL` جدید عوض می‌شوند ← اتصال ChatGPT را دوباره برقرار کنید (`docs/22`). HTTPS برای OAuth الزامی است.
7. **چک‌لیست امنیت:** `APP_DEBUG=false`؛ `/.env` و `/storage/logs/laravel.log` باید 404/403 بدهند؛ رمز پیش‌فرض کاربران seed را عوض کنید
   (`Admin@1405`، `User@1405`) یا اصلاً seed نمایشی اجرا نکنید؛ کاربر DB بدون مجوز SUPER؛ پشتیبان روزانه + آزمون بازیابی دوره‌ای.

## ۹. ابزارهای بررسی

`scripts/xampp-verification/` — اسکریپت‌های E2E، سرور ساختگی OpenAI، فایل‌های نمونه، و اسکریپت بررسی ویندوز (راهنما در `README.md`
همان پوشه). اسکریپت‌های E2E داده آزمون می‌سازند؛ فقط روی نصب محلی اجرا شوند.

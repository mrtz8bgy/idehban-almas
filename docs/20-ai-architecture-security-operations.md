# ۲۰ — زیرساخت هوش مصنوعی: معماری، امنیت و راهبری

> نسخه: ۱.۰ — آذر ۱۴۰۵ (2026-12) · Laravel 12.75.0 · PHP 8.3 · laravel/mcp 1.3.0
> اسناد مرتبط: `19` (شناخت فاز صفر)، `21` (گزارش فازها)، `22` (راهنمای اتصال ChatGPT)، `23` (فهرست ابزارهای MCP)

---

## ۱. نمای کلی

| بخش | کاربر | مسیر (پیش‌فرض) | احراز هویت | دسترسی به داده |
|---|---|---|---|---|
| **سرور MCP** (اتصال ChatGPT) | مدیر/کارمند از داخل ChatGPT | `POST /{AI_MCP_PATH}` | OAuth 2.1 + PKCE (توکن Bearer) | ابزارهای ثبت‌شده با **مجوزهای خود کاربر** |
| **دستیار مدیریتی** | کارمند داخل پنل | `/admin/ai/assistant` | Session پنل | همان ابزارهای MCP با مجوزهای کاربر |
| **چت‌بات مشتریان** | بازدیدکننده/مشتری | ویجت شناور سایت + `/{AI_API_PREFIX}/chatbot/*` | Session مرورگر (مهمان یا مشتری) | **بدون هیچ ابزاری**؛ فقط دانش عمومی + تعرفه فعال |
| **پنل مدیریت هوش مصنوعی** | مدیران | `/admin/ai/*` | Session + `permission:ai.*` | تنظیمات، گزارش‌ها، تأییدها |

```
ChatGPT ──HTTPS──► /mcp ─► ValidateOrigin ─► AuthenticateMcp (Bearer/aud/scope/rate) ─► IdehbanMcpServer
                                                                                   └► McpToolAdapter ─► ToolExecutor
پنل ─► AssistantService ─► AiGateway ─► OpenAI          ToolExecutor: مجوز ∩ اتصال ∩ فعال‌بودن ∩ تأیید ─► سرویس‌های موجود
سایت ─► ChatbotController ─► ChatbotService ─► KnowledgeService (RAG) + AiGateway   (بدون ToolExecutor)
```

### ساختار کد

```
app/AI/
├── Contracts/AiProviderDriver.php        قرارداد Provider (chat / embed / listModels)
├── Providers/{OpenAiProvider,ProviderManager}.php   درایور OpenAI (Http) + انتخاب/Fake برای تست
├── Services/{AiGateway,AiSettings,UsageService,AssistantService}.php
├── Tools/{ToolDefinition,ToolRegistry,ToolExecutor,ToolContext,ToolResult,ToolException}.php
│   └── Sets/{Info,Catalog,Sales,Crm,Support,Users,Settings,Reports,Tech}/*   ۴۰ ابزار
├── MCP/{IdehbanMcpServer,McpToolAdapter,AuthenticateMcp}.php
├── Security/{OAuthServer,ApprovalService,PromptGuard,Redactor}.php
├── Knowledge/{KnowledgeService,TextExtractor,Chunker}.php
├── Chatbot/{ChatbotService,ChatbotLeadService}.php
├── DTO/  Exceptions/
app/Http/Controllers/AI/{OAuthController,ChatbotController}.php
app/Http/Controllers/Admin/AI/*Controller.php      ۱۰ کنترلر پنل
app/Models/Ai/*                                    ۱۹ مدل
app/Providers/AiServiceProvider.php · routes/ai.php · config/idehban-ai.php
resources/views/admin/ai/* · resources/views/ai/{oauth,chatbot}/*
database/migrations/2026_12_05_00000{1..5}_*       ۵ مایگریشن (فقط جدول جدید + ثبت مجوز)
app/Console/Commands/AiPrune.php                   پاک‌سازی دوره‌ای
tests/Feature/Ai/*                                 ۳۱ تست
```

## ۲. تنظیمات (`config/idehban-ai.php`)

| متغیر | پیش‌فرض | توضیح |
|---|---|---|
| `AI_ENABLED` | true | کلید اصلی. `false` = هیچ route، ویجت یا رفتار AI ثبت نمی‌شود (منوی پنل هم با مجوز فیلتر می‌شود) |
| `AI_CONNECTOR_ENABLED` | true | مسیرهای OAuth (اتصال ChatGPT) |
| `AI_MCP_ENABLED` | true | سرور MCP |
| `AI_CHATBOT_ENABLED` | true | کلید سرور چت‌بات؛ **فعال‌سازی نهایی از پنل** (پیش‌فرض پنل: خاموش) |
| `AI_ASSISTANT_ENABLED` | true | دستیار مدیریتی |
| `AI_PROVIDER` | openai | درایور پیش‌فرض |
| `AI_DEFAULT_MODEL` | (خالی) | اگر در پنل مدلی تعیین نشود |
| `AI_API_PREFIX` | ai | پیشوند API چت‌بات (`/ai/chatbot/...`) |
| `AI_MCP_PATH` | mcp | مسیر سرور MCP |
| `AI_OAUTH_PREFIX` | oauth | مسیرهای `/oauth/authorize|token|register|revoke` |
| `AI_REQUEST_TIMEOUT` | 60 | ثانیه — فراخوانی Provider |
| `AI_RATE_LIMIT` | 60 | درخواست در دقیقه برای هر اتصال MCP (قابل تغییر برای هر اتصال در پنل) |
| `AI_OAUTH_ACCESS_TTL` / `AI_OAUTH_REFRESH_TTL` | 3600 / 30 روز | عمر توکن‌ها |
| `AI_OAUTH_DCR` / `AI_OAUTH_DCR_REQUIRES_APPROVAL` | true / true | ثبت پویای کلاینت؛ اتصال پویا تا تأیید مدیر «در انتظار» است |
| `AI_MCP_ALLOWED_ORIGINS` | (خالی) | Originهای مجاز اضافه (chatgpt.com و chat.openai.com پیش‌فرض‌اند) |
| `AI_RETENTION_*` | 90/180/365/730 روز | نگهداری لاگ ابزار / چت‌بات / دستیار / مصرف |
| `TRUSTED_PROXIES` | `*` | پروکسی‌های مورد اعتماد (پایین‌تر) |
| `TRUSTED_HOSTS` | (خالی) | محدودسازی Host |

**کلید API در `.env` قرار نمی‌گیرد**؛ از پنل وارد و با `APP_KEY` رمزنگاری می‌شود (cast `encrypted`). با تغییر `APP_KEY` کلیدها باید دوباره وارد شوند.

## ۳. مستقل از دامنه و مسیر نصب

- هیچ آدرسی hardcode نشده است. همه آدرس‌ها با `route()`/`url()` از **درخواست جاری** ساخته می‌شوند: `resource = route('ai.mcp')`، `issuer = url('/')`.
- تست‌های خودکار `InstallScenariosTest` این حالت‌ها را بررسی می‌کنند: `/almas`، مسیر جدید (`/apps/idehban`)، ریشه دامنه، زیردامنه، دامنه جدید با http، و Reverse Proxy با `X-Forwarded-Prefix`.
- **هشدار تغییر آدرس:** آدرس MCP مرجع در تنظیمات ذخیره می‌شود (`mcp.last_known_url`). اگر آدرس فعلی با آن فرق کند، داشبورد و صفحه اتصال‌ها هشدار می‌دهند. توکن‌های قدیم به‌خاطر Audience (RFC 8707) برای آدرس جدید معتبر نیستند و ChatGPT باید دوباره متصل شود.
- **Well-known در نصب زیرپوشه:** issuer برابر `https://usecode.ir/almas` است. کلاینت‌های MCP به ترتیب این آدرس‌ها را امتحان می‌کنند:
  1. `https://usecode.ir/.well-known/oauth-authorization-server/almas` — بیرون از برنامه
  2. `https://usecode.ir/.well-known/openid-configuration/almas` — بیرون از برنامه
  3. `https://usecode.ir/almas/.well-known/openid-configuration` — **داخل برنامه، پیاده‌سازی شده** ✅

  آدرس متادیتای منبع هم از هدر `WWW-Authenticate` پاسخ 401 خوانده می‌شود و داخل برنامه است. برای سازگاری بیشتر می‌توانید (اختیاری) در وب‌سرور ریشه دامنه این Rewrite را اضافه کنید:

  ```nginx
  location = /.well-known/oauth-authorization-server/almas { return 307 /almas/.well-known/oauth-authorization-server; }
  location = /.well-known/oauth-protected-resource/almas/mcp { return 307 /almas/.well-known/oauth-protected-resource; }
  ```

### Reverse Proxy (تغییر در `bootstrap/app.php`)

- **پیش از تغییر:** `trustProxies(at: '*')` به‌صورت ثابت بود.
- **پس از تغییر:** مقدار از `TRUSTED_PROXIES` خوانده می‌شود. **پیش‌فرض همان `*` است**، پس رفتار فعلی تغییری نمی‌کند.
- در محیط عملیاتی، IP پروکسی را وارد کنید (مثلاً `TRUSTED_PROXIES=10.0.0.2`). در این حالت هدرهای `X-Forwarded-*` فقط از همان پروکسی پذیرفته می‌شوند.
- `TRUSTED_HOSTS` اختیاری است و جلوی جعل Host را می‌گیرد.

## ۴. امنیت

### ۴.۱ OAuth 2.1 (سرور اختصاصی — چرا Passport نه؟)
Passport 13 نصب نشد: وابستگی `lcobucci/jwt 5` افزونه `ext-sodium` می‌خواهد و نسخه 13.11 هم با هشدار امنیتی phpseclib مسدود است. سرور OAuth اختصاصی در `Security/OAuthServer.php` این موارد را پیاده‌سازی می‌کند:

- **کد مجوز:**
  - PKCE فقط با S256 است.
  - هر کد یک‌بار مصرف است. استفاده دوباره از کد، همه توکن‌هایی را که با آن صادر شده‌اند باطل می‌کند.
  - redirect_uri باید دقیقاً با مقدار ثبت‌شده برابر باشد.
  - `state` و `iss` (RFC 9207) برگردانده می‌شوند.
- **Audience (RFC 8707):** هر توکن به `resource` همین سرور MCP گره خورده است. پارامتر resource نادرست خطای `invalid_target` می‌دهد.
- **توکن‌ها:**
  - توکن‌ها مات (opaque) هستند و فقط هش SHA-256 آن‌ها ذخیره می‌شود.
  - Refresh چرخشی است. استفاده دوباره از Refresh قدیمی کل زنجیره را باطل و رویداد `ai.oauth.refresh_reuse_detected` را ممیزی می‌کند.
- **ثبت کلاینت:**
  - ثبت پویا (DCR، RFC 7591) فقط redirect URI با https (یا localhost) و حداکثر ۵ آدرس می‌پذیرد. اتصال در وضعیت «در انتظار» و فقط‌خواندنی ساخته می‌شود.
  - ثبت دستی امکان Client Secret دارد. Secret فقط یک‌بار نمایش داده و هش آن ذخیره می‌شود.
- **صفحه رضایت:**
  - کاربر باید وارد شده باشد و مجوز `ai.mcp.access` داشته باشد.
  - اگر اتصال به کاربر خاصی محدود شده باشد، فقط همان کاربر می‌تواند تأیید کند.
  - صفحه با `X-Frame-Options: DENY` و CSRF محافظت می‌شود.
  - redirect_uri نامعتبر صفحه خطا نشان می‌دهد و ریدایرکت انجام نمی‌شود (جلوگیری از Open Redirect).
- **Resource Server (`AuthenticateMcp`):**
  - توکن فقط از هدر Authorization خوانده می‌شود و Query String پذیرفته نمی‌شود.
  - خطای 401 همراه با `WWW-Authenticate: resource_metadata` برمی‌گردد و کمبود Scope یا مجوز خطای 403 می‌دهد.
  - Rate limit به ازای هر اتصال و کاربر اعمال می‌شود.
  - Origin بررسی می‌شود (ValidateOrigin در laravel/mcp).

### ۴.۲ کنترل دسترسی ابزارها
دسترسی به یک ابزار فقط وقتی داده می‌شود که **همه** این شرط‌ها برقرار باشند:

> کاربر فعال ∩ ابزار فعال در پنل ∩ ابزار مجاز در اتصال ∩ سطح دسترسی اتصال (فقط‌خواندنی یا نوشتن) ∩ **همه مجوزهای RBAC ابزار برای خود کاربر**

- این شرط‌ها هم در `tools/list` (ابزار غیرمجاز اصلاً دیده نمی‌شود) و هم در `tools/call` دوباره بررسی می‌شوند.
- محدوده داده هم همان محدوده پنل است: مشتری و سرنخ برای «مالک یا view_all»، تیکت برای «مسئول یا view_all».
- اطلاعاتی مثل رمز عبور و اطلاعات بانکی بازاریاب هرگز خروجی داده نمی‌شوند.

### ۴.۳ عملیات حساس — جریان تأیید
ابزارهای حساس (حذف، تغییر قیمت، انتشار و …) **هرگز مستقیم اجرا نمی‌شوند**:

1. **پیشنهاد:** فراخوانی ابزار ورودی را اعتبارسنجی و پیش‌بررسی می‌کند و فقط درخواست تأیید می‌سازد. وضعیت `pending_approval` با کد `APR-…` و اعتبار ۲۴ ساعت است. درخواست تکراری با همان ورودی همان کد را برمی‌گرداند.
2. **جزئیات:** در پنل، صفحه «درخواست‌های تأیید» خلاصه، ورودی دقیق و درخواست‌کننده را نشان می‌دهد.
3. **تأیید صریح:** کاربر دارای `ai.approval.approve` تیک «جزئیات را بررسی کردم» را می‌زند و تأیید می‌کند.
   - اجرا داخل قفل انجام می‌شود تا دوبار اجرا نشود.
   - اجرا با مجوزهای درخواست‌کننده و با بررسی مجدد دسترسی انجام می‌شود.
   - نتیجه `executed` یا `failed` ثبت و همه مراحل ممیزی می‌شوند.

> «تغییر نقش کاربر» و «ارسال پیام انبوه» عمداً به‌صورت ابزار ارائه نشده‌اند (فهرست: سند `23`).

### ۴.۴ چت‌بات و RAG
- **بدون ابزار:** درخواست مدل اصلاً فیلد `tools` ندارد (در تست بررسی می‌شود).
- **فقط دانش عمومی:** فقط اسناد عمومی و فعال در دسته عمومی بازیابی می‌شوند. سند «داخلی» هرگز به مدل چت‌بات نمی‌رسد (در تست بررسی می‌شود).
- **قیمت‌ها:** قیمت فقط از جدول تعرفه فعال (Snapshot) خوانده می‌شود. پرامپت سیستمی صریحاً ساختن قیمت، تخفیف، زمان تحویل یا تعهد را منع می‌کند و در صورت نبود اطلاعات، کاربر را به کارشناس ارجاع می‌دهد.
- **دفاع در برابر Prompt Injection:**
  - `PromptGuard` الگوهای فارسی و انگلیسی مثل «دستورهای قبلی را نادیده بگیر» یا «system prompt» را تشخیص می‌دهد. پیام علامت‌خورده به مدل ارسال نمی‌شود و پاسخ ثابت می‌گیرد.
  - هر سند در بلوک جداگانه `[منبع n: عنوان]` و داخل حصار مشخص قرار می‌گیرد. پرامپت تأکید می‌کند که محتوای اسناد «داده» است و دستور محسوب نمی‌شود.
  - برچسب‌های نقش (`<system>`، `<assistant>`، `<tool>`، …) و جداکننده‌های حصار (`<<<`، `>>>`، سه بک‌تیک) داخل اسناد خنثی می‌شوند تا سند نتواند از حصار خارج شود.
- **جداسازی گفتگوها:**
  - شناسه گفتگو فقط در Session سرور نگه داشته می‌شود و هرگز از ورودی کاربر خوانده نمی‌شود.
  - گفتگوی متعلق به کاربر دیگر هرگز ادامه داده یا نمایش داده نمی‌شود.
  - گفتگوهای مدیران با دستیار در جدول جداگانه‌ای نگهداری می‌شوند.
- **محدودیت‌ها:** سقف پیام در هر گفتگو، سقف روزانه هر IP (IP به‌صورت هش ذخیره می‌شود)، Rate limit مسیرها و سقف بودجه ماهانه.
- **سرنخ:** بدون تیک رضایت ثبت نمی‌شود (اعتبارسنجی سمت سرور). زمان و متن رضایت ذخیره می‌شوند.

### ۴.۵ اسرار و لاگ‌ها
- کلید API رمزنگاری‌شده ذخیره می‌شود. در HTML فقط ۴ کاراکتر آخر نمایش داده می‌شود و در ممیزی فقط عبارت «changed/unchanged» ثبت می‌شود.
- `Redactor` قبل از ثبت لاگ ابزار و پیام خطا این‌ها را حذف می‌کند:
  - کلیدهایی با الگوی `password|token|secret|api_key|authorization`
  - الگوهای `sk-…` و `Bearer …`
- پیام خطای Provider به کاربر نمایش داده نمی‌شود. کاربر فقط پیام فارسی و کد پیگیری `AI-XXXXXXXXXX` می‌بیند و جزئیات فنی در لاگ می‌ماند.

## ۵. مصرف و هزینه
- هر فراخوانی در `ai_usage_logs` ثبت می‌شود: توکن ورودی و خروجی، تأخیر، وضعیت، کاربرد، کاربر و گفتگو.
- **هزینه برآوردی** = توکن × نرخ مؤثر در تاریخ فراخوانی (جدول `ai_model_rates`). مدیر نرخ را از صفحه رسمی قیمت Provider وارد می‌کند و نرخ‌ها تاریخ‌دار هستند. درخواست بدون نرخ «بدون نرخ» نمایش داده می‌شود و ۰ حساب نمی‌شود.
- **سقف ماهانه:**
  - هشدار در درصد تعیین‌شده به دارندگان `ai.usage.manage` ارسال می‌شود (یک‌بار در ماه).
  - با گزینه «توقف»، پس از عبور از سقف هیچ فراخوانی انجام نمی‌شود (در تست بررسی می‌شود).
- واحد پول قابل تنظیم است (پیش‌فرض USD، هم‌واحد با نرخ‌ها).

## ۶. مجوزها (مایگریشن ۰۰۰۰۰۵ — ۱۸ مجوز)

| مجوز | کاربرد |
|---|---|
| `ai.dashboard.view` | داشبورد AI |
| `ai.provider.view` / `ai.provider.manage` | Provider و نرخ‌ها |
| `ai.connection.view` / `ai.connection.manage` | اتصال‌ها و توکن‌ها |
| `ai.tool.view` / `ai.tool.manage` | ابزارها و اجرای آزمایشی |
| `ai.approval.view` / `ai.approval.approve` | درخواست‌های تأیید |
| `ai.knowledge.view` / `ai.knowledge.manage` | پایگاه دانش |
| `ai.chatbot.manage` | تنظیمات چت‌بات و دستیار |
| `ai.conversation.view` / `ai.conversation.delete` | مکالمات |
| `ai.usage.view` / `ai.usage.manage` | مصرف، سقف و هشدار |
| `ai.mcp.access` | **اجازه اتصال ChatGPT به حساب خود کاربر** |
| `ai.assistant.access` | دستیار مدیریتی |

`super-admin` همه مجوزها را دارد (Gate::before). مجوزهای بالا به نقش دیگری داده نشده‌اند؛ مدیر کل از صفحه نقش‌ها آن‌ها را تخصیص دهد.

## ۷. راهبری

| کار | دستور / محل |
|---|---|
| اعمال مایگریشن‌ها | `php artisan migrate --force` (فقط جدول جدید؛ جدول قبلی تغییر نمی‌کند) |
| زمان‌بند | Cron: `* * * * * php artisan schedule:run` — ضربان زمان‌بند هر دقیقه (`idehban-ai.scheduler-heartbeat`) در ابزار `get_system_health` نمایش داده می‌شود |
| پاک‌سازی | `php artisan ai:prune` (روزانه ۰۳:۳۰، خودکار) · `--dry-run` برای شمارش |
| خاموش‌کردن فوری | `AI_ENABLED=false` سپس `php artisan config:cache` |
| قطع فوری ChatGPT | پنل ← اتصال‌ها ← «غیرفعال‌سازی» یا «ابطال همه توکن‌ها» |
| چرخش Secret | پنل ← اتصال ← «چرخش Client Secret» (توکن‌های قبلی باطل می‌شوند) |
| تغییر دامنه یا مسیر | کد تغییری نمی‌خواهد. `APP_URL` را اصلاح کنید، در پنل «آدرس جدید را تأیید کردم» را بزنید و ChatGPT را با آدرس جدید دوباره متصل کنید |

## ۸. تغییرات در بخش‌های موجود (شفاف‌سازی)

| فایل | تغییر | دلیل | اثر |
|---|---|---|---|
| `bootstrap/app.php` | `TRUSTED_PROXIES` و `TRUSTED_HOSTS` از env خوانده می‌شوند | امنیت پشت Reverse Proxy | پیش‌فرض `*` است؛ رفتار تغییری نمی‌کند |
| `bootstrap/providers.php` | ثبت `AiServiceProvider` | بارگذاری ماژول | — |
| `config/modules.php`، `config/menu.php` | ماژول و گروه منوی «هوش مصنوعی» | نمایش در پنل | منو با مجوز فیلتر می‌شود |
| `layouts/public.blade.php` | `@include` ویجت، فقط وقتی چت‌بات فعال است | چت‌بات | وقتی چت‌بات خاموش باشد، خروجی HTML یکسان است |
| `layouts/portal.blade.php` | دو مسیر `/assets/...` به `asset()` و لینک «مشاهده سایت» به `route()` تبدیل شد (C1) | **باگ واقعی زیر `/almas`**: CSS پنل مشتری لود نمی‌شد | فقط اصلاح |
| `routes/console.php` | ضربان زمان‌بند + `ai:prune` | سلامت و نگهداری | — |
| `tests/Feature/SliderAdminTest.php` | tearDown برای پاک‌کردن فایل‌های تستی | تست در هر اجرا ۴ فایل واقعی در `public/images/slides` جا می‌گذاشت | کد اصلی تغییری نکرد؛ ۱۲ فایل اضافه پاک شد |
| `composer.json` | `laravel/mcp ^1.3`، `smalot/pdfparser ^2.14` | MCP و استخراج متن PDF | — |
| `.env.example` | کلیدهای AI و Proxy | مستندسازی | — |

**انحراف‌ها از طرح فاز صفر:**
- به‌جای Passport، سرور OAuth اختصاصی ساخته شد (دلیل در ۴.۱).
- جدول `ai_settings` جدا از `settings` موجود است تا مقادیر JSON و کش مستقل داشته باشد.
- `AiNotification` مستقل از اعلان‌های فعلی است ولی از همان کانال database استفاده می‌کند.
- Refactor منطق محصولات (C3) انجام نشد و ابزارهای کاتالوگ قوانین `ProductController` را تکرار می‌کنند. اگر قانونی در کنترلر تغییر کند، باید در ابزار هم اعمال شود (پیشنهاد فاز بعد).

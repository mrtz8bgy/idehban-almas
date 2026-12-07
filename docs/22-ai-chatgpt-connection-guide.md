# ۲۲ — راهنمای اتصال ChatGPT به ایده‌بان الماس (MCP + OAuth)

> این راهنما به دامنه وابسته نیست. همه آدرس‌ها را از **پنل ← مدیریت هوش مصنوعی ← اتصال‌ها و توکن‌ها** کپی کنید؛ آن صفحه آدرس‌ها را از دامنه و مسیر فعلی نصب می‌سازد.
> مثال‌های این سند نصب فعلی را فرض می‌کنند: `https://usecode.ir/almas`

---

## ۱. پیش‌نیازها (بیرون از کد — بررسی کنید)

| مورد | توضیح | وضعیت فعلی |
|---|---|---|
| **HTTPS عمومی** | ChatGPT از سرورهای OpenAI به سایت وصل می‌شود؛ آدرس باید از اینترنت با گواهی معتبر در دسترس باشد. جایگزین: **OpenAI Secure MCP Tunnel** برای سرورهای داخلی | از Sandbox توسعه، `usecode.ir` در دسترس نبود؛ روی سرور واقعی بررسی شود |
| **پلن ChatGPT** | اتصال‌های سفارشی (Developer mode / Custom connectors) در Business، Enterprise و Edu کامل است. در Pro و Plus فقط خواندن یا محدود است (طبق مستندات OpenAI، آذر ۱۴۰۵) | به پلن حساب شما بستگی دارد |
| **دسترسی منطقه‌ای** | OpenAI ایران را جزو کشورهای پشتیبانی‌شده نمی‌داند. **اتصال ChatGPT ← سایت** را سرورهای OpenAI برقرار می‌کنند و به IP سرور شما وابسته نیست، اما **چت‌بات و دستیار** (سایت ← API OpenAI) از سرور ایران خطای `unsupported_country_region_territory` می‌گیرند. راهکار: سرور یا پروکسی خروجی در کشور پشتیبانی‌شده (فیلد «آدرس پایه API» در Provider) | تصمیم با شما |
| **Cron** | `* * * * * php /path/artisan schedule:run` | برای هشدارها، پاک‌سازی و ضربان |
| **Reverse Proxy** | اگر Cloudflare، Nginx یا … جلوی سایت است: `TRUSTED_PROXIES` و `APP_URL` (سند `20` §۳) | — |

## ۲. آماده‌سازی در پنل سایت

1. مایگریشن‌ها را اجرا کنید: `php artisan migrate --force`
2. **نقش‌ها:** به نقش کاربرانی که باید ChatGPT را به حساب خود وصل کنند، مجوز `ai.mcp.access` بدهید. مدیر کل این مجوز را از قبل دارد.
   ChatGPT فقط به داده‌هایی دسترسی دارد که خود آن کاربر در پنل مجوزش را دارد.
3. **ابزارها:** پنل ← ابزارهای MCP. ابزارهایی را که نمی‌خواهید غیرفعال کنید.
4. **آدرس مرجع:** پنل ← اتصال‌ها ← «ثبت آدرس فعلی». با این کار، اگر دامنه یا مسیر نصب عوض شود هشدار می‌گیرید.

## ۳. دو روش ثبت کلاینت

### روش الف — ثبت پویا (ساده‌ترین؛ پیشنهادی)
ChatGPT خودش را ثبت می‌کند (Dynamic Client Registration).

1. در ChatGPT: **Settings ← Apps & Connectors ← Advanced ← Developer mode** را روشن کنید. سپس **Create / Add custom connector** را بزنید.
2. نام: `ایده‌بان الماس`
3. **MCP Server URL:** `https://usecode.ir/almas/mcp` (از پنل کپی کنید)
4. **Authentication:** `OAuth`. فیلدهای Client ID و Secret را خالی بگذارید.
5. ChatGPT کلاینت را ثبت می‌کند و در پنل سایت اتصالی با وضعیت **«در انتظار»** ساخته می‌شود. در این مرحله ChatGPT پیام خطای مجوز نشان می‌دهد؛ این طبیعی است.
6. در پنل ← اتصال‌ها، اتصال جدید را باز کنید:
   1. Redirect URI را بررسی کنید؛ باید متعلق به `chatgpt.com` باشد.
   2. **سطح دسترسی** (فقط خواندن / خواندن و نوشتن) و **ابزارهای مجاز** را تعیین کنید.
   3. «تأیید و فعال‌سازی اتصال» را بزنید.
7. در ChatGPT دوباره «Connect» را بزنید. صفحه ورود سایت باز می‌شود. وارد شوید، صفحه رضایت را بررسی کنید و «اجازه می‌دهم» را بزنید.

### روش ب — ثبت دستی (Client ID / Secret)
1. پنل ← اتصال‌ها ← **اتصال جدید**:
   - نوع کلاینت: «محرمانه»
   - Redirect URI: `https://chatgpt.com/connector_platform_oauth_redirect` (اگر ChatGPT آدرس دیگری نمایش داد، همان را وارد کنید)
   - سطح دسترسی و ابزارها را انتخاب کنید. در صورت نیاز اتصال را به یک کاربر خاص محدود کنید.
2. **Client Secret فقط یک‌بار نمایش داده می‌شود**؛ آن را کپی کنید.
3. در ChatGPT ← custom connector ← Authentication: OAuth ← در بخش Advanced، Client ID و Client Secret را وارد کنید. Scope را `mcp offline_access` بگذارید.

## ۴. آدرس‌ها و مشخصات فنی

| مورد | مقدار (نمونه برای `/almas`) |
|---|---|
| MCP endpoint | `POST https://usecode.ir/almas/mcp` — Streamable HTTP (JSON). مشخصات 2026-07-28 (stateless) و نسخه‌های 2025-11-25، 2025-06-18 و 2025-03-26 (initialize) پشتیبانی می‌شوند |
| Protected Resource Metadata (RFC 9728) | `https://usecode.ir/almas/.well-known/oauth-protected-resource` |
| AS Metadata (RFC 8414) | `https://usecode.ir/almas/.well-known/oauth-authorization-server` و `.../.well-known/openid-configuration` |
| Authorization | `https://usecode.ir/almas/oauth/authorize` — `response_type=code`، PKCE `S256` الزامی |
| Token | `https://usecode.ir/almas/oauth/token` — `authorization_code` و `refresh_token` |
| Registration (DCR) | `https://usecode.ir/almas/oauth/register` |
| Revocation | `https://usecode.ir/almas/oauth/revoke` |
| Scopes | `mcp` (الزامی) · `offline_access` (دریافت Refresh Token) |
| Resource / Audience | دقیقاً آدرس MCP؛ توکن صادرشده برای آدرس دیگر پذیرفته نمی‌شود |
| عمر توکن | Access: ۱ ساعت · Refresh: ۳۰ روز (چرخشی) |

> **نصب زیرپوشه:** متادیتای AS طبق RFC 8414 در ریشه دامنه جست‌وجو می‌شود. این برنامه مسیر `/almas/.well-known/openid-configuration` را پاسخ می‌دهد که جزو مسیرهای جست‌وجوی استاندارد MCP است. اگر کلاینتی پیدا نکرد، Rewrite اختیاری سند `20` §۳ را در ریشه دامنه اضافه کنید.

## ۵. آزمایش اتصال بدون ChatGPT (curl)

این آزمون واقعی روی سرور توسعه اجرا شد و همه مراحل آن موفق بود (گزارش در سند `21`).

```bash
B=https://usecode.ir/almas
# ۱) Discovery
curl -s $B/.well-known/oauth-protected-resource
curl -s $B/.well-known/oauth-authorization-server
# ۲) بدون توکن → 401 + WWW-Authenticate: Bearer resource_metadata="…"
curl -si -X POST $B/mcp -H 'Content-Type: application/json' -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}' | head -5
# ۳) ثبت پویا
curl -s -X POST $B/oauth/register -H 'Content-Type: application/json' \
  -d '{"client_name":"test","redirect_uris":["https://chatgpt.com/connector_platform_oauth_redirect"],"token_endpoint_auth_method":"none"}'
# ۴) در پنل اتصال را فعال کنید؛ سپس authorize را در مرورگر باز کنید (پس از ورود):
#    $B/oauth/authorize?response_type=code&client_id=…&redirect_uri=…&code_challenge=…&code_challenge_method=S256&scope=mcp%20offline_access&state=x
# ۵) تبادل کد
curl -s -X POST $B/oauth/token -d grant_type=authorization_code -d client_id=… -d code=… \
  --data-urlencode redirect_uri=https://chatgpt.com/connector_platform_oauth_redirect -d code_verifier=…
# ۶) فراخوانی ابزار
curl -s -X POST $B/mcp -H "Authorization: Bearer iam_at_…" -H 'Content-Type: application/json' \
  -H 'Accept: application/json, text/event-stream' -H 'MCP-Protocol-Version: 2025-06-18' \
  -d '{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"get_site_info","arguments":{}}}'
```

همچنین **MCP Inspector** رسمی (`npx @modelcontextprotocol/inspector`) با Transport «Streamable HTTP» و آدرس MCP، کل جریان OAuth را آزمایش می‌کند.

## ۶. استفاده در ChatGPT — نمونه درخواست‌ها

- «آمار سرنخ‌های ۳۰ روز اخیر را بده.» → `get_statistics`
- «سفارش‌های پرداخت‌نشده این هفته را فهرست کن.» → `list_orders`
- «تیکت‌های باز با اولویت بالا را نشان بده و به تیکت T-1405-0012 پاسخ بده.» → `list_tickets`، `reply_to_ticket` (ChatGPT برای عملیات نوشتنی تأیید می‌خواهد)
- «قیمت پلن حرفه‌ای را ۱۲٬۵۰۰٬۰۰۰ تومان کن.» → `update_pricing` ← **فقط درخواست تأیید** با کد `APR-…` ساخته می‌شود. اجرا پس از تأیید در پنل ← درخواست‌های تأیید انجام می‌شود.

> ChatGPT ابزارهایی را که `readOnlyHint` ندارند «نوشتنی» می‌داند و پیش از اجرا از کاربر تأیید می‌گیرد. تأیید دوم برای عملیات حساس، تأیید سمت سایت است (دو لایه).

## ۷. عیب‌یابی

| علامت | علت محتمل | رفع |
|---|---|---|
| ChatGPT خطای دریافت تنظیمات OAuth می‌دهد | سایت از اینترنت در دسترس نیست / HTTPS نامعتبر / فایروال IPهای OpenAI را می‌بندد | آدرس `/.well-known/oauth-protected-resource` را از بیرون باز کنید؛ گواهی و فایروال را بررسی کنید |
| آدرس‌ها `http://` یا با IP داخلی ساخته می‌شوند | پروکسی هدر `X-Forwarded-Proto/Host` نمی‌فرستد یا مورد اعتماد نیست | `TRUSTED_PROXIES` و تنظیم پروکسی؛ `APP_URL` |
| صفحه خطا: «این اتصال هنوز توسط مدیر سامانه تأیید نشده است…» | اتصال DCR در انتظار است | پنل ← اتصال ← فعال‌سازی |
| «حساب کاربری شما مجوز «اتصال ChatGPT به حساب کاربری» (ai.mcp.access) را ندارد…» | کاربر مجوز `ai.mcp.access` ندارد | تخصیص مجوز به نقش |
| 401 `invalid_token` پس از تغییر دامنه | Audience توکن آدرس قدیم است | اتصال ChatGPT را حذف و با آدرس جدید دوباره بسازید |
| 403 هنگام POST به `/mcp` با Origin | Origin غیرمجاز | `AI_MCP_ALLOWED_ORIGINS` |
| 429 | سقف درخواست اتصال | پنل ← اتصال ← سقف درخواست در دقیقه |
| ابزاری در ChatGPT دیده نمی‌شود | ابزار غیرفعال است، در اتصال مجاز نیست، اتصال فقط‌خواندنی است یا کاربر مجوز آن را ندارد | پنل ← ابزارها / اتصال؛ نقش کاربر |
| پاسخ خطا با کد `AI-XXXXXXXXXX` | خطای داخلی (جزئیات فقط در لاگ سرور) | پنل ← ابزارها ← گزارش اجرا (جست‌وجوی کد پیگیری) و `storage/logs` |

## ۸. قطع دسترسی
- **فوری:** پنل ← اتصال ← «ابطال همه توکن‌ها» یا «غیرفعال‌سازی» (همان لحظه 401 برمی‌گردد؛ در تست بررسی شده است).
- **کل سرویس:** `AI_MCP_ENABLED=false` یا `AI_CONNECTOR_ENABLED=false`.
- در ChatGPT هم اتصال را حذف کنید.

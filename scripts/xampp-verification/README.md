# XAMPP 8.2 verification harness

اسکریپت‌های آزمون سرتاسری (E2E) که برای بررسی آمادگی اجرای پروژه روی XAMPP 8.2 (PHP 8.2 + MariaDB 10.4 + Apache، نصب در زیرپوشه
`htdocs/idehban-almas/public`) نوشته و اجرا شدند. شرح کامل نتایج و روش استقرار: `docs/24-local-to-production-deployment.md`.

> این اسکریپت‌ها **داده آزمون می‌سازند** (سرنخ، تیکت، سند دانش، Provider) — فقط روی نصب محلی/آزمایشی اجرا شوند، هرگز روی Production.

| فایل | کار |
|---|---|
| `e2e_oauth_mcp.py` | OAuth 2.1 (PKCE، ثبت پویا، refresh، revoke) + MCP روی Apache واقعی — ۶۸ بررسی |
| `e2e_user_code_bug.py` | رگرسیون باگ ستون `users.code` در صفحات پنل روی MySQL |
| `e2e_panel_provider_chatbot_rag.py` | پنل AI و RBAC، Provider (کلید رمزنگاری‌شده، خطای شبکه/کلید)، چت‌بات (CSRF، سرنخ، تیکت، سه لایه محدودیت)، RAG (PDF/DOCX/TXT، فایل جعلی، جداسازی اسناد داخلی)، و درخواست ضبط‌شده به Provider ساختگی — ۶۹ بررسی |
| `mock_openai.py` | سرور HTTPS ساختگی سازگار با OpenAI (`/v1/models`، `/v1/chat/completions`، `/v1/embeddings`) که درخواست‌ها را در `MOCK_LOG` ضبط می‌کند. **فقط سیم‌کشی را ثابت می‌کند، نه کار با OpenAI واقعی.** گواهی آن باید در `curl.cainfo`/`openssl.cafile` همان PHP مورد اعتماد باشد |
| `fixture_link_customer.php` | ساخت/اتصال کاربر به پرونده Customer (پنل UI برای این کار ندارد) |
| `fixture_reset_chatbot_ip_cap.php` | پاک‌کردن شمارنده سقف روزانه IP چت‌بات برای اجرای مکرر در یک روز |
| `fixtures/` | `warranty.pdf`، `refund.docx` (ترتیب ZIP python-docx)، `support-hours.txt`، `internal-margins.txt`، و فایل‌های جعلی `shell.php` و `fake.pdf` |

متغیرهای محیطی: `BASE` (پیش‌فرض `http://localhost:8080/idehban-almas/public`)، `PHP`، `APP_DIR`، `MOCK_LOG`، `MOCK_CERT`، `MOCK_KEY`.
وابستگی: Python 3 + `requests`. بین دو اجرا ~۶۰ ثانیه فاصله بدهید (rate limiterها).

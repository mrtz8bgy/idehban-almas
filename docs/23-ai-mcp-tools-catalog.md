# ۲۳ — فهرست ابزارهای MCP

> این جدول مستقیماً از `ToolRegistry` تولید شده است (۴۰ ابزار: ۲۶ خواندنی، ۱۰ نوشتنی، ۴ حساس با تأیید الزامی).
> هر ابزار علاوه بر مجوزهای جدول، به مجوز `ai.mcp.access` (در MCP) یا `ai.assistant.access` (در دستیار) و تنظیمات اتصال هم نیاز دارد. محدوده داده همان محدوده پنل است.

| # | ابزار | عنوان | گروه | نوع | مجوز |
|---|---|---|---|---|---|
| 1 | `get_site_info` | اطلاعات سایت | اطلاعات عمومی و داشبورد | خواندنی | `ai.mcp.access` |
| 2 | `get_dashboard` | خلاصه داشبورد | اطلاعات عمومی و داشبورد | خواندنی | `ai.mcp.access` |
| 3 | `get_available_modules` | ماژول‌های سامانه | اطلاعات عمومی و داشبورد | خواندنی | `ai.mcp.access` |
| 4 | `get_available_tools` | ابزارهای در دسترس | اطلاعات عمومی و داشبورد | خواندنی | `ai.mcp.access` |
| 5 | `search_site` | جست‌وجوی سراسری | اطلاعات عمومی و داشبورد | خواندنی | `ai.mcp.access` |
| 6 | `list_products` | فهرست محصولات و خدمات | محصولات و قیمت‌گذاری | خواندنی | `ai.mcp.access`, `catalog.product.view` |
| 7 | `get_product` | جزئیات محصول | محصولات و قیمت‌گذاری | خواندنی | `ai.mcp.access`, `catalog.product.view` |
| 8 | `list_pricing` | فهرست تعرفه‌ها | محصولات و قیمت‌گذاری | خواندنی | `ai.mcp.access`, `catalog.price.view` |
| 9 | `create_product` | ایجاد محصول (پیش‌نویس) | محصولات و قیمت‌گذاری | نوشتن | `ai.mcp.access`, `catalog.product.create` |
| 10 | `update_product` | ویرایش اطلاعات محصول | محصولات و قیمت‌گذاری | نوشتن | `ai.mcp.access`, `catalog.product.edit` |
| 11 | `set_product_published` | انتشار / لغو انتشار محصول | محصولات و قیمت‌گذاری | نوشتن — حساس (تأیید الزامی) | `ai.mcp.access`, `catalog.product.edit` |
| 12 | `delete_product` | حذف محصول | محصولات و قیمت‌گذاری | نوشتن — حساس (تأیید الزامی) | `ai.mcp.access`, `catalog.product.delete` |
| 13 | `update_pricing` | ثبت تعرفه جدید | محصولات و قیمت‌گذاری | نوشتن — حساس (تأیید الزامی) | `ai.mcp.access`, `catalog.price.create` |
| 14 | `list_orders` | فهرست سفارش‌ها | سفارش‌ها و فروش | خواندنی | `ai.mcp.access`, `sales.order.view` |
| 15 | `get_order` | جزئیات سفارش | سفارش‌ها و فروش | خواندنی | `ai.mcp.access`, `sales.order.view` |
| 16 | `get_payment_status` | وضعیت پرداخت‌ها | سفارش‌ها و فروش | خواندنی | `ai.mcp.access`, `sales.payment.view` |
| 17 | `get_sales_report` | گزارش فروش | سفارش‌ها و فروش | خواندنی | `ai.mcp.access`, `sales.order.view` |
| 18 | `list_customers` | فهرست مشتریان | مشتریان و CRM | خواندنی | `ai.mcp.access`, `crm.customer.view` |
| 19 | `get_customer` | پرونده و سابقه مشتری | مشتریان و CRM | خواندنی | `ai.mcp.access`, `crm.customer.view` |
| 20 | `create_customer` | ایجاد پرونده مشتری | مشتریان و CRM | نوشتن | `ai.mcp.access`, `crm.customer.create` |
| 21 | `list_leads` | فهرست سرنخ‌ها | مشتریان و CRM | خواندنی | `ai.mcp.access`, `crm.lead.view` |
| 22 | `create_lead` | ثبت سرنخ | مشتریان و CRM | نوشتن | `ai.mcp.access`, `crm.lead.create` |
| 23 | `update_lead_status` | تغییر وضعیت سرنخ | مشتریان و CRM | نوشتن | `ai.mcp.access`, `crm.lead.edit` |
| 24 | `create_followup` | ایجاد یادآور پیگیری | مشتریان و CRM | نوشتن | `ai.mcp.access`, `crm.reminder.create` |
| 25 | `list_followups` | یادآورهای من | مشتریان و CRM | خواندنی | `ai.mcp.access`, `crm.reminder.view` |
| 26 | `add_customer_note` | افزودن یادداشت به پرونده مشتری | مشتریان و CRM | نوشتن | `ai.mcp.access`, `crm.customer.view` |
| 27 | `list_tickets` | فهرست تیکت‌ها | پشتیبانی | خواندنی | `ai.mcp.access`, `support.ticket.view` |
| 28 | `get_ticket` | جزئیات تیکت | پشتیبانی | خواندنی | `ai.mcp.access`, `support.ticket.view` |
| 29 | `create_ticket` | ایجاد تیکت | پشتیبانی | نوشتن | `ai.mcp.access`, `support.ticket.create` |
| 30 | `update_ticket_status` | تغییر وضعیت تیکت | پشتیبانی | نوشتن | `ai.mcp.access`, `support.ticket.respond` |
| 31 | `assign_ticket` | تخصیص تیکت به کارشناس | پشتیبانی | نوشتن | `ai.mcp.access`, `support.ticket.assign` |
| 32 | `reply_to_ticket` | پاسخ به تیکت | پشتیبانی | نوشتن — حساس (تأیید الزامی) | `ai.mcp.access`, `support.ticket.respond` |
| 33 | `list_users` | فهرست کاربران | کاربران و دسترسی‌ها | خواندنی | `ai.mcp.access`, `org.user.view` |
| 34 | `list_roles` | نقش‌ها و مجوزها | کاربران و دسترسی‌ها | خواندنی | `ai.mcp.access`, `org.role.view` |
| 35 | `get_activity_logs` | گزارش ممیزی (Audit Log) | کاربران و دسترسی‌ها | خواندنی | `ai.mcp.access`, `system.audit.view` |
| 36 | `get_settings` | تنظیمات سامانه | تنظیمات | خواندنی | `ai.mcp.access`, `system.setting.view` |
| 37 | `get_statistics` | آمار و تحلیل | گزارش و تحلیل | خواندنی | `ai.mcp.access` |
| 38 | `get_marketer_performance` | عملکرد بازاریابان | گزارش و تحلیل | خواندنی | `ai.mcp.access`, `mlm.marketer.view` |
| 39 | `get_system_health` | سلامت فنی سامانه | عملیات فنی | خواندنی | `ai.mcp.access`, `system.setting.view` |
| 40 | `get_error_logs` | خلاصه خطاهای اخیر | عملیات فنی | خواندنی | `ai.mcp.access`, `system.setting.manage` |

## ابزارهای درخواستی که پیاده‌سازی نشده‌اند

طبق قانون «فقط ابزار متکی به قابلیت واقعی»، این ابزارها ساخته نشدند. هر کدام در پنل ← ابزارهای MCP هم فهرست شده است.

| ابزار درخواستی | دلیل |
|---|---|
| `list_pages / get_page / create_page / update_page / delete_page / publish_page` | ماژول صفحات (CMS) در سامانه وجود ندارد. |
| `list_articles / create_article / update_article / publish_article` | ماژول مقاله/وبلاگ وجود ندارد. |
| `manage_categories / manage_tags (محتوا)` | دسته‌بندی و برچسب محتوا وجود ندارد. |
| `upload_media / search_media` | کتابخانه رسانه عمومی وجود ندارد. |
| `get_notification_settings` | تنظیمات اعلان در سامانه تعریف نشده است. |
| `manage_service_details` | موجودیت مستقل «خدمت» وجود ندارد (خدمات = محصولات و پلن‌ها). |
| `get_analytics (بازدید سایت)` | آنالیتیکس بازدید سایت ثبت نمی‌شود؛ فقط آمار داخلی موجود است. |
| `change_user_role` | عمداً ارائه نشده — تغییر نقش فقط از پنل و توسط مدیر کل. |

پیشنهاد: با افزودن ماژول CMS، مقاله یا رسانه در آینده، ابزار متناظر با الگوی `app/AI/Tools/Sets/*` و ثبت در `ToolRegistry::TOOLS` اضافه می‌شود.

## افزودن ابزار جدید

1. کلاس در `app/AI/Tools/Sets/{Group}/` بسازید که از `ToolDefinition` ارث‌بری کند: `name`، `title`، `description`، `group`، `permission`، `readOnly`، `sensitive`، `properties()`، `required()`، `rules()`، `handle()` و برای ابزار حساس `summarize()`.
2. منطق را به **سرویس‌های موجود** بسپارید (نه Query آزاد). خروجی را آرایه‌ای کوچک و بدون فیلد حساس برگردانید.
3. کلاس را به `ToolRegistry::TOOLS` اضافه کنید و برای آن تست مجوز و تست عملکرد بنویسید.

# سند ۰۳ — طراحی دیتابیس و ERD اولیه

**پروژه:** سامانه جامع ایده‌بان الماس — مرحله صفر
**محدوده:** اصول طراحی، فهرست کامل جداول به تفکیک دامنه، روابط، ایندکس‌ها، تصمیم‌های تجمیع
**نسخه تصویری:** `docs/erd.html` (نمایش گرافیکی دامنه‌ها و موجودیت‌ها)

---

## ۱. اصول طراحی

1. **واحد پول:** همه ستون‌های مبلغ BIGINT و **ریال**؛ نمایش تومان در UI. پورسانت با گرد به پایین تا ریال.
2. **تاریخ:** میلادی؛ نمایش شمسی فقط در لایه نمایش.
3. **Ledger:** موجودی کیف پول از `wallet_transactions` استخراج می‌شود؛ ستون‌های `wallets` فقط کش تجمیعی هستند که فقط داخل `DB::transaction` با قفل (`lockForUpdate`) به‌روزرسانی می‌شوند و با تست یکپارچگی (موجودی = Σ تراکنش‌ها) صحت‌سنجی می‌شوند.
4. **Append-only:** `wallet_transactions` و رکوردهای `commission_calculations` پس از قطعیت، حذف/ویرایش نمی‌شوند؛ اصلاح با رکورد معکوس/اصلاحی و ارجاع متقابل.
5. **Snapshot:** سفارش و اقلام آن، قیمت/نام محصول زمان ثبت را snapshot می‌کنند (مستقل از تعرفه‌های بعدی).
6. **نسخه‌گذاری قوانین:** تغییر قانون پورسانت = رکورد جدید؛ قانون قبلی `archived`؛ محاسبات به `rule_id` + `rule_snapshot` JSON اشاره می‌کنند.
7. **کلیدهای خارجی واقعی** با action مشخص: `cascade` برای جزئیات وابسته، `restrict` برای ارجاعات مالی، `set null` برای ارجاعات اختیاری.
8. **حذف نرم:** فقط برای موجودیت‌های اطلاعاتی (کاربر، مشتری، محصول، سرنخ، قرارداد)؛ **هرگز** برای رکوردهای مالی.
9. **شناسه عمومی:** هر موجودیتی که در URL عمومی دیده می‌شود `code` یکتای غیرترتیبی دارد (جلوگیری از حدس زدن ID).
10. **بدون چند منبع حقیقت:** جداول هم‌پوشان سند اصلی تجمیع شدند (بخش ۶ این سند).

## ۲. نقشه دامنه‌ها

| دامنه | کد | جداول |
|---|---|---|
| کاربران و سازمان | A | users, roles, permissions, role_user, permission_role, departments, employee_profiles, job_descriptions, job_assignments |
| CRM | B | customers, customer_contacts, customer_notes, customer_activities, lead_sources, lead_statuses, leads, lead_histories, reminders |
| محصولات و تعرفه | C | product_categories, products, product_features, product_plans, product_prices, discounts, campaigns |
| سفارش و فروش | D | orders, order_status_histories, order_items, quotations, contracts, contract_items, payments, payment_installments |
| شبکه بازاریابی | E | marketer_profiles, referral_codes, referral_visits, referral_attributions, marketer_network_paths, marketer_supervisor_histories |
| پورسانت | F | commission_rules, commission_levels, commission_tiers, commission_calculations, commission_batches |
| کیف پول و تسویه | G | wallets, wallet_transactions, withdrawal_requests, payouts, financial_adjustments |
| مالی عمومی | H | financial_categories, financial_transactions, project_costs |
| پشتیبانی | I | ticket_categories, sla_rules, tickets, ticket_messages, ticket_assignments, ticket_status_histories |
| پروژه و نیازمندی | J | requirements, requirement_histories, projects, project_members, tasks, task_comments |
| سایر | K | attachments, audit_logs, system_settings, notifications, customer_feedback |

## ۳. مشخصات جداول

### دامنه A — کاربران و سازمان

- **users** — کاربران: `id PK؛ fullname؛ mobile UNIQUE (نرمال 09xxxxxxxxx)؛ email UNIQUE nullable؛ password؛ avatar_path null؛ address؛ city؛ status(active|inactive|blocked)؛ cooperation_type(full_time|part_time|contractor|none)؛ department_id FK→departments null؛ manager_id FK→users null؛ description null؛ joined_at null؛ last_login_at null؛ timestamps؛ softDeletes`
- **roles** — نقش‌ها: `id؛ name UNIQUE (لاتین snake)؛ title (فارسی)؛ is_system bool؛ description null؛ timestamps`
- **permissions** — مجوزها: `id؛ name UNIQUE ('module.entity.action')؛ title؛ module؛ action؛ sort؛ timestamps`
- **role_user**: `user_id FK CASCADE؛ role_id FK CASCADE؛ UNIQUE(user_id, role_id)`
- **permission_role**: `role_id؛ permission_id؛ UNIQUE pair`
- **departments** — واحدهای سازمانی: `id؛ parent_id FK self null؛ title؛ code UNIQUE؛ manager_id FK→users null؛ is_active؛ timestamps`
- **employee_profiles** — پروفایل کارکنان: `id؛ user_id UNIQUE FK؛ personnel_code UNIQUE null؛ position_title؛ employment_type؛ hired_at null؛ description null؛ timestamps` — مشاهده با مجوز `org.employee.view` محدود
- **job_descriptions** — شرح وظایف: `id؛ department_id FK؛ role_id null؛ title؛ body text؛ kpi_measure null؛ schedule_note null؛ is_active؛ timestamps`
- **job_assignments** — انتساب شرح وظیفه: `id؛ job_description_id FK؛ user_id FK؛ supervisor_id FK؛ started_at؛ ended_at null؛ status(active|closed)؛ UNIQUE(user_id, job_description_id, started_at)`

### دامنه B — CRM

- **customers** — پرونده مشتری: `id؛ code UNIQUE (CUST-YYYY-NNNN)؛ type(individual|legal)؛ display_name؛ national_id null؛ economic_code null؛ registration_number null؛ mobile UNIQUE؛ phone null؛ email null؛ website null؛ business_field null؛ city null؛ address null؛ socials json null؛ acquisition_source null؛ referrer_user_id FK→users null (بازاریاب معرف)؛ owner_user_id FK→users (مسئول پرونده)؛ user_id FK→users UNIQUE null (حساب پنل مشتری)؛ converted_lead_id null؛ status(active|inactive|blocked)؛ description null؛ timestamps؛ softDeletes`
- **customer_contacts**: `customer_id FK CASCADE؛ full_name؛ position null؛ mobile null؛ phone null؛ email null؛ is_primary`
- **customer_notes**: `customer_id FK CASCADE؛ author_id FK؛ body text؛ is_private bool؛ timestamps`
- **customer_activities** — تماس/جلسه/مذاکره: `customer_id FK CASCADE؛ user_id FK؛ type(call|meeting|sms|email|note)؛ title؛ body null؛ outcome null؛ occurred_at؛ next_follow_up_at null؛ created_by؛ timestamps` — ایندکس `(user_id, next_follow_up_at)` برای یادآور پیگیری
- **lead_sources**: `id؛ title؛ is_active؛ sort`
- **lead_statuses**: `id؛ title؛ slug UNIQUE؛ sort؛ is_won؛ is_lost؛ color` — seed با ۱۲ مرحله قیف سند اصلی (جدید … فروش موفق/ازدست‌رفته)؛ قابل ویرایش توسط مدیر
- **leads** — سرنخ: `id؛ code UNIQUE؛ full_name؛ mobile (ایندکس)؛ phone null؛ email null؛ description null؛ source_id FK؛ status_id FK؛ owner_user_id FK؛ marketer_user_id null FK؛ campaign_id null FK؛ expected_product_id null FK؛ expected_amount null BIGINT؛ probability null tinyint؛ loss_reason null؛ follow_up_at null؛ converted_at null؛ converted_customer_id null FK؛ timestamps؛ softDeletes`
- **lead_histories**: `lead_id FK CASCADE؛ user_id FK؛ from_status_id null؛ to_status_id؛ body null؛ occurred_at؛ timestamps`
- **reminders** — یادآور: `id؛ user_id FK؛ title؛ body null؛ remindable_type/id null (polymorphic)؛ due_at؛ status(pending|done|canceled)؛ done_at null؛ timestamps`

### دامنه C — محصولات، تعرفه، تخفیف، کمپین

- **product_categories**: `id؛ parent_id null self؛ title؛ slug UNIQUE؛ sort؛ is_active`
- **products**: `id؛ category_id null FK؛ code UNIQUE؛ name؛ slug UNIQUE؛ image_path null؛ summary؛ description text؛ execution_time_note null؛ support_terms null؛ extra_services json null؛ is_published؛ sort؛ timestamps؛ softDeletes` — seed سه محصول اولیه (وردپرس ۴۰۰,۰۰۰,۰۰۰ ریال، Laravel ۸۰۰,۰۰۰,۰۰۰، رستوران ۴۰۰,۰۰۰,۰۰۰)
- **product_features**: `product_id FK CASCADE؛ title؛ sort`
- **product_plans**: `product_id FK CASCADE؛ title؛ slug؛ description null؛ is_active؛ sort`
- **product_prices** — تعرفه نسخه‌دار: `id؛ product_id FK؛ plan_id null FK؛ amount BIGINT (ریال)؛ valid_from؛ valid_to null؛ is_active؛ approved_by null FK؛ note null؛ timestamps` — قاعده: در هر لحظه حداکثر یک تعرفه فعال برای هر (product, plan)؛ تعرفه قدیمی با بستن valid_to غیرفعال می‌شود و هرگز حذف نمی‌شود؛ تغییر تعرفه با مجوز `catalog.price.approve`
- **discounts**: `id؛ title؛ type(percent|fixed)؛ value؛ product_id null؛ plan_id null؛ starts_at؛ ends_at null؛ max_uses null؛ used_count؛ is_active؛ approved_by؛ timestamps`
- **campaigns**: `id؛ title؛ slug UNIQUE؛ description null؛ starts_at؛ ends_at null؛ is_active؛ timestamps`

### دامنه D — سفارش، پیش‌فاکتور، قرارداد، پرداخت

- **orders**: `id؛ code UNIQUE (ORD-YYMM-XXXX)؛ customer_id FK؛ registered_by null FK؛ marketer_user_id null FK؛ attribution_id null FK→referral_attributions؛ campaign_id null FK؛ source(site|admin|crm)؛ status(draft|under_review|price_approved|quotation_sent|partially_paid|paid|contract_signed|in_project|delivered|canceled|lost)؛ total_amount BIGINT؛ discount_amount BIGINT؛ final_amount BIGINT؛ note null؛ canceled_at null؛ lost_reason null؛ timestamps` — ایندکس `(customer_id, status)`, `(marketer_user_id, status)`
- **order_status_histories**: `order_id FK CASCADE؛ from_status null؛ to_status؛ user_id null؛ note null؛ created_at`
- **order_items** (Snapshot): `order_id FK CASCADE؛ product_id FK؛ product_name (snapshot)؛ plan_id null؛ plan_title null (snapshot)؛ unit_price BIGINT (snapshot)؛ quantity؛ discount_amount BIGINT؛ line_total BIGINT؛ description null`
- **quotations**: `id؛ code UNIQUE؛ order_id FK؛ version؛ issued_at؛ valid_until؛ subtotal؛ discount_amount؛ total؛ status(draft|sent|accepted|rejected|expired)؛ note null؛ pdf_path null؛ created_by؛ timestamps` — نسخه پذیرفته‌شده مبنای قرارداد
- **contracts**: `id؛ code UNIQUE؛ order_id null FK؛ customer_id FK؛ title؛ total_amount BIGINT؛ payment_terms text؛ start_date؛ end_date null؛ status(draft|awaiting_signature|active|completed|terminated)؛ signed_at null؛ created_by؛ timestamps؛ softDeletes`
- **contract_items**: `contract_id FK CASCADE؛ title؛ description null؛ amount BIGINT؛ sort`
- **payments**: `id؛ code UNIQUE؛ contract_id null FK؛ order_id null FK؛ installment_id null FK؛ customer_id FK؛ amount BIGINT؛ method(cash|bank_transfer|online|cheque)؛ paid_at؛ status(pending|confirmed|rejected)؛ confirmed_by null FK؛ confirmed_at null؛ reference_number null؛ receipt_path null؛ note null؛ created_by؛ timestamps` — **پورسانت فقط از status=confirmed محاسبه می‌شود**؛ پرداخت برای سفارش لغوشده مسدود است
- **payment_installments**: `contract_id FK؛ number؛ due_date؛ amount BIGINT؛ status(unpaid|paid|overdue|canceled)؛ payment_id null FK؛ timestamps` — overdue توسط Scheduler

### دامنه E — شبکه بازاریابی و ردیابی

- **marketer_profiles**: `id؛ user_id UNIQUE FK؛ marketer_code UNIQUE (ALM-####)؛ parent_user_id null FK→users (سرپرست بالادستی)؛ status(pending|active|suspended|deactivated)؛ activated_at null؛ deactivated_at null؛ bank_sheba null (اعتبارسنجی ۲۴ رقم)؛ bank_card_number null؛ bank_account_name null؛ bank_verified bool؛ timestamps`
- **referral_codes**: `id؛ marketer_user_id FK؛ code UNIQUE؛ campaign_id null FK؛ product_id null FK؛ is_active؛ clicks_count؛ leads_count؛ orders_count؛ timestamps` — لینک عمومی: `/ref/{code}` و `/ref/{code}/product/{slug}`
- **referral_visits**: `id؛ referral_code_id FK؛ marketer_user_id FK؛ campaign_id null؛ product_id null؛ visitor_token (هش کوکی، ایندکس)؛ ip_hash؛ user_agent null؛ referer null؛ landed_at؛ converted_at null` — حریم خصوصی: IP هش‌شده؛ بدون داده شخصی پیش از رضایت صریح
- **referral_attributions**: `id؛ visit_id null FK؛ marketer_user_id FK؛ campaign_id null؛ lead_id null FK؛ customer_id null FK؛ order_id null FK؛ attributed_at؛ expires_at (پیش‌فرض +۳۰ روز از settings)؛ status(active|expired|overridden|revoked)؛ overridden_by null؛ override_reason null؛ timestamps` — قید یکتایی جزئی: هر customer حداکثر یک attribution فعال؛ تغییر انتساب فقط توسط مدیر با ثبت دلیل + Audit
- **marketer_network_paths** (closure table): `ancestor_user_id؛ descendant_user_id؛ depth؛ UNIQUE(ancestor, descendant, depth)` — پرس‌وجوی سریع سطوح چندگانه؛ بازسازی در تراکنش هنگام تغییر سرپرست
- **marketer_supervisor_histories**: `id؛ marketer_user_id؛ old_parent null؛ new_parent null؛ changed_by؛ reason؛ created_at`

### دامنه F — پورسانت

- **commission_rules** (نسخه‌دار): `id؛ title؛ version؛ model(direct|multi_level|campaign)؛ scope(global|product|campaign)؛ product_id null؛ campaign_id null؛ levels_count null tinyint؛ apply_mode(all_period|after_threshold)؛ min_confirmed_sales null؛ hold_days (پیش‌فرض ۱۴)؛ cap_amount null؛ requires_active_marketer bool؛ valid_from؛ valid_to null؛ status(draft|active|archived)؛ config json؛ approved_by null؛ created_by؛ timestamps` — تغییر = رکورد جدید با version+1
- **commission_levels**: `rule_id FK CASCADE؛ level (0=فروشنده مستقیم، 1..N=بالادست)؛ percent decimal(5,2)؛ is_active؛ UNIQUE(rule_id, level)`
- **commission_tiers** — پله‌های نرخ مستقیم: `rule_id FK CASCADE؛ min_sales؛ max_sales null؛ percent decimal(5,2)؛ UNIQUE(rule_id, min_sales)` — seed نمونه سند: 1-4 فروش→10٪، 5-10→15٪، 11+→25٪
- **commission_calculations**: `id؛ uuid UNIQUE (idempotency)؛ order_id FK؛ order_item_id null FK؛ payment_id null FK؛ seller_user_id FK؛ beneficiary_user_id FK؛ level tinyint؛ rule_id FK؛ rule_snapshot json؛ base_amount BIGINT؛ percent decimal(5,2)؛ amount BIGINT؛ status(pending|approved|payable|paid|reversed|canceled)؛ reversed_by_calc_id null؛ approved_by null؛ approved_at null؛ note null؛ timestamps` — `UNIQUE(payment_id, beneficiary_user_id, level, rule_id)` برای جلوگیری از محاسبه تکراری
- **commission_batches**: `id؛ run_type(payment|recalc|admin)؛ run_by null؛ started_at؛ finished_at null؛ summary json` — لاگ هر اجرای موتور

**منطق مدل‌ها:**
- `direct`: پورسانت فقط برای فروشنده منتسب سفارش؛ نرخ از tiers بر اساس تعداد فروش تأییدشده در دوره (ماه شمسی)؛ `apply_mode` تعیین می‌کند نرخ پله جدید به همه فروش‌های واجد ماه اعمال شود یا فقط بعد از رسیدن به پله.
- `multi_level`: زنجیره بالادست از `marketer_network_paths` تا `levels_count`؛ درصد هر سطح از `commission_levels`؛ فقط زمانی که پرچم `MLM_MULTI_LEVEL_ENABLED=true` و قانون وضعیت active با تأیید مدیر کل داشته باشد.
- `campaign`: نرخ ویژه برای کمپین/محصول با اولویت resolving (campaign > product > global).
- **پایه محاسبه:** سود قابل تقسیم = وجه وصول‌شده تأییدشده − هزینه‌های مستقیم تأییدشده همان سفارش (از `project_costs`).
- **برگشت وجه:** پرداخت reject/برگشت → رکورد معکوس در commission_calculations (status=reversed، ارجاع به اصلی) + تراکنش معکوس کیف پول؛ رکورد اصلی دست‌نخورده.

### دامنه G — کیف پول و تسویه

- **wallets**: `id؛ user_id UNIQUE FK؛ pending_amount؛ approved_amount؛ blocked_amount؛ total_earned؛ total_withdrawn؛ version (قفل خوش‌بینانه)؛ timestamps` — «قابل برداشت» = approved_amount − blocked_amount − (برداشت‌های در جریان)؛ همیشه با Σ ledger تطبیق داده می‌شود
- **wallet_transactions** (Append-only): `id؛ uuid UNIQUE؛ wallet_id FK؛ type(commission_pending|commission_approved|commission_withdrawable|withdraw_hold|withdraw_release|payout|adjustment_credit|adjustment_debit|reversal)؛ direction(credit|debit)؛ amount BIGINT؛ ref_type/ref_id null؛ description؛ status(completed|reversed)؛ reversed_by_tx_id null؛ created_by null؛ created_at`
- **withdrawal_requests**: `id؛ code UNIQUE؛ wallet_id FK؛ user_id FK؛ amount BIGINT؛ sheba؛ card_number null؛ account_name؛ note null؛ status(submitted|under_review|approved|rejected|awaiting_payout|paid)؛ reviewed_by null؛ reviewed_at null؛ reject_reason null؛ payout_id null FK؛ timestamps` — حداقل/سقف مبلغ از settings؛ مبلغ در لحظه approved مسدود می‌شود (withdraw_hold)؛ رد → withdraw_release
- **payouts**: `id؛ code UNIQUE؛ withdrawal_request_id UNIQUE FK؛ amount؛ method(manual_bank)؛ paid_at؛ tracking_number null؛ receipt_path null؛ created_by؛ timestamps` — UNIQUE جلوی پرداخت تکراری را می‌گیرد
- **financial_adjustments**: `id؛ wallet_id FK؛ amount؛ direction؛ reason؛ ref null؛ approved_by FK (مدیر مالی)؛ wallet_transaction_id FK؛ timestamps` — هر اصلاحیه = دلیل + تأیید + تراکنش ledger

### دامنه H — مالی عمومی

- **financial_categories**: `id؛ parent_id null؛ title؛ type(income|expense)؛ is_active`
- **financial_transactions** (دفتر کل تجمیعی): `id؛ type(income|expense)؛ category_id FK؛ amount BIGINT؛ occurred_at؛ ref_type/ref_id null (payment|project_cost|payout)؛ title؛ description null؛ created_by؛ timestamps` — از منابع اصلی تولید می‌شود تا چند منبع حقیقت ایجاد نشود
- **project_costs**: `id؛ project_id null FK؛ contract_id null FK؛ order_id null FK؛ category_id FK؛ title؛ amount BIGINT؛ spent_at؛ cost_type(direct|overhead)؛ billable_to_customer bool؛ approved_by null؛ created_by؛ timestamps` — هزینه مستقیم تأییدشده، ورودی محاسبه «سود قابل تقسیم» پورسانت است

### دامنه I — پشتیبانی

- **ticket_categories**: `id؛ title؛ department_id null FK؛ default_priority؛ sla_rule_id null FK؛ is_active`
- **sla_rules**: `id؛ title؛ category_id null؛ priority null؛ first_response_minutes؛ resolve_minutes؛ is_active`
- **tickets**: `id؛ code UNIQUE؛ customer_id null FK؛ opener_id FK؛ category_id FK؛ priority(low|medium|high|critical)؛ status(new|pending_review|assigned|in_progress|waiting_customer|waiting_tech|resolved|closed)؛ subject؛ body؛ sla_first_response_due null؛ sla_resolve_due null؛ first_response_at null؛ resolved_at null؛ closed_at null؛ satisfaction_rating null tinyint؛ assignee_id null FK؛ timestamps` — ایندکس `(status)`, `(assignee_id, status)`, `(sla_resolve_due)`
- **ticket_messages**: `ticket_id FK CASCADE؛ sender_id FK؛ sender_role(customer|staff)؛ body؛ is_private؛ created_at`
- **ticket_assignments**: `ticket_id FK؛ user_id FK؛ assigned_by؛ assigned_at؛ note null`
- **ticket_status_histories**: `ticket_id FK CASCADE؛ from_status null؛ to_status؛ user_id null؛ note null؛ created_at`

### دامنه J — نیازمندی، پروژه، وظایف

- **requirements**: `id؛ code UNIQUE؛ customer_id null FK؛ project_id null FK؛ title؛ description text؛ priority؛ expected_at null؛ reviewer_id null FK؛ estimate_hours null؛ estimate_amount null BIGINT؛ status(submitted|reviewing|analyzed|estimated|customer_approved|assigned|in_progress|testing|delivered|rejected)؛ created_by؛ timestamps`
- **requirement_histories**: `requirement_id FK CASCADE؛ from_status null؛ to_status؛ user_id null؛ note null؛ created_at`
- **projects**: `id؛ code UNIQUE؛ title؛ customer_id null FK؛ contract_id null FK؛ manager_id FK؛ start_date؛ due_date null؛ status(planning|in_progress|qa|delivered|closed|suspended)؛ progress_percent tinyint؛ priority؛ description null؛ delivered_at null؛ timestamps`
- **project_members**: `project_id FK CASCADE؛ user_id FK؛ role_in_project null؛ UNIQUE(project_id, user_id)`
- **tasks**: `id؛ project_id null FK؛ requirement_id null FK؛ parent_task_id null self؛ title؛ description null؛ assignee_id null FK؛ creator_id FK؛ priority؛ status(todo|in_progress|review|blocked|done)؛ due_date null؛ started_at null؛ completed_at null؛ progress tinyint؛ blocked_reason null؛ needs_approval bool؛ approved_by null؛ timestamps`
- **task_comments**: `task_id FK CASCADE؛ user_id FK؛ body؛ created_at`

### دامنه K — سایر

- **attachments** (polymorphic واحد): `id؛ attachable_type؛ attachable_id؛ title null؛ disk؛ path؛ original_name؛ mime؛ size؛ uploaded_by؛ is_private؛ created_at` — ایندکس `(attachable_type, attachable_id)`
- **audit_logs**: `id؛ user_id null؛ action؛ module؛ auditable_type/id null؛ old_values json null؛ new_values json null؛ ip؛ user_agent null؛ created_at` — ایندکس `(auditable_type, auditable_id)`, `(user_id, created_at)`, `(module, action)`
- **system_settings**: `id؛ key UNIQUE؛ value؛ group؛ type(string|int|bool|json)؛ updated_by null؛ timestamps` — کش با invalidation هنگام ذخیره
- **notifications**: جدول استاندارد Laravel
- **customer_feedback**: `id؛ customer_id FK؛ order_id null؛ project_id null؛ rating tinyint؛ comment null؛ created_at`

## ۴. روابط کلیدی (کاردینالیتی)

| رابطه | کاردینالیتی |
|---|---|
| users 1—1 marketer_profiles / wallets / employee_profiles | یکتا |
| users N—M roles N—M permissions | role_user / permission_role |
| customers 1—N (contacts, notes, activities, orders, tickets, requirements) | CASCADE جزئیات |
| customers 1—0..1 users (حساب پنل مشتری) | UNIQUE nullable |
| leads 1—0..1 customers (تبدیل) | converted_customer_id |
| orders 1—N order_items / status_histories / payments / quotations | N:1 به contracts |
| contracts 1—N contract_items / payments / installments / projects | project.contract_id |
| orders 0..1—1 referral_attributions (در لحظه ثبت سفارش) | attribution_id |
| referral_codes 1—N referral_visits 1—0..N referral_attributions | زنجیره ردیابی |
| marketer_profiles self — parent_user_id → درخت + closure table | network_paths |
| commission_rules 1—N levels / tiers / calculations | versioning |
| payments 1—N commission_calculations (با UNIQUE ضدتکرار) | محاسبه فقط برای confirmed |
| wallets 1—N wallet_transactions 1—0..1 payout → withdrawal | زنجیره تسویه |
| projects 1—N tasks 1—N task_comments / attachments | polymorphic پیوست |

## ۵. ایندکس‌ها و یکتایی‌های حیاتی

| جدول | ایندکس/یکتا | هدف |
|---|---|---|
| users | UNIQUE mobile | هویت یکتا، جلوگیری تکرار |
| customers | UNIQUE mobile؛ (owner_user_id)؛ (referrer_user_id) | ضدتکرار + اسکوپ کارشناس |
| orders | (status, created_at)؛ (marketer_user_id)؛ code UNIQUE | داشبورد + گزارش بازاریاب |
| product_prices | UNIQUE فعال (product_id, plan_id, is_active=1) با منطق سرویس | یک تعرفه فعال |
| referral_attributions | جزئی فعال per customer | جلوگیری از انتساب دوگانه |
| commission_calculations | UNIQUE(payment_id, beneficiary, level, rule_id)؛ (beneficiary, status) | ضدتکرار + گزارش |
| wallet_transactions | UNIQUE uuid؛ (wallet_id, created_at) | صحت ledger |
| payouts | UNIQUE withdrawal_request_id | جلوگیری پرداخت تکراری |
| tickets | (status, sla_resolve_due) | هشدار SLA |
| audit_logs | (module, action, created_at) | جست‌وجوی ممیزی |

## ۶. تصمیم‌های تجمیع (جلوگیری از چند منبع حقیقت)

| در سند اصلی | در این طراحی | دلیل |
|---|---|---|
| `mlm_commission_rules` + `mlm_commission_levels` + `commission_rules` | `commission_rules` + `commission_levels` + `commission_tiers` | یک منبع حقیقت برای قواعد با فیلد `model` |
| `marketer_networks` | `marketer_profiles.parent_user_id` + `marketer_network_paths` | درخت با closure table؛ بدون جدول تکراری |
| `task_attachments` + فایل‌های پراکنده | `attachments` polymorphic | یک مکانیزم پیوست امن |
| `commission_transactions` + `commission_calculations` | `commission_calculations` (تک جدول با status) | وضعیت‌ها در همان رکورد معنادارند |
| `lead_statuses` hardcoded | جدول قابل تنظیم + seed پیش‌فرض | قیف قابل ویرایش طبق سند |

## ۷. ملاحظات عملکرد

- همه فهرست‌ها pagination اجباری (۲۵ ردیف).
- درخت شبکه: پرس‌وجو با closure table (عمق نامحدود، سریع)؛ نمایش درخت UI با lazy-load سطح به سطح.
- گزارش‌های تجمیعی: کوئری group-by روی ایندکس‌ها؛ خروجی سنگین با Job و صف.
- بدون FULLTEXT (سازگاری SQLite/MySQL)؛ جست‌وجو با LIKE + ایندکس prefix در نسخه اول.

---

**نتیجه:** طراحی دیتابیس کامل شد؛ اجرای Migrationها از فاز ۱ به ترتیب دامنه‌ها انجام می‌شود.

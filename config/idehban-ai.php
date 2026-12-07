<?php

/**
 * پیکربندی مرکزی ماژول هوش مصنوعی ایده‌بان الماس
 * ------------------------------------------------------------------
 * - هیچ دامنه یا مسیر نصبی در این فایل hardcode نشده است؛ همه URLها
 *   از APP_URL + مسیرهای زیر و با URL Generator لاراول ساخته می‌شوند.
 * - کلیدهای API در این فایل نیستند؛ کلید Provider رمزنگاری‌شده در جدول
 *   ai_providers نگه‌داری می‌شود (OPENAI_API_KEY فقط برای مقداردهی اولیه).
 */
return [

    // کلید اصلی — false یعنی هیچ route، منو یا ویجتی از ماژول AI ثبت نمی‌شود
    'enabled'           => (bool) env('AI_ENABLED', true),
    'connector_enabled' => (bool) env('AI_CONNECTOR_ENABLED', true),   // OAuth + اتصال ChatGPT
    'mcp_enabled'       => (bool) env('AI_MCP_ENABLED', true),
    'chatbot_enabled'   => (bool) env('AI_CHATBOT_ENABLED', true),     // کلید سرور؛ فعال‌سازی نهایی از پنل
    'assistant_enabled' => (bool) env('AI_ASSISTANT_ENABLED', true),   // دستیار مدیریتی داخل پنل

    'provider'      => env('AI_PROVIDER', 'openai'),
    'default_model' => env('AI_DEFAULT_MODEL'),          // خالی = مدل پیش‌فرض تعریف‌شده در پنل

    // مسیرها (نسبت به ریشه نصب برنامه؛ بدون اسلش ابتدایی)
    'api_prefix' => trim((string) env('AI_API_PREFIX', 'ai'), '/'),
    'mcp_path'   => trim((string) env('AI_MCP_PATH', 'mcp'), '/'),
    'oauth_prefix' => trim((string) env('AI_OAUTH_PREFIX', 'oauth'), '/'),

    'request_timeout' => (int) env('AI_REQUEST_TIMEOUT', 45),   // ثانیه — فراخوانی Provider
    'connect_timeout' => (int) env('AI_CONNECT_TIMEOUT', 10),
    'max_retries'     => (int) env('AI_MAX_RETRIES', 1),

    // محدودیت نرخ پیش‌فرض (در هر دقیقه)
    'rate_limit' => [
        'mcp'       => (int) env('AI_RATE_LIMIT', 60),       // پیش‌فرض هر اتصال؛ قابل تغییر در پنل
        'oauth'     => (int) env('AI_OAUTH_RATE_LIMIT', 20),
        'chatbot'   => (int) env('AI_CHATBOT_RATE_LIMIT', 12),
        'assistant' => (int) env('AI_ASSISTANT_RATE_LIMIT', 20),
    ],

    'oauth' => [
        'access_token_ttl'  => (int) env('AI_OAUTH_ACCESS_TTL', 3600),        // ثانیه
        'refresh_token_ttl' => (int) env('AI_OAUTH_REFRESH_TTL', 60 * 60 * 24 * 30),
        'code_ttl'          => 600,
        // ثبت پویای کلاینت (DCR) — ChatGPT از آن برای اتصال خودکار استفاده می‌کند
        'dynamic_registration' => (bool) env('AI_OAUTH_DCR', true),
        // اتصال‌های ثبت‌شده با DCR تا تأیید مدیر «در انتظار» می‌مانند
        'dcr_requires_approval' => (bool) env('AI_OAUTH_DCR_REQUIRES_APPROVAL', true),
        'scopes' => [
            'mcp'            => 'دسترسی به ابزارهای مجاز ایده‌بان الماس',
            'offline_access' => 'حفظ اتصال (Refresh Token)',
        ],
    ],

    // Originهای مجاز برای درخواست‌های مرورگری به MCP (به‌جز APP_URL)
    'allowed_origins' => array_filter(explode(',', (string) env('AI_MCP_ALLOWED_ORIGINS', ''))),

    // نگهداری داده (روز) — پاک‌سازی با فرمان ai:prune
    'retention' => [
        'tool_executions'   => (int) env('AI_RETENTION_TOOL_EXECUTIONS', 90),
        'chatbot_sessions'  => (int) env('AI_RETENTION_CHATBOT', 180),
        'assistant_conversations' => (int) env('AI_RETENTION_ASSISTANT', 365),
        'usage_logs'        => (int) env('AI_RETENTION_USAGE', 730),
    ],

    'knowledge' => [
        'disk'          => 'local',
        'directory'     => 'ai-knowledge',
        'max_upload_kb' => (int) env('AI_KNOWLEDGE_MAX_KB', 10240),
        'chunk_size'    => 900,     // کاراکتر
        'chunk_overlap' => 150,
        'top_k'         => 5,
        'min_score'     => 0.25,    // آستانه شباهت کسینوسی
    ],

    'chatbot' => [
        'max_message_length' => 1500,
        'history_messages'   => 10,   // تعداد پیام‌های اخیر ارسالی به مدل
    ],

    'assistant' => [
        'max_tool_rounds' => 4,
    ],
];

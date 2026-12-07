<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول هوش مصنوعی — اتصال‌ها (OAuth 2.1)، توکن‌ها، ابزارهای MCP، اجرای ابزار و تأیید عملیات حساس
 * توکن‌ها و Secretها فقط به‌صورت SHA-256 ذخیره می‌شوند (هرگز متن آشکار).
 */
return new class extends Migration
{
    public function up(): void
    {
        // اجرای مجدد امن: اگر اجرای قبلی (مثلاً روی MySQL) نیمه‌کاره مانده باشد، جدول‌های موجود دوباره ساخته نمی‌شوند

        Schema::hasTable('ai_connections') || Schema::create('ai_connections', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('description', 500)->nullable();
            $table->string('client_id', 100)->unique();
            $table->char('client_secret_hash', 64)->nullable();     // null = کلاینت عمومی (PKCE)
            $table->string('registration_type', 20)->default('manual'); // manual|dynamic
            $table->json('redirect_uris');
            $table->json('client_metadata')->nullable();
            $table->string('status', 20)->default('active');         // active|pending|disabled
            $table->string('access_level', 20)->default('read');     // read|read_write
            $table->json('allowed_tools')->nullable();               // null = همه ابزارهای مجاز سطح دسترسی
            $table->unsignedInteger('rate_limit_per_minute')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('registered_resource', 500)->nullable(); // آدرس MCP هنگام ایجاد — برای تشخیص تغییر دامنه
            $table->foreignId('allowed_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('secret_rotated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::hasTable('ai_oauth_codes') || Schema::create('ai_oauth_codes', function (Blueprint $table) {
            $table->id();
            $table->char('code_hash', 64)->unique();
            $table->foreignId('connection_id')->constrained('ai_connections')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('redirect_uri');
            $table->string('code_challenge', 128);
            $table->string('code_challenge_method', 10)->default('S256');
            $table->json('scopes');
            $table->string('resource', 500);
            $table->dateTime('expires_at'); // dateTime: در MariaDB 10.4 ستون timestamp اجباری، ON UPDATE CURRENT_TIMESTAMP ضمنی می‌گیرد
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::hasTable('ai_tokens') || Schema::create('ai_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('connection_id')->constrained('ai_connections')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 10);                              // access|refresh
            $table->char('token_hash', 64)->unique();
            $table->json('scopes');
            $table->string('resource', 500);
            $table->foreignId('parent_id')->nullable()->constrained('ai_tokens')->nullOnDelete();
            $table->dateTime('expires_at'); // dateTime: در MariaDB 10.4 ستون timestamp اجباری، ON UPDATE CURRENT_TIMESTAMP ضمنی می‌گیرد
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['connection_id', 'type', 'revoked_at']);
        });

        Schema::hasTable('ai_tools') || Schema::create('ai_tools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('requires_approval')->nullable();        // null = پیش‌فرض تعریف ابزار
            $table->text('description_override')->nullable();
            $table->string('version', 20)->nullable();
            $table->timestamp('last_executed_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::hasTable('ai_approval_requests') || Schema::create('ai_approval_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('tool_name', 80)->index();
            $table->json('arguments');
            $table->char('arguments_hash', 64)->index();
            $table->text('summary');
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('connection_id')->nullable()->constrained('ai_connections')->nullOnDelete();
            $table->string('channel', 20);
            $table->string('status', 20)->default('pending');        // pending|executed|rejected|failed|expired
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->json('result')->nullable();
            $table->string('error_message', 500)->nullable();
            $table->dateTime('expires_at'); // dateTime: در MariaDB 10.4 ستون timestamp اجباری، ON UPDATE CURRENT_TIMESTAMP ضمنی می‌گیرد
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::hasTable('ai_tool_executions') || Schema::create('ai_tool_executions', function (Blueprint $table) {
            $table->id();
            $table->string('tool_name', 80)->index();
            $table->string('tool_version', 20)->nullable();
            $table->string('channel', 20);                           // mcp|assistant|panel_test|approval
            $table->foreignId('connection_id')->nullable()->constrained('ai_connections')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30);                            // success|error|denied|validation_error|pending_approval
            $table->json('arguments')->nullable();                   // پاک‌سازی‌شده
            $table->string('result_summary', 500)->nullable();
            $table->string('error_code', 50)->nullable();
            $table->string('error_message', 500)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('trace_id', 40)->index();
            $table->foreignId('approval_request_id')->nullable()->constrained('ai_approval_requests')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_tool_executions');
        Schema::dropIfExists('ai_approval_requests');
        Schema::dropIfExists('ai_tools');
        Schema::dropIfExists('ai_tokens');
        Schema::dropIfExists('ai_oauth_codes');
        Schema::dropIfExists('ai_connections');
    }
};

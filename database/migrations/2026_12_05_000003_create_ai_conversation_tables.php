<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * مکالمات — دستیار مدیریتی و چت‌بات مشتریان در جداول کاملاً جدا نگه‌داری می‌شوند.
 */
return new class extends Migration
{
    public function up(): void
    {
        // اجرای مجدد امن: اگر اجرای قبلی (مثلاً روی MySQL) نیمه‌کاره مانده باشد، جدول‌های موجود دوباره ساخته نمی‌شوند

        // دستیار مدیریتی (داخل پنل)
        Schema::hasTable('ai_conversations') || Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 200)->nullable();
            $table->string('status', 20)->default('active');         // active|archived
            $table->string('model_name', 150)->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::hasTable('ai_messages') || Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('role', 20);                              // user|assistant|tool
            $table->longText('content')->nullable();
            $table->json('tool_calls')->nullable();
            $table->string('tool_call_id', 100)->nullable();
            $table->string('tool_name', 80)->nullable();
            $table->string('tool_status', 30)->nullable();
            $table->string('error_code', 50)->nullable();
            $table->timestamps();
        });

        // چت‌بات مشتریان (سایت عمومی)
        Schema::hasTable('ai_chatbot_sessions') || Schema::create('ai_chatbot_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->char('ip_hash', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('status', 20)->default('active');         // active|handed_off|closed|archived
            $table->timestamp('handoff_requested_at')->nullable();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->unsignedInteger('message_count')->default(0);
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::hasTable('ai_chatbot_messages') || Schema::create('ai_chatbot_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('ai_chatbot_sessions')->cascadeOnDelete();
            $table->string('role', 20);                              // user|assistant|system
            $table->text('content');
            $table->json('sources')->nullable();
            $table->boolean('flagged')->default(false);              // تلاش احتمالی Prompt Injection
            $table->string('error_code', 50)->nullable();
            $table->timestamps();
        });

        // فیلدهای تکمیلی سرنخ‌های چت‌بات — جدول leads دست‌نخورده می‌ماند
        Schema::hasTable('ai_chatbot_leads') || Schema::create('ai_chatbot_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->nullable()->constrained('ai_chatbot_sessions')->nullOnDelete();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->string('kind', 20);                              // sales|consultation|demo|support|handoff
            $table->string('business_name', 150)->nullable();
            $table->string('need_type', 150)->nullable();
            $table->foreignId('interested_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('preferred_contact_time', 100)->nullable();
            $table->string('priority', 20)->default('medium');
            $table->dateTime('consent_at'); // dateTime: در MariaDB 10.4 ستون timestamp اجباری، ON UPDATE CURRENT_TIMESTAMP ضمنی می‌گیرد
            $table->string('consent_text', 1000);
            $table->text('summary')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chatbot_leads');
        Schema::dropIfExists('ai_chatbot_messages');
        Schema::dropIfExists('ai_chatbot_sessions');
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
    }
};

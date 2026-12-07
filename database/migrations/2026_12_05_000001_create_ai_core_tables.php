<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول هوش مصنوعی — هسته: Provider، مدل، نرخ، مصرف و تنظیمات
 * (فاز ۱ — همه جداول با پیشوند ai_ و مستقل از جداول قبلی)
 */
return new class extends Migration
{
    public function up(): void
    {
        // اجرای مجدد امن: اگر اجرای قبلی (مثلاً روی MySQL) نیمه‌کاره مانده باشد، جدول‌های موجود دوباره ساخته نمی‌شوند

        Schema::hasTable('ai_providers') || Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('driver', 30)->default('openai');        // نوع پیاده‌سازی
            $table->string('base_url', 255)->nullable();             // خالی = آدرس رسمی Provider
            $table->text('api_key')->nullable();                     // رمزنگاری‌شده (cast encrypted)
            $table->string('organization', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->json('settings')->nullable();                    // سقف مصرف، واحد پول و …
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status', 20)->nullable();
            $table->string('last_test_message', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::hasTable('ai_models') || Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('ai_providers')->cascadeOnDelete();
            $table->string('model_id', 150);                         // شناسه دقیق از API Provider
            $table->string('owned_by', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
            $table->unique(['provider_id', 'model_id']);
        });

        Schema::hasTable('ai_model_rates') || Schema::create('ai_model_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_id')->constrained('ai_models')->cascadeOnDelete();
            $table->decimal('input_per_million', 14, 6);             // هزینه هر یک میلیون توکن ورودی
            $table->decimal('output_per_million', 14, 6);
            $table->string('currency', 8)->default('USD');
            $table->date('effective_from');
            $table->string('source_note', 255)->nullable();          // منبع نرخ (صفحه رسمی قیمت‌گذاری)
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['model_id', 'effective_from']);
        });

        Schema::hasTable('ai_usage_logs') || Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->nullable()->constrained('ai_providers')->nullOnDelete();
            $table->foreignId('model_id')->nullable()->constrained('ai_models')->nullOnDelete();
            $table->string('model_name', 150)->nullable();
            $table->string('purpose', 30);                           // chatbot|assistant|analysis|embedding|test
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('chatbot_session_id')->nullable()->index();
            $table->unsignedBigInteger('conversation_id')->nullable()->index();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->decimal('estimated_cost', 16, 8)->nullable();    // برآورد بر اساس نرخ ثبت‌شده — نه هزینه قطعی
            $table->string('currency', 8)->nullable();
            $table->foreignId('rate_id')->nullable()->constrained('ai_model_rates')->nullOnDelete();
            $table->string('status', 20)->default('success');
            $table->string('error_code', 50)->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->string('trace_id', 40)->nullable()->index();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['purpose', 'created_at']);
        });

        Schema::hasTable('ai_settings') || Schema::create('ai_settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_settings');
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('ai_model_rates');
        Schema::dropIfExists('ai_models');
        Schema::dropIfExists('ai_providers');
    }
};

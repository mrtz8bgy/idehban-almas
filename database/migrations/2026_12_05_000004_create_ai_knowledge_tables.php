<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * پایگاه دانش و RAG — بردارها در همین دیتابیس (float32 فشرده) ذخیره می‌شوند؛
 * مناسب MariaDB 10.4 / MySQL / SQLite بدون نیاز به Vector DB خارجی.
 */
return new class extends Migration
{
    public function up(): void
    {
        // اجرای مجدد امن: اگر اجرای قبلی (مثلاً روی MySQL) نیمه‌کاره مانده باشد، جدول‌های موجود دوباره ساخته نمی‌شوند

        Schema::hasTable('ai_knowledge_categories') || Schema::create('ai_knowledge_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->string('description', 500)->nullable();
            $table->string('visibility', 20)->default('public');     // public|internal
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::hasTable('ai_knowledge_documents') || Schema::create('ai_knowledge_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('ai_knowledge_categories')->nullOnDelete();
            $table->string('title', 255);
            $table->string('type', 10);                              // text|faq|pdf|docx|txt
            $table->string('visibility', 20)->default('public');     // public = قابل استفاده در چت‌بات مشتریان
            $table->string('source_path', 500)->nullable();
            $table->string('original_name', 255)->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->text('question')->nullable();                    // برای نوع faq
            $table->longText('content')->nullable();                 // متن ورودی یا استخراج‌شده
            $table->string('status', 20)->default('pending');        // pending|processing|ready|failed
            $table->string('error_message', 1000)->nullable();
            $table->unsignedInteger('chunk_count')->default(0);
            $table->string('embedding_model', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_active', 'visibility', 'status']);
        });

        Schema::hasTable('ai_knowledge_chunks') || Schema::create('ai_knowledge_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('ai_knowledge_documents')->cascadeOnDelete();
            $table->unsignedInteger('chunk_index');
            $table->text('content');
            $table->longText('embedding')->nullable();               // base64(float32[])
            $table->unsignedSmallInteger('embedding_dim')->nullable();
            $table->unsignedInteger('token_estimate')->default(0);
            $table->timestamps();
            $table->index(['document_id', 'chunk_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_knowledge_chunks');
        Schema::dropIfExists('ai_knowledge_documents');
        Schema::dropIfExists('ai_knowledge_categories');
    }
};

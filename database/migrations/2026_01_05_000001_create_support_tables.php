<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * فاز ۵ — پنل مشتری و پشتیبانی:
 * دسته‌بندی تیکت، قواعد SLA، تیکت (۸ وضعیت)، پیام‌ها، تاریخچه وضعیت، تخصیص‌ها،
 * نیازمندی مشتری (گردش تأیید) و تاریخچه آن — طبق docs/03 و docs/05
 */
return new class extends Migration
{
    public function up(): void
    {
        /* ---------- دسته‌بندی تیکت ---------- */
        // نکته: sla_rule_id بدون قید FK تعریف شده تا وابستگی دوری با sla_rules.category_id حل شود
        Schema::create('ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->string('title', 80);
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('default_priority', 20)->default('medium');
            $table->unsignedBigInteger('sla_rule_id')->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        /* ---------- قواعد SLA ---------- */
        Schema::create('sla_rules', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->foreignId('category_id')->nullable()->constrained('ticket_categories')->nullOnDelete();
            $table->string('priority', 20)->nullable(); // null = هر اولویت
            $table->unsignedInteger('first_response_minutes');
            $table->unsignedInteger('resolve_minutes');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        /* ---------- تیکت ---------- */
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // TT-YYMM-NNNN
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->foreignId('opener_id')->constrained('users')->restrictOnDelete(); // بازکننده تیکت
            $table->string('channel', 20)->default('panel'); // panel|admin|site
            $table->foreignId('category_id')->constrained('ticket_categories')->restrictOnDelete();
            $table->string('priority', 20)->default('medium'); // low|medium|high|critical
            $table->string('status', 30)->default('new'); // new|pending_review|assigned|in_progress|waiting_customer|waiting_tech|resolved|closed
            $table->string('subject', 150);
            $table->text('body');
            $table->timestamp('sla_first_response_due')->nullable()->index();
            $table->timestamp('sla_resolve_due')->nullable()->index();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('sla_warned_at')->nullable();      // هشدار ۷۵٪
            $table->timestamp('sla_response_breached_at')->nullable(); // نقض زمان پاسخ اول
            $table->timestamp('sla_resolve_breached_at')->nullable();  // نقض زمان حل
            $table->unsignedTinyInteger('satisfaction_rating')->nullable(); // ۱..۵
            $table->string('satisfaction_note', 300)->nullable();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status']);
            $table->index(['assignee_id', 'status']);
        });

        /* ---------- پیام‌های تیکت ---------- */
        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->restrictOnDelete();
            $table->string('sender_role', 20); // customer|staff
            $table->text('body');
            $table->boolean('is_private')->default(false); // یادداشت خصوصی کارشناس
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->timestamp('created_at');
        });

        /* ---------- تاریخچه وضعیت تیکت ---------- */
        Schema::create('ticket_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 300)->nullable();
            $table->timestamp('created_at');
        });

        /* ---------- تخصیص‌های تیکت ---------- */
        Schema::create('ticket_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('assignee_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 300)->nullable();
            $table->timestamp('created_at');
        });

        /* ---------- نیازمندی مشتری ---------- */
        Schema::create('requirements', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // REQ-YYMM-NNNN
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->unsignedBigInteger('project_id')->nullable()->index(); // FK در فاز ۶
            $table->string('title', 150);
            $table->text('description');
            $table->string('priority', 20)->default('medium');
            $table->date('expected_at')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('estimate_hours', 8, 2)->nullable();
            $table->bigInteger('estimate_amount')->nullable(); // ریال
            $table->string('status', 30)->default('submitted'); // submitted|reviewing|analyzed|estimated|customer_approved|assigned|in_progress|testing|delivered|rejected
            $table->string('rejection_reason', 300)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['status']);
            $table->index(['customer_id', 'status']);
        });

        /* ---------- تاریخچه نیازمندی ---------- */
        Schema::create('requirement_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requirement_id')->constrained('requirements')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 300)->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requirement_histories');
        Schema::dropIfExists('requirements');
        Schema::dropIfExists('ticket_assignments');
        Schema::dropIfExists('ticket_status_histories');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('sla_rules');
        Schema::dropIfExists('ticket_categories');
    }
};

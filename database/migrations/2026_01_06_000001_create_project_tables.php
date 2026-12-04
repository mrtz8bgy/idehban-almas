<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * فاز ۶ — پروژه‌ها و عملیات داخلی:
 * پروژه (از قرارداد یا مستقل)، اعضا، وظایف با پیشرفت وزنی و کامنت/گزارش کار
 * طبق docs/03 (گروه J) و docs/05 §۸
 * نکته: project_costs طبق ERD در گروه «مالی عمومی» است و در فاز ۷ ساخته می‌شود.
 */
return new class extends Migration
{
    public function up(): void
    {
        /* ---------- پروژه ---------- */
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // PRJ-YYMM-NNNN
            $table->string('title', 150);
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained('contracts')->nullOnDelete();
            $table->foreignId('manager_id')->constrained('users')->restrictOnDelete(); // مدیر فنی پروژه
            $table->date('start_date');
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('planning'); // planning|in_progress|qa|delivered|closed|suspended
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->string('priority', 20)->default('medium');
            $table->text('description')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('customer_approved_at')->nullable(); // تأیید تحویل مشتری از پنل (فاز ۶)
            $table->timestamps();
            $table->index(['status']);
            $table->index(['customer_id', 'status']);
        });

        /* ---------- اعضای پروژه ---------- */
        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('role_in_project', 80)->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'user_id']);
        });

        /* ---------- وظایف ---------- */
        // estimate_hours برای وزن پیشرفت وزنی به ERD اضافه شد (وزن: تخمین ساعت — docs/05 §۸)
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->foreignId('requirement_id')->nullable()->constrained('requirements')->nullOnDelete();
            $table->foreignId('parent_task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('creator_id')->constrained('users')->restrictOnDelete();
            $table->string('priority', 20)->default('medium');
            $table->string('status', 20)->default('todo'); // todo|in_progress|review|blocked|done
            $table->date('due_date')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->decimal('estimate_hours', 8, 2)->nullable();
            $table->string('blocked_reason', 300)->nullable();
            $table->boolean('needs_approval')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['project_id', 'status']);
            $table->index(['assignee_id', 'status']);
        });

        /* ---------- کامنت/گزارش کار وظیفه ---------- */
        Schema::create('task_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_comments');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('projects');
    }
};

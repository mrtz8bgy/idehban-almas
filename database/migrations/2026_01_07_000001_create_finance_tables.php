<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| فاز ۷ — جداول مالی عمومی (سند ۰۳ — دامنه H)
| financial_categories / financial_transactions / project_costs
| اصل: رکوردهای مالی append-only هستند؛ حذف ندارند؛ اصلاح فقط با سند معکوس در منبع.
| financial_transactions از منابع اصلی (payment | project_cost | payout) تولید می‌شود
| تا چند منبع حقیقت ایجاد نشود؛ UNIQUE(ref_type, ref_id) ضدتولید تکراری است
| (رکورد دستی ref_type null — چند NULL در یونیکindex مجاز است).
*/
return new class extends Migration
{
    public function up(): void
    {
        /* ---------- دسته‌های مالی درختی ---------- */
        Schema::create('financial_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('financial_categories')->nullOnDelete();
            $table->string('title', 120);
            $table->string('type', 10)->default('expense'); // income|expense
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['type', 'is_active']);
        });

        /* ---------- دفتر کل تجمیعی ---------- */
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // income|expense
            $table->foreignId('category_id')->nullable()->constrained('financial_categories')->nullOnDelete();
            $table->unsignedBigInteger('amount'); // ریال
            $table->timestamp('occurred_at');
            $table->string('ref_type', 40)->nullable(); // payment|project_cost|payout|null=دستی
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('title');
            $table->string('description', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['ref_type', 'ref_id']); // ضدتکرار تراکنش خودکار
            $table->index(['type', 'occurred_at']);
            $table->index('category_id');
        });

        /* ---------- هزینه پروژه/قرارداد (مستقیم|عمومی) ---------- */
        Schema::create('project_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->constrained('financial_categories')->restrictOnDelete();
            $table->string('title');
            $table->unsignedBigInteger('amount'); // ریال
            $table->date('spent_at');
            $table->string('cost_type', 10)->default('direct'); // direct|overhead
            $table->boolean('billable_to_customer')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'cost_type']);
            $table->index(['contract_id']);
            $table->index(['cost_type', 'approved_by']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_costs');
        Schema::dropIfExists('financial_transactions');
        Schema::dropIfExists('financial_categories');
    }
};

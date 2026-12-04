<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /* ---------- پروفایل بازاریاب (کد معرف + ساختار درختی) ---------- */
        Schema::create('marketers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_marketer_id')->nullable()->constrained('marketers')->nullOnDelete();
            $table->string('code', 20)->unique(); // کد معرف — لینک/QR
            $table->string('status')->default('pending'); // pending|approved|suspended
            $table->text('bank_info')->nullable(); // شبا/حساب برای تسویه
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            $table->index(['parent_marketer_id', 'status']);
        });

        /* ---------- بازدیدهای لینک معرف ---------- */
        Schema::create('referral_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketer_id')->nullable()->constrained('marketers')->nullOnDelete();
            $table->string('code', 30)->index(); // کد خام دریافت‌شده
            $table->string('ip_hash', 64)->nullable(); // هش IP — بدون ذخیره IP خام
            $table->string('user_agent', 300)->nullable();
            $table->timestamp('visited_at');
        });

        /* ---------- انتساب سفارش به بازاریاب — کد خام فاز ۳ اینجا مالک‌دار می‌شود ---------- */
        Schema::create('attributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('marketer_id')->nullable()->constrained('marketers')->nullOnDelete();
            $table->string('code', 30)->nullable(); // کد خام منبع
            $table->string('source')->default('link'); // link|qr|manual
            $table->string('status')->default('attributed'); // attributed|confirmed|void
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['marketer_id', 'status']);
        });

        /* ---------- قواعد پورسانت نسخه‌دار و تاریخ‌دار ---------- */
        Schema::create('commission_rules', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedTinyInteger('level'); // 0 = فروش مستقیم؛ 1..N چندسطحی
            $table->decimal('rate', 6, 2); // درصد
            $table->timestamp('valid_from');
            $table->timestamp('valid_to')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->string('note', 300)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['level', 'is_active']);
        });

        /* ---------- محاسبات پورسانت — تنها از پرداخت تأییدشده واقعی ---------- */
        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // CM-YYMM-NNNN
            $table->foreignId('marketer_id')->constrained('marketers')->restrictOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('rule_id')->constrained('commission_rules')->restrictOnDelete();
            $table->unsignedTinyInteger('level'); // Snapshot سطح
            $table->decimal('rate', 6, 2);        // Snapshot نرخ
            $table->unsignedBigInteger('base_amount'); // مبنای محاسبه (پرداخت تأییدشده — ریال)
            $table->unsignedBigInteger('amount');      // مبلغ پورسانت (ریال)
            $table->string('status')->default('pending')->index(); // pending|approved|payable|paid|returned
            $table->timestamp('hold_until')->nullable(); // پایان دوره نگه‌داشت
            $table->timestamp('payable_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 300)->nullable(); // دلیل/توضیح (منبع محاسبه یا برگشت)
            $table->timestamps();
            $table->unique(['payment_id', 'level']); // جلوگیری از محاسبه تکراری
            $table->index(['marketer_id', 'status']);
        });

        /* ---------- کیف پول دفتری ---------- */
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('balance')->default(0); // بازخوانی سریع؛ دفتر مرجع است
            $table->string('status')->default('active'); // active|frozen
            $table->timestamps();
        });

        /* ---------- دفتر تراکنش — تاریخچه تغییرناپذیر؛ اصلاح فقط با reversal/adjustment ---------- */
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // WT-YYMM-NNNN
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->string('type'); // commission_credit|withdrawal_hold|reversal|adjustment
            $table->string('direction'); // credit|debit
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('balance_after'); // Snapshot مانده پس از تراکنش
            $table->string('reference_type', 60)->nullable(); // Commission|WithdrawalRequest|Manual
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description', 300)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['wallet_id', 'created_at']);
        });

        /* ---------- درخواست برداشت — ۶ وضعیت؛ تسویه دستی مدیر مالی در v1 ---------- */
        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // WD-YYMM-NNNN
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('status')->default('pending')->index(); // pending|approved|processing|paid|rejected|canceled
            $table->string('bank_info', 300)->nullable(); // شبا/حساب زمان درخواست
            $table->string('bank_reference', 100)->nullable(); // شماره پیگیری واریز
            $table->string('reason', 300)->nullable(); // دلیل رد
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawal_requests');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('commissions');
        Schema::dropIfExists('commission_rules');
        Schema::dropIfExists('attributions');
        Schema::dropIfExists('referral_visits');
        Schema::dropIfExists('marketers');
    }
};

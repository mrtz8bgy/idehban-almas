<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('marketer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('attribution_id')->nullable(); // FK در فاز ۴
            $table->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $table->string('source')->default('site'); // site | admin | crm
            $table->string('ref_code', 30)->nullable()->index(); // کد معرف خام — فاز ۴ به attribution تبدیل می‌شود
            $table->string('status')->default('under_review')->index();
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('final_amount')->default(0);
            $table->text('note')->nullable();
            $table->string('lost_reason')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'status']);
            $table->index(['marketer_user_id', 'status']);
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 300)->nullable();
            $table->timestamps();
            $table->index(['order_id', 'created_at']);
        });

        // اقلام سفارش — Snapshot قیمت و نام زمان ثبت؛ تغییر تعرفه هرگز سفارش قبلی را تغییر نمی‌دهد
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name'); // snapshot
            $table->foreignId('plan_id')->nullable();
            $table->string('plan_title')->nullable(); // snapshot
            $table->unsignedBigInteger('unit_price'); // snapshot ریال
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('line_total');
            $table->string('description', 300)->nullable();
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version')->default(1);
            $table->timestamp('issued_at');
            $table->timestamp('valid_until')->nullable();
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('total');
            $table->string('status')->default('draft'); // draft|sent|accepted|rejected|expired
            $table->string('note', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['order_id', 'version']);
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->unsignedBigInteger('total_amount');
            $table->text('payment_terms')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status')->default('draft'); // draft|awaiting_signature|active|completed|terminated
            $table->timestamp('signed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('contract_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('amount');
            $table->unsignedSmallInteger('sort')->default(0);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('installment_id')->nullable();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('method')->default('bank_transfer'); // cash|bank_transfer|online|cheque
            $table->timestamp('paid_at');
            $table->string('status')->default('pending'); // pending|confirmed|rejected
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'paid_at']);
            $table->index(['order_id', 'status']);
        });

        Schema::create('payment_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->date('due_date');
            $table->unsignedBigInteger('amount');
            $table->string('status')->default('unpaid'); // unpaid|paid|overdue|canceled
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->timestamps();
            $table->unique(['contract_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_installments');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('contract_items');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('orders');
    }
};

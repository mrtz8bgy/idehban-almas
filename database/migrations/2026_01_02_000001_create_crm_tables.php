<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /* ---------------- پرونده مشتری ---------------- */
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('type')->default('individual'); // individual | legal
            $table->string('display_name');
            $table->string('national_id', 20)->nullable();
            $table->string('economic_code', 30)->nullable();
            $table->string('registration_number', 30)->nullable();
            $table->string('mobile', 15)->unique();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('business_field')->nullable();
            $table->string('city')->nullable();
            $table->text('address')->nullable();
            $table->json('socials')->nullable();
            $table->string('acquisition_source')->nullable();
            $table->foreignId('referrer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_lead_id')->nullable();
            $table->string('status')->default('active')->index();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['owner_user_id', 'status']);
        });

        Schema::create('customer_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->string('position')->nullable();
            $table->string('mobile', 15)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('customer_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->boolean('is_private')->default(false);
            $table->timestamps();
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('customer_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('type'); // call | meeting | sms | email | note
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('outcome')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('next_follow_up_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'next_follow_up_at']);
            $table->index(['customer_id', 'occurred_at']);
        });

        /* ---------------- سرنخ و قیف فروش ---------------- */
        Schema::create('lead_sources', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('lead_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug', 50)->unique();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_won')->default(false);
            $table->boolean('is_lost')->default(false);
            $table->string('color', 20)->default('gld');
            $table->timestamps();
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('full_name');
            $table->string('mobile', 15)->index();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('source_id')->nullable()->constrained('lead_sources')->nullOnDelete();
            $table->foreignId('status_id')->constrained('lead_statuses')->restrictOnDelete();
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('marketer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('campaign_id')->nullable();
            $table->unsignedBigInteger('expected_product_id')->nullable();
            $table->unsignedBigInteger('expected_amount')->nullable();
            $table->unsignedTinyInteger('probability')->nullable();
            $table->string('loss_reason')->nullable();
            $table->timestamp('follow_up_at')->nullable()->index();
            $table->timestamp('converted_at')->nullable();
            $table->foreignId('converted_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['owner_user_id', 'status_id']);
        });

        Schema::create('lead_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('from_status_id')->nullable()->constrained('lead_statuses')->nullOnDelete();
            $table->foreignId('to_status_id')->nullable()->constrained('lead_statuses')->nullOnDelete();
            $table->text('body')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['lead_id', 'occurred_at']);
        });

        /* ---------------- یادآورها ---------------- */
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body')->nullable();
            $table->nullableMorphs('remindable');
            $table->timestamp('due_at')->index();
            $table->string('status')->default('pending'); // pending | done | canceled
            $table->timestamp('done_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
        Schema::dropIfExists('lead_histories');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('lead_statuses');
        Schema::dropIfExists('lead_sources');
        Schema::dropIfExists('customer_activities');
        Schema::dropIfExists('customer_notes');
        Schema::dropIfExists('customer_contacts');
        Schema::dropIfExists('customers');
    }
};

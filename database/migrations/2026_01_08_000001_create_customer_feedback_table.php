<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| فاز ۸ — نظرسنجی رضایت مشتری (سند ۰۳ دامنه K — customer_feedback)
| گام ۷ سناریوی یکپارچگی سند ۰۵ §۱۰: «پروژه از قرارداد ایجاد؛ تحویل؛ نظرسنجی رضایت».
| هر پروژه حداکثر یک نظرسنجی (UNIQUE project_id) — فقط توسط مشتریِ صاحب پروژه از پورتال.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating'); // ۱ تا ۵
            $table->string('comment', 500)->nullable();
            $table->timestamps();

            $table->unique('project_id');
            $table->index(['customer_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_feedback');
    }
};

<?php

/*
|--------------------------------------------------------------------------
| اسلایدر صفحه اصلی سایت — قابل مدیریت از پنل ادمین
| افزودن/ویرایش/حذف/ترتیب/فعال‌سازی اسلایدها توسط مدیر (system.slider.*)
|--------------------------------------------------------------------------
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_slides', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120)->nullable()->comment('عنوان/برچسب اسلاید (alt تصویر و فهرست پنل)');
            $table->string('image_path', 300)->comment('مسیر تصویر اسلاید');
            $table->unsignedInteger('sort')->default(0)->comment('ترتیب نمایش — کوچک‌تر جلوتر');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_slides');
    }
};

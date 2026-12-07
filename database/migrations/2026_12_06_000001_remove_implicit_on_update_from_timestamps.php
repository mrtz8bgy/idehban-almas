<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * اصلاح ناسازگاری MariaDB 10.4 / MySQL 5.7 (مثلاً XAMPP 8.2) — بدون تغییر مایگریشن‌های قبلی.
 *
 * در این نسخه‌ها `explicit_defaults_for_timestamp=OFF` است. در نتیجه اولین ستون `timestamp NOT NULL`
 * هر جدول به‌طور ضمنی `DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` می‌گیرد. با هر به‌روزرسانی
 * ردیف، آن تاریخ بی‌صدا به «اکنون» تغییر می‌کند؛ مثلاً product_prices.valid_from، payments.paid_at و reminders.due_at.
 *
 * این مایگریشن فقط ویژگی ON UPDATE را حذف می‌کند. داده‌ها، NOT NULL و پیش‌فرض درج بدون تغییر می‌مانند.
 * روی SQLite، PostgreSQL و MySQL 8 (که این رفتار را ندارند) هیچ ستونی پیدا نمی‌شود و کاری انجام نمی‌دهد.
 * ستون updated_at عمداً کنار گذاشته می‌شود، چون به‌روزشدن خودکار آن بی‌خطر است.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $columns = DB::select(
            "SELECT TABLE_NAME AS t, COLUMN_NAME AS c, IS_NULLABLE AS n
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE()
                AND DATA_TYPE = 'timestamp'
                AND LOWER(EXTRA) LIKE '%on update%'
                AND COLUMN_NAME <> 'updated_at'"
        );

        foreach ($columns as $col) {
            $null = $col->n === 'YES' ? 'NULL' : 'NOT NULL';
            DB::statement(sprintf(
                'ALTER TABLE `%s` MODIFY `%s` TIMESTAMP %s DEFAULT CURRENT_TIMESTAMP',
                str_replace('`', '', $col->t),
                str_replace('`', '', $col->c),
                $null
            ));
        }
    }

    public function down(): void
    {
        // بازگرداندن یک رفتار نادرست مطلوب نیست؛ عمداً خالی است.
    }
};

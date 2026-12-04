<?php

namespace App\Console\Commands;

use App\Services\Core\AuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/*
| فاز ۸ — بازیابی پشتیبان (سند ۰۲ §۷)
| backup:restore [name] — پیش‌فرض آخرین نسخه
|   --target=PATH : بازیابی دیتابیس در مسیر مشخص (برای آزمایش/انتقال — بدون دست‌زدن به DB جاری)
|   --force       : برای sqlite جاری، جایگزینی فایل دیتابیس — فقط با توقف سرویس! (تأیید صریح)
| مراحل: اعتبارسنجی manifest → بازیابی دیتابیس → بازگردانی فایل‌های storage (merge).
| توجه: برای MySQL، فایل database.sql باید دستی ایمپورت شود (mysql < database.sql) — مستند در راهنمای عملیات.
*/
class BackupRestore extends Command
{
    protected $signature = 'backup:restore
        {name? : نام پوشه پشتیبان (پیش‌فرض: آخرین نسخه)}
        {--target= : مسیر فایل مقصد برای بازیابی دیتابیس (بدون تغییر DB جاری)}
        {--force : جایگزینی فایل دیتابیس sqlite جاری — فقط با توقف سرویس}';

    protected $description = 'بازیابی پشتیبان دیتابیس و فایل‌های storage';

    public function handle(AuditService $audit): int
    {
        $driver = (string) config('database.default');

        /* ---------- یافتن نسخه ---------- */
        $root = storage_path('app/backups');
        $name = $this->argument('name');
        if ($name) {
            $dir = $root.'/'.basename($name); // basename: جلوگیری از path traversal
        } else {
            $all = glob($root.'/backup-*') ?: [];
            if (! $all) {
                $this->error('هیچ پشتیبانی موجود نیست.');

                return self::FAILURE;
            }
            $dir = end($all);
        }
        if (! is_dir($dir) || ! is_file($dir.'/manifest.json')) {
            $this->error("پشتیبان نامعتبر است: {$dir}");

            return self::FAILURE;
        }
        $manifest = json_decode((string) file_get_contents($dir.'/manifest.json'), true);
        $this->line('بازیابی نسخه: '.basename($dir).' — ساخته‌شده در '.($manifest['created_at'] ?? '?'));
        $this->line('درایور پشتیبان: '.($manifest['database']['driver'] ?? '?').' — فایل‌های storage: '.($manifest['storage_files'] ?? 0));

        /* ---------- دیتابیس ---------- */
        if ($driver !== ($manifest['database']['driver'] ?? $driver)) {
            $this->error('درایور دیتابیس جاری با پشتیبان هم‌خوان نیست؛ بازیابی خودکار رد شد.');

            return self::FAILURE;
        }

        if ($driver === 'sqlite') {
            $backupDb = $dir.'/database/database.sqlite';
            if (! is_file($backupDb)) {
                $this->error('فایل دیتابیس پشتیبان یافت نشد.');

                return self::FAILURE;
            }

            if ($target = $this->option('target')) {
                copy($backupDb, $target);
                $this->info("دیتابیس پشتیبان در مسیر مقصد کپی شد: {$target}");
            } elseif ($this->option('force')) {
                if (app()->environment('production') && ! $this->confirm('جایگزینی دیتابیس جاری؟ همه داده پس از آخرین پشتیبان از بین می‌رود.')) {
                    return self::FAILURE;
                }
                $current = config('database.connections.sqlite.database');
                // اتصال‌ها را می‌بندیم تا فایل آزاد شود
                DB::disconnect();
                copy($backupDb, $current);
                DB::reconnect();
                $this->info("دیتابیس جاری بازیابی شد: {$current}");
            } else {
                $this->warn('برای جایگزینی دیتابیس جاری از --force استفاده کنید (با توقف سرویس) یا مسیر مقصد را با --target مشخص کنید.');

                return self::FAILURE;
            }
        } else {
            $this->warn('MySQL: فایل '.$dir.'/database/database.sql را دستی ایمپورت کنید: mysql -u USER -p DBNAME < database.sql');
        }

        /* ---------- بازگردانی فایل‌های storage ---------- */
        $restored = 0;
        $filesDir = $dir.'/storage-files';
        if (is_dir($filesDir)) {
            foreach (new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($filesDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY,
            ) as $file) {
                $rel = ltrim(substr($file->getPathname(), strlen($filesDir)), '/');
                $target = storage_path('app/'.$rel);
                if (! is_dir(dirname($target))) {
                    mkdir(dirname($target), 0755, true);
                }
                copy($file->getPathname(), $target);
                $restored++;
            }
        }
        $this->info("فایل‌های بازگردانی‌شده: {$restored}");

        $audit->record('system.restore', 'system', null, [], [
            'backup' => basename($dir), 'target' => $target ?? 'current-db', 'storage_files' => $restored,
        ]);

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\Core\AuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/*
| فاز ۸ — پشتیبان‌گیری سفارشی (سند ۰۲ §۷: دستور backup:run + مستند بازیابی)
| خروجی: storage/app/backups/backup-{stamp}/
|   database.(sqlite|sql) — خروجی یکپارچه دیتابیس (SQLite با VACUUM INTO — snapshot سازگار)
|   storage-files/        — کپی فایل‌های storage/app (به‌جز خود backups)
|   manifest.json         — زمان، درایور، اندازه، تعداد فایل، فاز برنامه
| نگهداری: پیش‌فرض ۷ نسخه آخر (--keep)؛ cron روزانه ساعت ۲ بامداد در routes/console.php
| برای MySQL/MariaDB: mysqldump اگر در PATH باشد اجرا می‌شود؛ در غیر این صورت خطای شفاف.
*/
class BackupRun extends Command
{
    protected $signature = 'backup:run {--keep=7 : تعداد نسخه‌های نگه‌داشتی‌شده}';
    protected $description = 'پشتیبان‌گیری کامل دیتابیس و فایل‌های storage + نگهداری N نسخه اخیر';

    public function handle(AuditService $audit): int
    {
        $driver = (string) config('database.default');
        $stamp = now()->format('Ymd-His');
        $dest = storage_path("app/backups/backup-{$stamp}");
        // برخورد زمانی (چند اجرا در یک ثانیه) — پسوند عددی یکتا
        $seq = 2;
        while (is_dir($dest)) {
            $dest = storage_path("app/backups/backup-{$stamp}-{$seq}");
            $seq++;
        }
        $dbDir = $dest.'/database';
        if (! is_dir($dbDir) && ! mkdir($dbDir, 0755, true)) {
            $this->error('ساخت پوشه پشتیبان ناموفق بود.');

            return self::FAILURE;
        }

        /* ---------- دیتابیس ---------- */
        if ($driver === 'sqlite') {
            $dbPath = config('database.connections.sqlite.database');
            $out = $dbDir.'/database.sqlite';
            // SQLite از VACUUM داخل تراکنش منع دارد — تراکنش‌های باز موقتاً commit و سپس بازسازی می‌شوند
            $conn = DB::connection();
            $openLevels = max(0, $conn->transactionLevel());
            while ($conn->transactionLevel() > 0) {
                $conn->commit();
            }
            // VACUUM INTO یک snapshot یکپارچه می‌سازد (بدون نگرانی قفل/تراکنش ناقص)
            DB::statement("VACUUM INTO '{$out}'");
            for ($i = 0; $i < $openLevels; $i++) {
                $conn->beginTransaction();
            }
        } else {
            $dbFile = $dbDir.'/database.sql';
            $cmd = sprintf(
                'mysqldump --host=%s --port=%s --user=%s --password=%s %s > %s 2>&1',
                escapeshellarg(config('database.connections.mysql.host')),
                escapeshellarg((string) config('database.connections.mysql.port')),
                escapeshellarg(config('database.connections.mysql.username')),
                escapeshellarg(config('database.connections.mysql.password')),
                escapeshellarg(config('database.connections.mysql.database')),
                escapeshellarg($dbFile),
            );
            exec($cmd, $outLines, $exit);
            if ($exit !== 0 || ! is_file($dbFile) || filesize($dbFile) < 100) {
                $this->error('mysqldump در دسترس نیست یا ناموفق بود؛ خروجی: '.implode("\n", array_slice($outLines, 0, 3)));

                return self::FAILURE;
            }
        }

        /* ---------- فایل‌های storage/app (به‌جز خود backups) ---------- */
        $filesDir = $dest.'/storage-files';
        mkdir($filesDir, 0755, true);
        $fileCount = 0;
        $srcRoot = storage_path('app');
        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($srcRoot, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY,
        ) as $file) {
            $path = $file->getPathname();
            if (str_contains($path, $srcRoot.'/backups')) {
                continue;
            }
            $rel = ltrim(substr($path, strlen($srcRoot)), '/');
            $target = $filesDir.'/'.$rel;
            if (! is_dir(dirname($target))) {
                mkdir(dirname($target), 0755, true);
            }
            copy($path, $target);
            $fileCount++;
        }

        /* ---------- manifest ---------- */
        $manifest = [
            'created_at'    => now()->toIso8601String(),
            'database'      => ['driver' => $driver, 'size_bytes' => filesize($driver === 'sqlite' ? $dbDir.'/database.sqlite' : $dbFile)],
            'storage_files' => $fileCount,
            'app_phase'     => config('app.phase_env') ?? env('APP_PHASE'),
            'laravel'       => app()->version(),
        ];
        file_put_contents($dest.'/manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        /* ---------- نگهداری N نسخه ---------- */
        $keep = max(1, (int) $this->option('keep'));
        $all = glob(storage_path('app/backups/backup-*')) ?: [];
        sort($all);
        $removed = 0;
        while (count($all) > $keep) {
            $oldest = array_shift($all);
            \Illuminate\Support\Facades\File::deleteDirectory($oldest);
            $removed++;
        }

        $audit->record('system.backup', 'system', null, [], [
            'path' => $dest, 'driver' => $driver, 'files' => $fileCount, 'removed_old' => $removed,
        ]);

        $this->info("پشتیبان ساخته شد: {$dest} (فایل‌های storage: {$fileCount}) — حذف نسخه‌های قدیمی: {$removed}");

        return self::SUCCESS;
    }
}

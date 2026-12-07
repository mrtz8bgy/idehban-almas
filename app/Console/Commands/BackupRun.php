<?php

namespace App\Console\Commands;

use App\Services\Core\AuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Throwable;

/*
| فاز ۸ — پشتیبان‌گیری سفارشی (سند ۰۲ §۷: دستور backup:run + مستند بازیابی)
| خروجی: storage/app/backups/backup-{stamp}/
|   database.(sqlite|sql) — خروجی یکپارچه دیتابیس (SQLite با VACUUM INTO — snapshot سازگار)
|   storage-files/        — کپی فایل‌های storage/app (به‌جز خود backups)
|   manifest.json         — زمان، درایور، اندازه، تعداد فایل، فاز برنامه
| نگهداری: پیش‌فرض ۷ نسخه آخر (--keep)؛ cron روزانه ساعت ۲ بامداد در routes/console.php
| برای MySQL/MariaDB: mysqldump (مسیر از DB_MYSQLDUMP_PATH، پیش‌فرض: mysqldump در PATH)؛ رمز فقط از فایل گزینه موقت
| (نه خط فرمان/لیست پردازه‌ها)؛ --single-transaction برای snapshot سازگار InnoDB؛ در خطا پیام شفاف.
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
            $error = $this->dumpMysql((array) config("database.connections.{$driver}"), $dbFile);
            if ($error !== null) {
                $this->error('mysqldump ناموفق بود: '.$error);
                \Illuminate\Support\Facades\File::deleteDirectory($dest); // پوشه ناقص باقی نماند

                return self::FAILURE;
            }
        }

        /* ---------- فایل‌های storage/app (به‌جز خود backups) ---------- */
        $filesDir = $dest.'/storage-files';
        mkdir($filesDir, 0755, true);
        $fileCount = 0;
        $srcRoot = storage_path('app');
        $backupRoot = rtrim(str_replace('\\', '/', storage_path('app/backups')), '/').'/';
        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($srcRoot, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY,
        ) as $file) {
            $path = $file->getPathname();
            $normalizedPath = str_replace('\\', '/', $path);
            if (str_starts_with($normalizedPath, $backupRoot)) {
                continue;
            }
            $rel = ltrim(str_replace('\\', '/', substr($path, strlen($srcRoot))), '/');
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

    /**
     * خروجی mysqldump بدون shell و بدون رمز در خط فرمان. در صورت موفقیت null و در غیر این صورت پیام خطا برمی‌گرداند.
     */
    protected function dumpMysql(array $c, string $dbFile): ?string
    {
        $binary = (string) config('database.mysqldump_path', 'mysqldump');
        $q = fn ($v) => '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $v).'"';
        $cnf = dirname($dbFile).'/.client-'.bin2hex(random_bytes(6)).'.cnf';
        $lines = ['[client]', 'user='.$q($c['username'] ?? ''), 'password='.$q($c['password'] ?? '')];
        if (! empty($c['unix_socket'])) {
            $lines[] = 'socket='.$q($c['unix_socket']);
        } else {
            $lines[] = 'host='.$q($c['host'] ?? '127.0.0.1');
            $lines[] = 'port='.(int) ($c['port'] ?? 3306);
        }
        file_put_contents($cnf, implode(PHP_EOL, $lines).PHP_EOL);
        @chmod($cnf, 0600);

        try {
            $process = new Process([
                $binary,
                '--defaults-extra-file='.$cnf,     // باید اولین گزینه باشد
                '--single-transaction', '--quick', '--routines', '--triggers', '--no-tablespaces',
                '--default-character-set='.($c['charset'] ?? 'utf8mb4'),
                '--result-file='.$dbFile,
                (string) ($c['database'] ?? ''),
            ]);
            $process->setTimeout(3600)->run();
        } catch (Throwable $e) {
            return $e->getMessage().' — مسیر mysqldump را در DB_MYSQLDUMP_PATH تنظیم کنید (مثلاً C:\\xampp8.2\\mysql\\bin\\mysqldump.exe).';
        } finally {
            @unlink($cnf);
        }

        if (! $process->isSuccessful() || ! is_file($dbFile) || filesize($dbFile) < 100) {
            $err = trim($process->getErrorOutput() ?: $process->getOutput());
            if ($process->getExitCode() === 127 || $process->getExitCode() === 9009 || $err === '') {
                $err .= ' — mysqldump پیدا نشد یا اجرا نشد؛ مسیر را در DB_MYSQLDUMP_PATH تنظیم کنید (مثلاً C:\\xampp8.2\\mysql\\bin\\mysqldump.exe).';
            }

            return mb_substr($err, 0, 500);
        }

        return null;
    }
}

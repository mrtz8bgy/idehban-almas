<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
| فاز ۸ — پشتیبان‌گیری/بازیابی سفارشی + نگهداری نسخه‌ها (سند ۰۲ §۷)
| snapshot دیتابیس با VACUUM INTO یکپارچه است؛ restore با --target بدون دست‌زدن به DB جاری
| و --force برای جایگزینی فایل sqlite جاری (فقط با توقف سرویس).
*/
class BackupRestoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        // پوشه backups محیط تست — خالی برای شمارش دقیق
        foreach (glob(storage_path('app/backups/backup-*')) ?: [] as $dir) {
            \Illuminate\Support\Facades\File::deleteDirectory($dir);
        }
    }

    protected function tearDown(): void
    {
        foreach (glob(storage_path('app/backups/backup-*')) ?: [] as $dir) {
            \Illuminate\Support\Facades\File::deleteDirectory($dir);
        }
        parent::tearDown();
    }

    public function test_backup_run_creates_consistent_snapshot_with_manifest(): void
    {
        $this->artisan('backup:run')->assertExitCode(0);

        $dirs = glob(storage_path('app/backups/backup-*'));
        $this->assertCount(1, $dirs);
        $backup = $dirs[0];

        $this->assertFileExists($backup.'/manifest.json');
        $manifest = json_decode(file_get_contents($backup.'/manifest.json'), true);
        $this->assertEquals('sqlite', $manifest['database']['driver']);
        $this->assertGreaterThan(0, $manifest['database']['size_bytes']);
        $this->assertDirectoryDoesNotExist($backup.'/storage-files/backups');

        // snapshot قابل بازکردن است و جدول‌ها دارد (یکپارچگی VACUUM INTO)
        $pdo = new \PDO('sqlite:'.$backup.'/database/database.sqlite');
        $tables = $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table'")->fetchColumn();
        $this->assertGreaterThan(15, $tables);
        $users = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $this->assertGreaterThan(0, $users);
    }

    public function test_backup_restore_to_target_file_is_openable_and_complete(): void
    {
        $admin = User::where('mobile', '09120000000')->firstOrFail();

        $this->artisan('backup:run')->assertExitCode(0);
        $backup = (glob(storage_path('app/backups/backup-*')) ?: [])[0];

        // تغییر دیتابیس پس از پشتیبان — بازیابی باید نسخه پشتیبان را بدهد
        $admin->update(['fullname' => 'نام تغییرشده']);

        $target = storage_path('app/backups/restore-check.sqlite');
        $this->artisan('backup:restore', ['--target' => $target, '--force' => false])->assertExitCode(0);
        $this->assertFileExists($target);

        $pdo = new \PDO('sqlite:'.$target);
        $name = $pdo->query("SELECT fullname FROM users WHERE mobile='09120000000'")->fetchColumn();
        $this->assertNotEquals('نام تغییرشده', $name, 'بازیابی باید snapshot قبل از تغییر را برگرداند');
    }

    public function test_restore_without_name_or_target_refuses_safely(): void
    {
        $this->artisan('backup:run')->assertExitCode(0);
        // بدون --force و بدون --target → امنیت: رد با پیام شفاف
        $this->artisan('backup:restore')->assertExitCode(1);
    }

    public function test_retention_keeps_only_n_latest_backups(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->artisan('backup:run', ['--keep' => 2])->assertExitCode(0);
        }
        $dirs = glob(storage_path('app/backups/backup-*'));
        $this->assertCount(2, $dirs, 'نگهداری باید ۲ نسخه اخیر باشد');
    }

    public function test_backup_scheduled_daily(): void
    {
        $events = \Illuminate\Support\Facades\Schedule::events();
        $found = collect($events)->contains(fn ($e) => str_contains($e->command ?? '', 'backup:run'));
        $this->assertTrue($found, 'backup:run باید در Scheduler باشد (روزانه ۰۲:۰۰)');
    }
}

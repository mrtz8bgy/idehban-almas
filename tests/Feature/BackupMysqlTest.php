<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * backup:run روی MySQL/MariaDB (مثلاً XAMPP). فقط در مجموعه phpunit.mysql.xml معنا دارد.
 * در SQLite یا وقتی mysqldump در دسترس نیست skip می‌شود. مسیر mysqldump از DB_MYSQLDUMP_PATH خوانده می‌شود.
 */
class BackupMysqlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (! in_array(config('database.connections.'.config('database.default').'.driver'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('فقط برای MySQL/MariaDB');
        }
        $probe = new Process([(string) config('database.mysqldump_path'), '--version']);
        try {
            $probe->run();
        } catch (\Throwable) {
        }
        if (! $probe->isSuccessful()) {
            $this->markTestSkipped('mysqldump در دسترس نیست (DB_MYSQLDUMP_PATH)');
        }
        $this->cleanBackups();
    }

    protected function tearDown(): void
    {
        $this->cleanBackups();
        parent::tearDown();
    }

    private function cleanBackups(): void
    {
        foreach (glob(storage_path('app/backups/backup-*'), GLOB_ONLYDIR) ?: [] as $d) {
            File::deleteDirectory($d);
        }
    }

    public function test_mysql_backup_creates_complete_dump_without_leaking_credentials(): void
    {
        $this->artisan('backup:run')->assertExitCode(0);

        $dirs = glob(storage_path('app/backups/backup-*'), GLOB_ONLYDIR);
        $this->assertCount(1, $dirs);
        $manifest = json_decode(file_get_contents($dirs[0].'/manifest.json'), true);
        $this->assertSame(config('database.default'), $manifest['database']['driver']);

        $sql = file_get_contents($dirs[0].'/database/database.sql');
        $this->assertStringContainsString('CREATE TABLE `users`', $sql);
        $this->assertStringContainsString('CREATE TABLE `ai_tokens`', $sql);
        $this->assertStringContainsString('Dump completed', $sql);
        // فایل گزینه موقت (حاوی رمز) باید پاک شده باشد
        $this->assertSame([], glob($dirs[0].'/database/.client-*'));
    }

    public function test_missing_mysqldump_fails_clearly_and_leaves_no_partial_backup(): void
    {
        config(['database.mysqldump_path' => storage_path('no-such-dir/mysqldump')]);

        $this->artisan('backup:run')
            ->expectsOutputToContain('DB_MYSQLDUMP_PATH')
            ->assertExitCode(1);

        $this->assertSame([], glob(storage_path('app/backups/backup-*'), GLOB_ONLYDIR) ?: []);
    }
}

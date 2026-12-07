<?php

namespace Tests\Support\MySql;

use PDO;
use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Event\Test\PreparationStartedSubscriber;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;
use Throwable;

/**
 * فقط برای مجموعه تست سازگاری MySQL/MariaDB (phpunit.mysql.xml).
 *
 * تست‌های پروژه برای SQLite حافظه‌ای نوشته شده‌اند که در آن هر تست با شناسه‌های تازه شروع می‌شود
 * (مثلاً owner_user_id = 1). در InnoDB، rollback تراکنش RefreshDatabase شمارنده AUTO_INCREMENT را
 * برنمی‌گرداند. این افزونه پیش از هر تست، یعنی قبل از شروع تراکنش، شمارنده جدول‌ها را به ابتدا برمی‌گرداند.
 * تست‌ها و کد برنامه تغییر نمی‌کنند.
 */
final class ResetAutoIncrementExtension implements Extension
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $facade->registerSubscriber(new class implements PreparationStartedSubscriber
        {
            private ?PDO $pdo = null;

            public function notify(PreparationStarted $event): void
            {
                try {
                    $this->pdo ??= new PDO(
                        sprintf('mysql:host=%s;port=%s;dbname=%s', self::env('DB_HOST', '127.0.0.1'), self::env('DB_PORT', '3306'), self::env('DB_DATABASE', '')),
                        self::env('DB_USERNAME', 'root'),
                        self::env('DB_PASSWORD', ''),
                        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                    );
                    $tables = $this->pdo->query(
                        "SELECT TABLE_NAME FROM information_schema.TABLES
                          WHERE TABLE_SCHEMA = DATABASE() AND AUTO_INCREMENT > 1 AND TABLE_NAME <> 'migrations'"
                    )->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($tables as $table) {
                        // جدول پس از rollback خالی است؛ InnoDB مقدار را حداقل max(id)+1 قرار می‌دهد
                        $this->pdo->exec('ALTER TABLE `'.str_replace('`', '', $table).'` AUTO_INCREMENT = 1');
                    }
                } catch (Throwable) {
                    // پیش از اولین migrate:fresh پایگاه ممکن است خالی باشد
                }
            }

            private static function env(string $key, string $default): string
            {
                $v = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

                return ($v === false || $v === null) ? $default : (string) $v;
            }
        });
    }
}

<?php

namespace App\AI\Tools\Sets\Tech;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** سلامت فنی برنامه — فقط شاخص‌ها؛ هیچ مسیر کامل، credential یا محتوای فایل برگردانده نمی‌شود */
class GetSystemHealth extends ToolDefinition
{
    public string $name = 'get_system_health';
    public string $title = 'سلامت فنی سامانه';
    public string $description = 'وضعیت فنی: اتصال دیتابیس، کش، صف (کارهای در انتظار و ناموفق)، فضای ذخیره‌سازی، آخرین پشتیبان، آخرین اجرای زمان‌بند و نسخه Laravel/PHP.';
    public string $group = 'tech';
    public string|array $permission = ['ai.mcp.access', 'system.setting.view'];

    public function handle(array $args, ToolContext $ctx): array
    {
        $out = [];

        try {
            DB::select('select 1');
            $out['database'] = ['status' => 'ok', 'driver' => DB::connection()->getDriverName()];
        } catch (Throwable) {
            $out['database'] = ['status' => 'error'];
        }

        try {
            Cache::put('ai-health-probe', 1, 10);
            $out['cache'] = ['status' => Cache::get('ai-health-probe') === 1 ? 'ok' : 'error', 'driver' => config('cache.default')];
        } catch (Throwable) {
            $out['cache'] = ['status' => 'error'];
        }

        $out['queue'] = [
            'driver'  => config('queue.default'),
            'pending' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : null,
            'failed'  => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null,
            'failed_last_24h' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count() : null,
        ];

        $storage = storage_path();
        $free = @disk_free_space($storage);
        $total = @disk_total_space($storage);
        $out['storage'] = [
            'free_gb'  => $free ? round($free / 1073741824, 2) : null,
            'total_gb' => $total ? round($total / 1073741824, 2) : null,
            'used_percent' => ($free && $total) ? round((1 - $free / $total) * 100, 1) : null,
            'log_size_mb' => File::exists(storage_path('logs/laravel.log')) ? round(File::size(storage_path('logs/laravel.log')) / 1048576, 2) : 0,
        ];

        $backups = collect(File::isDirectory(storage_path('app/backups')) ? File::directories(storage_path('app/backups')) : [])
            ->map(fn ($d) => ['name' => basename($d), 'time' => File::lastModified($d)])->sortByDesc('time')->values();
        $out['backups'] = [
            'count'  => $backups->count(),
            'latest' => $backups->first() ? ['name' => $backups->first()['name'], 'at' => self::date(now()->setTimestamp($backups->first()['time']))] : null,
        ];

        $beat = Cache::get('idehban-ai.scheduler-heartbeat');
        $out['scheduler'] = $beat
            ? ['last_run' => self::date(now()->setTimestamp($beat)), 'healthy' => now()->timestamp - $beat < 600]
            : ['last_run' => null, 'healthy' => false, 'note' => 'هنوز اجرای زمان‌بند (schedule:run) ثبت نشده است.'];

        $out['application'] = [
            'laravel' => app()->version(), 'php' => PHP_VERSION, 'environment' => app()->environment(),
            'debug'   => (bool) config('app.debug'), 'phase' => (int) config('app.phase'),
            'commit'  => $this->commit(),
        ];

        return $out;
    }

    protected function commit(): ?string
    {
        $head = base_path('.git/HEAD');
        if (! File::exists($head)) {
            return null;
        }
        $ref = trim(File::get($head));
        if (str_starts_with($ref, 'ref: ')) {
            $path = base_path('.git/'.substr($ref, 5));

            return File::exists($path) ? substr(trim(File::get($path)), 0, 10) : null;
        }

        return substr($ref, 0, 10);
    }
}

<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Core\SettingsService;
use App\Support\PermissionRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
    }

    public function boot(): void
    {
        // مدیر کل: دسترسی کامل به همه توانایی‌ها
        Gate::before(function (User $user, string $ability) {
            return $user->isSuperAdmin() ? true : null;
        });

        // تعریف پویا همه مجوزهای رجیستری به‌عنوان Gate
        foreach (PermissionRegistry::names() as $name) {
            Gate::define($name, fn (User $user) => $user->hasPermission($name));
        }
    }
}

<?php

use App\Models\Permission;
use App\Support\PermissionRegistry;
use Illuminate\Database\Migrations\Migration;

/**
 * ثبت خودکار مجوزهای ماژول ai از رجیستری config/modules.php
 * (افزودنی؛ مجوزها و نقش‌های موجود تغییر نمی‌کنند. super-admin از طریق Gate::before دسترسی کامل دارد.)
 */
return new class extends Migration
{
    public function up(): void
    {
        $sort = (int) Permission::max('sort');
        foreach (PermissionRegistry::names() as $name) {
            if (! str_starts_with($name, 'ai.')) {
                continue;
            }
            $meta = PermissionRegistry::meta($name);
            Permission::firstOrCreate(['name' => $name], [
                'title'  => $meta['title'],
                'module' => $meta['module'],
                'action' => $meta['action'],
                'sort'   => ++$sort,
            ]);
        }
    }

    public function down(): void
    {
        Permission::where('name', 'like', 'ai.%')->each(function (Permission $p) {
            $p->roles()->detach();
            $p->delete();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_prices', function (Blueprint $table) {
            $table->string('image_path')->nullable();
        });

        $now = now();
        $permissionId = DB::table('permissions')->where('name', 'catalog.price.delete')->value('id');

        if (! $permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'name' => 'catalog.price.delete',
                'title' => 'حذف تعرفه‌ها',
                'module' => 'catalog',
                'action' => 'delete',
                'sort' => (int) DB::table('permissions')->max('sort') + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $editPermissionId = DB::table('permissions')->where('name', 'catalog.price.edit')->value('id');
        if ($editPermissionId) {
            $roleIds = DB::table('permission_role')
                ->where('permission_id', $editPermissionId)
                ->pluck('role_id');

            foreach ($roleIds as $roleId) {
                DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ]);
            }
        }
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'catalog.price.delete')->value('id');
        if ($permissionId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }

        Schema::table('product_prices', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};

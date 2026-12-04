<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Support\PermissionRegistry;
use Illuminate\View\View;

class PermissionController extends Controller
{
    public function index(): View
    {
        $dbNames = Permission::pluck('id', 'name');
        $roleCounts = Permission::withCount('roles')->get()->pluck('roles_count', 'id');

        $grouped = PermissionRegistry::grouped();

        // افزودن شمارش نقش‌های هر مجوز از دیتابیس
        foreach ($grouped as &$group) {
            foreach ($group['permissions'] as &$perm) {
                $id = $dbNames[$perm['name']] ?? null;
                $perm['roles_count'] = $id ? ($roleCounts[$id] ?? 0) : 0;
            }
        }

        $total = count($dbNames);

        return view('admin.permissions.index', [
            'grouped' => $grouped,
            'total'   => $total,
        ]);
    }
}

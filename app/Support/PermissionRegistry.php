<?php

namespace App\Support;

/**
 * رجیستری مجوزها — خواندن config/modules.php و تولید نام/عنوان مجوزها
 */
class PermissionRegistry
{
    protected static ?array $names = null;

    public static function modules(): array
    {
        return config('modules.modules');
    }

    public static function actionTitles(): array
    {
        return config('modules.action_titles');
    }

    /** فهرست کامل نام مجوزها به ترتیب ماژول */
    public static function names(): array
    {
        if (self::$names !== null) {
            return self::$names;
        }

        $names = [];
        $sort = 0;
        foreach (self::modules() as $moduleKey => $module) {
            foreach ($module['entities'] as $entityKey => $entity) {
                foreach ($entity['actions'] as $action) {
                    $names[] = $moduleKey.'.'.$entityKey.'.'.$action;
                    $sort++;
                }
            }
        }

        return self::$names = $names;
    }

    /** اطلاعات کامل یک مجوز */
    public static function meta(string $name): array
    {
        [$module, $entity, $action] = explode('.', $name, 3);
        $modules = self::modules();
        $moduleData = $modules[$module] ?? null;
        $entityData = $moduleData['entities'][$entity] ?? null;
        $actionTitles = self::actionTitles();

        return [
            'name'         => $name,
            'module'       => $module,
            'module_title' => $moduleData['title'] ?? $module,
            'entity'       => $entity,
            'entity_title' => $entityData['title'] ?? $entity,
            'action'       => $action,
            'action_title' => $actionTitles[$action] ?? $action,
            'title'        => ($entityData['title'] ?? $entity).' — '.($actionTitles[$action] ?? $action),
            'phase'        => $moduleData['phase'] ?? 99,
        ];
    }

    /** گروه‌بندی مجوزها بر اساس ماژول (برای فرم نقش‌ها) */
    public static function grouped(): array
    {
        $out = [];
        foreach (self::names() as $name) {
            $meta = self::meta($name);
            $module = $meta['module'];
            if (! isset($out[$module])) {
                $out[$module] = [
                    'title' => $meta['module_title'],
                    'phase' => $meta['phase'],
                    'permissions' => [],
                ];
            }
            $out[$module]['permissions'][] = $meta;
        }

        return $out;
    }

    /** تطبیق الگوهای wildcard برای ماتریس نقش‌ها: crm.* یا * */
    public static function matches(array $patterns, string $name): bool
    {
        foreach ($patterns as $pattern) {
            $pattern = trim($pattern);
            if ($pattern === '*') {
                return true;
            }
            if (str_ends_with($pattern, '.*')) {
                if (str_starts_with($name, rtrim($pattern, '*'))) {
                    return true;
                }
            } elseif ($pattern === $name) {
                return true;
            }
        }

        return false;
    }

    /** مجوزهای منطبق با مجموعه الگوها */
    public static function forPatterns(array $patterns): array
    {
        return array_values(array_filter(
            self::names(),
            fn (string $name) => self::matches($patterns, $name)
        ));
    }
}

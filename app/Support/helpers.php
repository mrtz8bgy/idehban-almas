<?php

use App\Models\AuditLog;
use App\Support\PermissionRegistry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Morilog\Jalali\Jalalian;

/* ------------------------------------------------------
 | اعداد و ارقام فارسی
 ------------------------------------------------------ */

function to_fa(string|int|float|null $value): string
{
    $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    return str_replace($en, $fa, (string) $value);
}

function to_en_digits(string|int|null $value): string
{
    $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    return str_replace($fa, $en, (string) $value);
}

function fa_number(float|int|string|null $value, int $decimals = 0): string
{
    if ($value === null || $value === '') {
        return '—';
    }

    return to_fa(number_format((float) $value, $decimals));
}

/* ------------------------------------------------------
 | پول — ذخیره‌سازی ریال؛ نمایش تومان
 ------------------------------------------------------ */

function money_fa(int|float|null $rial, bool $withUnit = true): string
{
    if ($rial === null) {
        return '—';
    }
    $toman = $rial / 10;
    $out = str_replace(',', '٫', to_fa(number_format($toman)));

    return $withUnit ? $out.' تومان' : $out;
}

/** عدد تومان قابل ویرایش در فرم‌ها → ریال برای ذخیره‌سازی */
function toman_to_rial(mixed $toman): int
{
    return (int) round(((float) to_en_digits((string) $toman)) * 10);
}

/* ------------------------------------------------------
 | تاریخ شمسی — فقط در لایه نمایش (ذخیره‌سازی میلادی است)
 ------------------------------------------------------ */

function j_date(mixed $date = null, string $format = 'Y/m/d'): string
{
    if (empty($date)) {
        return '—';
    }

    try {
        $carbon = $date instanceof DateTimeInterface ? Carbon::instance($date) : Carbon::parse($date);

        return to_fa(Jalalian::fromDateTime($carbon)->format($format));
    } catch (Throwable) {
        return '—';
    }
}

function j_datetime(mixed $date = null): string
{
    return j_date($date, 'Y/m/d — H:i');
}

/** مثال: ۱۳ آذر ۱۴۰۵ */
function j_human(mixed $date = null): string
{
    return j_date($date, 'j F Y');
}

/* ------------------------------------------------------
 | تنظیمات سیستم
 ------------------------------------------------------ */

function setting(string $key, mixed $default = null): mixed
{
    return app(\App\Services\Core\SettingsService::class)->get($key, $default);
}

/* ------------------------------------------------------
 | منو و Breadcrumb
 ------------------------------------------------------ */

function menu_items(): array
{
    $user = auth()->user();
    if (! $user) {
        return [];
    }

    $phase = (int) config('app.phase', 1);
    $out = [];

    foreach (config('menu.groups') as $group) {
        if (($group['phase'] ?? 1) > $phase) {
            continue;
        }

        $items = [];
        foreach ($group['items'] as $item) {
            if (($item['phase'] ?? 1) > $phase) {
                continue;
            }
            if (! empty($item['permission']) && ! $user->can($item['permission'])) {
                continue;
            }
            $items[] = $item;
        }

        if ($items !== []) {
            $out[] = ['title' => $group['title'], 'items' => $items];
        }
    }

    return $out;
}

function breadcrumb_items(): array
{
    $routeName = Route::currentRouteName();
    if (! $routeName) {
        return [];
    }

    $map = config('menu.titles');
    $home = [
        'title' => $map['admin.dashboard'] ?? 'داشبورد',
        'route' => 'admin.dashboard',
    ];

    if ($routeName === 'admin.dashboard') {
        return [['title' => 'داشبورد']];
    }

    if (isset($map[$routeName])) {
        $title = $map[$routeName];
    } else {
        $parts = explode('.', $routeName);
        $last = array_pop($parts);
        $parent = implode('.', $parts).'.index';
        $base = $map[$parent] ?? $routeName;
        $title = $base.($map['actions'][$last] ?? '').' '.config('menu.actions_titles', '');
        $title = $base.' — '.match ($last) {
            'create' => 'افزودن',
            'edit'   => 'ویرایش',
            'update' => 'ویرایش',
            'store'  => 'افزودن',
            default  => $last,
        };
    }

    return [$home, ['title' => $title]];
}

/* ------------------------------------------------------
 | ممیزی
 ------------------------------------------------------ */

function audit(
    string $action,
    string $module,
    ?\Illuminate\Database\Eloquent\Model $auditable = null,
    array $old = [],
    array $new = [],
): void {
    app(\App\Services\Core\AuditService::class)->record($action, $module, $auditable, $old, $new);
}

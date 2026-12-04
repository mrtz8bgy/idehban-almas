<?php

namespace App\Services\Core;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

/**
 * سرویس ثبت ممیزی — همه تغییرات حساس باید از این مسیر ثبت شوند.
 */
class AuditService
{
    public function record(
        string $action,
        string $module,
        ?Model $auditable = null,
        array $old = [],
        array $new = [],
    ): AuditLog {
        $user = auth()->user();

        return AuditLog::create([
            'user_id'        => $user?->id,
            'action'         => $action,
            'module'         => $module,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id'   => $auditable?->getKey(),
            'old_values'     => $old ?: null,
            'new_values'     => $new ?: null,
            'ip'             => Request::ip(),
            'user_agent'     => substr((string) Request::userAgent(), 0, 500),
        ]);
    }

    /** مقایسه وضعیت قبل و بعد یک مدل و برگرداندن تفاوت‌ها */
    public static function diff(Model $model, array $original, array $hiddenKeys = []): array
    {
        $old = [];
        $new = [];
        foreach ($model->getChanges() as $key => $value) {
            if (in_array($key, $hiddenKeys, true)) {
                continue;
            }
            $old[$key] = $original[$key] ?? null;
            $new[$key] = $value;
        }

        return [$old, $new];
    }
}

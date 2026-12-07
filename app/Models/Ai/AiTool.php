<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

/** تنظیمات قابل تغییر ابزار در پنل (فعال/غیرفعال، نیاز به تأیید، توضیح) */
class AiTool extends Model
{
    protected $fillable = ['name', 'is_enabled', 'requires_approval', 'description_override', 'version', 'last_executed_at', 'updated_by'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'requires_approval' => 'boolean', 'last_executed_at' => 'datetime'];
    }
}

<?php

namespace App\Models\Ai;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AiToolExecution extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'tool_name', 'tool_version', 'channel', 'connection_id', 'user_id', 'status', 'arguments',
        'result_summary', 'error_code', 'error_message', 'duration_ms', 'trace_id', 'approval_request_id', 'ip',
    ];

    protected function casts(): array
    {
        return ['arguments' => 'array', 'created_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function connection()
    {
        return $this->belongsTo(AiConnection::class, 'connection_id')->withTrashed();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'success'          => 'موفق',
            'error'            => 'خطا',
            'denied'           => 'عدم دسترسی',
            'validation_error' => 'ورودی نامعتبر',
            'pending_approval' => 'در انتظار تأیید',
            'rate_limited'     => 'محدودیت نرخ',
            default            => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'success'          => 'ok',
            'pending_approval' => 'gld',
            'validation_error', 'rate_limited' => 'warn',
            default            => 'dgr',
        };
    }
}

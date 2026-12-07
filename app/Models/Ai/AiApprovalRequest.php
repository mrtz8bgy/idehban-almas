<?php

namespace App\Models\Ai;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AiApprovalRequest extends Model
{
    protected $fillable = [
        'code', 'tool_name', 'arguments', 'arguments_hash', 'summary', 'requested_by', 'connection_id', 'channel',
        'status', 'decided_by', 'decided_at', 'decision_note', 'executed_at', 'result', 'error_message', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'arguments'   => 'array',
            'result'      => 'array',
            'decided_at'  => 'datetime',
            'executed_at' => 'datetime',
            'expires_at'  => 'datetime',
        ];
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function connection()
    {
        return $this->belongsTo(AiConnection::class, 'connection_id')->withTrashed();
    }

    public function isPending(): bool
    {
        return $this->status === 'pending' && $this->expires_at->isFuture();
    }

    public function statusLabel(): string
    {
        if ($this->status === 'pending' && $this->expires_at->isPast()) {
            return 'منقضی‌شده';
        }

        return match ($this->status) {
            'pending'  => 'در انتظار تأیید',
            'executed' => 'تأیید و اجرا شد',
            'rejected' => 'رد شد',
            'failed'   => 'تأیید شد — اجرا ناموفق',
            'expired'  => 'منقضی‌شده',
            default    => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'executed' => 'ok',
            'pending'  => $this->expires_at->isPast() ? 'warn' : 'gld',
            'rejected', 'failed' => 'dgr',
            default    => 'warn',
        };
    }
}

<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = [
        'code', 'customer_id', 'opener_id', 'channel', 'category_id', 'priority', 'status',
        'subject', 'body', 'sla_first_response_due', 'sla_resolve_due', 'first_response_at',
        'resolved_at', 'closed_at', 'sla_warned_at', 'sla_response_breached_at',
        'sla_resolve_breached_at', 'satisfaction_rating', 'satisfaction_note', 'assignee_id',
    ];

    protected function casts(): array
    {
        return [
            'status'                    => TicketStatus::class,
            'priority'                  => TicketPriority::class,
            'sla_first_response_due'    => 'datetime',
            'sla_resolve_due'           => 'datetime',
            'first_response_at'         => 'datetime',
            'resolved_at'               => 'datetime',
            'closed_at'                 => 'datetime',
            'sla_warned_at'             => 'datetime',
            'sla_response_breached_at'  => 'datetime',
            'sla_resolve_breached_at'   => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opener_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('id');
    }

    public function publicMessages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->where('is_private', false)->orderBy('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->orderBy('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class)->orderByDesc('id');
    }

    /** کد بعدی تیکت TT-YYMM-NNNN */
    public static function nextCode(): string
    {
        $prefix = 'TT-'.now()->format('ym').'-';
        $last = self::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** آیا تیکت در جریان است (تایمر SLA فعال) */
    public function isOpen(): bool
    {
        return ! in_array($this->status, [TicketStatus::Resolved, TicketStatus::Closed], true);
    }
}

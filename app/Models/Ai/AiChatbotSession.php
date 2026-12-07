<?php

namespace App\Models\Ai;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** جلسه گفتگوی چت‌بات مشتریان — کاملاً جدا از مکالمات مدیریتی */
class AiChatbotSession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'public_id', 'user_id', 'customer_id', 'ip_hash', 'user_agent', 'status', 'handoff_requested_at',
        'lead_id', 'ticket_id', 'message_count', 'last_message_at',
    ];

    protected function casts(): array
    {
        return ['handoff_requested_at' => 'datetime', 'last_message_at' => 'datetime'];
    }

    public function messages()
    {
        return $this->hasMany(AiChatbotMessage::class, 'session_id')->orderBy('id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'active'     => 'فعال',
            'handed_off' => 'ارجاع به کارشناس',
            'closed'     => 'بسته',
            'archived'   => 'بایگانی',
            default      => $this->status,
        };
    }
}

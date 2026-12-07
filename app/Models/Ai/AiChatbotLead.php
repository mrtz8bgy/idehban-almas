<?php

namespace App\Models\Ai;

use App\Models\Lead;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

class AiChatbotLead extends Model
{
    protected $fillable = [
        'session_id', 'lead_id', 'kind', 'business_name', 'need_type', 'interested_product_id',
        'preferred_contact_time', 'priority', 'consent_at', 'consent_text', 'summary',
    ];

    protected function casts(): array
    {
        return ['consent_at' => 'datetime'];
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'interested_product_id');
    }

    public function session()
    {
        return $this->belongsTo(AiChatbotSession::class, 'session_id');
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            'sales'         => 'سرنخ فروش',
            'consultation'  => 'درخواست مشاوره',
            'demo'          => 'درخواست دمو',
            'support'       => 'درخواست پشتیبانی',
            'handoff'       => 'ارجاع به کارشناس',
            default         => $this->kind,
        };
    }
}

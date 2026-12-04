<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'full_name', 'mobile', 'phone', 'email', 'description', 'source_id',
        'status_id', 'owner_user_id', 'marketer_user_id', 'campaign_id', 'expected_product_id',
        'expected_amount', 'probability', 'loss_reason', 'follow_up_at',
        'converted_at', 'converted_customer_id',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    public function status()
    {
        return $this->belongsTo(LeadStatus::class, 'status_id');
    }

    public function source()
    {
        return $this->belongsTo(LeadSource::class, 'source_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function marketer()
    {
        return $this->belongsTo(User::class, 'marketer_user_id');
    }

    public function convertedCustomer()
    {
        return $this->belongsTo(Customer::class, 'converted_customer_id');
    }

    public function histories()
    {
        return $this->hasMany(LeadHistory::class)->orderByDesc('occurred_at');
    }

    public function isConverted(): bool
    {
        return $this->converted_customer_id !== null;
    }
}

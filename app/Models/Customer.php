<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'type', 'display_name', 'national_id', 'economic_code', 'registration_number',
        'mobile', 'phone', 'email', 'website', 'business_field', 'city', 'address', 'socials',
        'acquisition_source', 'referrer_user_id', 'owner_user_id', 'converted_lead_id',
        'status', 'description',
    ];

    protected function casts(): array
    {
        return [
            'socials' => 'array',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referrer_user_id');
    }

    public function panelUser()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function contacts()
    {
        return $this->hasMany(CustomerContact::class);
    }

    public function notes()
    {
        return $this->hasMany(CustomerNote::class);
    }

    public function activities()
    {
        return $this->hasMany(CustomerActivity::class)->orderByDesc('occurred_at');
    }

    public function convertedLead()
    {
        return $this->belongsTo(Lead::class, 'converted_lead_id');
    }

    public static function findByMobile(string $mobile): ?self
    {
        return self::where('mobile', $mobile)->first();
    }
}

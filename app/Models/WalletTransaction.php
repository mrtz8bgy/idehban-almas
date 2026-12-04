<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * دفتر تراکنش کیف پول — رکوردها تغییرناپذیرند؛
 * اصلاح فقط با ثبت reversal یا adjustment جدید.
 */
class WalletTransaction extends Model
{
    protected $fillable = [
        'code', 'wallet_id', 'type', 'direction', 'amount', 'balance_after',
        'reference_type', 'reference_id', 'description', 'created_by',
    ];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

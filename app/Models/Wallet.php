<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    protected $fillable = ['user_id', 'balance', 'status'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class)->orderByDesc('id');
    }

    /** بازمحاسبه مانده از دفتر (منبع حقیقت) */
    public function recalcBalance(): int
    {
        $balance = (int) $this->transactions()->orderBy('id')
            ->get()
            ->sum(fn (WalletTransaction $t) => $t->direction === 'credit' ? $t->amount : -$t->amount);

        $this->update(['balance' => $balance]);

        return $balance;
    }
}

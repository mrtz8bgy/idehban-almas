<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContractItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['contract_id', 'title', 'description', 'amount', 'sort'];
}

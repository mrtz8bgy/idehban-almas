<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

class AiSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'updated_by'];
}

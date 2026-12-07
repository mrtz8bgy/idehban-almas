<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

class AiModelRate extends Model
{
    protected $fillable = ['model_id', 'input_per_million', 'output_per_million', 'currency', 'effective_from', 'source_note', 'created_by'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'input_per_million' => 'decimal:6', 'output_per_million' => 'decimal:6'];
    }

    public function model()
    {
        return $this->belongsTo(AiModel::class, 'model_id');
    }
}

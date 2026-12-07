<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

class AiKnowledgeCategory extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'visibility', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function documents()
    {
        return $this->hasMany(AiKnowledgeDocument::class, 'category_id');
    }
}

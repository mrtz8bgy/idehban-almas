<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

class AiKnowledgeChunk extends Model
{
    protected $fillable = ['document_id', 'chunk_index', 'content', 'embedding', 'embedding_dim', 'token_estimate'];

    protected $hidden = ['embedding'];

    public function document()
    {
        return $this->belongsTo(AiKnowledgeDocument::class, 'document_id');
    }

    /** @return float[]|null */
    public function vector(): ?array
    {
        if (! $this->embedding) {
            return null;
        }
        $bin = base64_decode($this->embedding, true);

        return $bin === false ? null : array_values(unpack('g*', $bin));
    }

    public static function packVector(array $vector): string
    {
        return base64_encode(pack('g*', ...array_map('floatval', $vector)));
    }
}

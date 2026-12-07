<?php

namespace App\Models\Ai;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiKnowledgeDocument extends Model
{
    use SoftDeletes;

    public const TYPES = [
        'text' => 'متن',
        'faq'  => 'پرسش و پاسخ',
        'pdf'  => 'فایل PDF',
        'docx' => 'فایل DOCX',
        'txt'  => 'فایل TXT',
    ];

    protected $fillable = [
        'category_id', 'title', 'type', 'visibility', 'source_path', 'original_name', 'mime', 'size',
        'question', 'content', 'status', 'error_message', 'chunk_count', 'embedding_model', 'is_active',
        'processed_at', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'processed_at' => 'datetime'];
    }

    public function category()
    {
        return $this->belongsTo(AiKnowledgeCategory::class, 'category_id');
    }

    public function chunks()
    {
        return $this->hasMany(AiKnowledgeChunk::class, 'document_id')->orderBy('chunk_index');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isFile(): bool
    {
        return in_array($this->type, ['pdf', 'docx', 'txt'], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending'    => 'در انتظار پردازش',
            'processing' => 'در حال پردازش',
            'ready'      => 'آماده',
            'failed'     => 'خطا در پردازش',
            default      => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'ready'  => 'ok',
            'failed' => 'dgr',
            default  => 'warn',
        };
    }
}

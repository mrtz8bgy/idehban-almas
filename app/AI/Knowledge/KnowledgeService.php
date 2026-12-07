<?php

namespace App\AI\Knowledge;

use App\AI\Exceptions\AiException;
use App\AI\Security\PromptGuard;
use App\AI\Services\AiGateway;
use App\AI\Services\AiSettings;
use App\Models\Ai\AiKnowledgeChunk;
use App\Models\Ai\AiKnowledgeDocument;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * پایگاه دانش و RAG:
 *  پردازش سند → استخراج متن → قطعه‌بندی → (اختیاری) Embedding → ذخیره در ai_knowledge_chunks
 *  جست‌وجو: شباهت کسینوسی بردارها (در صورت تنظیم مدل Embedding) + امتیاز کلیدواژه‌ای (همیشه) = ترکیبی
 */
class KnowledgeService
{
    public function __construct(
        protected TextExtractor $extractor,
        protected Chunker $chunker,
        protected AiGateway $gateway,
        protected AiSettings $settings,
    ) {}

    public function embeddingModel(): ?string
    {
        return $this->settings->get('knowledge.embedding_model') ?: null;
    }

    public function process(AiKnowledgeDocument $doc): AiKnowledgeDocument
    {
        $doc->update(['status' => 'processing', 'error_message' => null]);

        try {
            $text = match ($doc->type) {
                'faq'  => "پرسش: {$doc->question}\nپاسخ: {$doc->content}",
                'text' => (string) $doc->content,
                default => $this->extractor->extract(Storage::disk(config('idehban-ai.knowledge.disk'))->path($doc->source_path), $doc->type),
            };
            if ($doc->isFile()) {
                $doc->content = $text;
            }

            $pieces = $doc->type === 'faq' ? [$text] : $this->chunker->chunk($text);
            if ($pieces === []) {
                throw AiException::make('file_processing', technical: 'Empty content');
            }

            $vectors = [];
            $model = $this->embeddingModel();
            if ($model) {
                foreach (array_chunk($pieces, 64) as $batch) {
                    $vectors = array_merge($vectors, $this->gateway->embed($model, $batch, ['user_id' => auth()->id()])->vectors);
                }
            }

            DB::transaction(function () use ($doc, $pieces, $vectors, $model) {
                $doc->chunks()->delete();
                foreach ($pieces as $i => $piece) {
                    AiKnowledgeChunk::create([
                        'document_id'    => $doc->id,
                        'chunk_index'    => $i,
                        'content'        => $piece,
                        'embedding'      => isset($vectors[$i]) ? AiKnowledgeChunk::packVector($vectors[$i]) : null,
                        'embedding_dim'  => isset($vectors[$i]) ? count($vectors[$i]) : null,
                        'token_estimate' => (int) ceil(mb_strlen($piece) / 3),
                    ]);
                }
                $doc->update([
                    'content'         => $doc->content,
                    'status'          => 'ready',
                    'chunk_count'     => count($pieces),
                    'embedding_model' => $vectors ? $model : null,
                    'processed_at'    => now(),
                ]);
            });
        } catch (AiException $e) {
            $doc->update(['status' => 'failed', 'error_message' => $e->userMessage.($e->errorCode === 'file_processing' ? ' (ممکن است PDF اسکن‌شده و بدون لایه متنی باشد)' : '').' — کد پیگیری: '.$e->traceId]);
            Log::warning('Knowledge processing failed', ['doc' => $doc->id, 'trace' => $e->traceId, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            $doc->update(['status' => 'failed', 'error_message' => 'خطای داخلی در پردازش سند.']);
            report($e);
        }

        return $doc->fresh();
    }

    /**
     * جست‌وجوی ترکیبی.
     *
     * @return Collection<int, array{chunk: AiKnowledgeChunk, score: float, title: string, document_id: int}>
     */
    public function search(string $query, bool $publicOnly = true, ?int $topK = null, ?int $userId = null, ?int $sessionId = null): Collection
    {
        $topK ??= (int) config('idehban-ai.knowledge.top_k', 5);
        $query = trim($query);
        if ($query === '') {
            return collect();
        }

        $chunks = AiKnowledgeChunk::query()
            ->with('document:id,title,type,visibility,category_id')
            ->whereHas('document', function ($q) use ($publicOnly) {
                $q->where('is_active', true)->where('status', 'ready')
                    ->when($publicOnly, fn ($qq) => $qq->where('visibility', 'public')
                        ->where(fn ($c) => $c->whereNull('category_id')->orWhereHas('category', fn ($cat) => $cat->where('is_active', true)->where('visibility', 'public'))));
            })
            ->get();

        if ($chunks->isEmpty()) {
            return collect();
        }

        $queryVector = null;
        $model = $this->embeddingModel();
        if ($model && $chunks->contains(fn ($c) => $c->embedding !== null)) {
            try {
                $queryVector = $this->gateway->embed($model, [$query], ['user_id' => $userId, 'chatbot_session_id' => $sessionId])->vectors[0] ?? null;
            } catch (AiException $e) {
                Log::info('Knowledge search falling back to keywords', ['trace' => $e->traceId]);
            }
        }

        $terms = $this->terms($query);

        return $chunks->map(function (AiKnowledgeChunk $c) use ($queryVector, $terms) {
            $keyword = $this->keywordScore($terms, $c->content.' '.$c->document->title);
            $semantic = null;
            if ($queryVector && ($vec = $c->vector())) {
                $semantic = self::cosine($queryVector, $vec);
            }
            $score = $semantic !== null ? 0.75 * $semantic + 0.25 * $keyword : $keyword;

            return ['chunk' => $c, 'score' => round($score, 4), 'semantic' => $semantic, 'keyword' => $keyword, 'title' => $c->document->title, 'document_id' => $c->document_id];
        })
            ->filter(fn ($r) => $r['score'] >= ($r['semantic'] !== null ? (float) config('idehban-ai.knowledge.min_score', 0.25) : 0.2))
            ->sortByDesc('score')->take($topK)->values();
    }

    /** ساخت بلوک Context امن برای مدل + فهرست منابع */
    public function context(Collection $results): array
    {
        $blocks = [];
        $sources = [];
        foreach ($results as $i => $r) {
            $n = $i + 1;
            // حصار هر سند: جداکننده‌های <<< و >>> داخل متن سند خنثی شده‌اند، پس سند نمی‌تواند از حصار خارج شود
            $title = PromptGuard::fenceDocument(Str::limit((string) $r['title'], 150, ''));
            $blocks[] = "<<<[منبع {$n}: {$title}]\n".PromptGuard::fenceDocument($r['chunk']->content)."\n>>>";
            $sources[$r['document_id']] = ['id' => $r['document_id'], 'title' => $r['title']];
        }

        return [implode("\n\n", $blocks), array_values($sources)];
    }

    public static function cosine(array $a, array $b): float
    {
        $n = min(count($a), count($b));
        if ($n === 0) {
            return 0.0;
        }
        $dot = $na = $nb = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dot += $a[$i] * $b[$i];
            $na += $a[$i] * $a[$i];
            $nb += $b[$i] * $b[$i];
        }

        return ($na > 0 && $nb > 0) ? $dot / (sqrt($na) * sqrt($nb)) : 0.0;
    }

    protected const STOP = ['و', 'در', 'به', 'از', 'که', 'این', 'آن', 'با', 'را', 'برای', 'است', 'هست', 'یک', 'تا', 'چه', 'چی', 'آیا', 'می', 'هم', 'یا', 'شما', 'من', 'ما', 'the', 'a', 'an', 'is', 'of', 'to', 'and', 'in', 'for'];

    protected function terms(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', PromptGuard::normalize($text)) ?: [];

        return array_values(array_unique(array_filter($words, fn ($w) => mb_strlen($w) >= 2 && ! in_array($w, self::STOP, true))));
    }

    protected function keywordScore(array $terms, string $content): float
    {
        if ($terms === []) {
            return 0.0;
        }
        $hay = PromptGuard::normalize($content);
        $hits = 0;
        foreach ($terms as $t) {
            if (mb_strpos($hay, $t) !== false) {
                $hits++;
            }
        }

        return $hits / count($terms);
    }
}

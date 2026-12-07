<?php

namespace App\Http\Controllers\Admin\AI;

use App\AI\Knowledge\KnowledgeService;
use App\Http\Controllers\Controller;
use App\Models\Ai\AiKnowledgeCategory;
use App\Models\Ai\AiKnowledgeDocument;
use App\Services\Core\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KnowledgeController extends Controller
{
    public function __construct(protected KnowledgeService $knowledge, protected AuditService $audit) {}

    public function index(Request $request): View
    {
        return view('admin.ai.knowledge.index', [
            'documents' => AiKnowledgeDocument::with('category:id,name')
                ->when($request->query('category'), fn ($q, $c) => $q->where('category_id', $c))
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->when($request->query('q'), fn ($q, $s) => $q->where('title', 'like', '%'.$s.'%'))
                ->latest('id')->paginate(20)->withQueryString(),
            'categories' => AiKnowledgeCategory::withCount('documents')->orderBy('sort')->get(),
            'embedding' => $this->knowledge->embeddingModel(),
            'searchResults' => session('kb_search'),
        ]);
    }

    public function create(): View
    {
        return view('admin.ai.knowledge.form', ['document' => new AiKnowledgeDocument(['type' => 'text', 'visibility' => 'public', 'is_active' => true]), 'categories' => $this->categoryOptions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);
        $file = $request->file('file');

        $doc = new AiKnowledgeDocument(collect($data)->except('file')->all() + ['created_by' => $request->user()->id, 'status' => 'pending']);
        if ($file) {
            $doc->type = strtolower($file->getClientOriginalExtension()) === 'docx' ? 'docx' : strtolower($file->getClientOriginalExtension());
            $doc->source_path = $file->storeAs(config('idehban-ai.knowledge.directory').'/'.now()->format('Y/m'), Str::uuid().'.'.$doc->type, config('idehban-ai.knowledge.disk'));
            $doc->original_name = Str::limit($file->getClientOriginalName(), 250, '');
            $doc->mime = $file->getMimeType();
            $doc->size = $file->getSize();
        }
        $doc->save();
        $doc = $this->knowledge->process($doc);
        $this->audit->record('ai.knowledge.created', 'ai', $doc, [], ['title' => $doc->title, 'type' => $doc->type, 'status' => $doc->status]);

        return redirect()->route('admin.ai.knowledge.index')->with($doc->status === 'ready' ? 'success' : 'error',
            $doc->status === 'ready' ? "سند «{$doc->title}» در {$doc->chunk_count} قطعه نمایه شد." : "سند ذخیره شد اما پردازش ناموفق بود: {$doc->error_message}");
    }

    public function edit(AiKnowledgeDocument $document): View
    {
        return view('admin.ai.knowledge.form', ['document' => $document->load('chunks'), 'categories' => $this->categoryOptions()]);
    }

    public function update(Request $request, AiKnowledgeDocument $document): RedirectResponse
    {
        $data = $this->validated($request, false, $document);
        $original = $document->getOriginal();
        $document->update(collect($data)->except('file')->all() + ['updated_by' => $request->user()->id]);
        [$old, $new] = AuditService::diff($document, $original);
        if ($old !== []) {
            $this->audit->record('ai.knowledge.updated', 'ai', $document, collect($old)->except('content')->all(), collect($new)->except('content')->all());
        }
        if (! $document->isFile() && (array_key_exists('content', $old) || array_key_exists('question', $old))) {
            $document = $this->knowledge->process($document);
        }

        return redirect()->route('admin.ai.knowledge.index')->with('success', 'سند به‌روزرسانی شد.');
    }

    public function destroy(AiKnowledgeDocument $document): RedirectResponse
    {
        $document->chunks()->delete();
        if ($document->source_path) {
            Storage::disk(config('idehban-ai.knowledge.disk'))->delete($document->source_path);
        }
        $document->delete();
        $this->audit->record('ai.knowledge.deleted', 'ai', $document, ['title' => $document->title], []);

        return back()->with('success', 'سند و قطعه‌های نمایه آن حذف شد.');
    }

    public function reprocess(AiKnowledgeDocument $document): RedirectResponse
    {
        $document = $this->knowledge->process($document);

        return back()->with($document->status === 'ready' ? 'success' : 'error', $document->status === 'ready' ? 'سند دوباره نمایه شد.' : 'پردازش ناموفق: '.$document->error_message);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'visibility' => ['required', Rule::in(['public', 'internal'])],
        ]);
        $slug = Str::slug($data['name']) ?: 'cat';
        $c = AiKnowledgeCategory::create($data + ['slug' => $slug.'-'.Str::lower(Str::random(5)), 'is_active' => true]);
        $this->audit->record('ai.knowledge_category.created', 'ai', $c, [], $data);

        return back()->with('success', 'دسته ایجاد شد.');
    }

    public function destroyCategory(AiKnowledgeCategory $category): RedirectResponse
    {
        $category->documents()->update(['category_id' => null]);
        $category->delete();

        return back()->with('success', 'دسته حذف شد (اسناد آن بدون دسته باقی ماندند).');
    }

    /** آزمایش بازیابی — نمایش قطعه‌های منتخب برای یک پرسش (بدون فراخوانی مدل چت) */
    public function search(Request $request): RedirectResponse
    {
        $data = $request->validate(['query' => ['required', 'string', 'max:300'], 'public_only' => ['nullable', 'boolean']]);
        $results = $this->knowledge->search($data['query'], (bool) ($data['public_only'] ?? true), 5, $request->user()->id)
            ->map(fn ($r) => ['title' => $r['title'], 'score' => $r['score'], 'semantic' => $r['semantic'], 'keyword' => round($r['keyword'], 3), 'content' => Str::limit($r['chunk']->content, 400)])->all();

        return back()->withInput()->with('kb_search', ['query' => $data['query'], 'results' => $results]);
    }

    protected function validated(Request $request, bool $creating, ?AiKnowledgeDocument $doc = null): array
    {
        $type = $creating ? $request->input('type') : $doc->type;
        $maxKb = (int) config('idehban-ai.knowledge.max_upload_kb', 10240);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:ai_knowledge_categories,id'],
            'type' => [$creating ? 'required' : 'nullable', Rule::in(array_keys(AiKnowledgeDocument::TYPES))],
            'visibility' => ['required', Rule::in(['public', 'internal'])],
            'is_active' => ['required', 'boolean'],
            'question' => [$type === 'faq' ? 'required' : 'nullable', 'string', 'max:1000'],
            'content' => [in_array($type, ['text', 'faq'], true) ? 'required' : 'nullable', 'string', 'max:200000'],
            // نوع فایل با «محتوای واقعی» سنجیده می‌شود نه MIME حدسی libmagic (که برای DOCX به ترتیب ورودی‌های ZIP حساس است
            // و DOCXهای معتبرِ برخی نرم‌افزارها را application/octet-stream تشخیص می‌دهد)
            'file' => [$creating && in_array($type, ['pdf', 'docx', 'txt'], true) ? 'required' : 'nullable', 'file', 'max:'.$maxKb, 'extensions:pdf,docx,txt',
                function (string $attr, $file, \Closure $fail) {
                    if (! self::contentMatchesExtension($file->getRealPath(), strtolower($file->getClientOriginalExtension()))) {
                        $fail('فقط فایل‌های PDF، DOCX و TXT معتبر پذیرفته می‌شوند.');
                    }
                }],
        ], ['file.extensions' => 'فقط فایل‌های PDF، DOCX و TXT پذیرفته می‌شوند.']);

        if ($creating && $request->file('file')) {
            $ext = strtolower($request->file('file')->getClientOriginalExtension());
            if ($ext !== $type) {
                $request->validate(['file' => [fn ($a, $v, $fail) => $fail('نوع فایل با نوع انتخاب‌شده سند مطابقت ندارد.')]]);
            }
        }
        unset($data['type']);
        if ($creating) {
            $data['type'] = $type;
        }
        if (! $creating && $doc->isFile()) {
            unset($data['content'], $data['question']);
        }
        $data['is_active'] = (bool) $data['is_active'];

        return $data;
    }

    protected function categoryOptions()
    {
        return AiKnowledgeCategory::orderBy('sort')->pluck('name', 'id');
    }

    /** امضای محتوا: PDF با %PDF-، DOCX = ZIP دارای word/document.xml، TXT = متن بدون بایت NUL */
    public static function contentMatchesExtension(string $path, string $ext): bool
    {
        $head = (string) @file_get_contents($path, false, null, 0, 8192);

        return match ($ext) {
            'pdf' => str_contains(substr($head, 0, 1024), '%PDF-'), // طبق مشخصات PDF سرآیند در ۱۰۲۴ بایت اول
            'docx' => str_starts_with($head, "PK\x03\x04") && (function () use ($path) {
                $zip = new \ZipArchive;
                if ($zip->open($path) !== true) {
                    return false;
                }
                $ok = $zip->locateName('word/document.xml') !== false;
                $zip->close();

                return $ok;
            })(),
            'txt' => $head === '' || ! str_contains($head, "\0"),
            default => false,
        };
    }
}

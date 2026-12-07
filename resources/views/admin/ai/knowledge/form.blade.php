@extends('layouts.admin')
@section('title', $document->exists ? 'ویرایش سند' : 'سند جدید')

@section('content')
    <div class="page-h"><div><h1>{{ $document->exists ? 'ویرایش «'.$document->title.'»' : 'سند جدید پایگاه دانش' }}</h1><p>محتوا باید دقیق و به‌روز باشد؛ چت‌بات فقط بر اساس همین اطلاعات پاسخ می‌دهد و قیمت را فقط از جدول تعرفه می‌خواند.</p></div></div>
    @include('admin.ai._nav')
    <div class="card"><div class="card-b">
        <form method="POST" action="{{ $document->exists ? route('admin.ai.knowledge.update', $document) : route('admin.ai.knowledge.store') }}" enctype="multipart/form-data" class="form-grid" style="max-width:820px">
            @csrf @if($document->exists) @method('PUT') @endif
            <x-input name="title" label="عنوان" :value="$document->title" required/>
            @if($document->exists)
                <p class="muted">نوع سند: {{ \App\Models\Ai\AiKnowledgeDocument::TYPES[$document->type] ?? $document->type }} @if($document->original_name) — فایل: {{ $document->original_name }}@endif</p>
            @else
                <x-select name="type" label="نوع سند" :options="\App\Models\Ai\AiKnowledgeDocument::TYPES" :selected="$document->type" no-placeholder required/>
            @endif
            <div class="grid-form">
                <x-select name="category_id" label="دسته" :options="$categories" :selected="$document->category_id" placeholder="بدون دسته"/>
                <x-select name="visibility" label="نمایش" :options="['public' => 'عمومی — قابل استفاده در چت‌بات مشتریان', 'internal' => 'داخلی — فقط دستیار مدیریتی']" :selected="$document->visibility" no-placeholder/>
                <x-select name="is_active" label="وضعیت" :options="['1' => 'فعال', '0' => 'غیرفعال']" :selected="$document->is_active ? '1' : '0'" no-placeholder/>
            </div>
            @if(! $document->exists || ! $document->isFile())
                <div data-kb="faq"><x-textarea name="question" label="پرسش (برای نوع پرسش و پاسخ)" :value="$document->question" rows="2"/></div>
                <div data-kb="text faq"><x-textarea name="content" label="متن / پاسخ" :value="$document->content" rows="12"/></div>
            @endif
            @unless($document->exists)
                <div data-kb="pdf docx txt" class="fg">
                    <label for="file">فایل (PDF، DOCX یا TXT — حداکثر {{ to_fa((int) (config('idehban-ai.knowledge.max_upload_kb') / 1024)) }} مگابایت)</label>
                    <input type="file" id="file" name="file" accept=".pdf,.docx,.txt">
                    <div class="hint">PDF اسکن‌شده (تصویری) متن قابل استخراج ندارد. فایل در دیسک خصوصی ذخیره می‌شود و لینک عمومی ندارد.</div>
                    @error('file')<div class="err">{{ $message }}</div>@enderror
                </div>
            @endunless
            <div class="form-actions"><button class="btn btn-gold" type="submit">ذخیره و نمایه‌سازی</button><a href="{{ route('admin.ai.knowledge.index') }}" class="btn btn-sec">انصراف</a></div>
        </form>
    </div></div>

    @if($document->exists && $document->chunks->isNotEmpty())
        <div class="card mt"><div class="card-h"><b>قطعه‌های نمایه ({{ to_fa($document->chunks->count()) }})</b></div><div class="card-b">
            @foreach($document->chunks->take(30) as $ch)
                <div class="ai-msg tool"><span class="meta">قطعه {{ to_fa($ch->chunk_index + 1) }} @if($ch->embedding)— دارای بردار@endif</span>{{ Str::limit($ch->content, 500) }}</div>
            @endforeach
        </div></div>
    @endif

    @unless($document->exists)
        <script>
            (function () {
                const sel = document.getElementById('type');
                const sync = () => document.querySelectorAll('[data-kb]').forEach(el => { el.style.display = el.dataset.kb.split(' ').includes(sel.value) ? '' : 'none'; });
                sel.addEventListener('change', sync); sync();
            })();
        </script>
    @endunless
@endsection

@extends('layouts.admin')
@section('title', 'پایگاه دانش')

@section('content')
    <div class="page-h">
        <div><h1>پایگاه دانش</h1><p>منبع پاسخ‌های چت‌بات و دستیار. فقط اسناد «عمومی» و فعال به مشتریان نمایش داده می‌شوند. متن اسناد داده است، نه دستور.</p></div>
        @can('ai.knowledge.manage')<a href="{{ route('admin.ai.knowledge.create') }}" class="btn btn-gold"><x-icon name="plus"/> سند جدید</a>@endcan
    </div>
    @include('admin.ai._nav')

    <div class="toast {{ $embedding ? 'ok' : 'dgr' }} static"><x-icon name="{{ $embedding ? 'check' : 'alert' }}"/><span>
        @if($embedding) جست‌وجوی معنایی (Embedding) با مدل <code dir="ltr">{{ $embedding }}</code> فعال است؛ امتیاز = ترکیب شباهت معنایی و کلیدواژه.
        @else مدل Embedding تنظیم نشده است؛ بازیابی فقط کلیدواژه‌ای انجام می‌شود. از «تنظیمات چت‌بات» مدل Embedding را انتخاب و اسناد را دوباره پردازش کنید. @endif
    </span></div>

    <div class="grid2">
        <div class="card">
            <form method="GET" class="filters">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="جست‌وجو در عنوان…">
                <select name="category"><option value="">همه دسته‌ها</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
                <select name="status"><option value="">همه وضعیت‌ها</option>@foreach(['ready' => 'آماده', 'failed' => 'ناموفق', 'pending' => 'در انتظار', 'processing' => 'در حال پردازش'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
                <button class="btn btn-sec" type="submit">فیلتر</button>
            </form>
            <table class="tbl">
                <thead><tr><th>عنوان</th><th>نوع</th><th>دسته</th><th>نمایش</th><th>قطعه‌ها</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
                <tbody>
                @forelse($documents as $d)
                    <tr>
                        <td><b>{{ $d->title }}</b>@if($d->original_name)<small class="muted block">{{ $d->original_name }}</small>@endif @if($d->error_message)<small class="err block">{{ Str::limit($d->error_message, 90) }}</small>@endif</td>
                        <td>{{ \App\Models\Ai\AiKnowledgeDocument::TYPES[$d->type] ?? $d->type }}</td>
                        <td>{{ $d->category?->name ?? '—' }}</td>
                        <td>{!! $d->visibility === 'public' ? '<span class="bdg2 ok">عمومی</span>' : '<span class="bdg2 gld">داخلی</span>' !!} @unless($d->is_active)<span class="bdg2 gld">غیرفعال</span>@endunless</td>
                        <td>{{ to_fa($d->chunk_count) }} @if($d->embedding_model)<small class="muted block" dir="ltr">{{ $d->embedding_model }}</small>@endif</td>
                        <td>@include('admin.ai._status', ['s' => $d->status])</td>
                        <td class="td-act"><div class="acts">
                            @can('ai.knowledge.manage')
                                <a href="{{ route('admin.ai.knowledge.edit', $d) }}" class="ict" title="ویرایش"><x-icon name="edit"/></a>
                                <form method="POST" action="{{ route('admin.ai.knowledge.reprocess', $d) }}">@csrf<button type="submit" class="ict" title="پردازش مجدد"><x-icon name="clock"/></button></form>
                                <form method="POST" action="{{ route('admin.ai.knowledge.destroy', $d) }}" data-confirm="سند حذف شود؟">@csrf @method('DELETE')<button type="submit" class="ict dgr" title="حذف"><x-icon name="trash"/></button></form>
                            @endcan
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty"><x-icon name="file"/><p>هنوز سندی ثبت نشده است. پرسش‌های متداول، معرفی خدمات، قوانین و راهنماها را اضافه کنید تا چت‌بات فقط از اطلاعات معتبر پاسخ دهد.</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div>
            <div class="card" style="margin-bottom:14px"><div class="card-h"><b>آزمایش بازیابی</b></div><div class="card-b">
                <form method="POST" action="{{ route('admin.ai.knowledge.search') }}" class="form-grid">
                    @csrf
                    <div class="fg"><input type="text" name="query" value="{{ old('query', $searchResults['query'] ?? '') }}" placeholder="یک پرسش نمونه مشتری…" required></div>
                    <label class="chk"><input type="hidden" name="public_only" value="0"><input type="checkbox" name="public_only" value="1" @checked(old('public_only', '1') === '1')> فقط اسناد عمومی (دید چت‌بات)</label>
                    <button class="btn btn-sec" type="submit">جست‌وجو</button>
                </form>
                @if($searchResults)
                    @forelse($searchResults['results'] as $i => $r)
                        <div class="ai-msg tool mt"><span class="meta">[منبع {{ to_fa($i + 1) }}] {{ $r['title'] }} — امتیاز {{ $r['score'] }} @if($r['semantic'] !== null)(معنایی {{ $r['semantic'] }}، کلیدواژه {{ $r['keyword'] }})@endif</span>{{ $r['content'] }}</div>
                    @empty
                        <p class="muted mt">قطعه مرتبطی بالاتر از آستانه پیدا نشد — چت‌بات در این حالت پاسخ «اطلاعات کافی ندارم» می‌دهد.</p>
                    @endforelse
                @endif
            </div></div>

            <div class="card"><div class="card-h"><b>دسته‌ها</b></div><div class="card-b">
                @foreach($categories as $c)
                    <div class="row-between" style="display:flex;margin-bottom:6px"><span>{{ $c->name }} <small class="muted">({{ to_fa($c->documents_count) }}) — {{ $c->visibility === 'public' ? 'عمومی' : 'داخلی' }}</small></span>
                        @can('ai.knowledge.manage')<form method="POST" action="{{ route('admin.ai.knowledge.categories.destroy', $c) }}" data-confirm="دسته حذف شود؟">@csrf @method('DELETE')<button class="ict dgr" type="submit"><x-icon name="trash"/></button></form>@endcan
                    </div>
                @endforeach
                @can('ai.knowledge.manage')
                    <form method="POST" action="{{ route('admin.ai.knowledge.categories.store') }}" class="filters" style="border:0;padding:8px 0 0">
                        @csrf
                        <input type="text" name="name" placeholder="نام دسته جدید" required>
                        <select name="visibility"><option value="public">عمومی</option><option value="internal">داخلی</option></select>
                        <button class="btn btn-gold" type="submit">افزودن</button>
                    </form>
                @endcan
            </div></div>
        </div>
    </div>
    {{ $documents->links() }}
@endsection

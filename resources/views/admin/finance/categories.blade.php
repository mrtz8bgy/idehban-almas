@extends('layouts.admin')
@section('title', 'دسته‌های مالی')

@section('content')
    <div class="page-h">
        <div><h1>دسته‌های مالی</h1><p>ساختار درختی درآمد و هزینه — منبع یگانه دسته‌بندی دفتر کل</p></div>
    </div>


    @if($errors->any())<div class="toast dgr">{{ $errors->first() }}</div>@endif

    @can('finance.category.manage')
        <div class="card">
            <div class="card-h"><b>افزودن دسته</b></div>
            <form method="POST" action="{{ route('admin.finance.categories.store') }}" class="filters" style="align-items:flex-end">
                @csrf
                <label>عنوان
                    <input type="text" name="title" required maxlength="120" placeholder="مثال: هزینه سرور">
                </label>
                <label>نوع
                    <select name="type" required>
                        @foreach($types as $t)
                            <option value="{{ $t->value }}">{{ $t->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label>والد (اختیاری)
                    <select name="parent_id">
                        <option value="">— بدون والد —</option>
                        @foreach($categories->flatten() as $c)
                            <option value="{{ $c->id }}">{{ $c->type === \App\Enums\FinancialType::Income ? '[درآمد] ' : '[هزینه] ' }}{{ $c->title }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="btn btn-gold"><x-icon name="plus"/> افزودن</button>
            </form>
        </div>
    @endcan

    @foreach($categories as $typeValue => $list)
        <div class="card">
            <div class="card-h"><b>{{ $typeValue === 'income' ? 'درآمدها' : 'هزینه‌ها' }}</b></div>
            <table class="tbl">
                <thead><tr><th>عنوان</th><th>والد</th><th>وضعیت</th><th style="width:220px">عملیات</th></tr></thead>
                <tbody>
                @forelse($list as $c)
                    <tr>
                        <td><b>{{ $c->title }}</b> @if($c->children_count)<small class="muted">({{ to_fa($c->children_count) }} زیردسته)</small>@endif</td>
                        <td>{{ $c->parent?->title ?? '—' }}</td>
                        <td><span class="bdg2 {{ $c->is_active ? 'ok' : 'mut' }}">{{ $c->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
                        <td>
                            @can('finance.category.manage')
                                <details class="inline-edit">
                                    <summary class="btn btn-sec">ویرایش</summary>
                                    <form method="POST" action="{{ route('admin.finance.categories.update', $c) }}" class="filters" style="margin-top:8px">
                                        @csrf @method('PUT')
                                        <input type="text" name="title" value="{{ $c->title }}" required maxlength="120">
                                        <select name="parent_id">
                                            <option value="">— بدون والد —</option>
                                            @foreach($list->where('id', '!==', $c->id) as $cand)
                                                <option value="{{ $cand->id }}" @selected($c->parent_id === $cand->id)>{{ $cand->title }}</option>
                                            @endforeach
                                        </select>
                                        <label class="chk"><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> فعال</label>
                                        <button type="submit" class="btn btn-gold">ذخیره</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('admin.finance.categories.toggle', $c) }}" style="display:inline">@csrf
                                    <button type="submit" class="btn btn-sec">{{ $c->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}</button>
                                </form>
                                @if(!$c->children_count)
                                    <form method="POST" action="{{ route('admin.finance.categories.destroy', $c) }}" style="display:inline" onsubmit="return confirm('حذف دسته؟')">@csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sec">حذف</button>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted" style="text-align:center;padding:24px">دسته‌ای ثبت نشده است.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endforeach
@endsection

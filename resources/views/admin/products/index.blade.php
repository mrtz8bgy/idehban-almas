@extends('layouts.admin')
@section('title', 'محصولات')

@section('content')
    <div class="page-h">
        <div><h1>محصولات و خدمات</h1><p>مدیریت کاتالوگ محصولات قابل فروش</p></div>
        @can('catalog.product.create')
            <a href="{{ route('admin.products.create') }}" class="btn btn-gold"><x-icon name="plus"/> محصول جدید</a>
        @endcan
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: نام یا نامک محصول…">
            <select name="category">
                <option value="">همه دسته‌ها</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) $filters['category'] === (string) $cat->id)>{{ $cat->title }}</option>
                @endforeach
            </select>
            <select name="published">
                <option value="">همه وضعیت‌های انتشار</option>
                <option value="1" @selected($filters['published'] === '1')>منتشرشده در سایت</option>
                <option value="0" @selected($filters['published'] === '0')>منتشرنشده</option>
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr>
                <th>کد</th><th>نام محصول</th><th>دسته</th><th>تعرفه پایه فعال</th><th>پلن‌ها</th><th>سفارش‌ها</th><th>انتشار</th><th class="th-act">عملیات</th>
            </tr></thead>
            <tbody>
            @forelse($products as $product)
                <tr>
                    <td><code class="act">{{ $product->code }}</code></td>
                    <td><b>{{ $product->name }}</b><small class="muted" dir="ltr"> /{{ $product->slug }}</small></td>
                    <td>{{ $product->category?->title ?? '—' }}</td>
                    <td>{{ $product->currentPrice()?->amount ? money_fa($product->currentPrice()->amount) : '—' }}</td>
                    <td>{{ to_fa($product->activePlans->count()) }}</td>
                    <td>{{ to_fa($product->orders_count) }}</td>
                    <td>
                        <span class="bdg2 {{ $product->is_published ? 'ok' : 'gld' }}">{{ $product->is_published ? 'منتشرشده' : 'منتشرنشده' }}</span>
                    </td>
                    <td class="td-act">
                        <div class="acts">
                            <a href="{{ route('admin.products.show', $product) }}" class="ict" title="جزئیات"><x-icon name="eye"/></a>
                            @can('catalog.product.edit')
                                <a href="{{ route('admin.products.edit', $product) }}" class="ict" title="ویرایش"><x-icon name="edit"/></a>
                            @endcan
                            @can('catalog.product.delete')
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="confirm-form" data-confirm="حذف «{{ $product->name }}» مطمئن هستید؟">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ict dgr" title="حذف"><x-icon name="trash"/></button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted" style="text-align:center;padding:24px">محصولی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
@endsection

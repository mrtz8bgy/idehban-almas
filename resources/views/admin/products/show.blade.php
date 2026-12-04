@extends('layouts.admin')
@section('title', 'محصول: '.$product->name)

@section('content')
    <div class="page-h">
        <div><h1>{{ $product->name }}</h1>
            <p><code class="act">{{ $product->code }}</code> · دسته: {{ $product->category?->title ?? '—' }}
                · <span class="bdg2 {{ $product->is_published ? 'ok' : 'gld' }}">{{ $product->is_published ? 'منتشرشده در سایت' : 'منتشرنشده' }}</span></p>
        </div>
        <div style="display:flex;gap:8px">
            @can('catalog.product.edit')
                <form method="POST" action="{{ route('admin.products.publish', $product) }}">
                    @csrf
                    <button type="submit" class="btn btn-sec">{{ $product->is_published ? 'حذف از سایت عمومی' : 'انتشار در سایت عمومی' }}</button>
                </form>
                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sec"><x-icon name="edit"/> ویرایش</a>
            @endcan
            <a href="{{ route('admin.prices.create', ['product' => $product->id]) }}" class="btn btn-gold"><x-icon name="plus"/> تعرفه جدید</a>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:16px;align-items:start">
        <div style="display:flex;flex-direction:column;gap:16px">
            {{-- شرح محصول --}}
            <div class="card">
                <div class="card-h"><b>شرح محصول</b></div>
                <div class="card-b">
                    @if($product->summary)<p style="font-size:13px">{{ $product->summary }}</p>@endif
                    @if($product->description)<div style="white-space:pre-wrap;font-size:13px;color:var(--t600);line-height:2">{{ $product->description }}</div>@endif
                    <div style="display:flex;gap:18px;margin-top:12px;flex-wrap:wrap">
                        @if($product->execution_time_note)<span class="muted"><x-icon name="clock"/> {{ $product->execution_time_note }}</span>@endif
                        @if($product->support_terms)<span class="muted"><x-icon name="life"/> {{ $product->support_terms }}</span>@endif
                    </div>
                </div>
            </div>

            {{-- امکانات --}}
            <div class="card">
                <div class="card-h"><b>امکانات محصول</b> <span class="muted">({{ to_fa($product->features->count()) }} مورد)</span></div>
                <div class="card-b">
                    @can('catalog.product.edit')
                        <form method="POST" action="{{ route('admin.products.features.store', $product) }}" class="filters" style="margin-bottom:14px">
                            @csrf
                            <input type="text" name="title" placeholder="عنوان امکان جدید…" required>
                            <button type="submit" class="btn btn-sec">افزودن</button>
                        </form>
                    @endcan
                    <table class="tbl">
                        <thead><tr><th>#</th><th>عنوان</th>@can('catalog.product.edit')<th class="th-act">عملیات</th>@endcan</tr></thead>
                        <tbody>
                        @forelse($product->features as $f)
                            <tr>
                                <td>{{ to_fa($f->sort) }}</td>
                                <td>{{ $f->title }}</td>
                                @can('catalog.product.edit')
                                    <td class="td-act">
                                        <form method="POST" action="{{ route('admin.products.features.destroy', [$product, $f]) }}" class="confirm-form" data-confirm="حذف این امکان؟">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="ict dgr"><x-icon name="trash"/></button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted" style="text-align:center;padding:16px">امکانی ثبت نشده است.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
            {{-- تعرفه‌های فعال --}}
            <div class="card">
                <div class="card-h"><b>تعرفه‌های فعال جاری</b></div>
                <div class="card-b">
                    <table class="tbl">
                        <thead><tr><th>دامنه</th><th>مبلغ</th></tr></thead>
                        <tbody>
                            <tr>
                                <td><b>قیمت پایه</b></td>
                                <td>{{ $basePrice?->amount ? money_fa($basePrice->amount) : 'ثبت نشده' }}</td>
                            </tr>
                            @foreach($planPrices as $row)
                                <tr>
                                    <td>پلن {{ $row->plan->title }}</td>
                                    <td>{{ $row->price?->amount ? money_fa($row->price->amount) : 'ثبت نشده' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- پلن‌ها --}}
            <div class="card">
                <div class="card-h"><b>پلن‌های محصول</b></div>
                <div class="card-b">
                    <table class="tbl">
                        <thead><tr><th>پلن</th><th>نامک</th><th>وضعیت</th></tr></thead>
                        <tbody>
                        @forelse($product->plans as $plan)
                            <tr>
                                <td><b>{{ $plan->title }}</b>@if($plan->description)<small class="muted block">{{ $plan->description }}</small>@endif</td>
                                <td dir="ltr">{{ $plan->slug }}</td>
                                <td><span class="bdg2 {{ $plan->is_active ? 'ok' : 'gld' }}">{{ $plan->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted" style="text-align:center;padding:16px">پلنی ثبت نشده است.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- تاریخچه تعرفه (نسخه‌دار) --}}
            <div class="card">
                <div class="card-h"><b>تاریخچه تعرفه‌ها <span class="muted">(نسخه‌دار — حذف نمی‌شوند)</span></b></div>
                <div class="card-b">
                    <table class="tbl">
                        <thead><tr><th>مبلغ</th><th>پلن</th><th>از تاریخ</th><th>تا تاریخ</th><th>وضعیت</th></tr></thead>
                        <tbody>
                        @forelse($product->prices->take(10) as $price)
                            <tr>
                                <td>{{ money_fa($price->amount) }}</td>
                                <td>{{ $price->plan?->title ?? 'قیمت پایه' }}</td>
                                <td>{{ j_date($price->valid_from) }}</td>
                                <td>{{ $price->valid_to ? j_datetime($price->valid_to) : '—' }}</td>
                                <td>
                                    <span class="bdg2 {{ $price->is_active ? 'ok' : 'gld' }}">{{ $price->is_active ? 'فعال' : 'بسته‌شده' }}</span>
                                    @if($price->approved_by && ! $price->is_active && $price->valid_to === null)
                                        @can('catalog.price.approve')
                                            <form method="POST" action="{{ route('admin.prices.approve', $price) }}" style="margin-top:4px">
                                                @csrf
                                                <button type="submit" class="btn btn-sec" style="font-size:11px;padding:4px 10px">تأیید</button>
                                            </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted" style="text-align:center;padding:16px">تعرفه‌ای ثبت نشده است.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

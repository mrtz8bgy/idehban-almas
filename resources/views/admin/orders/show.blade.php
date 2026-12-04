@extends('layouts.admin')
@section('title', 'سفارش '.$order->code)

@section('content')
    <div class="page-h">
        <div>
            <h1>سفارش <code class="act">{{ $order->code }}</code></h1>
            <p>
                مشتری: <b>{{ $order->customer->display_name }}</b>
                (<a href="{{ route('admin.customers.show', $order->customer) }}">{{ $order->customer->code }}</a>)
                · منبع: {{ $order->source === 'site' ? 'وب‌سایت' : 'ثبت دستی' }}
                @if($order->ref_code) · کد معرف: <code class="act" dir="ltr">{{ $order->ref_code }}</code>@endif
                @if($order->campaign) · کمپین: {{ $order->campaign->title }}@endif
            </p>
        </div>
        <span class="bdg2 {{ $order->status->color() }}" style="font-size:13px;padding:8px 16px">{{ $order->status->label() }}</span>
    </div>

    <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:16px;align-items:start">
        <div style="display:flex;flex-direction:column;gap:16px">
            {{-- اقلام سفارش --}}
            <div class="card">
                <div class="card-h"><b>اقلام سفارش <span class="muted">(Snapshot قیمت — پس از تغییر تعرفه تغییر نمی‌کند)</span></b></div>
                <div class="card-b">
                    @if(! $order->status->isFinal() && ! in_array($order->status, [\App\Enums\OrderStatus::Paid, \App\Enums\OrderStatus::ContractSigned, \App\Enums\OrderStatus::InProject], true))
                        @can('sales.order.edit')
                            <form method="POST" action="{{ route('admin.orders.items.store', $order) }}" class="filters" style="margin-bottom:14px">
                                @csrf
                                <select id="item_product" name="product_id" required>
                                    <option value="">— انتخاب محصول —</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                    @endforeach
                                </select>
                                <select id="item_plan" name="plan_id"><option value="">— قیمت پایه —</option></select>
                                <input type="number" name="quantity" value="1" min="1" max="100" style="max-width:80px" title="تعداد">
                                <button type="submit" class="btn btn-sec">افزودن قلم</button>
                            </form>
                        @endcan
                    @endif
                    <table class="tbl">
                        <thead><tr><th>محصول</th><th>پلن</th><th>قیمت واحد</th><th>تعداد</th><th>جمع</th>@can('sales.order.edit')<th class="th-act">عملیات</th>@endcan</tr></thead>
                        <tbody>
                        @forelse($order->items as $item)
                            <tr>
                                <td><b>{{ $item->product_name }}</b>@if($item->description)<small class="muted block">{{ $item->description }}</small>@endif</td>
                                <td>{{ $item->plan_title ?? 'قیمت پایه' }}</td>
                                <td>{{ money_fa($item->unit_price) }}</td>
                                <td>{{ to_fa($item->quantity) }}</td>
                                <td>{{ money_fa($item->line_total) }}</td>
                                @can('sales.order.edit')
                                    <td class="td-act">
                                        <form method="POST" action="{{ route('admin.orders.items.destroy', [$order, $item]) }}" class="confirm-form" data-confirm="حذف این قلم و بازمحاسبه مبالغ؟">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="ict dgr"><x-icon name="trash"/></button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted" style="text-align:center;padding:16px">قلمی ثبت نشده است.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    <div style="margin-top:12px;display:flex;flex-direction:column;gap:4px;font-size:13px">
                        <div>جمع کل: <b>{{ money_fa($order->total_amount) }}</b></div>
                        <div>تخفیف: <b>{{ money_fa($order->discount_amount) }}</b></div>
                        <div style="font-size:15px">مبلغ نهایی: <b style="color:var(--gold-800)">{{ money_fa($order->final_amount) }}</b></div>
                        <div class="muted">پرداخت‌های تأییدشده: {{ money_fa($order->confirmedPaid()) }} — باقیمانده: {{ money_fa($order->remainingAmount()) }}</div>
                    </div>
                </div>
            </div>

            {{-- تخفیف --}}
            @can('sales.order.edit')
                @if(! $order->status->isFinal())
                    <div class="card">
                        <div class="card-h"><b>اعمال تخفیف مدیریتی <span class="muted">(با ثبت ممیزی)</span></b></div>
                        <div class="card-b">
                            <form method="POST" action="{{ route('admin.orders.discount', $order) }}" class="filters">
                                @csrf
                                <input type="text" name="discount_amount" dir="ltr" placeholder="مبلغ تخفیف (تومان)" required>
                                <button type="submit" class="btn btn-sec">اعمال تخفیف</button>
                            </form>
                            @error('discount_amount')<div class="err">{{ $message }}</div>@enderror
                        </div>
                    </div>
                @endif
            @endcan

            {{-- پیش‌فاکتورها --}}
            <div class="card">
                <div class="card-h">
                    <b>پیش‌فاکتورها</b>
                    @can('sales.quotation.create')
                        @if(! in_array($order->status, [\App\Enums\OrderStatus::Canceled, \App\Enums\OrderStatus::Lost, \App\Enums\OrderStatus::Delivered], true))
                            <form method="POST" action="{{ route('admin.quotations.store') }}" style="display:flex;gap:8px;align-items:center">
                                @csrf
                                <input type="hidden" name="order_id" value="{{ $order->id }}">
                                <input type="number" name="valid_days" value="7" min="1" max="90" style="width:80px" title="اعتبار (روز)">
                                <button type="submit" class="btn btn-sec">صدور پیش‌فاکتور جدید</button>
                            </form>
                        @endif
                    @endcan
                </div>
                <div class="card-b">
                    <table class="tbl">
                        <thead><tr><th>کد</th><th>نسخه</th><th>مبلغ</th><th>اعتبار تا</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
                        <tbody>
                        @forelse($order->quotations as $quotation)
                            <tr>
                                <td><code class="act">{{ $quotation->code }}</code></td>
                                <td>نسخه {{ to_fa($quotation->version) }}</td>
                                <td>{{ money_fa($quotation->total) }}</td>
                                <td>{{ $quotation->valid_until ? j_date($quotation->valid_until) : '—' }}</td>
                                <td><span class="bdg2 gld">{{ $quotation->status->label() }}</span></td>
                                <td class="td-act">
                                    <a href="{{ route('admin.quotations.show', $quotation) }}" class="ict" title="نمایش/چاپ"><x-icon name="eye"/></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted" style="text-align:center;padding:16px">پیش‌فاکتوری صادر نشده است.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- پرداخت‌ها --}}
            <div class="card">
                <div class="card-h">
                    <b>پرداخت‌های سفارش</b>
                    @can('sales.payment.create')
                        <a href="{{ route('admin.payments.create', ['order' => $order->id]) }}" class="btn btn-sec">ثبت پرداخت</a>
                    @endcan
                </div>
                <div class="card-b">
                    <table class="tbl">
                        <thead><tr><th>کد</th><th>مبلغ</th><th>روش</th><th>تاریخ</th><th>وضعیت</th></tr></thead>
                        <tbody>
                        @forelse($order->payments as $payment)
                            <tr>
                                <td><code class="act">{{ $payment->code }}</code></td>
                                <td>{{ money_fa($payment->amount) }}</td>
                                <td>{{ ['cash' => 'نقدی', 'bank_transfer' => 'انتقال بانکی', 'online' => 'درگاه آنلاین', 'cheque' => 'چک'][$payment->method] ?? $payment->method }}</td>
                                <td>{{ j_datetime($payment->paid_at) }}</td>
                                <td><span class="bdg2 {{ $payment->status === 'confirmed' ? 'ok' : ($payment->status === 'rejected' ? 'dgr' : 'warn') }}">{{ $payment->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted" style="text-align:center;padding:16px">پرداختی ثبت نشده است.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
            {{-- تغییر وضعیت --}}
            @can('sales.order.edit')
                <div class="card">
                    <div class="card-h"><b>تغییر وضعیت سفارش</b></div>
                    <div class="card-b">
                        @if($nextStatuses->isEmpty())
                            <p class="muted">این سفارش در وضعیت نهایی است و گذار وضعیت ندارد.</p>
                        @else
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="form-grid">
                                @csrf
                                <div class="fg">
                                    <select name="status" required>
                                        @foreach($nextStatuses as $st)
                                            <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="fg">
                                    <label>دلیل <small>(برای «ازدست‌رفته» و «لغوشده» الزامی)</small></label>
                                    <textarea name="reason" rows="2"></textarea>
                                </div>
                                @error('status')<div class="err">{{ $message }}</div>@enderror
                                @error('reason')<div class="err">{{ $message }}</div>@enderror
                                <div><button type="submit" class="btn btn-gold">ثبت تغییر وضعیت</button></div>
                            </form>
                        @endif
                    </div>
                </div>
            @endcan

            {{-- قرارداد مرتبط --}}
            <div class="card">
                <div class="card-h"><b>قرارداد مرتبط</b></div>
                <div class="card-b">
                    @if($order->contract)
                        <a href="{{ route('admin.contracts.show', $order->contract) }}" class="bdg2 gld">{{ $order->contract->code }}</a>
                        <span class="muted">{{ $order->contract->title }}</span>
                    @else
                        @can('sales.contract.create')
                            @if(in_array($order->status, [\App\Enums\OrderStatus::QuotationSent, \App\Enums\OrderStatus::PartiallyPaid, \App\Enums\OrderStatus::Paid], true))
                                <form method="POST" action="{{ route('admin.contracts.store') }}" class="form-grid">
                                    @csrf
                                    <input type="hidden" name="order_id" value="{{ $order->id }}">
                                    <div class="fg"><label>عنوان قرارداد</label><input type="text" name="title" value="قرارداد سفارش {{ $order->code }}"></div>
                                    <div><button type="submit" class="btn btn-gold">ایجاد قرارداد از سفارش</button></div>
                                </form>
                            @else
                                <p class="muted">ایجاد قرارداد پس از صدور/پذیرش پیش‌فاکتور یا پرداخت فعال می‌شود.</p>
                            @endif
                        @endcan
                    @endif
                </div>
            </div>

            {{-- تاریخچه وضعیت --}}
            <div class="card">
                <div class="card-h"><b>تاریخچه وضعیت</b></div>
                <div class="card-b">
                    <div>
                        @forelse($order->histories as $h)
                            <div class="timeline-item">
                                @if($h->from_status)
                                    <span class="bdg2 gld">{{ $h->from_status->label() }}</span>
                                    <span class="muted">←</span>
                                @endif
                                <span class="bdg2 {{ $h->to_status->color() }}">{{ $h->to_status->label() }}</span>
                                <b> {{ $h->user?->fullname ?? 'سیستم' }}</b>
                                @if($h->note)<p>{{ $h->note }}</p>@endif
                                <small class="muted block">{{ j_datetime($h->created_at) }}</small>
                            </div>
                        @empty
                            <p class="muted">تاریخچه‌ای موجود نیست.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- یادداشت --}}
            @if($order->note)
                <div class="card">
                    <div class="card-h"><b>یادداشت سفارش</b></div>
                    <div class="card-b"><p style="white-space:pre-wrap;font-size:13px">{{ $order->note }}</p></div>
                </div>
            @endif
        </div>
    </div>

    <script>
        (function () {
            var data = @json(collect($products)->mapWithKeys(fn ($p) => [
                $p->id => $p->activePlans->map(fn ($pl) => ['id' => $pl->id, 'title' => $pl->title])->values(),
            ]));
            var productSelect = document.getElementById('item_product');
            var planSelect = document.getElementById('item_plan');
            if (! productSelect) return;
            function fill() {
                planSelect.innerHTML = '<option value="">— قیمت پایه —</option>';
                (data[productSelect.value] || []).forEach(function (p) {
                    var o = document.createElement('option');
                    o.value = p.id; o.textContent = p.title;
                    planSelect.appendChild(o);
                });
            }
            productSelect.addEventListener('change', fill);
            fill();
        })();
    </script>
@endsection

@extends('layouts.admin')
@section('title', 'قرارداد '.$contract->code)

@section('content')
    <div class="page-h">
        <div>
            <h1>قرارداد <code class="act">{{ $contract->code }}</code></h1>
            <p>{{ $contract->title }} · مشتری: <b>{{ $contract->customer->display_name }}</b> · سفارش: {{ $contract->order?->code ?? '—' }}</p>
        </div>
        <span class="bdg2 {{ $contract->status === \App\Enums\ContractStatus::Active ? 'ok' : ($contract->status === \App\Enums\ContractStatus::Terminated ? 'dgr' : 'gld') }}" style="font-size:13px;padding:8px 16px">
            {{ $contract->status->label() }}
        </span>
    </div>

    <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:16px;align-items:start">
        <div style="display:flex;flex-direction:column;gap:16px">
            {{-- اقلام قرارداد --}}
            <div class="card">
                <div class="card-h"><b>اقلام قرارداد <span class="muted">(Snapshot از سفارش زمان ایجاد)</span></b></div>
                <div class="card-b">
                    <table class="tbl">
                        <thead><tr><th>#</th><th>شرح</th><th>مبلغ</th></tr></thead>
                        <tbody>
                        @foreach($contract->items as $item)
                            <tr>
                                <td>{{ to_fa($item->sort + 1) }}</td>
                                <td><b>{{ $item->title }}</b>@if($item->description)<small class="muted block">{{ $item->description }}</small>@endif</td>
                                <td>{{ money_fa($item->amount) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    <div style="margin-top:10px;font-size:13px">
                        مبلغ قرارداد: <b style="color:var(--gold-800)">{{ money_fa($contract->total_amount) }}</b>
                        · پرداخت تأییدشده: {{ money_fa($paidTotal) }}
                    </div>
                    @if($contract->payment_terms)
                        <div class="muted" style="margin-top:6px;font-size:12.5px">شرایط پرداخت: {{ $contract->payment_terms }}</div>
                    @endif
                </div>
            </div>

            {{-- سود تفکیکی قرارداد — فاز ۷ (docs/05 §۹) --}}
            @can('finance.report.view')
                <div class="card">
                    <div class="card-h"><b>سود قرارداد (تفکیکی)</b></div>
                    <div class="card-b">
                        <table class="tbl">
                            <tbody>
                            <tr><td>مبلغ قرارداد</td><td>{{ money_fa($profit['contract_total']) }}</td></tr>
                            <tr><td>وصولی (پرداخت تأییدشده)</td><td>{{ money_fa($profit['received']) }}</td></tr>
                            <tr><td>مانده</td><td>{{ money_fa($profit['remaining']) }}</td></tr>
                            <tr><td>هزینه مستقیم تأییدشده</td><td style="color:var(--danger)">{{ money_fa($profit['direct_costs']) }}</td></tr>
                            <tr><td>پورسانت‌های نهایی</td><td style="color:var(--danger)">{{ money_fa($profit['commissions']) }}</td></tr>
                            <tr><td><b>سود نهایی</b></td><td><b style="color: {{ $profit['profit'] >= 0 ? 'var(--ok)' : 'var(--danger)' }}">{{ money_fa($profit['profit']) }}</b></td></tr>
                            </tbody>
                        </table>
                        <p class="muted" style="margin-top:8px;font-size:12px">سود = وصولی − هزینه مستقیم تأییدشده − پورسانت‌های نهایی</p>
                    </div>
                </div>
            @endcan

            {{-- اقساط --}}
            <div class="card">
                <div class="card-h"><b>اقساط پرداخت</b></div>
                <div class="card-b">
                    @can('sales.installment.manage')
                        <details style="margin-bottom:12px">
                            <summary class="btn btn-sec" style="display:inline-flex">افزودن اقساط جدید</summary>
                            <form method="POST" action="{{ route('admin.contracts.installments', $contract) }}" class="form-grid" style="margin-top:10px">
                                @csrf
                                <div id="inst-rows"></div>
                                <div><button type="button" class="btn btn-sec" id="inst-add"><x-icon name="plus"/> افزودن ردیف</button></div>
                                <div><button type="submit" class="btn btn-gold">ذخیره اقساط</button></div>
                            </form>
                        </details>
                    @endcan
                    <table class="tbl">
                        <thead><tr><th>#</th><th>موعد</th><th>مبلغ</th><th>وضعیت</th><th>پرداخت مرتبط</th></tr></thead>
                        <tbody>
                        @forelse($contract->installments as $inst)
                            <tr>
                                <td>{{ to_fa($inst->number) }}</td>
                                <td>{{ j_date($inst->due_date) }}</td>
                                <td>{{ money_fa($inst->amount) }}</td>
                                <td>
                                    <span class="bdg2 {{ $inst->status === 'paid' ? 'ok' : ($inst->status === 'overdue' ? 'dgr' : 'gld') }}">
                                        {{ ['unpaid' => 'پرداخت‌نشده', 'paid' => 'پرداخت‌شده', 'overdue' => 'معوق', 'canceled' => 'ابطال‌شده'][$inst->status] ?? $inst->status }}
                                    </span>
                                </td>
                                <td>{{ $inst->payment?->code ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted" style="text-align:center;padding:16px">قسطی ثبت نشده است.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- پرداخت‌های قرارداد --}}
            <div class="card">
                <div class="card-h">
                    <b>پرداخت‌های قرارداد</b>
                    @can('sales.payment.create')
                        <a href="{{ route('admin.payments.create', ['contract' => $contract->id]) }}" class="btn btn-sec">ثبت پرداخت</a>
                    @endcan
                </div>
                <div class="card-b">
                    <table class="tbl">
                        <thead><tr><th>کد</th><th>مبلغ</th><th>روش</th><th>تاریخ</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
                        <tbody>
                        @forelse($contract->payments as $payment)
                            <tr>
                                <td><code class="act">{{ $payment->code }}</code></td>
                                <td>{{ money_fa($payment->amount) }}</td>
                                <td>{{ ['cash' => 'نقدی', 'bank_transfer' => 'انتقال بانکی', 'online' => 'درگاه آنلاین', 'cheque' => 'چک'][$payment->method] ?? $payment->method }}</td>
                                <td>{{ j_datetime($payment->paid_at) }}</td>
                                <td><span class="bdg2 {{ $payment->status === 'confirmed' ? 'ok' : ($payment->status === 'rejected' ? 'dgr' : 'warn') }}">{{ $payment->status->label() }}</span></td>
                                <td class="td-act"><a href="{{ route('admin.payments.show', $payment) }}" class="ict"><x-icon name="eye"/></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted" style="text-align:center;padding:16px">پرداختی ثبت نشده است.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
            {{-- اقدامات قرارداد --}}
            @can('sales.contract.edit')
                <div class="card">
                    <div class="card-h"><b>اقدامات</b></div>
                    <div class="card-b" style="display:flex;flex-direction:column;gap:10px">
                        @if(in_array($contract->status, [\App\Enums\ContractStatus::Draft, \App\Enums\ContractStatus::AwaitingSignature], true))
                            <form method="POST" action="{{ route('admin.contracts.sign', $contract) }}" class="confirm-form" data-confirm="ثبت امضای قرارداد؟">
                                @csrf
                                <button type="submit" class="btn btn-gold w-full">ثبت امضای قرارداد</button>
                            </form>
                        @endif
                        @if($contract->status === \App\Enums\ContractStatus::Active)
                            <form method="POST" action="{{ route('admin.contracts.complete', $contract) }}" class="confirm-form" data-confirm="ثبت خاتمه عادی قرارداد؟">
                                @csrf
                                <button type="submit" class="btn btn-sec w-full">خاتمه قرارداد (تکمیل)</button>
                            </form>
                            <details>
                                <summary class="btn btn-sec w-full">خاتمه با دلیل (فسخ)</summary>
                                <form method="POST" action="{{ route('admin.contracts.terminate', $contract) }}" class="form-grid" style="margin-top:10px">
                                    @csrf
                                    <div class="fg"><textarea name="reason" rows="2" placeholder="دلیل فسخ…" required></textarea></div>
                                    <div><button type="submit" class="btn btn-sec">ثبت فسخ</button></div>
                                </form>
                            </details>
                        @endif
                        @if(in_array($contract->status, [\App\Enums\ContractStatus::Completed, \App\Enums\ContractStatus::Terminated], true))
                            <p class="muted">قرارداد بسته شده است.</p>
                        @endif
                    </div>
                </div>
            @endcan

            <div class="card">
                <div class="card-h"><b>مشخصات</b></div>
                <div class="card-b" style="font-size:12.5px;display:flex;flex-direction:column;gap:6px">
                    <div>تاریخ شروع: {{ j_date($contract->start_date) }}</div>
                    <div>تاریخ پایان: {{ $contract->end_date ? j_date($contract->end_date) : '—' }}</div>
                    <div>تاریخ امضا: {{ $contract->signed_at ? j_datetime($contract->signed_at) : '—' }}</div>
                    <div>ایجادکننده: {{ $contract->creator?->fullname ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>

    @can('sales.installment.manage')
        <script>
            (function () {
                var rows = document.getElementById('inst-rows');
                var add = document.getElementById('inst-add');
                if (! rows) return;
                var i = 0;
                add.addEventListener('click', function () {
                    i++;
                    var div = document.createElement('div');
                    div.className = 'filters';
                    div.innerHTML =
                        '<input type="date" name="rows[' + i + '][due_date]" required title="موعد">' +
                        '<input type="text" name="rows[' + i + '][amount]" dir="ltr" placeholder="مبلغ (تومان)" required title="مبلغ (تومان)">';
                    rows.appendChild(div);
                });
                add.click();
            })();
        </script>
    @endcan
@endsection

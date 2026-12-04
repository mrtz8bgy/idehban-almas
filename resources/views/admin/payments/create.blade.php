@extends('layouts.admin')
@section('title', 'ثبت پرداخت')

@section('content')
    <div class="page-h"><div><h1>ثبت پرداخت جدید</h1><p>پرداخت با وضعیت «در انتظار تأیید» ثبت می‌شود و مدیر مالی آن را تأیید می‌کند</p></div></div>

    <div class="card" style="padding:20px;max-width:640px">
        <form method="POST" action="{{ route('admin.payments.store') }}" class="form-grid">
            @csrf
            <div class="fg">
                <label for="pay_to">مربوط به <span class="req">*</span></label>
                <select id="pay_to" name="pay_to" required>
                    <option value="">— انتخاب نوع —</option>
                    <option value="order" @selected(old('pay_to') === 'order' || $preselectContract === null && request()->filled('order'))>سفارش</option>
                    <option value="contract" @selected(old('pay_to') === 'contract' || $preselectContract !== null)>قرارداد</option>
                </select>
            </div>
            <div class="fg">
                <label for="order_id">سفارش</label>
                <select id="order_id" name="order_id">
                    <option value="">— انتخاب سفارش —</option>
                    @foreach($orders as $order)
                        <option value="{{ $order->id }}" @selected(old('order_id') == $order->id || request('order') == $order->id)>
                            {{ $order->code }} — {{ $order->customer->display_name }} ({{ money_fa($order->final_amount, false) }} تومان)
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="fg">
                <label for="contract_id">قرارداد</label>
                <select id="contract_id" name="contract_id">
                    <option value="">— انتخاب قرارداد —</option>
                    @foreach($contracts as $contract)
                        <option value="{{ $contract->id }}" @selected(old('contract_id') == $contract->id || (string) $preselectContract === (string) $contract->id)>
                            {{ $contract->code }} — {{ $contract->customer->display_name }} ({{ money_fa($contract->total_amount, false) }} تومان)
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="fg">
                <label for="installment_id">قسط مرتبط <small>(اختیاری — فقط برای قرارداد)</small></label>
                <select id="installment_id" name="installment_id">
                    <option value="">— بدون قسط —</option>
                </select>
                <div class="hint">با انتخاب قرارداد، اقساط پرداخت‌نشده آن نمایش داده می‌شود.</div>
            </div>
            <div class="fg" style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
                <div>
                    <label for="amount">مبلغ (تومان) <span class="req">*</span></label>
                    <input type="text" id="amount" name="amount" dir="ltr" inputmode="numeric" value="{{ old('amount') }}" required>
                    @error('amount')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label for="method">روش پرداخت <span class="req">*</span></label>
                    <select id="method" name="method">
                        @foreach(['cash' => 'نقدی', 'bank_transfer' => 'انتقال بانکی', 'online' => 'درگاه آنلاین', 'cheque' => 'چک'] as $mKey => $mLabel)
                            <option value="{{ $mKey }}" @selected(old('method') === $mKey)>{{ $mLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="fg" style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
                <div>
                    <label for="paid_at">تاریخ پرداخت</label>
                    <input type="date" id="paid_at" name="paid_at" value="{{ old('paid_at', now()->format('Y-m-d')) }}">
                </div>
                <div>
                    <label for="reference_number">شماره مرجع / پیگیری</label>
                    <input type="text" id="reference_number" name="reference_number" dir="ltr" value="{{ old('reference_number') }}">
                </div>
            </div>
            <div class="fg">
                <label for="note">یادداشت</label>
                <textarea id="note" name="note" rows="2">{{ old('note') }}</textarea>
            </div>
            @error('order_id')<div class="err">{{ $message }}</div>@enderror
            <div>
                <button type="submit" class="btn btn-gold">ثبت پرداخت</button>
                <a href="{{ route('admin.payments.index') }}" class="btn btn-sec">انصراف</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            @php
                $__instData = $contracts->loadMissing(['installments' => fn ($q) => $q->whereIn('status', ['unpaid', 'overdue'])])
                    ->mapWithKeys(fn ($c) => [$c->id => $c->installments->map(fn ($i) => [
                        'id' => $i->id, 'label' => 'قسط '.$i->number.' — '.money_fa($i->amount, false).' تومان — موعد '.$i->due_date->format('Y-m-d'),
                    ])->values()]);
            @endphp
            var installmentData = @json($__instData);
            var payTo = document.getElementById('pay_to');
            var contractSelect = document.getElementById('contract_id');
            var orderSelect = document.getElementById('order_id');
            var instSelect = document.getElementById('installment_id');
            function syncVisibility() {
                var mode = payTo.value;
                contractSelect.parentElement.style.display = mode === 'contract' ? '' : 'none';
                orderSelect.parentElement.style.display = mode === 'order' ? '' : 'none';
                instSelect.parentElement.style.display = mode === 'contract' ? '' : 'none';
                if (mode !== 'contract') { orderSelect.required = false; contractSelect.required = false; }
                if (mode === 'order') orderSelect.required = true;
                if (mode === 'contract') contractSelect.required = true;
                fillInstallments();
            }
            function fillInstallments() {
                instSelect.innerHTML = '<option value="">— بدون قسط —</option>';
                (installmentData[contractSelect.value] || []).forEach(function (i) {
                    var o = document.createElement('option');
                    o.value = i.id; o.textContent = i.label;
                    instSelect.appendChild(o);
                });
            }
            payTo.addEventListener('change', syncVisibility);
            contractSelect.addEventListener('change', fillInstallments);
            syncVisibility();
        })();
    </script>
@endsection

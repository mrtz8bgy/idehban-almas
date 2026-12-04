@extends('layouts.admin')
@section('title', 'سفارش دستی')

@section('content')
    <div class="page-h"><div><h1>ثبت سفارش دستی</h1><p>مبلغ اقلام از تعرفه فعال سرور محاسبه می‌شود — تخفیف بعداً روی سفارش اعمال می‌گردد</p></div></div>

    <div class="card" style="padding:20px;max-width:640px">
        <form method="POST" action="{{ route('admin.orders.store') }}" class="form-grid">
            @csrf
            <div class="fg">
                <label for="customer_id">مشتری <span class="req">*</span></label>
                <select id="customer_id" name="customer_id" required>
                    <option value="">— انتخاب مشتری —</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((string) $preselectCustomer === (string) $customer->id)>
                            {{ $customer->display_name }} ({{ $customer->code }})
                        </option>
                    @endforeach
                </select>
                @error('customer_id')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="fg">
                <label for="product_id">محصول <small>(اختیاری — بعداً از صفحه سفارش هم می‌توانید قلم اضافه کنید)</small></label>
                <select id="product_id" name="product_id">
                    <option value="">— بدون قلم اولیه —</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fg">
                <label for="plan_id">پلن <small>(اختیاری)</small></label>
                <select id="plan_id" name="plan_id">
                    <option value="">— قیمت پایه —</option>
                </select>
            </div>
            <div class="fg">
                <label for="note">یادداشت سفارش</label>
                <textarea id="note" name="note" rows="3">{{ old('note') }}</textarea>
            </div>
            <div>
                <button type="submit" class="btn btn-gold">ثبت سفارش</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sec">انصراف</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            var data = @json($plansByProduct);
            var productSelect = document.getElementById('product_id');
            var planSelect = document.getElementById('plan_id');
            var oldPlan = '{{ old('plan_id') }}';
            function fill() {
                var pid = productSelect.value;
                planSelect.innerHTML = '<option value="">— قیمت پایه —</option>';
                (data[pid] || []).forEach(function (p) {
                    var o = document.createElement('option');
                    o.value = p.id; o.textContent = p.title;
                    if (String(p.id) === String(oldPlan)) o.selected = true;
                    planSelect.appendChild(o);
                });
            }
            productSelect.addEventListener('change', fill);
            fill();
        })();
    </script>
@endsection

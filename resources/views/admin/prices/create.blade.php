@extends('layouts.admin')
@section('title', 'تعرفه جدید')

@section('content')
    <div class="page-h"><div><h1>ثبت تعرفه جدید</h1><p>مبلغ به تومان وارد می‌شود و در سامانه به ریال ذخیره می‌گردد</p></div></div>

    <div class="card" style="padding:20px;max-width:640px">
        <form method="POST" action="{{ route('admin.prices.store') }}" class="form-grid" enctype="multipart/form-data">
            @csrf
            <div class="fg">
                <label for="product_id">محصول <span class="req">*</span></label>
                <select id="product_id" name="product_id" data-plan-picker required>
                    <option value="">— انتخاب محصول —</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" @selected(old('product_id', $selectedProductId) == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
                @error('product_id')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="fg">
                <label for="plan_id">پلن <small>(اختیاری — خالی یعنی قیمت پایه محصول)</small></label>
                <select id="plan_id" name="plan_id">
                    <option value="">— قیمت پایه محصول —</option>
                </select>
                @error('plan_id')<div class="err">{{ $message }}</div>@enderror
                <div class="hint">پلن‌ها بر اساس محصول انتخابی به‌روزرسانی می‌شوند.</div>
            </div>
            <div class="fg">
                <label for="amount">مبلغ (تومان) <span class="req">*</span></label>
                <input type="text" id="amount" name="amount" dir="ltr" value="{{ old('amount') }}" inputmode="numeric" required>
                @error('amount')<div class="err">{{ $message }}</div>@enderror
                <div class="hint">مثال: 40000000 برای چهل میلیون تومان</div>
            </div>
            <div class="fg">
                <label for="note">یادداشت <small>(دلیل تغییر تعرفه — توصیه می‌شود)</small></label>
                <input type="text" id="note" name="note" value="{{ old('note') }}">
            </div>
            <div class="fg">
                <label for="image">تصویر تعرفه <small>(اختیاری؛ حداکثر ۴ مگابایت)</small></label>
                <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                @error('image')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <button type="submit" class="btn btn-gold">ثبت تعرفه</button>
                <a href="{{ route('admin.prices.index') }}" class="btn btn-sec">انصراف</a>
            </div>
        </form>
    </div>

    @php $plansJson = json_encode($plansByProduct, JSON_UNESCAPED_UNICODE); @endphp
    <script>
        (function () {
            var data = @json($plansByProduct);
            var productSelect = document.getElementById('product_id');
            var planSelect = document.getElementById('plan_id');
            var oldPlan = '{{ old('plan_id') }}';
            function fill() {
                var pid = productSelect.value;
                planSelect.innerHTML = '<option value="">— قیمت پایه محصول —</option>';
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

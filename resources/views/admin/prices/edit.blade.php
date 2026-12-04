@extends('layouts.admin')
@section('title', 'ویرایش تعرفه')

@section('content')
    <div class="page-h">
        <div>
            <h1>ویرایش تعرفه</h1>
            <p>{{ $price->product->name }} · {{ $price->plan?->title ?? 'قیمت پایه' }}</p>
        </div>
    </div>

    <div class="card" style="padding:20px;max-width:640px">
        <form method="POST" action="{{ route('admin.prices.update', $price) }}" class="form-grid" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="fg">
                <label for="amount">مبلغ (تومان) <span class="req">*</span></label>
                <input type="text" id="amount" name="amount" dir="ltr" value="{{ old('amount', (string) intdiv($price->amount, 10)) }}" inputmode="numeric" required>
                @error('amount')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="fg">
                <label for="note">یادداشت</label>
                <input type="text" id="note" name="note" value="{{ old('note', $price->note) }}">
                @error('note')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="fg">
                <label for="image">تصویر تعرفه <small>(اختیاری؛ حداکثر ۴ مگابایت)</small></label>
                <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                @error('image')<div class="err">{{ $message }}</div>@enderror
                @if($price->image_path)
                    <img src="{{ asset($price->image_path) }}" alt="" style="width:160px;height:110px;object-fit:cover;border-radius:10px;margin-top:8px">
                    <label style="display:flex;align-items:center;gap:8px;margin-top:8px">
                        <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                        حذف تصویر فعلی
                    </label>
                @endif
            </div>
            <div>
                <button type="submit" class="btn btn-gold">ذخیره تغییرات</button>
                <a href="{{ route('admin.prices.index') }}" class="btn btn-sec">انصراف</a>
            </div>
        </form>
    </div>
@endsection

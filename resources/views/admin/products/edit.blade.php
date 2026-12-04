@extends('layouts.admin')
@section('title', 'ویرایش محصول')

@section('content')
    <div class="page-h"><div><h1>ویرایش «{{ $product->name }}»</h1><p>کد محصول: {{ $product->code }}</p></div></div>
    <div class="card" style="padding:20px">
        @include('admin.products._form', ['action' => route('admin.products.update', $product)])
    </div>
@endsection

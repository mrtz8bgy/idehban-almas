@extends('layouts.admin')
@section('title', 'ویرایش اسلاید')

@section('content')
    <div class="page-h"><div><h1>ویرایش اسلاید</h1></div></div>
    @include('admin.slider._form', ['action' => route('admin.slider.update', $slide)])
@endsection

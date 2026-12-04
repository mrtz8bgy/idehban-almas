@extends('layouts.admin')
@section('title', 'افزودن اسلاید')

@section('content')
    <div class="page-h"><div><h1>افزودن اسلاید به اسلایدر</h1></div></div>
    @include('admin.slider._form', ['action' => route('admin.slider.store')])
@endsection

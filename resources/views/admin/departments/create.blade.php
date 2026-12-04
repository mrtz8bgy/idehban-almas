@extends('layouts.admin')
@section('title', 'افزودن واحد')

@section('content')
    <div class="page-h"><div><h1>افزودن واحد سازمانی</h1></div></div>
    @include('admin.departments._form', ['action' => route('admin.departments.store')])
@endsection

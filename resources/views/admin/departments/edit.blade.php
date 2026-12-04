@extends('layouts.admin')
@section('title', 'ویرایش واحد')

@section('content')
    <div class="page-h"><div><h1>ویرایش واحد: {{ $department->title }}</h1></div></div>
    @include('admin.departments._form', ['action' => route('admin.departments.update', $department)])
@endsection

@extends('layouts.admin')
@section('title', 'افزودن شرح وظیفه')

@section('content')
    <div class="page-h"><div><h1>افزودن شرح وظیفه</h1></div></div>
    @include('admin.job-descriptions._form', ['action' => route('admin.job-descriptions.store')])
@endsection

@extends('layouts.admin')
@section('title', 'ویرایش شرح وظیفه')

@section('content')
    <div class="page-h"><div><h1>ویرایش شرح وظیفه: {{ $jd->title }}</h1></div></div>
    @include('admin.job-descriptions._form', ['action' => route('admin.job-descriptions.update', $jd)])
@endsection

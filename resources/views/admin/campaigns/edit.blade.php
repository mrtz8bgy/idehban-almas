@extends('layouts.admin')
@section('title', 'ویرایش کمپین')

@section('content')
    <div class="page-h"><div><h1>ویرایش «{{ $campaign->title }}»</h1><p>کد کمپین: {{ $campaign->slug }}</p></div></div>
    <div class="card" style="padding:20px">
        @include('admin.campaigns._form', ['action' => route('admin.campaigns.update', $campaign), 'campaign' => $campaign])
    </div>
@endsection

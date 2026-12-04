@extends('layouts.admin')
@section('title', 'ویرایش سرنخ')

@section('content')
    <div class="page-h">
        <div><h1>ویرایش سرنخ: {{ $lead->full_name }}</h1><p>کد: {{ $lead->code }} · مرحله فعلی: {{ $lead->status?->title }}</p></div>
        <a href="{{ route('admin.leads.show', $lead) }}" class="btn btn-sec">بازگشت به جزئیات</a>
    </div>
    @include('admin.leads._form', ['action' => route('admin.leads.update', $lead)])
@endsection

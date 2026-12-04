@extends('layouts.admin')
@section('title', 'انتساب جدید')

@section('content')
    <div class="page-h"><div><h1>انتساب جدید شرح وظیفه</h1></div></div>

    <form method="POST" action="{{ route('admin.job-assignments.store') }}" class="form-grid">
        @csrf
        <div class="card">
            <div class="card-b grid-form">
                <x-select name="job_description_id" label="شرح وظیفه" required
                          :options="$descriptions->pluck('title', 'id')->all()"/>
                <x-select name="user_id" label="کارمند" required :options="$users->pluck('fullname', 'id')->all()"/>
                <x-select name="supervisor_id" label="مدیر ناظر" :options="$users->pluck('fullname', 'id')->all()"/>
                <x-input name="started_at" label="تاریخ شروع" type="date" required/>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-gold">ذخیره انتساب</button>
            <a href="{{ route('admin.job-assignments.index') }}" class="btn btn-sec">انصراف</a>
        </div>
    </form>
@endsection

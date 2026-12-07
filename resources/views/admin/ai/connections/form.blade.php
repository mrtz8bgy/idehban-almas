@extends('layouts.admin')
@section('title', 'اتصال جدید')

@section('content')
    <div class="page-h"><div><h1>اتصال جدید MCP</h1><p>برای ChatGPT یا هر کلاینت استاندارد MCP با OAuth 2.1 + PKCE</p></div></div>
    @include('admin.ai._nav')
    <div class="card"><div class="card-b">
        <form method="POST" action="{{ route('admin.ai.connections.store') }}" class="form-grid" style="max-width:820px">
            @csrf
            @include('admin.ai.connections._fields')
            <div class="form-actions"><button type="submit" class="btn btn-gold">ایجاد اتصال</button><a href="{{ route('admin.ai.connections.index') }}" class="btn btn-sec">انصراف</a></div>
        </form>
    </div></div>
@endsection

@extends('layouts.admin')
@section('title', 'جست‌وجو')

@section('content')
    <div class="page-h">
        <div><h1>نتایج جست‌وجو@if($q): «{{ $q }}»@endif</h1></div>
    </div>

    <form method="GET" class="filters card-b">
        <input type="text" name="q" value="{{ $q }}" placeholder="عبارت جست‌وجو…" autofocus>
        <button type="submit" class="btn btn-sec">جست‌وجو</button>
    </form>

    @if($results['customers']->isNotEmpty())
        <div class="card mt">
            <div class="card-h"><b>مشتریان</b></div>
            <table class="tbl">
                <thead><tr><th>کد</th><th>نام</th><th>موبایل</th><th></th></tr></thead>
                <tbody>
                @foreach($results['customers'] as $customer)
                    <tr>
                        <td><code class="act">{{ $customer->code }}</code></td>
                        <td><b>{{ $customer->display_name }}</b></td>
                        <td dir="ltr">{{ to_fa($customer->mobile) }}</td>
                        <td><a href="{{ route('admin.customers.show', $customer) }}" class="ict"><x-icon name="eye"/></a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($results['leads']->isNotEmpty())
        <div class="card mt">
            <div class="card-h"><b>سرنخ‌ها</b></div>
            <table class="tbl">
                <thead><tr><th>کد</th><th>نام</th><th>موبایل</th><th>مرحله</th><th></th></tr></thead>
                <tbody>
                @foreach($results['leads'] as $lead)
                    <tr>
                        <td><code class="act">{{ $lead->code }}</code></td>
                        <td><b>{{ $lead->full_name }}</b></td>
                        <td dir="ltr">{{ to_fa($lead->mobile) }}</td>
                        <td><x-badge color="{{ $lead->status?->color }}">{{ $lead->status?->title }}</x-badge></td>
                        <td><a href="{{ route('admin.leads.show', $lead) }}" class="ict"><x-icon name="eye"/></a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($results['users']->isNotEmpty())
        <div class="card mt">
            <div class="card-h"><b>کاربران</b></div>
            <table class="tbl">
                <thead><tr><th>نام</th><th>موبایل</th><th>وضعیت</th><th></th></tr></thead>
                <tbody>
                @foreach($results['users'] as $user)
                    <tr>
                        <td><b>{{ $user->fullname }}</b></td>
                        <td dir="ltr">{{ to_fa($user->mobile) }}</td>
                        <td>@php $st = $user->status(); @endphp<x-badge color="{{ $st->color() }}">{{ $st->label() }}</x-badge></td>
                        <td><a href="{{ route('admin.users.edit', $user) }}" class="ict"><x-icon name="edit"/></a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if(mb_strlen($q) >= 2 && $results['customers']->isEmpty() && $results['leads']->isEmpty() && $results['users']->isEmpty())
        <div class="card mt">
            <div class="card-b"><div class="empty"><x-icon name="search"/><p>نتیجه‌ای یافت نشد.</p></div></div>
        </div>
    @endif
@endsection

@extends('layouts.admin')
@section('title', 'انتساب وظایف')

@section('content')
    <div class="page-h">
        <div><h1>انتساب شرح وظایف</h1><p>پیوند شرح وظیفه با کارکنان و مدیر ناظر</p></div>
        @can('org.job_description.create')
            <a href="{{ route('admin.job-assignments.create') }}" class="btn btn-gold"><x-icon name="plus"/> انتساب جدید</a>
        @endcan
    </div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>کارمند</th><th>شرح وظیفه</th><th>مدیر ناظر</th><th>شروع</th><th>پایان</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($assignments as $asg)
                <tr>
                    <td><b>{{ $asg->user?->fullname ?? '—' }}</b></td>
                    <td>{{ $asg->description?->title ?? '—' }}</td>
                    <td>{{ $asg->supervisor?->fullname ?? '—' }}</td>
                    <td>{{ j_date($asg->started_at) }}</td>
                    <td>{{ j_date($asg->ended_at) }}</td>
                    <td>
                        @if($asg->status === 'active')<x-badge color="ok">جاری</x-badge>@else<x-badge>بسته</x-badge>@endif
                    </td>
                    <td class="td-act">
                        <div class="acts">
                            @if($asg->status === 'active')
                                <form action="{{ route('admin.job-assignments.update', $asg) }}" method="POST" data-confirm="بستن این انتساب؟">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="closed">
                                    <input type="hidden" name="ended_at" value="{{ now()->toDateString() }}">
                                    <button class="ict warn" title="بستن انتساب"><x-icon name="lock"/></button>
                                </form>
                            @endif
                            <form action="{{ route('admin.job-assignments.destroy', $asg) }}" method="POST" data-confirm="حذف انتساب؟">
                                @csrf @method('DELETE')
                                <button class="ict dgr" title="حذف"><x-icon name="trash"/></button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty"><x-icon name="briefcase"/><p>هنوز انتسابی ثبت نشده است.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $assignments->links('vendor.pagination.default') }}
    </div>
@endsection

@extends('layouts.admin')
@section('title', 'کاربران')

@section('content')
    <div class="page-h">
        <div><h1>کاربران</h1><p>مدیریت حساب‌های کاربری سامانه</p></div>
        @can('org.user.create')
            <a href="{{ route('admin.users.create') }}" class="btn btn-gold"><x-icon name="plus"/> کاربر جدید</a>
        @endcan
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: نام، موبایل، ایمیل…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                <option value="active" @selected($filters['status'] === 'active')>فعال</option>
                <option value="inactive" @selected($filters['status'] === 'inactive')>غیرفعال</option>
                <option value="blocked" @selected($filters['status'] === 'blocked')>مسدود</option>
            </select>
            <select name="role">
                <option value="">همه نقش‌ها</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" @selected((string) $filters['role'] === (string) $role->id)>{{ $role->title }}</option>
                @endforeach
            </select>
            <select name="department">
                <option value="">همه واحدها</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((string) $filters['department'] === (string) $dept->id)>{{ $dept->title }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr>
                <th>کاربر</th><th>موبایل</th><th>نقش‌ها</th><th>واحد</th><th>عضویت</th><th>وضعیت</th><th class="th-act">عملیات</th>
            </tr></thead>
            <tbody>
            @forelse($users as $user)
                <tr>
                    <td>
                        <div class="cell-user">
                            @if($user->avatar_path)
                                <img src="{{ asset('storage/'.$user->avatar_path) }}" class="ava" alt="">
                            @else
                                <span class="ava txt">{{ mb_substr($user->fullname, 0, 1) }}</span>
                            @endif
                            <div><b>{{ $user->fullname }}</b>@if($user->email)<small>{{ $user->email }}</small>@endif</div>
                        </div>
                    </td>
                    <td dir="ltr">{{ to_fa($user->mobile) }}</td>
                    <td>
                        @if($user->isSuperAdmin())
                            <x-badge color="gld">مدیر کل</x-badge>
                        @else
                            @forelse($user->roles as $role)<x-badge>{{ $role->title }}</x-badge>@empty<span class="muted">—</span>@endforelse
                        @endif
                    </td>
                    <td>{{ $user->department?->title ?? '—' }}</td>
                    <td>{{ j_date($user->joined_at ?: $user->created_at) }}</td>
                    <td>
                        @php $st = $user->status(); @endphp
                        <x-badge color="{{ $st->color() }}">{{ $st->label() }}</x-badge>
                    </td>
                    <td class="td-act">
                        <div class="acts">
                            @can('org.user.edit')
                                <a href="{{ route('admin.users.edit', $user) }}" class="ict" title="ویرایش"><x-icon name="edit"/></a>
                                @if($user->isActive())
                                    <form action="{{ route('admin.users.status', $user) }}" method="POST" data-confirm="این کاربر غیرفعال و از همه نشست‌ها خارج می‌شود. ادامه؟">
                                        @csrf
                                        <input type="hidden" name="status" value="inactive">
                                        <button class="ict warn" title="غیرفعال‌سازی"><x-icon name="lock"/></button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.users.status', $user) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status" value="active">
                                        <button class="ict ok" title="فعال‌سازی"><x-icon name="check"/></button>
                                    </form>
                                @endif
                            @endcan
                            @can('org.user.delete')
                                @if($user->id !== auth()->id())
                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST" data-confirm="حذف کاربر «{{ $user->fullname }}»؟">
                                        @csrf @method('DELETE')
                                        <button class="ict dgr" title="حذف"><x-icon name="trash"/></button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty"><x-icon name="users"/><p>کاربری یافت نشد.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $users->links('vendor.pagination.default') }}
    </div>
@endsection

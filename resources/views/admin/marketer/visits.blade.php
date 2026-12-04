@extends('layouts.admin')
@section('title', 'بازدیدهای لینک من')

@section('content')
    <div class="page-h"><div><h1>بازدیدهای لینک معرف</h1><p>کد شما: {{ $marketer->code }} — {{ to_fa($visits->total()) }} بازدید ثبت‌شده</p></div></div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>#</th><th>کد دریافت‌شده</th><th>زمان</th><th>اثر انگشت IP</th></tr></thead>
            <tbody>
            @forelse($visits as $visit)
                <tr>
                    <td>{{ to_fa($visits->firstItem() + $loop->index) }}</td>
                    <td><code class="act" dir="ltr">{{ $visit->code }}</code></td>
                    <td>{{ j_datetime($visit->visited_at) }}</td>
                    <td dir="ltr" class="muted">{{ substr($visit->ip_hash, 0, 12) }}…</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted" style="text-align:center;padding:24px">هنوز بازدیدی ثبت نشده است — لینک خود را منتشر کنید.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $visits->links() }}
@endsection

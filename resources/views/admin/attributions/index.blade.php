@extends('layouts.admin')
@section('title', 'انتساب‌های بازاریابی')

@section('content')
    <div class="page-h">
        <div><h1>انتساب سفارش‌ها</h1><p>کد معرف خام سفارش‌های سایت اینجا به بازاریاب متصل می‌شود — انتساب قطعی با اولین پرداخت تأییدشده</p></div>
        @can('mlm.attribution.override')
            <button type="button" class="btn btn-gold" onclick="document.getElementById('assign-modal').classList.add('open')"><x-icon name="plus"/> انتساب/اصلاح دستی</button>
        @endcan
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: کد سفارش یا کد معرف…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                <option value="attributed" @selected($filters['status'] === 'attributed')>ثبت‌شده</option>
                <option value="confirmed" @selected($filters['status'] === 'confirmed')>قطعی (پرداخت‌دار)</option>
                <option value="void" @selected($filters['status'] === 'void')>ابطال‌شده</option>
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>سفارش</th><th>مشتری</th><th>کد خام</th><th>بازاریاب</th><th>منبع</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
            <tbody>
            @forelse($attributions as $a)
                <tr>
                    <td><code class="act">{{ $a->order->code }}</code></td>
                    <td>{{ $a->order->customer->display_name ?? '—' }}</td>
                    <td><code class="act" dir="ltr">{{ $a->code ?? '—' }}</code></td>
                    <td>
                        @if($a->marketer)
                            {{ $a->marketer->user->fullname }} <small class="muted" dir="ltr">({{ $a->marketer->code }})</small>
                        @else
                            <span class="bdg2 dgr">بدون بازاریاب</span>
                        @endif
                    </td>
                    <td><span class="bdg2 {{ $a->source === 'manual' ? 'gld' : 'new' }}">{{ ['link' => 'لینک', 'qr' => 'QR', 'manual' => 'دستی'][$a->source] ?? $a->source }}</span></td>
                    <td>
                        <span class="bdg2 {{ $a->status === 'confirmed' ? 'ok' : ($a->status === 'void' ? 'dgr' : 'warn') }}">
                            {{ ['attributed' => 'ثبت‌شده', 'confirmed' => 'قطعی', 'void' => 'ابطال‌شده'][$a->status] ?? $a->status }}
                        </span>
                    </td>
                    <td>{{ j_datetime($a->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">انتسابی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $attributions->links() }}

    @can('mlm.attribution.override')
        <div class="modal" id="assign-modal">
            <div class="modal-box">
                <div class="modal-h"><b>انتساب/اصلاح دستی سفارش به بازاریاب</b><button type="button" class="toast-x" onclick="document.getElementById('assign-modal').classList.remove('open')"><x-icon name="x"/></button></div>
                <form method="POST" action="{{ route('admin.attributions.assign') }}" class="form-grid">
                    @csrf
                    <div class="fg">
                        <label>سفارش <span class="req">*</span></label>
                        <select name="order_id" required>
                            <option value="">— انتخاب سفارش —</option>
                            @foreach(\App\Models\Order::with('customer:id,display_name')->latest()->take(100)->get() as $o)
                                <option value="{{ $o->id }}">{{ $o->code }} — {{ $o->customer->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fg">
                        <label>بازاریاب <span class="req">*</span></label>
                        <select name="marketer_id" required>
                            <option value="">— انتخاب بازاریاب —</option>
                            @foreach(\App\Models\Marketer::with('user:id,fullname')->where('status', 'approved')->get() as $m)
                                <option value="{{ $m->id }}">{{ $m->code }} — {{ $m->user->fullname }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><button type="submit" class="btn btn-gold">ثبت انتساب</button></div>
                </form>
            </div>
        </div>
    @endcan
@endsection

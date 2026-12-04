@extends('layouts.admin')
@section('title', 'درخت شبکه بازاریابی')

@section('content')
    <div class="page-h">
        <div><h1>درخت شبکه بازاریابی</h1>
            <p>{{ $scope === 'all' ? 'نمای کامل شبکه — همه شاخه‌ها' : 'زیرمجموعه شما' }}
                · {{ to_fa($stats['total']) }} بازاریاب ({{ to_fa($stats['approved']) }} فعال، {{ to_fa($stats['pending']) }} در انتظار)</p>
        </div>
        @can('mlm.network.manage')
            <button type="button" class="btn btn-gold" onclick="document.getElementById('add-marketer-modal').classList.add('open')">
                <x-icon name="plus"/> افزودن بازاریاب
            </button>
        @endcan
    </div>

    {{-- کارت آماری شبکه --}}
    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="network"/></div><h3>کل بازاریابان</h3><div class="v">{{ to_fa($stats['total']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="check"/></div><h3>بازاریابان فعال</h3><div class="v">{{ to_fa($stats['approved']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="clock"/></div><h3>در انتظار تأیید</h3><div class="v">{{ to_fa($stats['pending']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="diamond"/></div><h3>کد معرف اختصاصی</h3><div class="v small">{{ $myMarketer?->code ?? '—' }}</div></div>
    </div>

    {{-- درخت --}}
    <div class="card">
        <div class="card-h"><b>ساختار درختی شبکه</b><span class="muted">برای باز/بسته کردن شاخه‌ها روی گره کلیک کنید</span></div>
        <div class="card-b">
            @include('admin.network._tree_nodes', ['nodes' => $tree, 'depth' => 0])
        </div>
    </div>

    {{-- مودال افزودن بازاریاب --}}
    @can('mlm.network.manage')
        <div class="modal" id="add-marketer-modal">
            <div class="modal-box">
                <div class="modal-h"><b>افزودن بازاریاب از کاربران موجود</b><button type="button" class="toast-x" onclick="document.getElementById('add-marketer-modal').classList.remove('open')"><x-icon name="x"/></button></div>
                <form method="POST" action="{{ route('admin.network.marketers.store') }}" class="form-grid">
                    @csrf
                    <div class="fg">
                        <label>کاربر <span class="req">*</span></label>
                        <select name="user_id" required>
                            <option value="">— انتخاب کاربر —</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->fullname }} ({{ $u->mobile }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fg">
                        <label>معرف (والد در درخت)</label>
                        <select name="parent_marketer_id">
                            <option value="">— بدون معرف (ریشه شبکه) —</option>
                            @foreach($users as $u)@continue(true)@endforeach
                            @foreach(\App\Models\Marketer::with('user')->get() as $m)
                                <option value="{{ $m->id }}">{{ $m->code }} — {{ $m->user->fullname }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-gold">ایجاد بازاریاب</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan

    <script>
        document.addEventListener('click', function (e) {
            var toggle = e.target.closest('[data-node-toggle]');
            if (toggle) {
                var li = toggle.closest('li');
                li.classList.toggle('collapsed');
                e.preventDefault();
            }
        });
    </script>
@endsection

@extends('layouts.admin')
@section('title', 'داشبورد')

@section('content')
    <div class="page-h">
        <div>
            <h1>سلام، {{ auth()->user()->fullname }} 👋</h1>
            <p>{{ j_human(now()) }} — نمای کلی بر اساس مجوزهای شما</p>
        </div>
    </div>

    <div class="kpis">
        @forelse($stats as $stat)
            @php $trendDir = $loop->index % 2 === 0 ? 'up' : 'down'; @endphp
            <div class="kpi">
                <div class="ic"><x-icon name="{{ $stat['icon'] }}"/></div>
                <h3>{{ $stat['title'] }}</h3>
                <div class="v">{{ $stat['value'] }}</div>
            </div>
        @empty
            <div class="kpi">
                <div class="ic"><x-icon name="diamond"/></div>
                <h3>سامانه آماده است</h3>
                <div class="v small">برند ایده‌بان الماس</div>
                <p class="muted">فاز ۱ — زیرساخت و هسته</p>
            </div>
        @endforelse
    </div>

    {{-- نمودار ۶ ماه اخیر — داده واقعی سفارش‌ها --}}
    @if($salesChart->isNotEmpty())
        <div class="card" style="margin-bottom:20px">
            <div class="card-h"><b>روند سفارش‌ها — ۶ ماه اخیر</b><a href="{{ route('admin.orders.index') }}">فهرست سفارش‌ها ›</a></div>
            <div class="card-b">
                <x-chart-bars :data="$salesChart->map(fn ($m) => ['label' => 'ماه '.$m['label'], 'value' => $m['orders']])->all()" legend="تعداد سفارش ثبت‌شده در ماه"/>
            </div>
        </div>
    @endif

    {{-- آخرین سفارش‌ها --}}
    @if($recentOrders->isNotEmpty())
        <div class="card" style="margin-bottom:20px">
            <div class="card-h"><b>آخرین سفارش‌ها</b><a href="{{ route('admin.orders.index') }}">همه سفارش‌ها ›</a></div>
            <table class="tbl">
                <thead><tr><th>کد</th><th>مشتری</th><th>محصول</th><th>مبلغ نهایی</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
                <tbody>
                @foreach($recentOrders as $order)
                    <tr>
                        <td><a href="{{ route('admin.orders.show', $order) }}"><code class="act">{{ $order->code }}</code></a></td>
                        <td>{{ $order->customer->display_name }}</td>
                        <td>{{ $order->items->first()?->product_name ?? '—' }}</td>
                        <td>{{ money_fa($order->final_amount) }}</td>
                        <td><span class="bdg2 {{ $order->status->color() }}">{{ $order->status->label() }}</span></td>
                        <td>{{ j_datetime($order->created_at) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($recentAudit->isNotEmpty())
        <div class="card" style="margin-bottom:20px">
            <div class="card-h"><b>آخرین رخدادهای ممیزی</b><a href="{{ route('admin.audit.index') }}">همه رخدادها ›</a></div>
            <table class="tbl">
                <thead><tr><th>زمان</th><th>کاربر</th><th>عملیات</th><th>ماژول</th></tr></thead>
                <tbody>
                @foreach($recentAudit as $log)
                    <tr>
                        <td>{{ j_datetime($log->created_at) }}</td>
                        <td>{{ $log->user?->fullname ?? 'سیستم' }}</td>
                        <td><code class="act">{{ $log->action }}</code></td>
                        <td>{{ $log->module }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="grid2">
        <div class="card">
            <div class="card-h"><b>دسترسی سریع</b></div>
            <div class="quick">
                @if(auth()->user()->can('org.user.create'))
                    <a href="{{ route('admin.users.create') }}" class="qk"><x-icon name="plus"/><span>کاربر جدید</span></a>
                @endif
                @if(auth()->user()->can('org.role.view'))
                    <a href="{{ route('admin.roles.index') }}" class="qk"><x-icon name="shield"/><span>نقش‌ها</span></a>
                @endif
                @if(auth()->user()->can('org.department.view'))
                    <a href="{{ route('admin.departments.index') }}" class="qk"><x-icon name="building"/><span>واحدهای سازمانی</span></a>
                @endif
                @if(auth()->user()->can('system.setting.view'))
                    <a href="{{ route('admin.settings.edit') }}" class="qk"><x-icon name="settings"/><span>تنظیمات</span></a>
                @endif
                @if(auth()->user()->can('system.audit.view'))
                    <a href="{{ route('admin.audit.index') }}" class="qk"><x-icon name="list"/><span>ممیزی</span></a>
                @endif
            </div>
        </div>
        <div class="card">
            <div class="card-h"><b>پیگیری‌ها و یادآورهای امروز</b></div>
            <div class="tasks">
                @forelse($followUps as $act)
                    <div class="tk">
                        <span class="st bdg2 warn">پیگیری</span>
                        <div>
                            <b>{{ $act->title }}</b>
                            <small>@if($act->customer) <a href="{{ route('admin.customers.show', $act->customer) }}">{{ $act->customer->code }} — {{ $act->customer->display_name }}</a> · @endif {{ j_datetime($act->next_follow_up_at) }}</small>
                        </div>
                    </div>
                @endforeach
                @foreach($myReminders as $rem)
                    <div class="tk">
                        <span class="st bdg2 new">یادآور</span>
                        <div>
                            <b>{{ $rem->title }}</b>
                            <small>{{ j_datetime($rem->due_at) }}</small>
                        </div>
                    </div>
                @endforeach
                @if($followUps->isEmpty() && $myReminders->isEmpty())
                    <div class="empty small"><x-icon name="clock"/><p>پیگیری یا یادآوری برای امروز ندارید.</p></div>
                @endif
            </div>
        </div>
    </div>
@endsection

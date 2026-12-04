@extends('layouts.admin')
@section('title', 'هزینه‌های پروژه')

@section('content')
    <div class="page-h">
        <div><h1>هزینه‌های پروژه</h1>
            <p>{{ $fullAccess ? 'نمای کامل — تأیید هزینه‌ها با مدیر مالی است' : 'محدوده شما: پروژه‌های مدیریت‌شده یا عضو' }}</p></div>
    </div>


    @if($errors->any())<div class="toast dgr">{{ $errors->first() }}</div>@endif

    @can('finance.expense.create')
        <div class="card">
            <div class="card-h"><b>ثبت هزینه</b></div>
            <form method="POST" action="{{ route('admin.costs.store') }}" class="filters" style="align-items:flex-end">
                @csrf
                <label>پروژه (اختیاری)
                    <select name="project_id">
                        <option value="">— بدون پروژه —</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->title }}</option>
                        @endforeach
                    </select>
                </label>
                <label>دسته هزینه
                    <select name="category_id" required>
                        @foreach(\App\Models\FinancialCategory::where('type', 'expense')->where('is_active', true)->orderBy('title')->get() as $c)
                            <option value="{{ $c->id }}">{{ $c->title }}</option>
                        @endforeach
                    </select>
                </label>
                <label>عنوان <input type="text" name="title" required maxlength="200"></label>
                <label>مبلغ (تومان) <input type="number" name="amount" required min="1" step="1"></label>
                <label>تاریخ خرج <input type="date" name="spent_at" required value="{{ now()->toDateString() }}"></label>
                <label>نوع
                    <select name="cost_type">
                        @foreach($costTypes as $ct)
                            <option value="{{ $ct->value }}">{{ $ct->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="chk"><input type="checkbox" name="billable_to_customer" value="1"> قابل صدور به مشتری</label>
                <button type="submit" class="btn btn-gold"><x-icon name="plus"/> ثبت</button>
            </form>
            <p class="muted">پس از تأیید مالی، هزینه وارد دفتر کل می‌شود و برای قراردادِ متصل در «سود قرارداد» با نرخ مستقیم لحاظ می‌شود.</p>
        </div>
    @endcan

    <div class="card">
        <form method="GET" class="filters">
            <select name="project">
                <option value="">همه پروژه‌ها</option>
                @foreach($projects as $p)
                    <option value="{{ $p->id }}" @selected((string) $filters['project'] === (string) $p->id)>{{ $p->code }} — {{ $p->title }}</option>
                @endforeach
            </select>
            <select name="cost_type">
                <option value="">همه انواع</option>
                @foreach($costTypes as $ct)
                    <option value="{{ $ct->value }}" @selected($filters['cost_type'] === $ct->value)>{{ $ct->label() }}</option>
                @endforeach
            </select>
            <select name="state">
                <option value="">همه وضعیت‌ها</option>
                <option value="pending" @selected($filters['state'] === 'pending')>در انتظار تأیید</option>
                <option value="approved" @selected($filters['state'] === 'approved')>تأییدشده</option>
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>عنوان</th><th>پروژه/قرارداد</th><th>دسته</th><th>مبلغ</th><th>نوع</th><th>تاریخ خرج</th><th>وضعیت</th><th style="width:170px">عملیات</th></tr></thead>
            <tbody>
            @forelse($costs as $c)
                <tr>
                    <td><b>{{ $c->title }}</b>@if($c->billable_to_customer)<br><small class="bdg2 gld">قابل صدور به مشتری</small>@endif</td>
                    <td>
                        @if($c->project) <a href="{{ route('admin.projects.show', $c->project) }}"><code class="act">{{ $c->project->code }}</code></a>
                        @elseif($c->contract) <code class="act">{{ $c->contract->code }}</code>
                        @else <span class="muted">عمومی</span>
                        @endif
                    </td>
                    <td>{{ $c->category?->title }}</td>
                    <td><b>{{ money_fa($c->amount) }}</b></td>
                    <td><span class="bdg2 {{ $c->cost_type->color() }}">{{ $c->cost_type->label() }}</span></td>
                    <td>{{ j_date($c->spent_at) }}</td>
                    <td>
                        @if($c->approved_by)<span class="bdg2 ok">تأییدشده — {{ $c->approver?->fullname }}</span>
                        @else<span class="bdg2 dgr">در انتظار تأیید</span>@endif
                    </td>
                    <td>
                        @can('finance.expense.edit')
                            @if(!$c->approved_by)
                                <form method="POST" action="{{ route('admin.costs.approve', $c) }}" style="display:inline">@csrf
                                    <button type="submit" class="btn btn-gold">تأیید</button>
                                </form>
                                <details class="inline-edit">
                                    <summary class="btn btn-sec">ویرایش</summary>
                                    <form method="POST" action="{{ route('admin.costs.update', $c) }}" class="filters" style="margin-top:8px">
                                        @csrf @method('PUT')
                                        <input type="text" name="title" value="{{ $c->title }}" required maxlength="200">
                                        <input type="number" name="amount" value="{{ $c->amount / 10 }}" required min="1" step="1">
                                        <select name="category_id">
                                            @foreach(\App\Models\FinancialCategory::where('type', 'expense')->where('is_active', true)->orderBy('title')->get() as $cat)
                                                <option value="{{ $cat->id }}" @selected($c->category_id === $cat->id)>{{ $cat->title }}</option>
                                            @endforeach
                                        </select>
                                        <select name="cost_type">
                                            @foreach($costTypes as $ct)
                                                <option value="{{ $ct->value }}" @selected($c->cost_type === $ct)>{{ $ct->label() }}</option>
                                            @endforeach
                                        </select>
                                        <label class="chk"><input type="checkbox" name="billable_to_customer" value="1" @checked($c->billable_to_customer)> قابل صدور</label>
                                        <button type="submit" class="btn btn-gold">ذخیره</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('admin.costs.destroy', $c) }}" style="display:inline" onsubmit="return confirm('حذف هزینه؟')">@csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sec">حذف</button>
                                </form>
                            @else
                                <span class="muted">قطعی</span>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted" style="text-align:center;padding:24px">هزینه‌ای ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $costs->links() }}
@endsection

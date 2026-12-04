@extends('layouts.admin')
@section('title', 'پرونده مشتری')

@section('content')
    <div class="page-h">
        <div>
            <h1>{{ $customer->display_name }}</h1>
            <p>
                <code class="act">{{ $customer->code }}</code>
                · {{ \App\Enums\CustomerType::from($customer->type)->label() }}
                · مسئول پرونده: <b>{{ $customer->owner?->fullname }}</b>
                @if($customer->referrer) · معرف: {{ $customer->referrer->fullname }} @endif
            </p>
        </div>
        <div style="display:flex;gap:8px">
            @can('crm.customer.edit')
                <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-sec"><x-icon name="edit"/> ویرایش</a>
            @endcan
            @can('crm.customer.transfer')
                <button type="button" class="btn btn-sec" data-modal-open="transfer-modal"><x-icon name="users"/> انتقال مالکیت</button>
            @endcan
        </div>
    </div>

    <div class="tabs" data-tabs>
        <span class="on" data-tab-btn="tab-overview">اطلاعات پرونده</span>
        <span data-tab-btn="tab-activities">فعالیت‌ها و تماس‌ها</span>
        <span data-tab-btn="tab-contacts">مخاطبین</span>
        <span data-tab-btn="tab-notes">یادداشت‌ها</span>
        <span data-tab-btn="tab-orders">سفارش‌ها</span>
    </div>

    {{-- ============ تب اطلاعات ============ --}}
    <div data-tab-panel id="tab-overview">
        <div class="grid2">
            <div class="card">
                <div class="card-h"><b>مشخصات تماس و کسب‌وکار</b></div>
                <table class="tbl">
                    <tbody>
                    <tr><td>موبایل</td><td dir="ltr"><b>{{ to_fa($customer->mobile) }}</b></td></tr>
                    <tr><td>تلفن</td><td dir="ltr">{{ $customer->phone ? to_fa($customer->phone) : '—' }}</td></tr>
                    <tr><td>ایمیل</td><td dir="ltr">{{ $customer->email ?? '—' }}</td></tr>
                    <tr><td>وب‌سایت</td><td dir="ltr">{{ $customer->website ?? '—' }}</td></tr>
                    <tr><td>حوزه فعالیت</td><td>{{ $customer->business_field ?? '—' }}</td></tr>
                    <tr><td>شهر</td><td>{{ $customer->city ?? '—' }}</td></tr>
                    <tr><td>نشانی</td><td>{{ $customer->address ?? '—' }}</td></tr>
                    <tr><td>منبع جذب</td><td>{{ $customer->acquisition_source ?? '—' }}</td></tr>
                    <tr><td>نیازها / توضیحات</td><td>{{ $customer->description ?? '—' }}</td></tr>
                    <tr><td>تاریخ ثبت</td><td>{{ j_datetime($customer->created_at) }}</td></tr>
                    @if($customer->convertedLead)
                        <tr><td>تبدیل از سرنخ</td><td><a href="{{ route('admin.leads.show', $customer->convertedLead) }}">{{ $customer->convertedLead->code }}</a></td></tr>
                    @endif
                    </tbody>
                </table>
            </div>
            <div class="card">
                <div class="card-h"><b>پیگیری بعدی</b></div>
                <div class="card-b">
                    @php $next = $customer->activities()->whereNotNull('next_follow_up_at')->orderBy('next_follow_up_at')->first(); @endphp
                    @if($next)
                        <div class="follow-box {{ $next->next_follow_up_at->isPast() ? 'late' : '' }}">
                            <b>{{ $next->title }}</b>
                            <p>{{ j_datetime($next->next_follow_up_at) }} — {{ $next->user?->fullname }}</p>
                        </div>
                    @else
                        <div class="empty small"><x-icon name="clock"/><p>پیگیری برنامه‌ریزی‌شده‌ای ثبت نشده است.</p></div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ============ تب فعالیت‌ها ============ --}}
    <div data-tab-panel id="tab-activities" class="hidden">
        <div class="grid2">
            <div class="card">
                <div class="card-h"><b>تاریخچه فعالیت‌ها</b></div>
                <div class="card-b">
                    @forelse($customer->activities as $act)
                        <div class="timeline-item">
                            <span class="bdg2 {{ ['call' => 'new', 'meeting' => 'gld', 'sms' => 'warn', 'email' => 'new', 'note' => 'ok'][$act->type->value] }}">{{ $act->type->label() }}</span>
                            <b> {{ $act->title }}</b>
                            @if($act->body)<p>{{ $act->body }}</p>@endif
                            @if($act->outcome)<small>نتیجه: {{ $act->outcome }}</small>@endif
                            <small class="muted block">{{ j_datetime($act->occurred_at) }} — {{ $act->user?->fullname }}
                                @if($act->next_follow_up_at) · پیگیری بعدی: {{ j_datetime($act->next_follow_up_at) }} @endif</small>
                        </div>
                    @empty
                        <div class="empty small"><x-icon name="phone"/><p>هنوز فعالیتی ثبت نشده است.</p></div>
                    @endforelse
                </div>
            </div>
            <div class="card">
                <div class="card-h"><b>ثبت فعالیت جدید</b></div>
                <div class="card-b">
                    <form action="{{ route('admin.customers.activities.store', $customer) }}" method="POST">
                        @csrf
                        <x-select name="type" label="نوع" required :options="$activityTypes" placeholder=""/>
                        <x-input name="title" label="عنوان" required/>
                        <x-textarea name="body" label="شرح" :rows="3"/>
                        <x-input name="outcome" label="نتیجه مذاکره/تماس"/>
                        <x-input name="occurred_at" label="زمان انجام" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required/>
                        <x-input name="next_follow_up_at" label="پیگیری بعدی (اختیاری)" type="datetime-local"/>
                        <button type="submit" class="btn btn-gold w-full">ثبت فعالیت</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ تب مخاطبین ============ --}}
    <div data-tab-panel id="tab-contacts" class="hidden">
        <div class="grid2">
            <div class="card">
                <div class="card-h"><b>مخاطبین</b></div>
                <table class="tbl">
                    <thead><tr><th>نام</th><th>سمت</th><th>موبایل</th><th>ایمیل</th><th>اصلی</th></tr></thead>
                    <tbody>
                    @forelse($customer->contacts as $c)
                        <tr>
                            <td><b>{{ $c->full_name }}</b></td>
                            <td>{{ $c->position ?? '—' }}</td>
                            <td dir="ltr">{{ $c->mobile ? to_fa($c->mobile) : '—' }}</td>
                            <td dir="ltr">{{ $c->email ?? '—' }}</td>
                            <td>@if($c->is_primary)<x-badge color="gld">اصلی</x-badge>@else — @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty small"><p>مخاطبی ثبت نشده است.</p></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @can('crm.customer.edit')
                <div class="card">
                    <div class="card-h"><b>افزودن مخاطب</b></div>
                    <div class="card-b">
                        <form action="{{ route('admin.customers.contacts.store', $customer) }}" method="POST">
                            @csrf
                            <x-input name="full_name" label="نام و نام خانوادگی" required/>
                            <x-input name="position" label="سمت"/>
                            <x-input name="mobile" label="موبایل" dir="ltr"/>
                            <x-input name="phone" label="تلفن" dir="ltr"/>
                            <x-input name="email" label="ایمیل" type="email" dir="ltr"/>
                            <label class="chk"><input type="checkbox" name="is_primary" value="1"> مخاطب اصلی</label>
                            <div style="margin-top:10px"><button type="submit" class="btn btn-gold w-full">افزودن مخاطب</button></div>
                        </form>
                    </div>
                </div>
            @endcan
        </div>
    </div>

    {{-- ============ تب یادداشت‌ها ============ --}}
    <div data-tab-panel id="tab-notes" class="hidden">
        <div class="grid2">
            <div class="card">
                <div class="card-h"><b>یادداشت‌ها</b></div>
                <div class="card-b">
                    @forelse($notes as $note)
                        <div class="timeline-item">
                            @if($note->is_private)<span class="bdg2 warn">خصوصی</span>@endif
                            <b>{{ $note->author?->fullname }}</b>
                            <p>{{ $note->body }}</p>
                            <small class="muted">{{ j_datetime($note->created_at) }}</small>
                        </div>
                    @empty
                        <div class="empty small"><x-icon name="file"/><p>یادداشتی ثبت نشده است.</p></div>
                    @endforelse
                </div>
            </div>
            <div class="card">
                <div class="card-h"><b>یادداشت جدید</b></div>
                <div class="card-b">
                    <form action="{{ route('admin.customers.notes.store', $customer) }}" method="POST">
                        @csrf
                        <x-textarea name="body" label="متن یادداشت" :rows="5" required/>
                        <label class="chk" style="margin:8px 0"><input type="checkbox" name="is_private" value="1"> خصوصی (فقط خودم)</label>
                        <button type="submit" class="btn btn-gold w-full">ثبت یادداشت</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ تب سفارش‌ها (فاز ۳) ============ --}}
    <div data-tab-panel id="tab-orders" class="hidden">
        <div class="card">
            <div class="card-b">
                <div class="empty"><x-icon name="cart"/>
                    <p>سفارش‌ها، قراردادها و پرداخت‌های این مشتری پس از تکمیل فاز ۳ (محصولات و فروش) اینجا نمایش داده می‌شود.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ مودال انتقال مالکیت ============ --}}
    @can('crm.customer.transfer')
        <div class="modal" id="transfer-modal" data-modal>
            <div class="modal-box">
                <div class="modal-h"><b>انتقال مالکیت پرونده</b>
                    <button type="button" class="ict" data-modal-close><x-icon name="x"/></button></div>
                <form action="{{ route('admin.customers.transfer', $customer) }}" method="POST">
                    @csrf
                    <p class="muted" style="margin-bottom:10px">مسئولیت پرونده «{{ $customer->display_name }}» منتقل می‌شود؛ این تغییر در ممیزی ثبت خواهد شد.</p>
                    <x-select name="owner_user_id" label="مسئول جدید" required
                              :options="$users->pluck('fullname', 'id')->all()"/>
                    <div class="form-actions" style="margin-top:12px">
                        <button type="submit" class="btn btn-gold">انتقال</button>
                        <button type="button" class="btn btn-sec" data-modal-close>انصراف</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection

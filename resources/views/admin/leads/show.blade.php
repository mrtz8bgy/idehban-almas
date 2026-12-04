@extends('layouts.admin')
@section('title', 'جزئیات سرنخ')

@section('content')
    <div class="page-h">
        <div>
            <h1>{{ $lead->full_name }}</h1>
            <p><code class="act">{{ $lead->code }}</code> · موبایل: <b dir="ltr">{{ to_fa($lead->mobile) }}</b>
                · مرحله: <x-badge color="{{ $lead->status?->color }}">{{ $lead->status?->title }}</x-badge>
                @if($lead->isConverted()) · <a href="{{ route('admin.customers.show', $lead->convertedCustomer) }}" class="bdg2 ok">مشتری {{ $lead->convertedCustomer->code }}</a>@endif
            </p>
        </div>
        <div style="display:flex;gap:8px">
            @can('crm.lead.edit')
                <a href="{{ route('admin.leads.edit', $lead) }}" class="btn btn-sec"><x-icon name="edit"/> ویرایش</a>
            @endcan
            @can('crm.lead.convert')
                @unless($lead->isConverted())
                    <form action="{{ route('admin.leads.convert', $lead) }}" method="POST"
                          data-confirm="تبدیل سرنخ به پرونده مشتری؟ اگر پرونده‌ای با همین موبایل موجود باشد، اتصال انجام می‌شود.">
                        @csrf
                        <button type="submit" class="btn btn-gold"><x-icon name="users"/> تبدیل به مشتری</button>
                    </form>
                @endunless
            @endcan
        </div>
    </div>

    <div class="grid2">
        <div class="card">
            <div class="card-h"><b>تاریخچه سرنخ</b></div>
            <div class="card-b">
                @forelse($lead->histories as $h)
                    <div class="timeline-item">
                        @if($h->fromStatus && $h->toStatus && $h->fromStatus->id !== $h->toStatus->id)
                            <span class="bdg2 {{ $h->fromStatus->color }}">{{ $h->fromStatus->title }}</span>
                            <span class="muted">←</span>
                            <span class="bdg2 {{ $h->toStatus->color }}">{{ $h->toStatus->title }}</span>
                        @endif
                        <b> {{ $h->user?->fullname ?? 'سیستم' }}</b>
                        @if($h->body)<p>{{ $h->body }}</p>@endif
                        <small class="muted block">{{ j_datetime($h->occurred_at) }}</small>
                    </div>
                @empty
                    <div class="empty small"><x-icon name="list"/><p>تاریخچه‌ای ثبت نشده است.</p></div>
                @endforelse
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-h"><b>تغییر مرحله فروش</b></div>
                <div class="card-b">
                    <form action="{{ route('admin.leads.status', $lead) }}" method="POST">
                        @csrf
                        <x-select name="status_id" label="مرحله جدید" required
                                  :options="$statuses->pluck('title', 'id')->all()" :selected="$lead->status_id"/>
                        <x-textarea name="body" label="یادداشت / نتیجه / علت ازدست‌رفتن" :rows="3"
                                    hint="برای مرحله «ازدست‌رفته» ثبت علت الزامی است."/>
                        <x-input name="follow_up_at" label="پیگیری بعدی (اختیاری)" type="datetime-local"/>
                        <button type="submit" class="btn btn-gold w-full">ثبت مرحله جدید</button>
                    </form>
                </div>
            </div>

            <div class="card mt">
                <div class="card-h"><b>اطلاعات سرنخ</b></div>
                <table class="tbl">
                    <tbody>
                    <tr><td>منبع جذب</td><td>{{ $lead->source?->title ?? '—' }}</td></tr>
                    <tr><td>مسئول</td><td>{{ $lead->owner?->fullname ?? '—' }}</td></tr>
                    <tr><td>بازاریاب معرف</td><td>{{ $lead->marketer?->fullname ?? '—' }}</td></tr>
                    <tr><td>مبلغ مورد انتظار</td><td>{{ $lead->expected_amount ? fa_number($lead->expected_amount).' تومان' : '—' }}</td></tr>
                    <tr><td>احتمال موفقیت</td><td>{{ $lead->probability !== null ? to_fa($lead->probability).'٪' : '—' }}</td></tr>
                    <tr><td>پیگیری بعدی</td><td>{{ $lead->follow_up_at ? j_datetime($lead->follow_up_at) : '—' }}</td></tr>
                    <tr><td>تاریخ ثبت</td><td>{{ j_datetime($lead->created_at) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

<?php

namespace App\Services\Crm;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadHistory;
use App\Models\LeadStatus;
use App\Models\User;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeadService
{
    public function __construct(protected AuditService $audit) {}

    /** تولید کد یکتای سرنخ: LEAD-YYYY-NNNN */
    public static function nextCode(): string
    {
        $year = now()->format('Y');
        $prefix = "LEAD-{$year}-";
        $last = Lead::withTrashed()->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        while (Lead::withTrashed()->where('code', $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT))->exists()) {
            $seq++;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function create(array $data, User $actor): Lead
    {
        return DB::transaction(function () use ($data, $actor) {
            $data['code'] ??= self::nextCode();

            if (empty($data['status_id'])) {
                $data['status_id'] = LeadStatus::orderBy('sort')->value('id');
            }

            $lead = Lead::create(collect($data)->only([
                'code', 'full_name', 'mobile', 'phone', 'email', 'description', 'source_id',
                'status_id', 'owner_user_id', 'marketer_user_id', 'expected_amount', 'probability',
                'follow_up_at',
            ])->all());

            LeadHistory::create([
                'lead_id'     => $lead->id,
                'user_id'     => $actor->id,
                'to_status_id' => $lead->status_id,
                'body'        => 'ثبت سرنخ',
                'occurred_at' => now(),
            ]);

            return $lead;
        });
    }

    public function update(Lead $lead, array $data): void
    {
        DB::transaction(function () use ($lead, $data) {
            $original = $lead->getOriginal();

            $lead->update(collect($data)->only([
                'full_name', 'mobile', 'phone', 'email', 'description', 'source_id',
                'owner_user_id', 'marketer_user_id', 'expected_amount', 'probability', 'follow_up_at',
            ])->all());

            [$old, $new] = AuditService::diff($lead, $original);
            if ($old !== []) {
                $this->audit->record('lead.updated', 'crm', $lead, $old, $new);
            }
        });
    }

    /** تغییر وضعیت در قیف فروش + ثبت تاریخچه — علت ازدست‌رفتن برای وضعیت lost الزامی است */
    public function setStatus(Lead $lead, int $newStatusId, ?string $body, User $actor): void
    {
        DB::transaction(function () use ($lead, $newStatusId, $body, $actor) {
            $newStatus = LeadStatus::findOrFail($newStatusId);
            $oldStatus = $lead->status;

            if ($newStatus->id === $oldStatus?->id) {
                return;
            }

            if ($newStatus->is_lost && empty(trim((string) $body))) {
                throw ValidationException::withMessages([
                    'body' => 'ثبت علت ازدست‌رفتن برای وضعیت «'.$newStatus->title.'» الزامی است.',
                ]);
            }

            $lead->update([
                'status_id'   => $newStatus->id,
                'loss_reason' => $newStatus->is_lost ? $body : ($newStatus->isFinal() ? $lead->loss_reason : null),
            ]);

            LeadHistory::create([
                'lead_id'       => $lead->id,
                'user_id'       => $actor->id,
                'from_status_id' => $oldStatus?->id,
                'to_status_id'  => $newStatus->id,
                'body'          => $body,
                'occurred_at'   => now(),
            ]);
        });
    }

    /** تبدیل سرنخ به مشتری — با تشخیص تکراری: اگر پرونده موجود باشد اتصال انجام می‌شود نه ایجاد رکورد جدید */
    public function convert(Lead $lead, User $actor): Customer
    {
        return DB::transaction(function () use ($lead, $actor) {
            if ($lead->isConverted()) {
                return $lead->convertedCustomer;
            }

            $existing = Customer::findByMobile($lead->mobile);

            if ($existing) {
                $customer = $existing;
            } else {
                $customer = Customer::create([
                    'code'               => CustomerService::nextCode(),
                    'type'               => 'individual',
                    'display_name'       => $lead->full_name,
                    'mobile'             => $lead->mobile,
                    'phone'              => $lead->phone,
                    'email'              => $lead->email,
                    'acquisition_source' => $lead->source?->title,
                    'referrer_user_id'   => $lead->marketer_user_id,
                    'owner_user_id'      => $lead->owner_user_id,
                    'converted_lead_id'  => $lead->id,
                    'status'             => 'active',
                ]);
            }

            $lead->update([
                'converted_customer_id' => $customer->id,
                'converted_at'          => now(),
            ]);

            LeadHistory::create([
                'lead_id'     => $lead->id,
                'user_id'     => $actor->id,
                'to_status_id' => $lead->status_id,
                'body'        => 'تبدیل به مشتری — پرونده '.$customer->code,
                'occurred_at' => now(),
            ]);

            $this->audit->record('lead.converted', 'crm', $lead, [], [
                'customer_code' => $customer->code,
                'existing'      => (bool) $existing,
            ]);

            return $customer;
        });
    }

    public function delete(Lead $lead): void
    {
        $old = ['code' => $lead->code, 'name' => $lead->full_name, 'mobile' => $lead->mobile];
        $lead->delete();
        $this->audit->record('lead.deleted', 'crm', $lead, $old, []);
    }

    /** گزارش نرخ تبدیل: تعداد سرنخ‌ها به تفکیک وضعیت */
    public static function funnelCounts()
    {
        return Lead::query()
            ->selectRaw('status_id, count(*) as total')
            ->groupBy('status_id')
            ->pluck('total', 'status_id');
    }
}

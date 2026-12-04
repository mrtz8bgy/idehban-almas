<?php

namespace App\Services\Crm;

use App\Enums\ActivityType;
use App\Models\Customer;
use App\Models\CustomerActivity;
use App\Models\CustomerContact;
use App\Models\CustomerNote;
use App\Models\User;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerService
{
    public function __construct(protected AuditService $audit) {}

    /** تولید کد یکتای پرونده: CUST-YYYY-NNNN */
    public static function nextCode(): string
    {
        $year = now()->format('Y');
        $prefix = "CUST-{$year}-";
        $last = Customer::withTrashed()->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')->value('code');
        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        while (Customer::withTrashed()->where('code', $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT))->exists()) {
            $seq++;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function create(array $data, User $actor): Customer
    {
        return DB::transaction(function () use ($data, $actor) {
            $this->guardUniqueMobile($data['mobile']);

            $data['code'] ??= self::nextCode();
            $customer = Customer::create(collect($data)->only([
                'code', 'type', 'display_name', 'national_id', 'economic_code', 'registration_number',
                'mobile', 'phone', 'email', 'website', 'business_field', 'city', 'address', 'socials',
                'acquisition_source', 'referrer_user_id', 'owner_user_id', 'status', 'description',
            ])->all());

            $this->audit->record('customer.created', 'crm', $customer, [], [
                'code'   => $customer->code,
                'name'   => $customer->display_name,
                'mobile' => $customer->mobile,
                'owner'  => $customer->owner->fullname,
            ]);

            return $customer;
        });
    }

    public function update(Customer $customer, array $data): void
    {
        DB::transaction(function () use ($customer, $data) {
            $original = $customer->getOriginal();

            if (($data['mobile'] ?? null) !== $customer->mobile) {
                $this->guardUniqueMobile($data['mobile']);
            }

            $customer->update(collect($data)->only([
                'type', 'display_name', 'national_id', 'economic_code', 'registration_number',
                'mobile', 'phone', 'email', 'website', 'business_field', 'city', 'address', 'socials',
                'acquisition_source', 'referrer_user_id', 'status', 'description',
            ])->all());

            [$old, $new] = AuditService::diff($customer, $original);
            if ($old !== []) {
                $this->audit->record('customer.updated', 'crm', $customer, $old, $new);
            }
        });
    }

    /** انتقال مالکیت با مجوز و ثبت ممیزی */
    public function transfer(Customer $customer, int $newOwnerId, User $actor): void
    {
        $newOwner = User::findOrFail($newOwnerId);

        if ($newOwner->id === $customer->owner_user_id) {
            throw ValidationException::withMessages(['owner_user_id' => 'این کاربر هم‌اکنون مسئول پرونده است.']);
        }

        $oldOwner = $customer->owner;
        $customer->update(['owner_user_id' => $newOwner->id]);

        $this->audit->record('customer.transfer', 'crm', $customer,
            ['owner' => $oldOwner->fullname, 'owner_id' => $oldOwner->id],
            ['owner' => $newOwner->fullname, 'owner_id' => $newOwner->id]);
    }

    public function delete(Customer $customer): void
    {
        $old = ['code' => $customer->code, 'name' => $customer->display_name, 'mobile' => $customer->mobile];
        $customer->delete();
        $this->audit->record('customer.deleted', 'crm', $customer, $old, []);
    }

    /* ---------------- تماس‌ها، یادداشت‌ها، فعالیت‌ها ---------------- */

    public function addContact(Customer $customer, array $data): CustomerContact
    {
        $data['customer_id'] = $customer->id;

        return DB::transaction(function () use ($customer, $data) {
            if (! empty($data['is_primary'])) {
                $customer->contacts()->update(['is_primary' => false]);
            }

            return CustomerContact::create(collect($data)->only([
                'customer_id', 'full_name', 'position', 'mobile', 'phone', 'email', 'is_primary',
            ])->all());
        });
    }

    public function addNote(Customer $customer, array $data, User $actor): CustomerNote
    {
        return CustomerNote::create([
            'customer_id' => $customer->id,
            'author_id'   => $actor->id,
            'body'        => $data['body'],
            'is_private'  => (bool) ($data['is_private'] ?? false),
        ]);
    }

    public function addActivity(Customer $customer, array $data, User $actor): CustomerActivity
    {
        $activity = CustomerActivity::create([
            'customer_id'       => $customer->id,
            'user_id'           => $actor->id,
            'type'              => $data['type'],
            'title'             => $data['title'],
            'body'              => $data['body'] ?? null,
            'outcome'           => $data['outcome'] ?? null,
            'occurred_at'       => $data['occurred_at'] ?? now(),
            'next_follow_up_at' => $data['next_follow_up_at'] ?? null,
        ]);

        return $activity;
    }

    /** محاسبه وصولی و پیگیری‌های امروز (ویجت داشبورد) */
    public static function todayFollowUpsQuery()
    {
        return CustomerActivity::query()
            ->whereBetween('next_follow_up_at', [now()->startOfDay(), now()->endOfDay()])
            ->with(['customer:id,code,display_name,owner_user_id']);
    }

    protected function guardUniqueMobile(string $mobile): void
    {
        if (Customer::where('mobile', $mobile)->exists()) {
            throw ValidationException::withMessages([
                'mobile' => 'پرونده‌ای با این شماره موبایل از قبل وجود دارد (تشخیص مشتری تکراری).',
            ]);
        }
    }
}

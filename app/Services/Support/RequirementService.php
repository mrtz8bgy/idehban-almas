<?php

namespace App\Services\Support;

use App\Enums\RequirementStatus;
use App\Models\Customer;
use App\Models\Requirement;
use App\Models\RequirementHistory;
use App\Models\User;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * سرویس نیازمندی — گردش ۹ مرحله‌ای + شاخه رد (docs/05 §۷)
 * تا «تأیید مشتری» قابل تخصیص نیست؛ برآورد زمان/هزینه پیش از تأیید مشتری ثبت می‌شود.
 */
class RequirementService
{
    public function __construct(protected AuditService $audit) {}

    /** یافتن پرونده مشتری متصل به کاربر پنل */
    public function customerOf(User $user): ?Customer
    {
        return Customer::where('user_id', $user->id)->first();
    }

    /** ثبت نیازمندی — از پنل مشتری یا پنل مدیریت */
    public function create(array $data, User $actor, string $channel = 'panel'): Requirement
    {
        return DB::transaction(function () use ($data, $actor, $channel) {
            $customer = null;
            if ($channel === 'panel') {
                $customer = Customer::where('user_id', $actor->id)->first();
                if (! $customer) {
                    throw ValidationException::withMessages(['customer' => 'حساب شما به پرونده مشتری متصل نیست.']);
                }
            } else {
                $customer = isset($data['customer_id']) ? Customer::find($data['customer_id']) : null;
            }

            $requirement = Requirement::create([
                'code'         => Requirement::nextCode(),
                'customer_id'  => $customer?->id,
                'title'        => $data['title'],
                'description'  => $data['description'],
                'priority'     => $data['priority'] ?? 'medium',
                'expected_at'  => $data['expected_at'] ?? null,
                'status'       => RequirementStatus::Submitted,
                'created_by'   => $actor->id,
            ]);

            RequirementHistory::create([
                'requirement_id' => $requirement->id,
                'to_status'      => RequirementStatus::Submitted->value,
                'user_id'        => $actor->id,
                'note'           => 'ثبت نیازمندی',
                'created_at'     => now(),
            ]);

            $this->audit->record('requirement.created', 'support', $requirement, [], [
                'code' => $requirement->code, 'customer' => $customer?->code,
            ]);

            return $requirement;
        });
    }

    /** گذار وضعیت عمومی (بررسی/تحلیل/تخصیص/اجرا/تست/تحویل) */
    public function transition(Requirement $requirement, RequirementStatus $to, User $actor, ?string $note = null, ?int $reviewerId = null): void
    {
        DB::transaction(function () use ($requirement, $to, $actor, $note, $reviewerId) {
            $from = $requirement->status;

            if ($from === $to) {
                return;
            }

            if (! in_array($to, $from->allowedTransitions(), true)) {
                throw ValidationException::withMessages([
                    'status' => "گذار از «{$from->label()}» به «{$to->label()}» مجاز نیست.",
                ]);
            }

            // تخصیص فقط پس از تأیید مشتری (معیار پذیرش ۵)
            if ($to === RequirementStatus::Assigned && $from !== RequirementStatus::CustomerApproved) {
                throw ValidationException::withMessages([
                    'status' => 'تخصیص نیازمندی تا پیش از تأیید مشتری مجاز نیست.',
                ]);
            }

            $updates = ['status' => $to->value];
            if ($reviewerId !== null) {
                $updates['reviewer_id'] = $reviewerId;
            }

            $requirement->update($updates);

            RequirementHistory::create([
                'requirement_id' => $requirement->id,
                'from_status'    => $from->value,
                'to_status'      => $to->value,
                'user_id'        => $actor->id,
                'note'           => $note,
                'created_at'     => now(),
            ]);

            $this->audit->record('requirement.status_changed', 'support', $requirement,
                ['status' => $from->value], ['status' => $to->value, 'note' => $note]);
        });
    }

    /** ثبت برآورد زمان/هزینه — مجوز estimate */
    public function estimate(Requirement $requirement, float $hours, int $amountRial, User $actor, ?string $note = null): void
    {
        DB::transaction(function () use ($requirement, $hours, $amountRial, $actor, $note) {
            $from = $requirement->status;

            if (! in_array($from, [RequirementStatus::Analyzed, RequirementStatus::Estimated], true)) {
                throw ValidationException::withMessages([
                    'status' => 'برآورد فقط پس از مرحله تحلیل ثبت می‌شود.',
                ]);
            }

            $requirement->update([
                'status'         => RequirementStatus::Estimated->value,
                'estimate_hours' => $hours,
                'estimate_amount' => $amountRial,
            ]);

            RequirementHistory::create([
                'requirement_id' => $requirement->id,
                'from_status'    => $from->value,
                'to_status'      => RequirementStatus::Estimated->value,
                'user_id'        => $actor->id,
                'note'           => trim('برآورد: '.money_fa($amountRial).' — '.($note ?? '')),
                'created_at'     => now(),
            ]);

            $this->audit->record('requirement.estimated', 'support', $requirement,
                ['status' => $from->value],
                ['status' => 'estimated', 'hours' => $hours, 'amount' => $amountRial]);
        });
    }

    /** تأیید مشتری — فقط صاحب پرونده */
    public function customerApprove(Requirement $requirement, User $customerUser): void
    {
        $customer = Customer::where('user_id', $customerUser->id)->first();
        if (! $customer || $requirement->customer_id !== $customer->id) {
            abort(403);
        }

        if ($requirement->status !== RequirementStatus::Estimated) {
            throw ValidationException::withMessages([
                'status' => 'تأیید مشتری فقط پس از ثبت برآورد زمان/هزینه امکان‌پذیر است.',
            ]);
        }

        $this->transition($requirement, RequirementStatus::CustomerApproved, $customerUser, 'تأیید برآورد توسط مشتری');
    }

    /** رد با دلیل — فقط پیش از تأیید مشتری */
    public function reject(Requirement $requirement, User $actor, string $reason): void
    {
        if (! in_array(RequirementStatus::Rejected, $requirement->status->allowedTransitions(), true)) {
            throw ValidationException::withMessages([
                'status' => 'پس از تأیید مشتری، رد نیازمندی امکان‌پذیر نیست.',
            ]);
        }

        DB::transaction(function () use ($requirement, $actor, $reason) {
            $from = $requirement->status;
            $requirement->update([
                'status'          => RequirementStatus::Rejected->value,
                'rejection_reason' => $reason,
            ]);

            RequirementHistory::create([
                'requirement_id' => $requirement->id,
                'from_status'    => $from->value,
                'to_status'      => RequirementStatus::Rejected->value,
                'user_id'        => $actor->id,
                'note'           => $reason,
                'created_at'     => now(),
            ]);

            $this->audit->record('requirement.rejected', 'support', $requirement,
                ['status' => $from->value], ['status' => 'rejected', 'reason' => $reason]);
        });
    }
}

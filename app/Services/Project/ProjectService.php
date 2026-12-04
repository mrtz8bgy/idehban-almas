<?php

namespace App\Services\Project;

use App\Enums\ProjectStatus;
use App\Models\Customer;
use App\Models\Project;
use App\Models\Requirement;
use App\Models\User;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * سرویس پروژه — ایجاد از قرارداد فعال یا مستقل؛ ماشین وضعیت docs/05 §۸؛
 * تحویل = تأیید مدیر فنی (qa→delivered)؛ بستن = تأیید مشتری از پنل (delivered→closed)
 */
class ProjectService
{
    public function __construct(protected AuditService $audit) {}

    /** ایجاد پروژه — از قرارداد فعال یا مستقل */
    public function create(array $data, User $actor): Project
    {
        return DB::transaction(function () use ($data, $actor) {
            $customer = null;
            $contract = null;

            if (! empty($data['contract_id'])) {
                $contract = \App\Models\Contract::with('order.customer')->findOrFail($data['contract_id']);
                if ($contract->status?->value !== 'active') {
                    throw ValidationException::withMessages([
                        'contract_id' => 'پروژه فقط به قرارداد «فعال» متصل می‌شود.',
                    ]);
                }
                $customer = $contract->order->customer;
            } else {
                $customer = isset($data['customer_id']) ? Customer::find($data['customer_id']) : null;
            }

            $project = Project::create([
                'code'         => Project::nextCode(),
                'title'        => $data['title'],
                'customer_id'  => $customer?->id,
                'contract_id'  => $contract?->id,
                'manager_id'   => $data['manager_id'] ?? $actor->id,
                'start_date'   => $data['start_date'] ?? now()->toDateString(),
                'due_date'     => $data['due_date'] ?? null,
                'status'       => ProjectStatus::Planning,
                'priority'     => $data['priority'] ?? 'medium',
                'description'  => $data['description'] ?? null,
            ]);

            // مدیر به‌عنوان عضو ثبت می‌شود
            $project->members()->syncWithoutDetaching([$project->manager_id => ['role_in_project' => 'مدیر پروژه']]);

            $this->audit->record('project.created', 'project', $project, [], [
                'code'     => $project->code,
                'contract' => $contract?->code,
                'customer' => $customer?->code,
            ]);

            return $project;
        });
    }

    /** گذار وضعیت با ماشین وضعیت */
    public function changeStatus(Project $project, ProjectStatus $to, User $actor, ?string $note = null): void
    {
        DB::transaction(function () use ($project, $to, $actor, $note) {
            $from = $project->status;

            if ($from === $to) {
                return;
            }

            if (! in_array($to, $from->allowedTransitions(), true)) {
                throw ValidationException::withMessages([
                    'status' => "گذار از «{$from->label()}» به «{$to->label()}» مجاز نیست.",
                ]);
            }

            // تحویل (qa → delivered) نیازمند مجوز اختصاصی است — در کنترلر authorize می‌شود
            $updates = ['status' => $to->value];
            if ($to === ProjectStatus::Delivered) {
                if ($project->tasks()->whereNotIn('status', ['done'])->exists()) {
                    throw ValidationException::withMessages([
                        'status' => 'همه وظایف پروژه باید «انجام‌شده» باشند تا تحویل ممکن شود.',
                    ]);
                }
                $updates['delivered_at'] = now();
            }

            $project->update($updates);

            $this->audit->record('project.status_changed', 'project', $project,
                ['status' => $from->value], ['status' => $to->value, 'note' => $note]);
        });
    }

    /** تأیید تحویل توسط مشتری — فقط از پنل و فقط صاحب پروژه → closed */
    public function customerApproveDelivery(Project $project, User $customerUser): void
    {
        $customer = Customer::where('user_id', $customerUser->id)->first();
        if (! $customer || $project->customer_id !== $customer->id) {
            abort(403);
        }

        if ($project->status !== ProjectStatus::Delivered) {
            throw ValidationException::withMessages([
                'status' => 'تأیید مشتری فقط پس از تحویل توسط مدیر فنی امکان‌پذیر است.',
            ]);
        }

        DB::transaction(function () use ($project, $customerUser) {
            $project->update([
                'status'                => ProjectStatus::Closed->value,
                'customer_approved_at'  => now(),
            ]);

            $this->audit->record('project.customer_approved', 'project', $project,
                ['status' => ProjectStatus::Delivered->value],
                ['status' => ProjectStatus::Closed->value, 'by' => $customerUser->fullname]);
        });
    }

    /** افزودن عضو */
    public function addMember(Project $project, int $userId, ?string $role, User $actor): void
    {
        $user = User::findOrFail($userId);
        $project->members()->syncWithoutDetaching([$userId => ['role_in_project' => $role]]);
        $this->audit->record('project.member_added', 'project', $project, [], [
            'user' => $user->fullname, 'role' => $role, 'by' => $actor->fullname,
        ]);
    }

    /** حذف عضو */
    public function removeMember(Project $project, int $userId, User $actor): void
    {
        $user = User::find($userId);
        $project->members()->detach($userId);
        $this->audit->record('project.member_removed', 'project', $project, [], [
            'user' => $user?->fullname, 'by' => $actor->fullname,
        ]);
    }

    /** اتصال نیازمندی همان مشتری به پروژه */
    public function attachRequirement(Project $project, int $requirementId, User $actor): Requirement
    {
        $requirement = Requirement::findOrFail($requirementId);

        if ($requirement->customer_id !== $project->customer_id) {
            throw ValidationException::withMessages([
                'requirement_id' => 'نیازمندی متعلق به مشتری همین پروژه نیست.',
            ]);
        }

        $requirement->update(['project_id' => $project->id]);
        $this->audit->record('project.requirement_attached', 'project', $project, [], [
            'requirement' => $requirement->code, 'by' => $actor->fullname,
        ]);

        return $requirement;
    }
}

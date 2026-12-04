<?php

namespace App\Services\Project;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * سرویس وظیفه — گردش todo → in_progress → review → done؛ شاخه blocked با ثبت مانع؛
 * درخواست تأیید (needs_approval) و تأیید مدیر (approved_by)؛ پیشرفت وزنی پروژه بعد از هر تغییر
 */
class TaskService
{
    public function __construct(protected AuditService $audit) {}

    /** ایجاد وظیفه — با تخصیص و وزن اختیاری */
    public function create(array $data, User $actor): Task
    {
        return DB::transaction(function () use ($data, $actor) {
            $project = isset($data['project_id']) ? Project::find($data['project_id']) : null;

            if ($project && in_array($project->status->value, ['closed'], true)) {
                throw ValidationException::withMessages(['title' => 'پروژه بسته‌شده است؛ وظیفه جدید نمی‌پذیرد.']);
            }

            $task = Task::create([
                'project_id'     => $project?->id,
                'requirement_id' => $data['requirement_id'] ?? null,
                'parent_task_id' => $data['parent_task_id'] ?? null,
                'title'          => $data['title'],
                'description'    => $data['description'] ?? null,
                'assignee_id'    => $data['assignee_id'] ?? null,
                'creator_id'     => $actor->id,
                'priority'       => $data['priority'] ?? 'medium',
                'status'         => TaskStatus::Todo,
                'due_date'       => $data['due_date'] ?? null,
                'estimate_hours' => $data['estimate_hours'] ?? null,
            ]);

            if ($project) {
                $project->recalcProgress();
            }

            $this->audit->record('task.created', 'project', $task, [], [
                'title' => $task->title, 'project' => $project?->code, 'assignee' => $task->assignee?->fullname,
            ]);

            return $task;
        });
    }

    /** تخصیص/ارجاع وظیفه — مدیر */
    public function assign(Task $task, int $assigneeId, User $actor): void
    {
        $assignee = User::findOrFail($assigneeId);
        $task->update(['assignee_id' => $assigneeId]);
        $this->audit->record('task.assigned', 'project', $task, [], [
            'assignee' => $assignee->fullname, 'by' => $actor->fullname,
        ]);
    }

    /** گذار وضعیت با قواعد گردش */
    public function changeStatus(Task $task, TaskStatus $to, User $actor, ?string $note = null): void
    {
        DB::transaction(function () use ($task, $to, $actor, $note) {
            $from = $task->status;

            if ($from === $to) {
                return;
            }

            if (! in_array($to, $from->allowedTransitions(), true)) {
                throw ValidationException::withMessages([
                    'status' => "گذار از «{$from->label()}» به «{$to->label()}» مجاز نیست.",
                ]);
            }

            // وظیفه متوقف بدون ثبت مانع — رد اعتبارسنجی (معیار پذیرش ۴)
            if ($to === TaskStatus::Blocked && empty(trim((string) ($note ?? $task->blocked_reason)))) {
                throw ValidationException::withMessages([
                    'status' => 'ثبت شرح مانع برای متوقف‌کردن وظیفه الزامی است.',
                ]);
            }

            // درخواست تأیید: ورود به بازبینی توسط مجری → needs_approval
            $updates = ['status' => $to->value];

            if ($to === TaskStatus::InProgress) {
                $updates['started_at'] = $task->started_at ?? now();
                $updates['blocked_reason'] = null;
            }

            if ($to === TaskStatus::Blocked) {
                $updates['blocked_reason'] = $note ?? $task->blocked_reason;
            }

            if ($to === TaskStatus::Done) {
                $updates['completed_at'] = now();
                $updates['progress'] = 100;
            }

            $task->update($updates);

            // تأیید مدیر پس از درخواست مجری
            if ($to === TaskStatus::Done && $task->needs_approval) {
                $task->update(['approved_by' => $actor->id]);
            }

            if ($task->project) {
                $task->project->recalcProgress();
            }

            $this->audit->record('task.status_changed', 'project', $task,
                ['status' => $from->value], ['status' => $to->value, 'note' => $note]);
        });
    }

    /** درخواست تأیید توسط مجری — review + needs_approval */
    public function requestApproval(Task $task, User $actor, string $note): void
    {
        $this->changeStatus($task, TaskStatus::Review, $actor, $note);
        $task->update(['needs_approval' => true]);
        $this->audit->record('task.approval_requested', 'project', $task, [], [
            'by' => $actor->fullname, 'note' => $note,
        ]);
    }

    /** تأیید مدیر → done + approved_by */
    public function approve(Task $task, User $actor): void
    {
        if ($task->status !== TaskStatus::Review) {
            throw ValidationException::withMessages([
                'status' => 'تأیید فقط برای وظیفه «در بازبینی» امکان‌پذیر است.',
            ]);
        }

        $this->changeStatus($task, TaskStatus::Done, $actor);
        $this->audit->record('task.approved', 'project', $task, [], [
            'approved_by' => $actor->fullname,
        ]);
    }

    /** به‌روزرسانی پیشرفت توسط مجری */
    public function updateProgress(Task $task, int $progress, User $actor): void
    {
        $progress = min(100, max(0, $progress));

        if ($task->status === TaskStatus::Done) {
            throw ValidationException::withMessages(['progress' => 'وظیفه انجام‌شده است.']);
        }

        if ($task->status === TaskStatus::Todo && $progress > 0) {
            // شروع کار ضمنی
            $task->update(['status' => TaskStatus::InProgress->value, 'started_at' => now(), 'progress' => $progress]);
        } else {
            $task->update(['progress' => $progress]);
        }

        if ($task->project) {
            $task->project->recalcProgress();
        }

        $this->audit->record('task.progress_updated', 'project', $task, [], [
            'progress' => $progress, 'by' => $actor->fullname,
        ]);
    }

    /** گزارش کار/کامنت — با پیوست اختیاری */
    public function comment(Task $task, User $actor, string $body, ?array $attachment = null): TaskComment
    {
        $comment = TaskComment::create([
            'task_id'         => $task->id,
            'user_id'         => $actor->id,
            'body'            => $body,
            'attachment_path' => $attachment['path'] ?? null,
            'attachment_name' => $attachment['name'] ?? null,
            'created_at'      => now(),
        ]);

        $this->audit->record('task.commented', 'project', $task, [], ['by' => $actor->fullname]);

        return $comment;
    }
}

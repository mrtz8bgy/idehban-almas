<?php

namespace App\Services\Crm;

use App\Enums\ReminderStatus;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ReminderService
{
    public function create(array $data, User $actor): Reminder
    {
        return Reminder::create([
            'user_id'         => $actor->id,
            'title'           => $data['title'],
            'body'            => $data['body'] ?? null,
            'remindable_type' => $data['remindable_type'] ?? null,
            'remindable_id'   => $data['remindable_id'] ?? null,
            'due_at'          => $data['due_at'],
            'status'          => ReminderStatus::Pending,
        ]);
    }

    public function markDone(Reminder $reminder, User $actor): void
    {
        $this->guardOwnership($reminder, $actor);

        $reminder->update([
            'status'  => ReminderStatus::Done,
            'done_at' => now(),
        ]);
    }

    public function cancel(Reminder $reminder, User $actor): void
    {
        $this->guardOwnership($reminder, $actor);
        $reminder->update(['status' => ReminderStatus::Canceled]);
    }

    public function delete(Reminder $reminder, User $actor): void
    {
        $this->guardOwnership($reminder, $actor);
        $reminder->delete();
    }

    protected function guardOwnership(Reminder $reminder, User $actor): void
    {
        if ($reminder->user_id !== $actor->id && ! $actor->isSuperAdmin()) {
            throw ValidationException::withMessages([
                'reminder' => 'فقط صاحب یادآور می‌تواند آن را تغییر دهد.',
            ]);
        }
    }
}

<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /** مشاهده: view_all یا مجری/ایجادکننده/عضو پروژه */
    public function view(User $user, Task $task): bool
    {
        if (! $user->can('task.task.view')) {
            return false;
        }

        if ($user->can('task.task.view_all')) {
            return true;
        }

        return $task->assignee_id === $user->id
            || $task->creator_id === $user->id
            || ($task->project && $task->project->members()->where('users.id', $user->id)->exists());
    }

    /** ویرایش/به‌روزرسانی: مدیر یا خودِ مجری (معیار پذیرش ۲ — تست افقی) */
    public function edit(User $user, Task $task): bool
    {
        if (! $user->can('task.task.edit')) {
            return false;
        }

        if ($user->can('task.task.view_all') && $user->can('project.project.edit')) {
            return true;
        }

        return $task->assignee_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('task.task.create');
    }

    /** تأیید وظیفه (review → done) — مجوز approve */
    public function approve(User $user): bool
    {
        return $user->can('task.task.approve');
    }
}

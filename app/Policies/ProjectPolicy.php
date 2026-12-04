<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /** مشاهده: view_all یا مدیر/عضو پروژه */
    public function view(User $user, Project $project): bool
    {
        if (! $user->can('project.project.view')) {
            return false;
        }

        if ($user->can('project.project.view_all')) {
            return true;
        }

        return $project->manager_id === $user->id
            || $project->members()->where('users.id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('project.project.create');
    }

    public function edit(User $user): bool
    {
        return $user->can('project.project.edit');
    }

    /** تحویل (qa → delivered) — مجوز اختصاصی deliver */
    public function deliver(User $user): bool
    {
        return $user->can('project.project.deliver');
    }
}

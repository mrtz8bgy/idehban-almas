<?php

namespace App\Services\Org;

use App\Models\Department;
use App\Services\Core\AuditService;
use Illuminate\Validation\ValidationException;

class DepartmentService
{
    public function __construct(protected AuditService $audit) {}

    public function create(array $data): Department
    {
        $dept = Department::create($data);
        $this->audit->record('department.created', 'org', $dept, [], $dept->only(['title', 'code', 'parent_id']));

        return $dept;
    }

    public function update(Department $dept, array $data): void
    {
        $original = $dept->getOriginal();
        $dept->update($data);

        [$old, $new] = AuditService::diff($dept, $original);
        if ($old !== []) {
            $this->audit->record('department.updated', 'org', $dept, $old, $new);
        }
    }

    public function delete(Department $dept): void
    {
        $usersCount = $dept->users()->count();
        if ($usersCount > 0) {
            throw ValidationException::withMessages([
                'department' => "این واحد به {$usersCount} کاربر وابسته است؛ ابتدا واحد کاربران را تغییر دهید.",
            ]);
        }

        if ($dept->children()->count() > 0) {
            throw ValidationException::withMessages([
                'department' => 'این واحد دارای زیرمجموعه است؛ ابتدا واحدهای زیرمجموعه را حذف یا جابه‌جا کنید.',
            ]);
        }

        $old = $dept->only(['title', 'code']);
        $dept->delete();
        $this->audit->record('department.deleted', 'org', $dept, $old, []);
    }
}

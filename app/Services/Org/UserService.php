<?php

namespace App\Services\Org;

use App\Enums\UserStatus;
use App\Models\EmployeeProfile;
use App\Models\User;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function __construct(protected AuditService $audit) {}

    public function create(array $data, array $roleIds = [], $avatar = null): User
    {
        return DB::transaction(function () use ($data, $roleIds, $avatar) {
            $userData = collect($data)
                ->only(['fullname', 'mobile', 'email', 'password', 'address', 'city', 'status',
                    'cooperation_type', 'department_id', 'manager_id', 'description', 'joined_at'])
                ->all();

            if ($avatar) {
                $userData['avatar_path'] = Storage::disk('public')->putFile('avatars', $avatar);
            }

            $user = User::create($userData);

            if ($roleIds) {
                $user->roles()->sync($roleIds);
            }

            $this->syncEmployeeProfile($user, $data);

            $this->audit->record('user.created', 'org', $user, [], [
                'fullname' => $user->fullname,
                'mobile'   => $user->mobile,
                'status'   => $user->status,
                'roles'    => $user->roleNames(),
            ]);

            return $user;
        });
    }

    public function update(User $user, array $data, array $roleIds = [], $avatar = null): void
    {
        DB::transaction(function () use ($user, $data, $roleIds, $avatar) {
            $original = $user->getOriginal();

            $fill = collect($data)
                ->only(['fullname', 'mobile', 'email', 'address', 'city', 'status',
                    'cooperation_type', 'department_id', 'manager_id', 'description', 'joined_at'])
                ->all();

            if (! empty($data['password'])) {
                $fill['password'] = $data['password'];
            }

            if ($avatar) {
                $this->deleteAvatar($user);
                $fill['avatar_path'] = Storage::disk('public')->putFile('avatars', $avatar);
            }

            $user->fill($fill)->save();

            $changed = AuditService::diff($user, $original, ['password']);
            if (! empty($data['password'])) {
                $changed[1]['password'] = '[تغییر کرد]';
            }
            if ($changed[0] !== [] || $changed[1] !== []) {
                $this->audit->record('user.updated', 'org', $user, $changed[0], $changed[1]);
            }

            // هم‌گام‌سازی نقش‌ها با ثبت تاریخچه تغییر
            $oldRoles = $user->roleNames();
            $user->roles()->sync($roleIds);
            $newRoles = $user->fresh()->roleNames();
            if ($oldRoles !== $newRoles) {
                $this->audit->record('user.roles_changed', 'org', $user, ['roles' => $oldRoles], ['roles' => $newRoles]);
            }

            $this->syncEmployeeProfile($user, $data);
        });
    }

    /** تغییر وضعیت + خروج اجباری کاربر غیرفعال از همه نشست‌ها */
    public function setStatus(User $user, string $status): void
    {
        $old = $user->status;
        $user->update(['status' => $status]);

        if ($status !== UserStatus::Active->value) {
            $this->killSessions($user);
        }

        $this->audit->record('user.status_changed', 'org', $user,
            ['status' => $old], ['status' => $status]);
    }

    /** حذف نرم با قواعد محافظتی */
    public function delete(User $user): void
    {
        $actor = auth()->user();

        if ($actor && $actor->id === $user->id) {
            throw ValidationException::withMessages(['user' => 'حذف حساب کاربری خودتان مجاز نیست.']);
        }

        if ($user->isSuperAdmin()) {
            $remaining = User::whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))
                ->where('id', '!=', $user->id)
                ->where('status', UserStatus::Active->value)
                ->count();
            if ($remaining === 0) {
                throw ValidationException::withMessages(['user' => 'حذف آخرین مدیر کل فعال مجاز نیست.']);
            }
        }

        $roles = $user->roleNames();
        $user->delete();
        $user->roles()->detach();
        $this->killSessions($user);

        $this->audit->record('user.deleted', 'org', $user, [
            'fullname' => $user->fullname,
            'mobile'   => $user->mobile,
            'roles'    => $roles,
        ], []);
    }

    public function updateProfile(User $user, array $data, $avatar = null): void
    {
        $original = $user->getOriginal();

        $fill = collect($data)->only(['fullname', 'mobile', 'email', 'address', 'city'])->all();
        if ($avatar) {
            $this->deleteAvatar($user);
            $fill['avatar_path'] = Storage::disk('public')->putFile('avatars', $avatar);
        }

        $user->fill($fill)->save();

        [$old, $new] = AuditService::diff($user, $original);
        if ($old !== []) {
            $this->audit->record('profile.updated', 'org', $user, $old, $new);
        }
    }

    public function changePassword(User $user, string $password): void
    {
        $user->update(['password' => $password]);
        $this->audit->record('profile.password_changed', 'org', $user, [], ['password' => '[تغییر کرد]']);
    }

    protected function syncEmployeeProfile(User $user, array $data): void
    {
        $hasEmployeeData = isset($data['personnel_code']) || isset($data['position_title']) || isset($data['hired_at']);

        if ($data['cooperation_type'] === 'none' && ! $hasEmployeeData) {
            return;
        }

        if ($data['cooperation_type'] === 'none') {
            $user->employeeProfile()->delete();

            return;
        }

        EmployeeProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'personnel_code'  => $data['personnel_code'] ?? null,
                'position_title'  => $data['position_title'] ?? null,
                'employment_type' => $data['employment_type'] ?? null,
                'hired_at'        => $data['hired_at'] ?? null,
            ],
        );
    }

    protected function deleteAvatar(User $user): void
    {
        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }
    }

    /** حذف همه نشست‌های فعال کاربر */
    protected function killSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }
}

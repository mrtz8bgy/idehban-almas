<?php

namespace App\Models;

use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'fullname',
        'mobile',
        'email',
        'password',
        'avatar_path',
        'address',
        'city',
        'status',
        'cooperation_type',
        'department_id',
        'manager_id',
        'description',
        'joined_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'joined_at'         => 'datetime',
            'last_login_at'     => 'datetime',
        ];
    }

    /* ---------------- روابط ---------------- */

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    public function employeeProfile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    /** پروفایل بازاریاب این کاربر (فاز ۴) */
    public function marketer()
    {
        return $this->hasOne(Marketer::class);
    }

    /** کیف پول کاربر (فاز ۴) */
    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    /** تیکت‌های تخصیص‌یافته به این کارشناس (فاز ۵) */
    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assignee_id');
    }

    public function jobAssignments(): HasMany
    {
        return $this->hasMany(JobAssignment::class);
    }

    /* ---------------- RBAC ---------------- */

    /** کش مجوزهای کاربر در طول یک درخواست */
    protected ?array $permissionCache = null;

    public function roleNames(): array
    {
        return $this->roles->pluck('name')->all();
    }

    public function hasRole(string $name): bool
    {
        return in_array($name, $this->roleNames(), true);
    }

    public function hasAnyRole(array $names): bool
    {
        return (bool) array_intersect($names, $this->roleNames());
    }

    public function hasPermission(string $name): bool
    {
        if ($this->permissionCache === null) {
            $this->permissionCache = $this->roles
                ->pluck('permissions')
                ->flatten()
                ->pluck('name')
                ->unique()
                ->all();
        }

        return in_array($name, $this->permissionCache, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super-admin');
    }

    /* ---------------- وضعیت ---------------- */

    public function status(): UserStatus
    {
        return UserStatus::from($this->status);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active->value;
    }

    public function title(): string
    {
        return $this->fullname;
    }
}

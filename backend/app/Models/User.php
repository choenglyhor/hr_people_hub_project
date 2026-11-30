<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'Users';
    protected $primaryKey = 'UserID';
    public $timestamps = true;

    const CREATED_AT = 'CreatedAt';
    const UPDATED_AT = 'UpdatedAt';
    const DELETED_AT = 'DeletedAt';

    protected $fillable = [
        'EmpID',
        'Username',
        'PasswordHash',
        'Role',
        'LastLogin',
        'Email',
        'IsActive',
        'MustChangePassword',
        'FailedLoginAttempts',
        'LockoutUntil',
        'DeletedAt',
    ];

    protected $hidden = [
        'PasswordHash',
        'remember_token',
        'FailedLoginAttempts',
        'LockoutUntil',
    ];

    /**
     * Get the password for the user.
     */
    public function getAuthPassword(): string
    {
        return $this->PasswordHash;
    }

    /**
     * Get the name of the unique identifier for the user.
     */
    public function getAuthIdentifierName(): string
    {
        return 'Username';
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'EmpID', 'EmpID');
    }

    public function getAvatarUrlAttribute(): ?string
    {
        $disk = Storage::disk('avatars');
        $path = "users/{$this->UserID}.jpg";
        if (!$disk->exists($path)) return null;

        return $disk->url($path) . '?v=' . $disk->lastModified($path);
    }

    public function isAdmin(): bool
    {
        return $this->Role === 'Admin';
    }

    public function isHr(): bool
    {
        return $this->Role === 'HR';
    }

    public function isEmployee(): bool
    {
        return $this->Role === 'Staff';
    }

    public function isActive(): bool
    {
        return (bool) $this->IsActive && $this->DeletedAt === null;
    }

    public function managerReports()
    {
        return $this->hasMany(Employee::class, 'ManagerEmpID', 'EmpID');
    }

    public function hasRole(array|string $roles): bool
    {
        if (is_string($roles)) {
            $roles = [$roles];
        }
        return in_array($this->Role, $roles, true);
    }
}

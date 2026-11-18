<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'Users';
    protected $primaryKey = 'UserID';
    public $timestamps = true;

    const CREATED_AT = 'CreatedAt';
    const UPDATED_AT = 'UpdatedAt';

    protected $fillable = [
        'EmpID',
        'Username',
        'PasswordHash',
        'Role',
        'LastLogin',
    ];

    protected $hidden = [
        'PasswordHash',
        'remember_token',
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
        return $this->Role === 'Employee';
    }

    public function hasRole(array|string $roles): bool
    {
        if (is_string($roles)) {
            $roles = [$roles];
        }
        return in_array($this->Role, $roles, true);
    }
}

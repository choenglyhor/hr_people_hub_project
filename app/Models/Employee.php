<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $table = 'Employees';
    protected $primaryKey = 'EmpID';
    public $timestamps = true;

    const CREATED_AT = 'CreatedAt';
    const UPDATED_AT = 'UpdatedAt';

    protected $fillable = [
        'FullName',
        'Email',
        'Phone',
        'DeptID',
        'JobTitle',
        'HireDate',
        'BaseSalary',
        'LeaveBalance',
        'Status',
    ];

    protected $casts = [
        'HireDate' => 'date',
        'BaseSalary' => 'float',
        'LeaveBalance' => 'integer',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'DeptID', 'DeptID');
    }

    public function user()
    {
        return $this->hasOne(User::class, 'EmpID', 'EmpID');
    }

    public function attendance()
    {
        return $this->hasMany(Attendance::class, 'EmpID', 'EmpID');
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'EmpID', 'EmpID');
    }

    public function payroll()
    {
        return $this->hasMany(Payroll::class, 'EmpID', 'EmpID');
    }

    public function getYearsOfServiceAttribute(): int
    {
        if (!$this->HireDate) return 0;
        return (int)now()->diffInYears($this->HireDate);
    }
}

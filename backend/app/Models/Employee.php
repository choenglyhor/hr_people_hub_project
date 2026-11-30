<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $table = 'Employees';
    protected $primaryKey = 'EmpID';
    public $timestamps = true;

    const CREATED_AT = 'CreatedAt';
    const UPDATED_AT = 'UpdatedAt';
    const DELETED_AT = 'DeletedAt';

    protected $fillable = [
        'FullName',
        'Email',
        'Phone',
        'DeptID',
        'ManagerEmpID',
        'JobTitle',
        'HireDate',
        'EndDate',
        'BaseSalary',
        'LeaveBalance',
        'Status',
        'DeletedAt',
    ];

    protected $casts = [
        'HireDate' => 'date',
        'EndDate' => 'date',
        'BaseSalary' => 'float',
        'LeaveBalance' => 'integer',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'DeptID', 'DeptID');
    }

    public function manager()
    {
        return $this->belongsTo(self::class, 'ManagerEmpID', 'EmpID');
    }

    public function reports()
    {
        return $this->hasMany(self::class, 'ManagerEmpID', 'EmpID');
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

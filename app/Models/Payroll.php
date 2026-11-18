<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $table = 'Payroll';
    protected $primaryKey = 'PayrollID';
    public $timestamps = false;

    protected $fillable = [
        'EmpID',
        'PayMonth',
        'PayYear',
        'BaseSalary',
        'Allowances',
        'OvertimePay',
        'Deductions',
        'NetPay',
        'IsLocked',
        'GeneratedDate',
        'GeneratedBy',
    ];

    protected $casts = [
        'PayMonth' => 'integer',
        'PayYear' => 'integer',
        'BaseSalary' => 'float',
        'Allowances' => 'float',
        'OvertimePay' => 'float',
        'Deductions' => 'float',
        'NetPay' => 'float',
        'IsLocked' => 'boolean',
        'GeneratedDate' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'EmpID', 'EmpID');
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'GeneratedBy', 'UserID');
    }

    public function getGrossPayAttribute(): float
    {
        return (float)($this->BaseSalary + $this->Allowances + $this->OvertimePay);
    }

    public function getMonthNameAttribute(): string
    {
        return date('F', mktime(0, 0, 0, $this->PayMonth, 1));
    }
}

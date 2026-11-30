<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payroll extends Model
{
    use SoftDeletes;

    protected $table = 'Payroll';
    protected $primaryKey = 'PayrollID';
    public $timestamps = false;
    const DELETED_AT = 'DeletedAt';

    protected $fillable = [
        'EmpID',
        'RunID',
        'BaseSalary',
        'Allowances',
        'OvertimePay',
        'TaxAmount',
        'UnpaidLeaveDeduction',
        'AbsenceDeduction',
        'NetPay',
        'GeneratedAt',
        'DeletedAt',
    ];

    protected $casts = [
        'RunID' => 'integer',
        'BaseSalary' => 'float',
        'Allowances' => 'float',
        'OvertimePay' => 'float',
        'TaxAmount' => 'float',
        'UnpaidLeaveDeduction' => 'float',
        'AbsenceDeduction' => 'float',
        'NetPay' => 'float',
        'GeneratedAt' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'EmpID', 'EmpID');
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'GeneratedBy', 'UserID');
    }

    public function run()
    {
        return $this->belongsTo(PayrollRun::class, 'RunID', 'RunID');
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

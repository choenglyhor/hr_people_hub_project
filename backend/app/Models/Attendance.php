<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Attendance extends Model
{
    use SoftDeletes;

    protected $table = 'Attendance';
    protected $primaryKey = 'AttID';
    public $timestamps = false;
    const DELETED_AT = 'DeletedAt';

    protected $fillable = [
        'EmpID',
        'WorkDate',
        'CheckIn',
        'CheckOut',
        'OvertimeHours',
        'OvertimeApproved',
        'IsUnexcusedAbsence',
        'Notes',
        'CreatedAt',
        'UpdatedAt',
        'DeletedAt',
    ];

    protected $casts = [
        'OvertimeHours' => 'float',
        'OvertimeApproved' => 'boolean',
        'IsUnexcusedAbsence' => 'boolean',
    ];

    public function getWorkDateAttribute($value)
    {
        return $value ? Carbon::parse($value) : null;
    }

    public function setWorkDateAttribute($value)
    {
        $this->attributes['WorkDate'] = $value ? Carbon::parse($value)->format('Y-m-d') : null;
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'EmpID', 'EmpID');
    }
}

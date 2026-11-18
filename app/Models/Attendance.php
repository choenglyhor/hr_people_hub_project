<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Attendance extends Model
{
    protected $table = 'Attendance';
    protected $primaryKey = 'AttID';
    public $timestamps = false;

    protected $fillable = [
        'EmpID',
        'WorkDate',
        'CheckIn',
        'CheckOut',
        'OvertimeHours',
        'CreatedAt',
    ];

    protected $casts = [
        'OvertimeHours' => 'float',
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

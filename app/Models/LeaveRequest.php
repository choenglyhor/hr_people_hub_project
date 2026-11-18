<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    protected $table = 'LeaveRequests';
    protected $primaryKey = 'LeaveID';
    public $timestamps = true;

    const CREATED_AT = 'CreatedAt';
    const UPDATED_AT = 'UpdatedAt';

    protected $fillable = [
        'EmpID',
        'LeaveType',
        'StartDate',
        'EndDate',
        'DaysCount',
        'Reason',
        'Status',
        'ReviewedBy',
        'ReviewedDate',
    ];

    protected $casts = [
        'StartDate' => 'date',
        'EndDate' => 'date',
        'DaysCount' => 'integer',
        'ReviewedDate' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'EmpID', 'EmpID');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'ReviewedBy', 'UserID');
    }
}

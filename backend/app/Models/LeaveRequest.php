<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveRequest extends Model
{
    use SoftDeletes;

    protected $table = 'LeaveRequests';
    protected $primaryKey = 'LeaveID';
    public $timestamps = true;

    const CREATED_AT = 'CreatedAt';
    const UPDATED_AT = 'UpdatedAt';
    const DELETED_AT = 'DeletedAt';

    protected $fillable = [
        'EmpID',
        'LeaveTypeID',
        'StartDate',
        'EndDate',
        'DaysCount',
        'Reason',
        'Status',
        'ReviewedBy',
        'ReviewedAt',
        'DeletedAt',
    ];

    protected $casts = [
        'StartDate' => 'date',
        'EndDate' => 'date',
        'DaysCount' => 'integer',
        'ReviewedAt' => 'datetime',
        'DeletedAt' => 'datetime',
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

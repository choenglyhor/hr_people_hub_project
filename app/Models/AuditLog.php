<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'AuditLogs';
    protected $primaryKey = 'LogID';
    public $timestamps = false;

    protected $fillable = [
        'TableName',
        'RecordID',
        'Action',
        'OldValue',
        'NewValue',
        'ChangedBy',
        'ChangedDate',
    ];

    protected $casts = [
        'RecordID' => 'integer',
        'ChangedDate' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'RecordID', 'EmpID');
    }
}

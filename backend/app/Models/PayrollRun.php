<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PayrollRun extends Model
{
    use SoftDeletes;

    protected $table = 'PayrollRuns';
    protected $primaryKey = 'RunID';
    const CREATED_AT = 'CreatedAt';
    const UPDATED_AT = 'UpdatedAt';
    const DELETED_AT = 'DeletedAt';

    protected $fillable = [
        'PayMonth', 'PayYear', 'Status', 'GeneratedBy', 'GeneratedAt',
        'LockedBy', 'LockedAt', 'LockReason', 'UnlockedBy', 'UnlockedAt', 'UnlockReason', 'DeletedAt',
    ];

    protected $casts = [
        'PayMonth' => 'integer', 'PayYear' => 'integer',
        'GeneratedAt' => 'datetime', 'LockedAt' => 'datetime', 'UnlockedAt' => 'datetime',
        'DeletedAt' => 'datetime',
    ];

    public function payroll()
    {
        return $this->hasMany(Payroll::class, 'RunID', 'RunID');
    }
}

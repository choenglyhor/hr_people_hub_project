<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    protected $table = 'LeaveTypes';
    protected $primaryKey = 'LeaveTypeID';
    public $timestamps = false;
    protected $guarded = [];
}

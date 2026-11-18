<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $table = 'Departments';
    protected $primaryKey = 'DeptID';
    public $timestamps = false;

    protected $fillable = [
        'DeptName',
        'ManagerID',
        'CreatedAt',
    ];

    public function employees()
    {
        return $this->hasMany(Employee::class, 'DeptID', 'DeptID');
    }

    public function manager()
    {
        return $this->belongsTo(Employee::class, 'ManagerID', 'EmpID');
    }
}

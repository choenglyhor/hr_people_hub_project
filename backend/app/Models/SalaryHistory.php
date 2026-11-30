<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryHistory extends Model
{
    protected $table = 'SalaryHistory';
    protected $primaryKey = 'SalaryHistoryID';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['EffectiveFrom' => 'date', 'EffectiveTo' => 'date', 'Salary' => 'decimal:2'];
}

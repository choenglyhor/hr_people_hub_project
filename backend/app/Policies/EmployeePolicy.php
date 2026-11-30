<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewSalary(User $user, Employee $employee): bool
    {
        return in_array($user->Role, ['Admin', 'HR'], true)
            || ($user->Role === 'Staff' && (int) $user->EmpID === (int) $employee->EmpID);
    }

    public function updateSalary(User $user, Employee $employee): bool
    {
        return in_array($user->Role, ['Admin', 'HR'], true)
            && (int) $user->EmpID !== (int) $employee->EmpID;
    }
}

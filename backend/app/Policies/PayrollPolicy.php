<?php

namespace App\Policies;

use App\Models\Payroll;
use App\Models\User;

class PayrollPolicy
{
    public function run(User $user): bool
    {
        return $user->Role === 'HR';
    }

    public function lock(User $user): bool
    {
        return $user->Role === 'Admin';
    }

    public function view(User $user, Payroll $payroll): bool
    {
        if (in_array($user->Role, ['Admin', 'HR'], true)) return true;
        return in_array($user->Role, ['Manager', 'Staff'], true)
            && (int) $user->EmpID === (int) $payroll->EmpID
            && ($user->Role === 'Manager' || $payroll->run?->Status === 'Locked');
    }
}

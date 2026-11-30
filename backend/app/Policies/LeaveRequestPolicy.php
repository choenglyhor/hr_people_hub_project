<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function view(User $user, LeaveRequest $leave): bool
    {
        if (in_array($user->Role, ['Admin', 'HR'], true)) return true;
        if ($user->Role === 'Manager') {
            return (int) $user->EmpID === (int) $leave->EmpID
                || ($user->employee && (int) $leave->employee?->ManagerEmpID === (int) $user->EmpID);
        }
        return $user->Role === 'Staff' && (int) $user->EmpID === (int) $leave->EmpID;
    }

    public function approve(User $user, LeaveRequest $leave): bool
    {
        if ((int) $user->EmpID === (int) $leave->EmpID) return false;
        if ($user->Role === 'Admin') return true;
        if ($user->Role === 'HR') return true;
        return $user->Role === 'Manager'
            && $user->employee
            && (int) $leave->employee?->ManagerEmpID === (int) $user->EmpID;
    }

    public function cancel(User $user, LeaveRequest $leave): bool
    {
        return (int) $user->EmpID === (int) $leave->EmpID
            && in_array($leave->Status, ['Pending', 'Approved'], true);
    }
}

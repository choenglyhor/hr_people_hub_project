<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Payroll;
use App\Models\Attendance;

class PayslipController extends Controller
{
    public function show($id)
    {
        $payslip = Payroll::with(['employee.department', 'generator'])->findOrFail($id);
        $user = Auth::user();

        // Security check: Employee can only view their own payslip
        if ($user->isEmployee()) {
            if (!$user->employee || $user->employee->EmpID !== $payslip->EmpID) {
                return redirect()->route('payroll.index')->with('error', 'Access denied: You can only view your own payslips.');
            }
        }

        // Attendance stats for this period
        $attendance = Attendance::where('EmpID', $payslip->EmpID)
            ->whereMonth('WorkDate', $payslip->PayMonth)
            ->whereYear('WorkDate', $payslip->PayYear)
            ->get();

        $daysWorked = $attendance->count();
        $totalOtHours = (float)$attendance->sum('OvertimeHours');

        return view('payslip.show', compact('payslip', 'daysWorked', 'totalOtHours'));
    }
}

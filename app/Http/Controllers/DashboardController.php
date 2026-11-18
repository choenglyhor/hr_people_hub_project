<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\Attendance;
use App\Models\AuditLog;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->isAdmin() || $user->isHr()) {
            // Admin / HR Operational Dashboard
            $totalEmployees = Employee::count();
            $activeEmployees = Employee::where('Status', 'Active')->count();
            $pendingLeavesCount = LeaveRequest::where('Status', 'Pending')->count();

            // Latest payroll summary
            $latestPayrollGroup = Payroll::selectRaw('PayMonth, PayYear, SUM(NetPay) as TotalNet, COUNT(*) as PayslipCount')
                ->groupBy('PayYear', 'PayMonth')
                ->orderBy('PayYear', 'desc')
                ->orderBy('PayMonth', 'desc')
                ->first();

            $auditCount = AuditLog::count();

            // Recent pending leaves
            $recentLeaves = LeaveRequest::with(['employee.department'])
                ->orderByRaw("CASE WHEN Status = 'Pending' THEN 0 ELSE 1 END")
                ->orderBy('CreatedAt', 'desc')
                ->take(5)
                ->get();

            // Recent salary audit logs
            $recentAudits = AuditLog::with('employee')
                ->orderBy('ChangedDate', 'desc')
                ->take(5)
                ->get();

            // Department headcount distribution
            $departmentStats = Department::withCount('employees')->get();

            return view('dashboard.admin', compact(
                'totalEmployees',
                'activeEmployees',
                'pendingLeavesCount',
                'latestPayrollGroup',
                'auditCount',
                'recentLeaves',
                'recentAudits',
                'departmentStats'
            ));
        }

        // Employee Self-Service Dashboard
        $employee = $user->employee ? $user->employee->load('department') : null;
        $leaveBalance = $employee ? $employee->LeaveBalance : 0;

        $pendingLeavesCount = $employee
            ? LeaveRequest::where('EmpID', $employee->EmpID)->where('Status', 'Pending')->count()
            : 0;

        // Current month attendance metrics
        $today = now()->format('Y-m-d');
        $currentMonth = now()->month;
        $currentYear = now()->year;

        $todayAttendance = $employee
            ? Attendance::where('EmpID', $employee->EmpID)->where('WorkDate', $today)->first()
            : null;

        $monthAttendance = $employee
            ? Attendance::where('EmpID', $employee->EmpID)
                ->whereMonth('WorkDate', $currentMonth)
                ->whereYear('WorkDate', $currentYear)
                ->get()
            : collect();

        $daysWorkedThisMonth = $monthAttendance->count();
        $overtimeThisMonth = (float)$monthAttendance->sum('OvertimeHours');

        // Latest payslip
        $latestPayslip = $employee
            ? Payroll::where('EmpID', $employee->EmpID)
                ->orderBy('PayYear', 'desc')
                ->orderBy('PayMonth', 'desc')
                ->first()
            : null;

        // Recent leave requests
        $recentLeaves = $employee
            ? LeaveRequest::where('EmpID', $employee->EmpID)->orderBy('CreatedAt', 'desc')->take(5)->get()
            : collect();

        return view('dashboard.employee', compact(
            'employee',
            'leaveBalance',
            'pendingLeavesCount',
            'todayAttendance',
            'daysWorkedThisMonth',
            'overtimeThisMonth',
            'latestPayslip',
            'recentLeaves'
        ));
    }
}

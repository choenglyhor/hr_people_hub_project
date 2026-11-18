<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Payroll;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\AuditLog;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isAdminOrHr = $user->isAdmin() || $user->isHr();

        $selectedMonth = (int)($request->input('month', now()->month));
        $selectedYear = (int)($request->input('year', now()->year));

        if ($isAdminOrHr) {
            $payrollList = Payroll::with(['employee.department', 'generator'])
                ->where('PayMonth', $selectedMonth)
                ->where('PayYear', $selectedYear)
                ->get();

            $summaryTotals = [
                'count' => $payrollList->count(),
                'base' => (float)$payrollList->sum('BaseSalary'),
                'allowances' => (float)$payrollList->sum('Allowances'),
                'overtime' => (float)$payrollList->sum('OvertimePay'),
                'deductions' => (float)$payrollList->sum('Deductions'),
                'net' => (float)$payrollList->sum('NetPay'),
                'is_locked' => $payrollList->contains('IsLocked', true),
            ];

            return view('payroll.index', compact('payrollList', 'summaryTotals', 'selectedMonth', 'selectedYear', 'isAdminOrHr'));
        }

        // Employee self-service payslip history
        $payrollList = $user->employee
            ? Payroll::where('EmpID', $user->employee->EmpID)
                ->orderBy('PayYear', 'desc')
                ->orderBy('PayMonth', 'desc')
                ->get()
            : collect();

        $summaryTotals = [
            'count' => $payrollList->count(),
            'base' => 0,
            'allowances' => 0,
            'overtime' => 0,
            'deductions' => 0,
            'net' => 0,
            'is_locked' => false,
        ];

        return view('payroll.index', compact('payrollList', 'summaryTotals', 'selectedMonth', 'selectedYear', 'isAdminOrHr'));
    }

    public function runPayroll(Request $request)
    {
        $validated = $request->validate([
            'pay_month' => 'required|integer|between:1,12',
            'pay_year' => 'required|integer|min:2000|max:2100',
        ]);

        $month = (int)$validated['pay_month'];
        $year = (int)$validated['pay_year'];
        $user = Auth::user();

        // Check if locked
        $isLocked = Payroll::where('PayMonth', $month)->where('PayYear', $year)->where('IsLocked', true)->exists();
        if ($isLocked) {
            return back()->with('error', "Payroll for period {$month}/{$year} is LOCKED and cannot be regenerated.");
        }

        // If connected to native SQL Server, execute stored procedure
        $driver = DB::getDriverName();
        if ($driver === 'sqlsrv') {
            try {
                DB::statement("EXEC sp_set_session_context @key=N'CurrentUserName', @value=?", [$user->Username]);
                DB::statement("EXEC dbo.sp_GenerateMonthlyPayroll @PayMonth = ?, @PayYear = ?, @GeneratedBy = ?", [
                    $month,
                    $year,
                    $user->UserID,
                ]);

                return redirect()->route('payroll.index', ['month' => $month, 'year' => $year])
                    ->with('success', "Payroll executed successfully via T-SQL Stored Procedure sp_GenerateMonthlyPayroll for {$month}/{$year}!");
            } catch (\Exception $e) {
                return back()->with('error', 'Stored procedure execution failed: ' . $e->getMessage());
            }
        }

        // ACID execution engine for fallback driver
        DB::transaction(function () use ($month, $year, $user) {
            $employees = Employee::where('Status', 'Active')->get();

            foreach ($employees as $emp) {
                $baseSalary = (float)$emp->BaseSalary;

                // Overtime from Attendance in this month
                $otHours = (float)Attendance::where('EmpID', $emp->EmpID)
                    ->whereMonth('WorkDate', $month)
                    ->whereYear('WorkDate', $year)
                    ->sum('OvertimeHours');

                $hourlyRate = $baseSalary / 160.0;
                $otPay = round($otHours * ($hourlyRate * 1.50), 2);
                $allowances = round($baseSalary * 0.08, 2);

                // Statutory deductions (15%) + unpaid leave deduction
                $deductions = round($baseSalary * 0.15, 2);

                $unpaidDays = (int)LeaveRequest::where('EmpID', $emp->EmpID)
                    ->where('Status', 'Approved')
                    ->where('LeaveType', 'Unpaid')
                    ->where(function ($q) use ($month, $year) {
                        $q->where(function ($sub) use ($month, $year) {
                            $sub->whereMonth('StartDate', $month)->whereYear('StartDate', $year);
                        })->orWhere(function ($sub) use ($month, $year) {
                            $sub->whereMonth('EndDate', $month)->whereYear('EndDate', $year);
                        });
                    })
                    ->sum('DaysCount');

                if ($unpaidDays > 0) {
                    $deductions += round(($baseSalary / 22.0) * $unpaidDays, 2);
                }

                $netPay = round($baseSalary + $allowances + $otPay - $deductions, 2);

                Payroll::updateOrCreate(
                    [
                        'EmpID' => $emp->EmpID,
                        'PayMonth' => $month,
                        'PayYear' => $year,
                    ],
                    [
                        'BaseSalary' => $baseSalary,
                        'Allowances' => $allowances,
                        'OvertimePay' => $otPay,
                        'Deductions' => $deductions,
                        'NetPay' => $netPay,
                        'IsLocked' => false,
                        'GeneratedDate' => now(),
                        'GeneratedBy' => $user->UserID,
                    ]
                );
            }

            // Audit log
            AuditLog::create([
                'TableName' => 'Payroll',
                'RecordID' => ($month * 10000) + $year,
                'Action' => 'RUN_PAYROLL',
                'OldValue' => null,
                'NewValue' => "Processed monthly payroll for {$month}/{$year} by UserID: {$user->UserID}",
                'ChangedBy' => $user->Username ?? 'system',
                'ChangedDate' => now(),
            ]);
        });

        return redirect()->route('payroll.index', ['month' => $month, 'year' => $year])
            ->with('success', "Payroll generated successfully for {$month}/{$year} (Stored procedure logic executed).");
    }

    public function lockPayroll(Request $request)
    {
        $month = (int)$request->input('lock_month');
        $year = (int)$request->input('lock_year');
        $user = Auth::user();

        DB::transaction(function () use ($month, $year, $user) {
            Payroll::where('PayMonth', $month)->where('PayYear', $year)->update(['IsLocked' => true]);

            AuditLog::create([
                'TableName' => 'Payroll',
                'RecordID' => ($month * 10000) + $year,
                'Action' => 'LOCK_PAYROLL',
                'OldValue' => 'IsLocked: 0',
                'NewValue' => 'IsLocked: 1',
                'ChangedBy' => $user->Username ?? 'system',
                'ChangedDate' => now(),
            ]);
        });

        return redirect()->route('payroll.index', ['month' => $month, 'year' => $year])
            ->with('success', "Payroll period {$month}/{$year} is now locked and finalized.");
    }
}

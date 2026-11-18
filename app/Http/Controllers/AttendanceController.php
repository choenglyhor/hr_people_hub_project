<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Department;

class AttendanceController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $isAdminOrHr = $user->isAdmin() || $user->isHr();
        $today = now()->format('Y-m-d');

        $todayAttendance = null;
        if ($user->employee) {
            $todayAttendance = Attendance::where('EmpID', $user->employee->EmpID)
                ->where(function ($q) use ($today) {
                    $q->where('WorkDate', $today)->orWhere('WorkDate', $today . ' 00:00:00');
                })
                ->first();
        }

        if ($isAdminOrHr) {
            $attendanceLogs = Attendance::with(['employee.department'])
                ->orderBy('WorkDate', 'desc')
                ->take(150)
                ->get();

            $departments = Department::orderBy('DeptName', 'asc')->get();
            $employees = Employee::where('Status', 'Active')->orderBy('FullName', 'asc')->get();

            return view('attendance.index', compact('attendanceLogs', 'departments', 'employees', 'todayAttendance', 'isAdminOrHr'));
        }

        // Employee only
        $attendanceLogs = $user->employee
            ? Attendance::where('EmpID', $user->employee->EmpID)->orderBy('WorkDate', 'desc')->get()
            : collect();

        $departments = collect();
        $employees = collect();

        return view('attendance.index', compact('attendanceLogs', 'departments', 'employees', 'todayAttendance', 'isAdminOrHr'));
    }

    public function clockIn(Request $request)
    {
        $user = Auth::user();
        if (!$user->employee) {
            return back()->with('error', 'Your user account is not linked to an employee profile.');
        }

        $today = now()->format('Y-m-d');
        $nowTime = now()->format('H:i:s');
        $empId = $user->employee->EmpID;

        $record = Attendance::where('EmpID', $empId)
            ->where(function ($q) use ($today) {
                $q->where('WorkDate', $today)->orWhere('WorkDate', $today . ' 00:00:00');
            })
            ->first();

        if ($record && !empty($record->CheckIn)) {
            return back()->with('warning', 'You have already clocked in for today at ' . date('h:i A', strtotime($record->CheckIn)));
        }

        if ($record) {
            $record->update(['CheckIn' => $nowTime]);
        } else {
            Attendance::create([
                'EmpID' => $empId,
                'WorkDate' => $today,
                'CheckIn' => $nowTime,
                'OvertimeHours' => 0.00,
                'CreatedAt' => now(),
            ]);
        }

        return back()->with('success', 'Successfully clocked in at ' . date('h:i A', strtotime($nowTime)));
    }

    public function clockOut(Request $request)
    {
        $user = Auth::user();
        if (!$user->employee) {
            return back()->with('error', 'Your user account is not linked to an employee profile.');
        }

        $today = now()->format('Y-m-d');
        $nowTime = now()->format('H:i:s');
        $empId = $user->employee->EmpID;

        $record = Attendance::where('EmpID', $empId)
            ->where(function ($q) use ($today) {
                $q->where('WorkDate', $today)->orWhere('WorkDate', $today . ' 00:00:00');
            })
            ->first();

        if (!$record || empty($record->CheckIn)) {
            return back()->with('error', 'Cannot clock out: No check-in was registered for today.');
        }

        if (!empty($record->CheckOut)) {
            return back()->with('warning', 'You have already clocked out for today at ' . date('h:i A', strtotime($record->CheckOut)));
        }

        // Calculate hours worked
        $inTs = strtotime($today . ' ' . $record->CheckIn);
        $outTs = strtotime($today . ' ' . $nowTime);
        $diffHours = max(0, ($outTs - $inTs) / 3600);
        $otHours = ($diffHours > 8.0) ? round($diffHours - 8.0, 2) : 0.00;

        $record->update([
            'CheckOut' => $nowTime,
            'OvertimeHours' => $otHours,
        ]);

        return back()->with('success', 'Successfully clocked out at ' . date('h:i A', strtotime($nowTime)) . ($otHours > 0 ? " (Logged {$otHours}h overtime)" : ''));
    }

    public function storeManual(Request $request)
    {
        $validated = $request->validate([
            'target_emp_id' => 'required|exists:Employees,EmpID',
            'work_date' => 'required|date',
            'check_in' => 'nullable|string',
            'check_out' => 'nullable|string',
            'overtime_hours' => 'nullable|numeric|min:0|max:16',
        ]);

        $overtime = (float)($validated['overtime_hours'] ?? 0.00);

        // Auto calculate overtime if 0 but both checkIn & checkOut provided
        if ($overtime == 0 && !empty($validated['check_in']) && !empty($validated['check_out'])) {
            $inTs = strtotime($validated['work_date'] . ' ' . $validated['check_in']);
            $outTs = strtotime($validated['work_date'] . ' ' . $validated['check_out']);
            $diffHours = max(0, ($outTs - $inTs) / 3600);
            if ($diffHours > 8.0) {
                $overtime = round($diffHours - 8.0, 2);
            }
        }

        Attendance::updateOrCreate(
            [
                'EmpID' => $validated['target_emp_id'],
                'WorkDate' => $validated['work_date'],
            ],
            [
                'CheckIn' => $validated['check_in'],
                'CheckOut' => $validated['check_out'],
                'OvertimeHours' => $overtime,
                'CreatedAt' => now(),
            ]
        );

        return back()->with('success', "Attendance record saved for Employee #{$validated['target_emp_id']} on {$validated['work_date']}.");
    }
}

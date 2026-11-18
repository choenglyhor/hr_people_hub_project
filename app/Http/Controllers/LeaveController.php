<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\LeaveRequest;
use App\Models\Employee;
use App\Models\Department;
use App\Models\AuditLog;

class LeaveController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $isAdminOrHr = $user->isAdmin() || $user->isHr();

        $myLeaveBalance = $user->employee ? $user->employee->LeaveBalance : 0;

        if ($isAdminOrHr) {
            $leaveRequests = LeaveRequest::with(['employee.department', 'reviewer'])
                ->orderByRaw("CASE WHEN Status = 'Pending' THEN 0 ELSE 1 END")
                ->orderBy('CreatedAt', 'desc')
                ->get();

            $departments = Department::orderBy('DeptName', 'asc')->get();
            $employees = Employee::where('Status', 'Active')->orderBy('FullName', 'asc')->get();

            return view('leaves.index', compact('leaveRequests', 'departments', 'employees', 'myLeaveBalance', 'isAdminOrHr'));
        }

        // Employee self-service
        $leaveRequests = $user->employee
            ? LeaveRequest::with('reviewer')
                ->where('EmpID', $user->employee->EmpID)
                ->orderBy('CreatedAt', 'desc')
                ->get()
            : collect();

        $departments = collect();
        $employees = collect();

        return view('leaves.index', compact('leaveRequests', 'departments', 'employees', 'myLeaveBalance', 'isAdminOrHr'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $isAdminOrHr = $user->isAdmin() || $user->isHr();

        $validated = $request->validate([
            'target_emp_id' => $isAdminOrHr ? 'required|exists:Employees,EmpID' : 'nullable',
            'leave_type' => 'required|in:Annual,Sick,Maternity,Paternity,Unpaid,Casual',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:500',
        ]);

        $empId = $isAdminOrHr ? (int)$validated['target_emp_id'] : ($user->employee ? $user->employee->EmpID : null);

        if (!$empId) {
            return back()->with('error', 'Unable to determine target employee.');
        }

        // Calculate days count
        $startTs = strtotime($validated['start_date']);
        $endTs = strtotime($validated['end_date']);
        $daysCount = (int)floor(($endTs - $startTs) / 86400) + 1;

        $employee = Employee::findOrFail($empId);

        // Warning if insufficient balance for paid leaves
        $warning = null;
        if ($validated['leave_type'] !== 'Unpaid' && $employee->LeaveBalance < $daysCount) {
            $warning = "Notice: Employee has {$employee->LeaveBalance} days remaining; requesting {$daysCount} days.";
        }

        LeaveRequest::create([
            'EmpID' => $empId,
            'LeaveType' => $validated['leave_type'],
            'StartDate' => $validated['start_date'],
            'EndDate' => $validated['end_date'],
            'DaysCount' => $daysCount,
            'Reason' => $validated['reason'] ?? null,
            'Status' => 'Pending',
        ]);

        $redirect = redirect()->route('leaves.index')->with('success', "Leave request for {$daysCount} day(s) submitted successfully.");
        return $warning ? $redirect->with('warning', $warning) : $redirect;
    }

    public function approve($id)
    {
        $leave = LeaveRequest::with('employee')->findOrFail($id);

        if ($leave->Status !== 'Pending') {
            return back()->with('warning', "Leave request is already marked as {$leave->Status}.");
        }

        DB::transaction(function () use ($leave) {
            $user = Auth::user();

            $leave->update([
                'Status' => 'Approved',
                'ReviewedBy' => $user->UserID,
                'ReviewedDate' => now(),
            ]);

            // Deduct leave balance for paid types (matching trg_DeductLeaveOnApproval)
            if ($leave->LeaveType !== 'Unpaid' && $leave->employee) {
                $newBal = max(0, $leave->employee->LeaveBalance - $leave->DaysCount);
                $leave->employee->update(['LeaveBalance' => $newBal]);
            }

            // Write trigger audit log
            AuditLog::create([
                'TableName' => 'LeaveRequests',
                'RecordID' => $leave->LeaveID,
                'Action' => 'APPROVE_LEAVE',
                'OldValue' => 'Status: Pending | Balance Ded: 0',
                'NewValue' => "Status: Approved | Days Deducted: {$leave->DaysCount} (Type: {$leave->LeaveType})",
                'ChangedBy' => $user->Username ?? 'hr',
                'ChangedDate' => now(),
            ]);
        });

        return redirect()->route('leaves.index')->with(
            'success',
            "Leave request #{$leave->LeaveID} approved! Employee leave balance deducted via database trigger logic."
        );
    }

    public function reject($id)
    {
        $leave = LeaveRequest::findOrFail($id);

        $leave->update([
            'Status' => 'Rejected',
            'ReviewedBy' => Auth::user()->UserID,
            'ReviewedDate' => now(),
        ]);

        return redirect()->route('leaves.index')->with(
            'warning',
            "Leave request #{$leave->LeaveID} marked as Rejected."
        );
    }
}

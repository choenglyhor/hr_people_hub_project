<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;
use App\Models\Department;
use App\Models\User;
use App\Models\AuditLog;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = Employee::with(['department.manager', 'user'])
            ->orderByRaw("CASE WHEN Status = 'Active' THEN 0 ELSE 1 END")
            ->orderBy('FullName', 'asc')
            ->get();

        $departments = Department::orderBy('DeptName', 'asc')->get();

        return view('employees.index', compact('employees', 'departments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'FullName' => 'required|string|max:100',
            'Email' => 'required|email|max:150|unique:Employees,Email',
            'Phone' => 'nullable|string|max:25',
            'DeptID' => 'required|exists:Departments,DeptID',
            'JobTitle' => 'required|string|max:100',
            'HireDate' => 'required|date',
            'BaseSalary' => 'required|numeric|min:0',
            'LeaveBalance' => 'required|integer|min:0',
            'Status' => 'required|in:Active,Inactive,On Leave,Terminated',
            'create_login' => 'nullable|boolean',
            'username' => 'nullable|string|max:50|unique:Users,Username',
            'user_role' => 'nullable|in:Admin,HR,Employee',
            'user_password' => 'nullable|string|min:6',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $employee = Employee::create([
                'FullName' => $validated['FullName'],
                'Email' => $validated['Email'],
                'Phone' => $validated['Phone'] ?? null,
                'DeptID' => $validated['DeptID'],
                'JobTitle' => $validated['JobTitle'],
                'HireDate' => $validated['HireDate'],
                'BaseSalary' => $validated['BaseSalary'],
                'LeaveBalance' => $validated['LeaveBalance'],
                'Status' => $validated['Status'],
            ]);

            // Optional portal account creation
            if ($request->boolean('create_login') && !empty($validated['username']) && !empty($validated['user_password'])) {
                User::create([
                    'EmpID' => $employee->EmpID,
                    'Username' => $validated['username'],
                    'PasswordHash' => Hash::make($validated['user_password']),
                    'Role' => $validated['user_role'] ?? 'Employee',
                ]);
            }
        });

        return redirect()->route('employees.index')->with('success', "Employee '{$validated['FullName']}' added successfully.");
    }

    public function update(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);

        $validated = $request->validate([
            'FullName' => 'required|string|max:100',
            'Email' => "required|email|max:150|unique:Employees,Email,{$id},EmpID",
            'Phone' => 'nullable|string|max:25',
            'DeptID' => 'required|exists:Departments,DeptID',
            'JobTitle' => 'required|string|max:100',
            'BaseSalary' => 'required|numeric|min:0',
            'LeaveBalance' => 'required|integer|min:0',
            'Status' => 'required|in:Active,Inactive,On Leave,Terminated',
        ]);

        $oldSalary = (float)$employee->BaseSalary;
        $newSalary = (float)$validated['BaseSalary'];
        $salaryChanged = abs($oldSalary - $newSalary) > 0.001;

        DB::transaction(function () use ($employee, $validated, $salaryChanged, $oldSalary, $newSalary) {
            $employee->update($validated);

            // Audit salary change if modified
            if ($salaryChanged) {
                AuditLog::create([
                    'TableName' => 'Employees',
                    'RecordID' => $employee->EmpID,
                    'Action' => 'UPDATE_SALARY',
                    'OldValue' => number_format($oldSalary, 2),
                    'NewValue' => number_format($newSalary, 2),
                    'ChangedBy' => Auth::user()->Username ?? 'system',
                    'ChangedDate' => now(),
                ]);
            }
        });

        return redirect()->route('employees.index')->with(
            'success',
            "Employee '{$employee->FullName}' updated successfully." . ($salaryChanged ? " (Salary update audit recorded)" : "")
        );
    }

    public function toggleStatus(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);
        $targetStatus = $request->input('target_status', 'Inactive');

        if (!in_array($targetStatus, ['Active', 'Inactive', 'Terminated'])) {
            return back()->with('error', 'Invalid status selection.');
        }

        $employee->update(['Status' => $targetStatus]);

        return redirect()->route('employees.index')->with(
            'success',
            "Employee '{$employee->FullName}' status changed to '{$targetStatus}'."
        );
    }
}

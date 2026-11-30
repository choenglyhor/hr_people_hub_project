<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PortalController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $data = ['role' => $user->Role, 'greeting' => $user->employee?->FullName ?? $user->Username];
        if (in_array($user->Role, ['Admin', 'HR'], true)) {
            $data += [
                'employee_count' => Employee::whereNull('DeletedAt')->where('Status', 'Active')->count(),
                'pending_leaves' => DB::table('LeaveRequests')->where('Status', 'Pending')->whereNull('DeletedAt')->count(),
                'departments' => DB::table('Departments')->count(),
                'latest_run' => DB::table('vw_PayrollRunSummary')->orderByDesc('PayYear')->orderByDesc('PayMonth')->first(),
            ];
        } elseif ($user->Role === 'Manager') {
            $data += [
                'team_count' => Employee::where('ManagerEmpID', $user->EmpID)->whereNull('DeletedAt')->count(),
                'pending_leaves' => DB::table('LeaveRequests as l')->join('Employees as e', 'e.EmpID', '=', 'l.EmpID')
                    ->where('e.ManagerEmpID', $user->EmpID)->where('l.Status', 'Pending')->whereNull('l.DeletedAt')->count(),
            ];
        } else {
            $employee = $user->employee;
            $data += [
                'leave_balance' => $employee?->LeaveBalance ?? 0,
                'pending_leaves' => $employee ? DB::table('LeaveRequests')->where('EmpID', $employee->EmpID)->where('Status', 'Pending')->whereNull('DeletedAt')->count() : 0,
                'today_attendance' => $employee ? DB::table('Attendance')->where('EmpID', $employee->EmpID)->whereDate('WorkDate', now()->toDateString())->whereNull('DeletedAt')->first() : null,
                'latest_payslip' => $employee ? DB::table('vw_PayslipSummary')->where('EmpID', $employee->EmpID)->where('RunStatus', 'Locked')->orderByDesc('PayYear')->orderByDesc('PayMonth')->first() : null,
            ];
        }
        return response()->json($data);
    }

    public function team(Request $request)
    {
        abort_unless($request->user()->Role === 'Manager', 403, 'Manager access required.');
        $query = DB::table('vw_EmployeeDirectory')->where('ManagerEmpID', $request->user()->EmpID);
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(fn ($q) => $q->where('FullName', 'like', '%' . $search . '%')->orWhere('JobTitle', 'like', '%' . $search . '%'));
        }
        return response()->json($query->orderBy('FullName')->paginate(20));
    }

    public function departments()
    {
        return response()->json(['departments' => DB::table('Departments')->orderBy('DeptName')->get()]);
    }

    public function users(Request $request)
    {
        $this->authorize('manage', User::class);
        $query = User::with('employee')->whereNull('DeletedAt')
            ->select(['UserID', 'EmpID', 'Username', 'Email', 'Role', 'IsActive', 'MustChangePassword', 'FailedLoginAttempts', 'LockoutUntil', 'LastLogin', 'CreatedAt']);
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(fn ($q) => $q->where('Username', 'like', '%' . $search . '%')->orWhere('Email', 'like', '%' . $search . '%'));
        }
        if ($request->filled('Role')) $query->where('Role', $request->query('Role'));
        return response()->json($query->orderBy('Username')->paginate(20));
    }

    public function createUser(Request $request)
    {
        $this->authorize('manage', User::class);
        $data = $request->validate([
            'EmpID' => ['nullable', 'integer', 'exists:Employees,EmpID', 'unique:Users,EmpID'],
            'Username' => ['required', 'string', 'max:60', 'unique:Users,Username'],
            'Email' => ['required', 'email', 'max:254', 'unique:Users,Email'],
            'Role' => ['required', Rule::in(['Admin', 'HR', 'Manager', 'Staff'])],
            'Password' => ['required', 'string', 'min:12', 'max:255'],
        ]);
        $user = User::create([
            'EmpID' => $data['EmpID'] ?? null,
            'Username' => $data['Username'],
            'Email' => $data['Email'],
            'PasswordHash' => Hash::make($data['Password']),
            'Role' => $data['Role'],
            'IsActive' => true,
            'MustChangePassword' => true,
        ]);
        return response()->json(['user' => $user->only(['UserID', 'EmpID', 'Username', 'Email', 'Role', 'IsActive', 'MustChangePassword'])], 201);
    }

    public function updateUser(Request $request, int $id)
    {
        $this->authorize('manage', User::class);
        $user = User::findOrFail($id);
        $data = $request->validate([
            'Role' => ['sometimes', 'required', Rule::in(['Admin', 'HR', 'Manager', 'Staff'])],
            'IsActive' => ['sometimes', 'required', 'boolean'],
            'MustChangePassword' => ['sometimes', 'required', 'boolean'],
        ]);
        $wasActive = (bool) $user->IsActive;
        $user->fill($data)->save();
        if ($wasActive && !$user->IsActive) $user->tokens()->delete();
        return response()->json(['user' => $user->fresh()->only(['UserID', 'EmpID', 'Username', 'Email', 'Role', 'IsActive', 'MustChangePassword'])]);
    }

    public function auditLogs(Request $request)
    {
        abort_unless(in_array($request->user()->Role, ['Admin', 'HR'], true), 403, 'Audit log access required.');
        $query = DB::table('AuditLogs');
        if ($request->filled('table')) $query->where('TableName', $request->query('table'));
        if ($request->filled('search')) $query->where('Action', 'like', '%' . trim($request->query('search')) . '%');
        return response()->json($query->orderByDesc('ChangedAt')->paginate(30));
    }

    public function profile(Request $request)
    {
        return response()->json(['user' => $this->profilePayload($request->user())]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $employee = $user->employee;
        $data = $request->validate([
            'Email' => ['required', 'email', 'max:254', Rule::unique('Users', 'Email')->ignore($user->UserID, 'UserID'),
                Rule::unique('Employees', 'Email')->ignore($employee?->EmpID ?? 0, 'EmpID')],
            'Phone' => ['nullable', 'string', 'max:30'],
        ]);
        DB::transaction(function () use ($user, $employee, $data) {
            $user->Email = $data['Email'];
            $user->save();
            if ($employee) {
                $employee->Email = $data['Email'];
                $employee->Phone = $data['Phone'] ?? null;
                $employee->save();
            }
        });
        return response()->json(['user' => $this->profilePayload($user->fresh())]);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $user = $request->user();
        $request->file('avatar')->storePubliclyAs('users', "{$user->UserID}.jpg", 'avatars');

        return response()->json(['user' => $this->profilePayload($user)]);
    }

    private function profilePayload(User $user): array
    {
        $employee = $user->employee;
        $employeeData = $employee ? [
            'EmpID' => $employee->EmpID,
            'FullName' => $employee->FullName,
            'Email' => $employee->Email,
            'Phone' => $employee->Phone,
            'JobTitle' => $employee->JobTitle,
            'DeptName' => $employee->department?->DeptName,
            'HireDate' => $employee->HireDate?->toDateString(),
            'LeaveBalance' => $employee->LeaveBalance,
            'Status' => $employee->Status,
        ] : null;
        if ($employeeData && $user->Role !== 'Manager') {
            $employeeData['BaseSalary'] = $employee->BaseSalary;
        }

        return [
            'UserID' => $user->UserID,
            'EmpID' => $user->EmpID,
            'Username' => $user->Username,
            'Email' => $user->Email,
            'AvatarUrl' => $user->AvatarUrl,
            'Role' => $user->Role,
            'IsActive' => (bool) $user->IsActive,
            'MustChangePassword' => (bool) $user->MustChangePassword,
            'employee' => $employeeData,
        ];
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = DB::table(in_array($user->Role, ['Admin', 'HR', 'Staff'], true) ? 'vw_EmployeeFull' : 'vw_EmployeeDirectory');
        if ($user->Role === 'Staff') $query->where('EmpID', $user->EmpID);
        if ($user->Role === 'Manager') abort(403, 'Managers use the My Team page.');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('FullName', 'like', '%' . $search . '%')
                    ->orWhere('Email', 'like', '%' . $search . '%')
                    ->orWhere('JobTitle', 'like', '%' . $search . '%');
                $idSearch = preg_replace('/^EMP[-#]?/i', '', $search);
                if ($idSearch !== '' && ctype_digit($idSearch)) $q->orWhere('EmpID', (int) $idSearch);
            });
        }
        foreach (['DeptID', 'Status'] as $filter) {
            if ($request->filled($filter)) $query->where($filter, $request->query($filter));
        }

        return response()->json($query->orderBy('FullName')->paginate(20));
    }

    public function show(Request $request, int $id)
    {
        $employee = Employee::findOrFail($id);
        $this->authorize('viewSalary', $employee);
        $row = DB::table('vw_EmployeeFull')->where('EmpID', $id)->first();
        return response()->json(['employee' => $row]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'FullName' => ['required', 'string', 'max:120'],
            'Email' => ['required', 'email', 'max:254', 'unique:Employees,Email'],
            'Phone' => ['nullable', 'string', 'max:30'],
            'DeptID' => ['required', 'integer', 'exists:Departments,DeptID'],
            'ManagerEmpID' => ['nullable', 'integer', 'exists:Employees,EmpID'],
            'JobTitle' => ['required', 'string', 'max:100'],
            'HireDate' => ['required', 'date'],
            'EndDate' => ['nullable', 'date', 'after_or_equal:HireDate'],
            'BaseSalary' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'LeaveBalance' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'Status' => ['required', 'in:Active,Inactive,Terminated'],
        ]);
        $employee = Employee::create($data);
        return response()->json(['employee' => $employee->load(['department', 'manager'])], 201);
    }

    public function update(Request $request, int $id)
    {
        $employee = Employee::findOrFail($id);
        $data = $request->validate([
            'FullName' => ['sometimes', 'required', 'string', 'max:120'],
            'Email' => ['sometimes', 'required', 'email', 'max:254', 'unique:Employees,Email,' . $id . ',EmpID'],
            'Phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'DeptID' => ['sometimes', 'required', 'integer', 'exists:Departments,DeptID'],
            'ManagerEmpID' => ['sometimes', 'nullable', 'integer', 'exists:Employees,EmpID', 'not_in:' . $id],
            'JobTitle' => ['sometimes', 'required', 'string', 'max:100'],
            'HireDate' => ['sometimes', 'required', 'date'],
            'EndDate' => ['sometimes', 'nullable', 'date'],
            'BaseSalary' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999999999.99'],
            'LeaveBalance' => ['sometimes', 'numeric', 'min:0', 'max:9999'],
            'Status' => ['sometimes', 'required', 'in:Active,Inactive,Terminated'],
            'SalaryEffectiveDate' => ['sometimes', 'required', 'date'],
        ]);

        $effectiveDate = $data['SalaryEffectiveDate'] ?? now()->toDateString();
        unset($data['SalaryEffectiveDate']);
        if (array_key_exists('BaseSalary', $data)) $this->authorize('updateSalary', $employee);
        if (array_key_exists('EndDate', $data) && $data['EndDate'] && $employee->HireDate && $data['EndDate'] < $employee->HireDate->toDateString()) {
            return response()->json(['message' => 'EndDate cannot be earlier than HireDate.'], 422);
        }

        if (array_key_exists('BaseSalary', $data) && DB::getDriverName() === 'sqlsrv') {
            DB::statement("EXEC sys.sp_set_session_context @key=N'SalaryEffectiveDate', @value=?", [$effectiveDate]);
        }
        try {
            $employee->fill($data)->save();
        } finally {
            if (array_key_exists('BaseSalary', $data) && DB::getDriverName() === 'sqlsrv') {
                DB::statement("EXEC sys.sp_set_session_context @key=N'SalaryEffectiveDate', @value=NULL");
            }
        }

        return response()->json(['employee' => $employee->fresh()->load(['department', 'manager'])]);
    }

    public function destroy(Request $request, int $id)
    {
        $employee = Employee::findOrFail($id);
        abort_if((int) $request->user()->EmpID === (int) $employee->EmpID, 422, 'You cannot delete your own employee record.');

        DB::transaction(function () use ($employee) {
            $account = $employee->user()->first();
            if ($account) {
                $account->IsActive = false;
                $account->save();
                $account->tokens()->delete();
            }
            $employee->delete();
        });

        return response()->json(['message' => 'Employee removed from the directory. Related history was preserved.']);
    }

    public function salaryHistory(Request $request, int $id)
    {
        $employee = Employee::findOrFail($id);
        $this->authorize('viewSalary', $employee);
        return response()->json([
            'history' => DB::table('SalaryHistory')->where('EmpID', $id)->orderByDesc('EffectiveFrom')->get(),
        ]);
    }
}

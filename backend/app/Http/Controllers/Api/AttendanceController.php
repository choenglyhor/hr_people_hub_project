<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = DB::table('Attendance as a')
            ->join('Employees as e', 'e.EmpID', '=', 'a.EmpID')
            ->join('Departments as d', 'd.DeptID', '=', 'e.DeptID')
            ->whereNull('a.DeletedAt')
            ->select('a.*', 'e.FullName', 'e.JobTitle', 'd.DeptName');
        if ($user->Role === 'Staff') $query->where('a.EmpID', $user->EmpID);
        if ($user->Role === 'Manager') $query->where('e.ManagerEmpID', $user->EmpID);
        if ($request->filled('from')) $query->whereDate('a.WorkDate', '>=', $request->query('from'));
        if ($request->filled('to')) $query->whereDate('a.WorkDate', '<=', $request->query('to'));
        if ($request->filled('EmpID') && in_array($user->Role, ['Admin', 'HR'], true)) $query->where('a.EmpID', $request->query('EmpID'));
        return response()->json($query->orderByDesc('a.WorkDate')->paginate(30));
    }

    public function clockIn(Request $request)
    {
        $user = $request->user();
        abort_unless($user->employee, 422, 'This account is not linked to an employee profile.');
        $date = now()->toDateString();
        $record = Attendance::where('EmpID', $user->EmpID)->whereDate('WorkDate', $date)->first();
        if ($record && $record->CheckIn) return response()->json(['message' => 'Already clocked in.'], 422);
        if ($record) {
            $record->CheckIn = now()->format('H:i:s');
            $record->IsUnexcusedAbsence = false;
            $record->UpdatedAt = now();
            $record->save();
        } else {
            Attendance::create(['EmpID' => $user->EmpID, 'WorkDate' => $date, 'CheckIn' => now()->format('H:i:s'), 'CreatedAt' => now(), 'UpdatedAt' => now()]);
        }
        return response()->json(['message' => 'Clocked in.', 'time' => now()->format('H:i')]);
    }

    public function clockOut(Request $request)
    {
        $user = $request->user();
        abort_unless($user->employee, 422, 'This account is not linked to an employee profile.');
        $record = Attendance::where('EmpID', $user->EmpID)->whereDate('WorkDate', now()->toDateString())->first();
        if (!$record || !$record->CheckIn) return response()->json(['message' => 'Clock in before clocking out.'], 422);
        if ($record->CheckOut) return response()->json(['message' => 'Already clocked out.'], 422);
        $checkIn = Carbon::parse($record->WorkDate->toDateString() . ' ' . $record->CheckIn);
        $checkOut = now();
        $hours = max(0, $checkIn->diffInMinutes($checkOut) / 60);
        $record->CheckOut = $checkOut->format('H:i:s');
        $record->OvertimeHours = round(max(0, $hours - 8), 2);
        $record->UpdatedAt = now();
        $record->save();
        return response()->json(['message' => 'Clocked out. Overtime requires approval.', 'overtime_hours' => $record->OvertimeHours]);
    }

    public function storeManual(Request $request)
    {
        $data = $request->validate([
            'EmpID' => ['required', 'integer', 'exists:Employees,EmpID'],
            'WorkDate' => ['required', 'date'],
            'CheckIn' => ['nullable', 'date_format:H:i'],
            'CheckOut' => ['nullable', 'date_format:H:i', 'after:CheckIn'],
            'OvertimeHours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'OvertimeApproved' => ['sometimes', 'boolean'],
            'IsUnexcusedAbsence' => ['sometimes', 'boolean'],
            'Notes' => ['nullable', 'string', 'max:500'],
        ]);
        $data['UpdatedAt'] = now();
        $data['CreatedAt'] = now();
        $attendance = Attendance::updateOrCreate(['EmpID' => $data['EmpID'], 'WorkDate' => $data['WorkDate']], $data);
        return response()->json(['attendance' => $attendance], 201);
    }
}

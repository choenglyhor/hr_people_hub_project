<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveController extends Controller
{
    public function types()
    {
        return response()->json(['leave_types' => LeaveType::where('IsActive', true)->orderBy('Name')->get(['LeaveTypeID', 'Code', 'Name', 'IsPaid', 'DeductBalance'])]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = DB::table('LeaveRequests as lr')
            ->join('Employees as e', 'e.EmpID', '=', 'lr.EmpID')
            ->join('LeaveTypes as lt', 'lt.LeaveTypeID', '=', 'lr.LeaveTypeID')
            ->leftJoin('Users as reviewer', 'reviewer.UserID', '=', 'lr.ReviewedBy')
            ->whereNull('lr.DeletedAt')
            ->select('lr.*', 'e.FullName', 'e.Email', 'e.ManagerEmpID', 'lt.Name as LeaveTypeName', 'lt.Code as LeaveTypeCode', 'reviewer.Username as ReviewerName');
        if ($user->Role === 'Staff') $query->where('lr.EmpID', $user->EmpID);
        if ($user->Role === 'Manager') $query->where(fn ($q) => $q->where('e.ManagerEmpID', $user->EmpID)->orWhere('lr.EmpID', $user->EmpID));
        if ($request->filled('Status')) $query->where('lr.Status', $request->query('Status'));
        if ($request->filled('search')) $query->where('e.FullName', 'like', '%' . trim($request->query('search')) . '%');
        return response()->json($query->orderByDesc('lr.CreatedAt')->paginate(20));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->EmpID, 403, 'This account is not linked to an employee profile.');
        $data = $request->validate([
            'LeaveTypeID' => ['required', 'integer', 'exists:LeaveTypes,LeaveTypeID'],
            'StartDate' => ['required', 'date'],
            'EndDate' => ['required', 'date', 'after_or_equal:StartDate'],
            'Reason' => ['nullable', 'string', 'max:1000'],
        ]);
        $type = LeaveType::where('LeaveTypeID', $data['LeaveTypeID'])->where('IsActive', true)->firstOrFail();
        $days = DB::selectOne('SELECT dbo.fn_WorkingDays(?, ?) AS WorkingDays', [$data['StartDate'], $data['EndDate']])->WorkingDays;
        if ((int) $days < 1) {
            return response()->json(['message' => 'The selected dates contain no working days.'], 422);
        }

        try {
            $leave = LeaveRequest::create([
                'EmpID' => $user->EmpID,
                'LeaveTypeID' => $type->LeaveTypeID,
                'StartDate' => $data['StartDate'],
                'EndDate' => $data['EndDate'],
                'DaysCount' => $days,
                'Reason' => $data['Reason'] ?? null,
                'Status' => 'Pending',
            ]);
        } catch (QueryException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'overlap')) {
                return response()->json(['message' => 'This request overlaps another pending or approved leave request.'], 422);
            }
            throw $exception;
        }
        return response()->json(['leave' => $leave->load(['employee', 'reviewer'])], 201);
    }

    public function approve(Request $request, int $id)
    {
        return $this->review($request, $id, 'Approved');
    }

    public function reject(Request $request, int $id)
    {
        return $this->review($request, $id, 'Rejected');
    }

    private function review(Request $request, int $id, string $status)
    {
        $leave = LeaveRequest::with('employee')->findOrFail($id);
        $this->authorize('approve', $leave);
        if ($leave->Status !== 'Pending') return response()->json(['message' => 'Only pending requests can be reviewed.'], 422);
        try {
            $leave->Status = $status;
            $leave->ReviewedBy = $request->user()->UserID;
            $leave->ReviewedAt = now();
            $leave->save();
        } catch (QueryException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'balance')) {
                return response()->json(['message' => 'The employee does not have enough leave balance.'], 422);
            }
            throw $exception;
        }
        return response()->json(['leave' => $leave->fresh()->load(['employee', 'reviewer'])]);
    }

    public function cancel(Request $request, int $id)
    {
        $leave = LeaveRequest::findOrFail($id);
        $this->authorize('cancel', $leave);
        $leave->Status = 'Cancelled';
        $leave->UpdatedAt = now();
        $leave->save();
        return response()->json(['leave' => $leave->fresh()]);
    }
}

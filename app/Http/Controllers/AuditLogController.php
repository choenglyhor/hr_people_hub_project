<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuditLog;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $auditLogs = AuditLog::with('employee')
            ->orderBy('ChangedDate', 'desc')
            ->get();

        $totalLogs = $auditLogs->count();
        $salaryChanges = $auditLogs->where('Action', 'UPDATE_SALARY')->count();
        $leaveApprovals = $auditLogs->where('Action', 'APPROVE_LEAVE')->count();
        $payrollRuns = $auditLogs->whereIn('Action', ['RUN_PAYROLL', 'LOCK_PAYROLL'])->count();

        return view('audit.index', compact('auditLogs', 'totalLogs', 'salaryChanges', 'leaveApprovals', 'payrollRuns'));
    }
}

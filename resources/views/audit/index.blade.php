@extends('layouts.app')

@section('title', 'Salary & System Audit Trail')

@section('content')
<!-- Action Bar Header -->
<div class="page-action-header">
    <div class="page-title">
        <h2>Salary &amp; System Audit Trail</h2>
        <p>Immutable audit trail captured via Microsoft SQL Server database triggers (<code>trg_AuditSalaryChange</code>) and critical operations.</p>
    </div>
</div>

<!-- Architecture Callout -->
<div class="card" style="margin-bottom: 20px; background: #f8fafc; border-left: 4px solid var(--primary);">
    <div class="card-body" style="padding: 16px 20px; font-size: 13px; color: var(--text-secondary);">
        <strong style="color: var(--text-primary); font-size: 13.5px;">Database-Level Audit Engineering:</strong>
        <p style="margin-top: 4px; line-height: 1.5;">
            In traditional systems, audit logging written only at the web controller level can be bypassed by direct database queries. In PeopleHub, the SQL Server trigger <code>trg_AuditSalaryChange</code> operates on <code>AFTER UPDATE</code> on the <code>Employees</code> table. Any modification to <code>BaseSalary</code> automatically records the old salary, new salary, and session user in <code>AuditLogs</code>, ensuring 100% regulatory compliance and tamper-proof logging.
        </p>
    </div>
</div>

<!-- Metrics Grid -->
<div class="metrics-grid">
    <div class="metric-card">
        <div class="metric-info">
            <h3>Total Audited Events</h3>
            <div class="metric-value">{{ $totalLogs }}</div>
            <div class="metric-subtext">Cumulative log entries</div>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-info">
            <h3>Salary Modifications</h3>
            <div class="metric-value">{{ $salaryChanges }}</div>
            <div class="metric-subtext">Fired by trg_AuditSalaryChange</div>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-info">
            <h3>Leave Approvals</h3>
            <div class="metric-value">{{ $leaveApprovals }}</div>
            <div class="metric-subtext">Balance deduction audits</div>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-info">
            <h3>Payroll Cycles</h3>
            <div class="metric-value">{{ $payrollRuns }}</div>
            <div class="metric-subtext">Generation &amp; locking events</div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <div class="filter-group" style="flex: 1; min-width: 240px;">
        <label for="auditSearch">Search Logs:</label>
        <input type="text" id="auditSearch" class="form-control table-search-input" data-table="auditTable" placeholder="Type user, action, or employee name...">
    </div>

    <div class="filter-group">
        <label for="actionFilter">Filter Action:</label>
        <select id="actionFilter" class="form-control table-select-filter" data-table="auditTable" data-col-index="2" style="width: 200px;">
            <option value="">All Actions</option>
            <option value="UPDATE_SALARY">Salary Changes (Trigger)</option>
            <option value="APPROVE_LEAVE">Leave Approvals</option>
            <option value="RUN_PAYROLL">Payroll Runs</option>
            <option value="LOCK_PAYROLL">Payroll Locks</option>
        </select>
    </div>
</div>

<!-- Audit Log Data Table -->
<div class="card">
    <div class="table-responsive">
        <table class="data-table" id="auditTable">
            <thead>
                <tr>
                    <th>Log ID</th>
                    <th>Source Table</th>
                    <th>Action</th>
                    <th>Target Record</th>
                    <th>Previous Value</th>
                    <th>New / Current Value</th>
                    <th>Changed By</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                @forelse($auditLogs as $log)
                    <tr>
                        <td>
                            <span style="font-family: monospace; font-weight: 700; color: #64748b;">#{{ $log->LogID }}</span>
                        </td>
                        <td><code>{{ $log->TableName }}</code></td>
                        <td>
                            @if($log->Action === 'UPDATE_SALARY')
                                <span class="badge badge-pending">UPDATE_SALARY</span>
                            @elseif($log->Action === 'APPROVE_LEAVE')
                                <span class="badge badge-approved">APPROVE_LEAVE</span>
                            @elseif($log->Action === 'LOCK_PAYROLL')
                                <span class="badge badge-locked">LOCK_PAYROLL</span>
                            @else
                                <span class="badge badge-info">{{ $log->Action }}</span>
                            @endif
                        </td>
                        <td>
                            @if($log->employee)
                                <strong>{{ $log->employee->FullName }}</strong>
                                <div style="font-size: 11px; color: var(--text-muted);">
                                    {{ $log->employee->JobTitle }} (#{{ $log->RecordID }})
                                </div>
                            @else
                                <span>Record #{{ $log->RecordID }}</span>
                            @endif
                        </td>
                        <td style="font-family: monospace; font-size: 12.5px; color: var(--text-muted);">
                            @if($log->Action === 'UPDATE_SALARY')
                                <span style="text-decoration: line-through;">${{ $log->OldValue }}</span>
                            @else
                                {{ $log->OldValue ?? '-' }}
                            @endif
                        </td>
                        <td style="font-family: monospace; font-size: 12.5px;">
                            @if($log->Action === 'UPDATE_SALARY')
                                <strong style="color: var(--success);">${{ $log->NewValue }}</strong>
                            @else
                                {{ $log->NewValue ?? '-' }}
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-info">{{ $log->ChangedBy ?? 'system' }}</span>
                        </td>
                        <td style="white-space: nowrap; font-size: 12px; color: var(--text-secondary);">
                            {{ $log->ChangedDate ? $log->ChangedDate->format('Y-m-d H:i:s') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="data-table-empty">No audit records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

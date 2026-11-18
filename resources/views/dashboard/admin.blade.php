@extends('layouts.app')

@section('title', 'Executive HR Dashboard')

@section('content')
<!-- Header Breadcrumb & Quick Action Title -->
<div class="page-action-header">
    <div class="page-title">
        <h2>Executive HR Dashboard</h2>
        <p>Real-time overview of personnel headcount, attendance logs, leave approvals, and monthly payroll engine.</p>
    </div>
    <div>
        <a href="{{ route('payroll.index') }}" class="btn btn-primary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
            Run Monthly Payroll
        </a>
        <a href="{{ route('employees.index') }}" class="btn btn-secondary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            Manage Staff
        </a>
    </div>
</div>

<!-- ==================================================================== -->
<!-- ADMIN / HR DASHBOARD METRICS                                         -->
<!-- ==================================================================== -->
<div class="metrics-grid">
    <div class="metric-card">
        <div class="metric-info">
            <h3>Total Employees</h3>
            <div class="metric-value">{{ $totalEmployees }}</div>
            <div class="metric-subtext">{{ $activeEmployees }} Active Headcount</div>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-info">
            <h3>Pending Leaves</h3>
            <div class="metric-value">{{ $pendingLeavesCount }}</div>
            <div class="metric-subtext">Awaiting HR Decision</div>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-info">
            <h3>Latest Payroll</h3>
            <div class="metric-value">
                ${{ number_format($latestPayrollGroup ? $latestPayrollGroup->TotalNet : 0, 2) }}
            </div>
            <div class="metric-subtext">
                {{ $latestPayrollGroup ? date('F Y', mktime(0, 0, 0, $latestPayrollGroup->PayMonth, 1, $latestPayrollGroup->PayYear)) : 'No runs yet' }}
            </div>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-info">
            <h3>Audit Trail Events</h3>
            <div class="metric-value">{{ $auditCount }}</div>
            <div class="metric-subtext">Trigger &amp; System Logs</div>
        </div>
    </div>
</div>

<!-- Tables Grid: Recent Leave Requests & Recent Audits -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 24px; margin-bottom: 24px;">
    <!-- Pending Leave Requests -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Recent Leave Requests</div>
                <div class="card-subtitle">Pending employee requests requiring approval</div>
            </div>
            <a href="{{ route('leaves.index') }}" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Type</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentLeaves as $lr)
                        <tr>
                            <td>
                                <strong>{{ $lr->employee ? $lr->employee->FullName : 'Unknown' }}</strong>
                                <div style="font-size: 11px; color: var(--text-muted);">
                                    {{ $lr->employee && $lr->employee->department ? $lr->employee->department->DeptName : '-' }}
                                </div>
                            </td>
                            <td>{{ $lr->LeaveType }}</td>
                            <td>
                                {{ $lr->DaysCount }}d
                                <div style="font-size: 11px; color: var(--text-muted);">{{ $lr->StartDate->format('M d, Y') }}</div>
                            </td>
                            <td>
                                <span class="badge badge-{{ strtolower($lr->Status) }}">{{ $lr->Status }}</span>
                            </td>
                            <td style="text-align: right;">
                                @if($lr->Status === 'Pending')
                                    <form method="POST" action="{{ route('leaves.approve', $lr->LeaveID) }}" style="display: inline;" onsubmit="return confirm('Approve request for {{ $lr->DaysCount }} day(s)? This triggers leave balance deduction in database.');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                    </form>
                                @else
                                    <span style="font-size: 11.5px; color: var(--text-muted);">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="data-table-empty">No recent leave requests.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Audit Trail (Salary Trigger Events) -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Salary &amp; System Audit Trail</div>
                <div class="card-subtitle">Trigger-generated records in <code>AuditLogs</code></div>
            </div>
            <a href="{{ route('audit.index') }}" class="btn btn-sm btn-secondary">View Logs</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>Target</th>
                        <th>Change Details</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentAudits as $al)
                        <tr>
                            <td>
                                <span class="badge badge-info">{{ $al->Action }}</span>
                            </td>
                            <td>
                                {{ $al->employee ? $al->employee->FullName : ($al->TableName . ' #' . $al->RecordID) }}
                            </td>
                            <td style="font-size: 12px;">
                                @if($al->Action === 'UPDATE_SALARY')
                                    <span style="text-decoration: line-through; color: var(--text-muted);">${{ $al->OldValue }}</span>
                                    &rarr;
                                    <strong style="color: var(--success);">${{ $al->NewValue }}</strong>
                                @else
                                    {{ $al->NewValue }}
                                @endif
                            </td>
                            <td><small>{{ $al->ChangedDate ? $al->ChangedDate->format('M d, H:i') : '-' }}</small></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="data-table-empty">No audit events recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Department Distribution Cards -->
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Headcount Distribution by Department</div>
            <div class="card-subtitle">Current active personnel allocation</div>
        </div>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px;">
            @foreach($departmentStats as $dept)
                <div style="background: #f8fafc; border: 1px solid var(--border-color); border-radius: 8px; padding: 14px; text-align: center;">
                    <div style="font-size: 20px; font-weight: 800; color: var(--primary);">{{ $dept->employees_count }}</div>
                    <div style="font-size: 12px; font-weight: 600; color: var(--text-primary); margin-top: 4px;">{{ $dept->DeptName }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', $isAdminOrHr ? 'Leave Management & Approvals' : 'My Leave Requests')

@section('content')
<!-- Action Bar Header -->
<div class="page-action-header">
    <div class="page-title">
        <h2>{{ $isAdminOrHr ? 'Leave Management & Approvals' : 'My Leave Requests' }}</h2>
        <p>{{ $isAdminOrHr ? 'Review leave applications, enforce company policies, and approve requests with automated database trigger deduction.' : 'Submit leave requests and monitor review status.' }}</p>
    </div>
    <div>
        <button type="button" class="btn btn-primary" data-modal-target="requestLeaveModal">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            + Request Leave
        </button>
    </div>
</div>

<!-- Balance Banner for Employees -->
@if(Auth::user()->employee)
    <div class="card" style="margin-bottom: 20px; background: linear-gradient(to right, #ffffff, #eff6ff);">
        <div class="card-body" style="padding: 18px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px;">
            <div style="display: flex; align-items: center; gap: 16px;">
                <div>
                    <div style="font-size: 13px; color: var(--text-muted); font-weight: 600;">Available Paid Leave Balance</div>
                    <div style="font-size: 22px; font-weight: 800; color: #1e3a8a;">
                        {{ $myLeaveBalance }} Working Days
                    </div>
                </div>
            </div>
            <div style="font-size: 12.5px; color: var(--text-muted); max-width: 420px;">
                Annual leave balance is automatically reduced whenever an HR officer approves your request via the SQL Server Trigger <code>trg_DeductLeaveOnApproval</code>.
            </div>
        </div>
    </div>
@endif

<!-- Search & Filtering Bar -->
<div class="filter-bar">
    <div class="filter-group" style="flex: 1; min-width: 220px;">
        <label for="leaveSearch">Search:</label>
        <input type="text" id="leaveSearch" class="form-control table-search-input" data-table="leavesTable" placeholder="Type reason, leave type, or name...">
    </div>

    <div class="filter-group">
        <label for="leaveStatusFilter">Status:</label>
        <select id="leaveStatusFilter" class="form-control table-select-filter" data-table="leavesTable" data-col-index="{{ $isAdminOrHr ? 5 : 4 }}" style="width: 140px;">
            <option value="">All Statuses</option>
            <option value="Pending">Pending</option>
            <option value="Approved">Approved</option>
            <option value="Rejected">Rejected</option>
        </select>
    </div>

    @if($isAdminOrHr)
        <div class="filter-group">
            <label for="leaveDeptFilter">Department:</label>
            <select id="leaveDeptFilter" class="form-control table-select-filter" data-table="leavesTable" data-col-index="2" style="width: 200px;">
                <option value="">All Departments</option>
                @foreach($departments as $d)
                    <option value="{{ $d->DeptName }}">{{ $d->DeptName }}</option>
                @endforeach
            </select>
        </div>
    @endif
</div>

<!-- Leave Requests Table -->
<div class="card">
    <div class="table-responsive">
        <table class="data-table" id="leavesTable">
            <thead>
                <tr>
                    <th>Ref #</th>
                    @if($isAdminOrHr)
                        <th>Employee</th>
                        <th>Department</th>
                    @endif
                    <th>Leave Type</th>
                    <th>Date Interval</th>
                    <th>Days</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th style="text-align: right;">Decision / Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($leaveRequests as $lr)
                    <tr>
                        <td>
                            <span style="font-family: monospace; font-weight: 700; color: #64748b;">#{{ $lr->LeaveID }}</span>
                        </td>
                        @if($isAdminOrHr)
                            <td>
                                <strong>{{ $lr->employee ? $lr->employee->FullName : 'Unknown' }}</strong>
                                <div style="font-size: 11px; color: var(--text-muted);">
                                    Remaining Bal: {{ $lr->employee ? $lr->employee->LeaveBalance : 0 }}d
                                </div>
                            </td>
                            <td>{{ $lr->employee && $lr->employee->department ? $lr->employee->department->DeptName : '-' }}</td>
                        @endif
                        <td><strong>{{ $lr->LeaveType }}</strong></td>
                        <td>{{ $lr->StartDate->format('M d, Y') }} &rarr; {{ $lr->EndDate->format('M d, Y') }}</td>
                        <td><strong>{{ $lr->DaysCount }}</strong> d</td>
                        <td>
                            <span class="badge badge-{{ strtolower($lr->Status) }}">{{ $lr->Status }}</span>
                        </td>
                        <td style="max-width: 220px; font-size: 12px; color: var(--text-secondary);">
                            {{ $lr->Reason ?: 'None specified' }}
                            @if($lr->ReviewedBy && $lr->reviewer)
                                <div style="font-size: 10.5px; color: var(--text-muted); margin-top: 2px;">
                                    Reviewed by: <strong>{{ $lr->reviewer->Username }}</strong> on {{ $lr->ReviewedDate ? $lr->ReviewedDate->format('M d, Y') : '-' }}
                                </div>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            @if($isAdminOrHr && $lr->Status === 'Pending')
                                <div class="action-btn-group" style="justify-content: flex-end;">
                                    <!-- Approve Action (Fires Trigger) -->
                                    <form method="POST" action="{{ route('leaves.approve', $lr->LeaveID) }}" style="display: inline;" onsubmit="return confirm('Approve this request? This will deduct {{ $lr->DaysCount }} days from the employee balance via database trigger.');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success" title="Approve Request">Approve</button>
                                    </form>

                                    <!-- Reject Action -->
                                    <form method="POST" action="{{ route('leaves.reject', $lr->LeaveID) }}" style="display: inline;" onsubmit="return confirm('Reject this leave request?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-danger" title="Reject Request">Reject</button>
                                    </form>
                                </div>
                            @else
                                <span style="font-size: 12px; color: var(--text-muted);">
                                    {{ $lr->Status === 'Approved' ? '✓ Approved' : ($lr->Status === 'Rejected' ? '✕ Rejected' : 'Awaiting Review') }}
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $isAdminOrHr ? 9 : 7 }}" class="data-table-empty">No leave requests found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ======================================================================== -->
<!-- MODAL: REQUEST LEAVE                                                     -->
<!-- ======================================================================== -->
<div class="modal-overlay" id="requestLeaveModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Submit Leave Request</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="{{ route('leaves.store') }}">
            @csrf

            <div class="modal-body">
                @if($isAdminOrHr)
                    <div class="form-group">
                        <label for="target_emp_id">Select Employee *</label>
                        <select name="target_emp_id" id="target_emp_id" class="form-control" required>
                            @foreach($employees as $em)
                                <option value="{{ $em->EmpID }}" {{ (Auth::user()->employee && $em->EmpID == Auth::user()->employee->EmpID) ? 'selected' : '' }}>
                                    {{ $em->FullName }} (Bal: {{ $em->LeaveBalance }} days)
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="form-group">
                    <label for="leave_type">Leave Category *</label>
                    <select name="leave_type" id="leave_type" class="form-control" required>
                        <option value="Annual">Annual Leave (Paid Vacation)</option>
                        <option value="Casual">Casual Leave (Short Personal)</option>
                        <option value="Sick">Sick Leave (Medical/Health)</option>
                        <option value="Maternity">Maternity Leave</option>
                        <option value="Paternity">Paternity Leave</option>
                        <option value="Unpaid">Unpaid Leave (Salary Deducted in Payroll)</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">Start Date *</label>
                        <input type="date" name="start_date" id="start_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="form-group">
                        <label for="end_date">End Date *</label>
                        <input type="date" name="end_date" id="end_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reason">Reason / Justification</label>
                    <textarea name="reason" id="reason" class="form-control" rows="3" placeholder="Briefly describe the reason for your leave request..."></textarea>
                </div>

                <div style="font-size: 11.5px; color: var(--text-muted); background: #f8fafc; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color);">
                    Once approved by HR, the exact number of days will be automatically subtracted from your balance by the database trigger <code>trg_DeductLeaveOnApproval</code>.
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Request</button>
            </div>
        </form>
    </div>
</div>
@endsection

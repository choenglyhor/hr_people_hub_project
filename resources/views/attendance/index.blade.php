@extends('layouts.app')

@section('title', $isAdminOrHr ? 'Attendance Tracking & Logs' : 'My Attendance & Timecard')

@section('content')
<div class="page-action-header">
    <div class="page-title">
        <h2>{{ $isAdminOrHr ? 'Attendance Tracking & Daily Logs' : 'My Attendance & Timecard' }}</h2>
        <p>{{ $isAdminOrHr ? 'Monitor daily attendance punches, track employee overtime hours, and manually register time entries.' : 'Review your daily punch in/out records and overtime hours.' }}</p>
    </div>
    <div>
        @if($isAdminOrHr)
            <button type="button" class="btn btn-primary" data-modal-target="manualAttendanceModal">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                + Manual Time Entry
            </button>
        @endif
    </div>
</div>

<!-- Clock In/Out Quick Bar for the Current User -->
@if(Auth::user()->employee)
    <div class="card" style="margin-bottom: 20px;">
        <div class="card-body" style="padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px;">
            <div style="display: flex; align-items: center; gap: 16px;">
                <div>
                    <div style="font-weight: 700; font-size: 14px; color: var(--text-primary);">
                        Today's Attendance ({{ now()->format('M d, Y') }})
                    </div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">
                        Check-In: <strong>{{ ($todayAttendance && !empty($todayAttendance->CheckIn)) ? date('h:i A', strtotime($todayAttendance->CheckIn)) : 'Not Yet' }}</strong>
                        &bull;
                        Check-Out: <strong>{{ ($todayAttendance && !empty($todayAttendance->CheckOut)) ? date('h:i A', strtotime($todayAttendance->CheckOut)) : 'Not Yet' }}</strong>
                        @if($todayAttendance && $todayAttendance->OvertimeHours > 0)
                            &bull; Overtime: <strong style="color: var(--warning);">{{ number_format($todayAttendance->OvertimeHours, 2) }} hrs</strong>
                        @endif
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 10px;">
                @if(!$todayAttendance || empty($todayAttendance->CheckIn))
                    <form method="POST" action="{{ route('attendance.clockIn') }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">Clock In Today</button>
                    </form>
                @elseif(empty($todayAttendance->CheckOut))
                    <form method="POST" action="{{ route('attendance.clockOut') }}" onsubmit="return confirm('Clock out for today?');">
                        @csrf
                        <button type="submit" class="btn btn-warning">Clock Out Today</button>
                    </form>
                @else
                    <span class="badge badge-approved" style="padding: 8px 14px; font-size: 12.5px;">✓ Attendance Completed</span>
                @endif
            </div>
        </div>
    </div>
@endif

<!-- Search & Filtering Bar -->
<div class="filter-bar">
    <div class="filter-group" style="flex: 1; min-width: 220px;">
        <label for="attSearch">Search:</label>
        <input type="text" id="attSearch" class="form-control table-search-input" data-table="attendanceTable" placeholder="Type date, employee name, or job title...">
    </div>

    @if($isAdminOrHr)
        <div class="filter-group">
            <label for="attDeptFilter">Department:</label>
            <select id="attDeptFilter" class="form-control table-select-filter" data-table="attendanceTable" data-col-index="2" style="width: 200px;">
                <option value="">All Departments</option>
                @foreach($departments as $d)
                    <option value="{{ $d->DeptName }}">{{ $d->DeptName }}</option>
                @endforeach
            </select>
        </div>
    @endif
</div>

<!-- Attendance Data Table -->
<div class="card">
    <div class="table-responsive">
        <table class="data-table" id="attendanceTable">
            <thead>
                <tr>
                    <th>Date</th>
                    @if($isAdminOrHr)
                        <th>Employee</th>
                        <th>Department</th>
                    @endif
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Hours Worked</th>
                    <th>Overtime Hours</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendanceLogs as $log)
                    @php
                        $hoursStr = '-';
                        if (!empty($log->CheckIn) && !empty($log->CheckOut)) {
                            $in = strtotime($log->WorkDate->format('Y-m-d') . ' ' . $log->CheckIn);
                            $out = strtotime($log->WorkDate->format('Y-m-d') . ' ' . $log->CheckOut);
                            $diff = max(0, round(($out - $in) / 3600, 2));
                            $hoursStr = $diff . ' hrs';
                        }
                        $isOt = (float)$log->OvertimeHours > 0;
                    @endphp
                    <tr>
                        <td><strong>{{ $log->WorkDate->format('M d, Y') }}</strong></td>
                        @if($isAdminOrHr)
                            <td>
                                <strong>{{ $log->employee ? $log->employee->FullName : 'Unknown' }}</strong>
                                <div style="font-size: 11px; color: var(--text-muted);">
                                    {{ $log->employee ? $log->employee->JobTitle : '' }}
                                </div>
                            </td>
                            <td>{{ $log->employee && $log->employee->department ? $log->employee->department->DeptName : '-' }}</td>
                        @endif
                        <td style="font-family: monospace;">
                            {{ $log->CheckIn ? date('h:i A', strtotime($log->CheckIn)) : '-' }}
                        </td>
                        <td style="font-family: monospace;">
                            {{ $log->CheckOut ? date('h:i A', strtotime($log->CheckOut)) : '-' }}
                        </td>
                        <td style="font-family: monospace; font-weight: 600;">{{ $hoursStr }}</td>
                        <td>
                            @if($isOt)
                                <span class="badge badge-pending">+{{ number_format($log->OvertimeHours, 2) }}h OT</span>
                            @else
                                <span style="color: var(--text-muted);">&mdash;</span>
                            @endif
                        </td>
                        <td>
                            @if(!empty($log->CheckIn) && !empty($log->CheckOut))
                                <span class="badge badge-approved">Completed</span>
                            @elseif(!empty($log->CheckIn))
                                <span class="badge badge-pending">In Progress</span>
                            @else
                                <span class="badge badge-inactive">Absent</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $isAdminOrHr ? 7 : 5 }}" class="data-table-empty">No attendance records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ======================================================================== -->
<!-- MODAL: MANUAL TIME ENTRY (ADMIN / HR)                                    -->
<!-- ======================================================================== -->
@if($isAdminOrHr)
<div class="modal-overlay" id="manualAttendanceModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Manual Attendance Log Entry</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="{{ route('attendance.manual') }}">
            @csrf

            <div class="modal-body">
                <div class="form-group">
                    <label for="target_emp_id">Select Employee *</label>
                    <select name="target_emp_id" id="target_emp_id" class="form-control" required>
                        <option value="">Choose Employee...</option>
                        @foreach($employees as $em)
                            <option value="{{ $em->EmpID }}">{{ $em->FullName }} ({{ $em->JobTitle }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="work_date">Work Date *</label>
                    <input type="date" name="work_date" id="work_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="check_in">Check In Time</label>
                        <input type="time" name="check_in" id="check_in" class="form-control" value="09:00">
                    </div>
                    <div class="form-group">
                        <label for="check_out">Check Out Time</label>
                        <input type="time" name="check_out" id="check_out" class="form-control" value="17:00">
                    </div>
                </div>

                <div class="form-group">
                    <label for="overtime_hours">Overtime Hours (Optional)</label>
                    <input type="number" step="0.25" min="0" max="12" name="overtime_hours" id="overtime_hours" class="form-control" value="0.00">
                    <small style="color: var(--text-muted); font-size: 11px;">
                        Leave as 0.00 to automatically calculate if hours worked exceed 8 standard hours.
                    </small>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Save Attendance Record</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@extends('layouts.app')

@section('title', 'Employee Self-Service')

@section('content')
<div class="page-action-header">
    <div class="page-title">
        <h2>Welcome Back, {{ $employee ? $employee->FullName : Auth::user()->Username }}</h2>
        <p>Manage your daily attendance, track paid leave balance, and review monthly compensation slips.</p>
    </div>
    <div>
        <a href="{{ route('leaves.index') }}" class="btn btn-primary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            Apply for Leave
        </a>
    </div>
</div>

<!-- ==================================================================== -->
<!-- EMPLOYEE SELF-SERVICE DASHBOARD                                      -->
<!-- ==================================================================== -->
<div class="metrics-grid">
    <!-- Leave Balance -->
    <div class="metric-card">
        <div class="metric-info">
            <h3>My Leave Balance</h3>
            <div class="metric-value">{{ $leaveBalance }} Days</div>
            <div class="metric-subtext">Remaining paid annual days</div>
        </div>
    </div>

    <!-- Attendance this month -->
    <div class="metric-card">
        <div class="metric-info">
            <h3>Days Worked This Month</h3>
            <div class="metric-value">{{ $daysWorkedThisMonth }}</div>
            <div class="metric-subtext">{{ number_format($overtimeThisMonth, 2) }} hrs logged overtime</div>
        </div>
    </div>

    <!-- Pending Leaves -->
    <div class="metric-card">
        <div class="metric-info">
            <h3>Pending Leave Requests</h3>
            <div class="metric-value">{{ $pendingLeavesCount }}</div>
            <div class="metric-subtext">Submitted to HR for review</div>
        </div>
    </div>

    <!-- Latest Payslip -->
    <div class="metric-card">
        <div class="metric-info">
            <h3>Latest Net Salary</h3>
            <div class="metric-value">
                ${{ number_format($latestPayslip ? $latestPayslip->NetPay : 0, 2) }}
            </div>
            <div class="metric-subtext">
                {{ $latestPayslip ? ($latestPayslip->MonthName . ' ' . $latestPayslip->PayYear) : 'No payslips yet' }}
            </div>
        </div>
    </div>
</div>

<!-- Clock-in/Clock-out Interactive Card & Recent Leaves -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 24px;">
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Today's Attendance Station</div>
                <div class="card-subtitle">{{ now()->format('l, F j, Y') }}</div>
            </div>
            <div id="liveDigitalClock" style="font-family: monospace; font-size: 15px; font-weight: 700; color: var(--primary);">
                --:--:--
            </div>
        </div>
        <div class="card-body">
            <div style="background: #f8fafc; border: 1px solid var(--border-color); border-radius: 8px; padding: 18px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-around; text-align: center;">
                    <div>
                        <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Check-In Time</div>
                        <div style="font-size: 18px; font-weight: 700; color: var(--text-primary); margin-top: 4px;">
                            {{ ($todayAttendance && !empty($todayAttendance->CheckIn)) ? date('h:i A', strtotime($todayAttendance->CheckIn)) : 'Not Clocked In' }}
                        </div>
                    </div>
                    <div style="border-right: 1px solid var(--border-color);"></div>
                    <div>
                        <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Check-Out Time</div>
                        <div style="font-size: 18px; font-weight: 700; color: var(--text-primary); margin-top: 4px;">
                            {{ ($todayAttendance && !empty($todayAttendance->CheckOut)) ? date('h:i A', strtotime($todayAttendance->CheckOut)) : 'Not Clocked Out' }}
                        </div>
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 14px;">
                @if(!$todayAttendance || empty($todayAttendance->CheckIn))
                    <form method="POST" action="{{ route('attendance.clockIn') }}" style="flex: 1;">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            Clock In Now
                        </button>
                    </form>
                @elseif(empty($todayAttendance->CheckOut))
                    <form method="POST" action="{{ route('attendance.clockOut') }}" style="flex: 1;" onsubmit="return confirm('Clock out for today?');">
                        @csrf
                        <button type="submit" class="btn btn-warning btn-lg" style="width: 100%;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 8 14"></polyline>
                            </svg>
                            Clock Out Now
                        </button>
                    </form>
                @else
                    <div style="flex: 1; text-align: center; padding: 12px; background: var(--success-bg); color: #065f46; border-radius: 6px; font-weight: 600;">
                        ✓ Attendance Completed for Today
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- My Recent Leave Requests -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">My Recent Leave Requests</div>
                <div class="card-subtitle">Tracking personal leave submissions</div>
            </div>
            <a href="{{ route('leaves.index') }}" class="btn btn-sm btn-secondary">Apply / View All</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Start Date</th>
                        <th>Days</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentLeaves as $ml)
                        <tr>
                            <td><strong>{{ $ml->LeaveType }}</strong></td>
                            <td>{{ $ml->StartDate->format('M d, Y') }}</td>
                            <td>{{ $ml->DaysCount }} days</td>
                            <td>
                                <span class="badge badge-{{ strtolower($ml->Status) }}">{{ $ml->Status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="data-table-empty">No leave requests submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', $isAdminOrHr ? 'Payroll Engine & Compensation' : 'My Monthly Payslips')

@section('content')
<!-- Action Bar Header -->
<div class="page-action-header">
    <div class="page-title">
        <h2>{{ $isAdminOrHr ? 'Payroll Engine & Compensation' : 'My Monthly Payslips' }}</h2>
        <p>{{ $isAdminOrHr ? 'Execute monthly compensation runs via stored procedure, calculate statutory deductions & overtime, and finalize pay periods.' : 'View and print your official itemized monthly compensation statements.' }}</p>
    </div>
    <div>
        @if($isAdminOrHr)
            @if(!$summaryTotals['is_locked'] && $summaryTotals['count'] > 0)
                <form method="POST" action="{{ route('payroll.lock') }}" style="display: inline;" onsubmit="return confirm('Lock and finalize payroll for {{ $selectedMonth }}/{{ $selectedYear }}? This cannot be undone.');">
                    @csrf
                    <input type="hidden" name="lock_month" value="{{ $selectedMonth }}">
                    <input type="hidden" name="lock_year" value="{{ $selectedYear }}">
                    <button type="submit" class="btn btn-warning">Lock Period</button>
                </form>
            @endif

            @if(!$summaryTotals['is_locked'])
                <button type="button" class="btn btn-primary" data-modal-target="runPayrollModal">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="5 3 19 12 5 21 5 3"></polygon>
                    </svg>
                    Run Monthly Payroll
                </button>
            @else
                <span class="badge badge-locked" style="padding: 8px 14px; font-size: 13px;">Period Finalized &amp; Locked</span>
            @endif
        @endif
    </div>
</div>

@if($isAdminOrHr)
    <!-- Period Selector Filter Bar -->
    <div class="filter-bar">
        <form method="GET" action="{{ route('payroll.index') }}" style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; width: 100%;">
            <div class="filter-group">
                <label for="monthSelect">Pay Month:</label>
                <select name="month" id="monthSelect" class="form-control" style="width: 160px;" onchange="this.form.submit()">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $m === $selectedMonth ? 'selected' : '' }}>
                            {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                        </option>
                    @endfor
                </select>
            </div>

            <div class="filter-group">
                <label for="yearSelect">Pay Year:</label>
                <select name="year" id="yearSelect" class="form-control" style="width: 120px;" onchange="this.form.submit()">
                    @for($y = date('Y'); $y >= 2024; $y--)
                        <option value="{{ $y }}" {{ $y === $selectedYear ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <div class="filter-group" style="margin-left: auto;">
                <input type="text" class="form-control table-search-input" data-table="payrollTable" placeholder="Search employee..." style="width: 220px;">
            </div>
        </form>
    </div>

    <!-- Summary Metrics Cards for Selected Period -->
    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-info">
                <h3>Total Net Disbursed</h3>
                <div class="metric-value">${{ number_format($summaryTotals['net'], 2) }}</div>
                <div class="metric-subtext">{{ $summaryTotals['count'] }} Payslips Generated</div>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-info">
                <h3>Base Wages Total</h3>
                <div class="metric-value">${{ number_format($summaryTotals['base'], 2) }}</div>
                <div class="metric-subtext">Fixed monthly commitments</div>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-info">
                <h3>Overtime Compensation</h3>
                <div class="metric-value">${{ number_format($summaryTotals['overtime'], 2) }}</div>
                <div class="metric-subtext">Calculated at 1.5x hourly rate</div>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-info">
                <h3>Total Statutory Deductions</h3>
                <div class="metric-value">${{ number_format($summaryTotals['deductions'], 2) }}</div>
                <div class="metric-subtext">Tax, Social Security &amp; Unpaid Leaves</div>
            </div>
        </div>
    </div>
@endif

<!-- Payroll Table -->
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">
                {{ $isAdminOrHr 
                    ? 'Payroll Statement: ' . date('F Y', mktime(0, 0, 0, $selectedMonth, 1, $selectedYear)) 
                    : 'Personal Compensation History' }}
            </div>
            <div class="card-subtitle">
                {{ $isAdminOrHr 
                    ? ($summaryTotals['is_locked'] ? 'Status: Locked (Read-Only)' : 'Status: Open / Generated via Stored Procedure') 
                    : 'Download or print itemized payslip statements' }}
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="payrollTable">
            <thead>
                <tr>
                    @if($isAdminOrHr)
                        <th>Employee</th>
                        <th>Department</th>
                    @else
                        <th>Period</th>
                    @endif
                    <th>Base Salary</th>
                    <th>Allowances</th>
                    <th>Overtime Pay</th>
                    <th>Gross Pay</th>
                    <th>Deductions</th>
                    <th>Net Salary</th>
                    <th>Lock Status</th>
                    <th style="text-align: right;">Payslip</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payrollList as $item)
                    <tr>
                        @if($isAdminOrHr)
                            <td>
                                <strong>{{ $item->employee ? $item->employee->FullName : 'Unknown' }}</strong>
                                <div style="font-size: 11px; color: var(--text-muted);">
                                    {{ $item->employee ? $item->employee->JobTitle : '' }}
                                </div>
                            </td>
                            <td>{{ $item->employee && $item->employee->department ? $item->employee->department->DeptName : '-' }}</td>
                        @else
                            <td>
                                <strong>{{ $item->MonthName }} {{ $item->PayYear }}</strong>
                                <div style="font-size: 11px; color: var(--text-muted);">
                                    {{ $item->GeneratedDate ? $item->GeneratedDate->format('M d, Y') : '-' }}
                                </div>
                            </td>
                        @endif
                        <td style="font-family: monospace;">${{ number_format($item->BaseSalary, 2) }}</td>
                        <td style="font-family: monospace;">${{ number_format($item->Allowances, 2) }}</td>
                        <td style="font-family: monospace; color: {{ $item->OvertimePay > 0 ? 'var(--warning)' : 'inherit' }};">
                            ${{ number_format($item->OvertimePay, 2) }}
                        </td>
                        <td style="font-family: monospace; font-weight: 600;">${{ number_format($item->GrossPay, 2) }}</td>
                        <td style="font-family: monospace; color: var(--danger);">${{ number_format($item->Deductions, 2) }}</td>
                        <td style="font-family: monospace; font-weight: 800; color: var(--primary); font-size: 14px;">
                            ${{ number_format($item->NetPay, 2) }}
                        </td>
                        <td>
                            @if($item->IsLocked)
                                <span class="badge badge-locked">Locked</span>
                            @else
                                <span class="badge badge-pending">Draft</span>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <a href="{{ route('payslip.show', $item->PayrollID) }}" class="btn btn-sm btn-secondary" target="_blank" title="View / Print Printable Payslip">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align: -2px;">
                                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                    <rect x="6" y="14" width="12" height="8"></rect>
                                </svg>
                                Print
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="data-table-empty">
                            No payroll records found for this period.
                            @if($isAdminOrHr)
                                <br><br>
                                <button type="button" class="btn btn-sm btn-primary" data-modal-target="runPayrollModal">
                                    Click here to execute sp_GenerateMonthlyPayroll
                                </button>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ======================================================================== -->
<!-- MODAL: RUN MONTHLY PAYROLL                                               -->
<!-- ======================================================================== -->
@if($isAdminOrHr)
<div class="modal-overlay" id="runPayrollModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Execute Monthly Payroll Engine</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="{{ route('payroll.run') }}">
            @csrf

            <div class="modal-body">
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; padding: 14px; margin-bottom: 18px; font-size: 12.5px; color: #1e40af;">
                    <strong>SQL Server Business Logic Execution:</strong>
                    <div style="margin-top: 4px;">
                        This operation invokes the T-SQL Stored Procedure <code>sp_GenerateMonthlyPayroll</code>. It automatically computes standard allowances, attendance overtime at 1.5x, statutory deductions, and unpaid leave penalties inside a database transaction block.
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="pay_month">Select Month *</label>
                        <select name="pay_month" id="pay_month" class="form-control" required>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ $m === $selectedMonth ? 'selected' : '' }}>
                                    {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                                </option>
                            @endfor
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="pay_year">Select Year *</label>
                        <select name="pay_year" id="pay_year" class="form-control" required>
                            @for($y = date('Y'); $y >= 2024; $y--)
                                <option value="{{ $y }}" {{ $y === $selectedYear ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div style="font-size: 11.5px; color: var(--text-muted);">
                    Running payroll on an unlocked existing month will recalculate amounts based on the latest attendance and salary numbers.
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary" onclick="return confirm('Run stored procedure sp_GenerateMonthlyPayroll now?');">
                    Execute sp_GenerateMonthlyPayroll
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

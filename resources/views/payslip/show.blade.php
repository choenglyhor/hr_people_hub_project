<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip #{{ $payslip->PayrollID }} - {{ $payslip->employee ? $payslip->employee->FullName : 'Employee' }} | PeopleHub</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body style="background-color: #f1f5f9; padding: 30px 15px;">

    <!-- Top Action Bar (Hidden on print) -->
    <div style="max-width: 800px; margin: 0 auto 20px; display: flex; justify-content: space-between; align-items: center;" class="no-print">
        <a href="{{ route('payroll.index') }}" class="btn btn-secondary">
            &larr; Back to Payroll List
        </a>
        <div style="display: flex; gap: 10px;">
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                Print / Save PDF
            </button>
        </div>
    </div>

    <!-- Official Payslip Container -->
    <div class="payslip-container">
        <!-- Payslip Header -->
        <div class="payslip-header">
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                    <div style="width: 32px; height: 32px; border-radius: 6px; background: #2563eb; color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 16px;">
                        PH
                    </div>
                    <div class="payslip-company-title">PeopleHub Global Solutions</div>
                </div>
                <div class="payslip-company-subtitle">
                    Western University &bull; Advanced Relational Database Division<br>
                    1151 Richmond St, London, ON N6A 3K7, Canada
                </div>
            </div>

            <div class="payslip-badge">
                <h3>EARNINGS STATEMENT</h3>
                <span>Period: {{ $payslip->MonthName }} {{ $payslip->PayYear }}</span>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 3px;">
                    Slip Ref: <strong>#PAY-{{ str_pad($payslip->PayrollID, 5, '0', STR_PAD_LEFT) }}</strong>
                </div>
            </div>
        </div>

        <!-- Employee Metadata Grid -->
        <div class="payslip-meta-grid">
            <div>
                <div class="payslip-meta-item">
                    <span class="label">Employee Name:</span>
                    <span class="val">{{ $payslip->employee ? $payslip->employee->FullName : 'Unknown' }}</span>
                </div>
                <div class="payslip-meta-item">
                    <span class="label">Employee ID:</span>
                    <span class="val">#EMP-{{ str_pad($payslip->EmpID, 4, '0', STR_PAD_LEFT) }}</span>
                </div>
                <div class="payslip-meta-item">
                    <span class="label">Department:</span>
                    <span class="val">{{ $payslip->employee && $payslip->employee->department ? $payslip->employee->department->DeptName : '-' }}</span>
                </div>
                <div class="payslip-meta-item">
                    <span class="label">Job Designation:</span>
                    <span class="val">{{ $payslip->employee ? $payslip->employee->JobTitle : '-' }}</span>
                </div>
            </div>
            <div>
                <div class="payslip-meta-item"><span class="label">Pay Frequency:</span> <span class="val">Monthly</span></div>
                <div class="payslip-meta-item"><span class="label">Days Logged:</span> <span class="val">{{ $daysWorked }} Days Worked</span></div>
                <div class="payslip-meta-item"><span class="label">OT Hours Logged:</span> <span class="val">{{ number_format($totalOtHours, 2) }} hrs</span></div>
                <div class="payslip-meta-item"><span class="label">Generated Date:</span> <span class="val">{{ $payslip->GeneratedDate ? $payslip->GeneratedDate->format('M d, Y') : '-' }}</span></div>
            </div>
        </div>

        <!-- Breakdown Grid: Earnings vs Deductions -->
        <div class="payslip-breakdown-grid">
            <!-- Earnings Table -->
            <div>
                <table class="payslip-table">
                    <thead>
                        <tr>
                            <th>Earnings Component</th>
                            <th style="text-align: right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Basic Salary</td>
                            <td class="amount">${{ number_format($payslip->BaseSalary, 2) }}</td>
                        </tr>
                        <tr>
                            <td>Housing &amp; Travel Allowances (8%)</td>
                            <td class="amount">${{ number_format($payslip->Allowances, 2) }}</td>
                        </tr>
                        <tr>
                            <td>
                                Overtime Compensation (1.5x)
                                <div style="font-size: 10.5px; color: var(--text-muted);">{{ number_format($totalOtHours, 2) }} hrs approved OT</div>
                            </td>
                            <td class="amount">${{ number_format($payslip->OvertimePay, 2) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total Gross Earnings</td>
                            <td class="amount">${{ number_format($payslip->GrossPay, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Deductions Table -->
            <div>
                <table class="payslip-table">
                    <thead>
                        <tr>
                            <th>Deductions Component</th>
                            <th style="text-align: right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Federal / Provincial Income Tax (10%)</td>
                            <td class="amount">${{ number_format($payslip->BaseSalary * 0.10, 2) }}</td>
                        </tr>
                        <tr>
                            <td>Social Security &amp; Pension (5%)</td>
                            <td class="amount">${{ number_format($payslip->BaseSalary * 0.05, 2) }}</td>
                        </tr>
                        @php 
                            $unpaidPortion = max(0, (float)$payslip->Deductions - ((float)$payslip->BaseSalary * 0.15));
                        @endphp
                        @if($unpaidPortion > 0)
                            <tr>
                                <td>
                                    Unpaid Leave Days Deduction
                                    <div style="font-size: 10.5px; color: var(--danger);">Approved leave penalty</div>
                                </td>
                                <td class="amount" style="color: var(--danger);">${{ number_format($unpaidPortion, 2) }}</td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total Deductions</td>
                            <td class="amount" style="color: var(--danger);">${{ number_format($payslip->Deductions, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Prominent Net Pay Box -->
        <div class="payslip-net-box">
            <div>
                <div class="net-label">NET TAKE-HOME SALARY</div>
                <div style="font-size: 11.5px; color: #475569; margin-top: 2px;">
                    Gross Earnings (${{ number_format($payslip->GrossPay, 2) }}) &minus; Deductions (${{ number_format($payslip->Deductions, 2) }})
                </div>
            </div>
            <div class="net-value">
                ${{ number_format($payslip->NetPay, 2) }}
            </div>
        </div>

        <!-- Footer Disclaimers -->
        <div class="payslip-footer-notes">
            This is a system-generated compensation statement calculated in compliance with Western University Advanced SQL Server enterprise business logic standards (Laravel 11 &bull; T-SQL View: <code>vw_PayslipSummary</code>). No physical signature required.
        </div>
    </div>

</body>
</html>

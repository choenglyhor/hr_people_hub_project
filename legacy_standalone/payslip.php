<?php
/**
 * Official Printable Payslip View
 * Project: HR & Payroll Management Portal (PeopleHub)
 * Pre-Joined SQL View: vw_PayslipSummary
 */

require_once __DIR__ . '/includes/auth_check.php';
requireLogin();

$pdo = Database::getConnection();
$role = $_SESSION['role'];
$empId = $_SESSION['emp_id'];
$isAdminOrHr = ($role === 'Admin' || $role === 'HR');

$payrollId = (int)($_GET['id'] ?? 0);
if ($payrollId <= 0) {
    set_flash('danger', 'Invalid payslip reference ID.');
    header("Location: payroll.php");
    exit;
}

// Fetch from SQL Server view vw_PayslipSummary
$stmt = $pdo->prepare("SELECT * FROM vw_PayslipSummary WHERE PayrollID = ?");
$stmt->execute([$payrollId]);
$payslip = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payslip) {
    set_flash('danger', 'Payslip not found.');
    header("Location: payroll.php");
    exit;
}

// Security: Employees can only view their own payslips
if (!$isAdminOrHr && (int)$payslip['EmpID'] !== $empId) {
    set_flash('danger', 'Access denied: You can only view your own payslips.');
    header("Location: payroll.php");
    exit;
}

// Fetch attendance details for breakdown in this month
$mStr = str_pad((string)$payslip['PayMonth'], 2, '0', STR_PAD_LEFT);
$yStr = (string)$payslip['PayYear'];

$otStmt = $pdo->prepare("
    SELECT COUNT(*) AS DaysWorked, COALESCE(SUM(OvertimeHours), 0.0) AS TotalOT
    FROM Attendance
    WHERE EmpID = ? AND strftime('%m', WorkDate) = ? AND strftime('%Y', WorkDate) = ?
");
$otStmt->execute([$payslip['EmpID'], $mStr, $yStr]);
$attSummary = $otStmt->fetch(PDO::FETCH_ASSOC);

$daysWorked = (int)($attSummary['DaysWorked'] ?? 0);
$totalOtHours = (float)($attSummary['TotalOT'] ?? 0.0);

$pageTitle = 'Payslip #' . $payslip['PayrollID'] . ' - ' . $payslip['EmployeeName'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | PeopleHub</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body style="background-color: #f1f5f9; padding: 30px 15px;">

    <!-- Top Action Bar (Hidden on print) -->
    <div style="max-width: 800px; margin: 0 auto 20px; display: flex; justify-content: space-between; align-items: center;" class="no-print">
        <a href="payroll.php" class="btn btn-secondary">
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
                <span>Period: <?= e($payslip['MonthName']) ?> <?= e($payslip['PayYear']) ?></span>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 3px;">
                    Slip Ref: <strong>#PAY-<?= str_pad((string)$payslip['PayrollID'], 5, '0', STR_PAD_LEFT) ?></strong>
                </div>
            </div>
        </div>

        <!-- Employee Metadata Grid -->
        <div class="payslip-meta-grid">
            <div>
                <div class="payslip-meta-item"><span class="label">Employee Name:</span> <span class="val"><?= e($payslip['EmployeeName']) ?></span></div>
                <div class="payslip-meta-item"><span class="label">Employee ID:</span> <span class="val">#EMP-<?= str_pad((string)$payslip['EmpID'], 4, '0', STR_PAD_LEFT) ?></span></div>
                <div class="payslip-meta-item"><span class="label">Department:</span> <span class="val"><?= e($payslip['DeptName']) ?></span></div>
                <div class="payslip-meta-item"><span class="label">Job Designation:</span> <span class="val"><?= e($payslip['JobTitle']) ?></span></div>
            </div>
            <div>
                <div class="payslip-meta-item"><span class="label">Pay Frequency:</span> <span class="val">Monthly</span></div>
                <div class="payslip-meta-item"><span class="label">Days Logged:</span> <span class="val"><?= $daysWorked ?> Days Worked</span></div>
                <div class="payslip-meta-item"><span class="label">OT Hours Logged:</span> <span class="val"><?= number_format($totalOtHours, 2) ?> hrs</span></div>
                <div class="payslip-meta-item"><span class="label">Generated Date:</span> <span class="val"><?= format_date($payslip['GeneratedDate']) ?></span></div>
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
                            <td class="amount"><?= format_currency($payslip['BaseSalary']) ?></td>
                        </tr>
                        <tr>
                            <td>Housing &amp; Travel Allowances (8%)</td>
                            <td class="amount"><?= format_currency($payslip['Allowances']) ?></td>
                        </tr>
                        <tr>
                            <td>
                                Overtime Compensation (1.5x)
                                <div style="font-size: 10.5px; color: var(--text-muted);"><?= number_format($totalOtHours, 2) ?> hrs approved OT</div>
                            </td>
                            <td class="amount"><?= format_currency($payslip['OvertimePay']) ?></td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total Gross Earnings</td>
                            <td class="amount"><?= format_currency($payslip['GrossPay']) ?></td>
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
                            <td class="amount"><?= format_currency($payslip['BaseSalary'] * 0.10) ?></td>
                        </tr>
                        <tr>
                            <td>Social Security &amp; Pension (5%)</td>
                            <td class="amount"><?= format_currency($payslip['BaseSalary'] * 0.05) ?></td>
                        </tr>
                        <?php 
                        $unpaidPortion = max(0, (float)$payslip['Deductions'] - ((float)$payslip['BaseSalary'] * 0.15));
                        if ($unpaidPortion > 0): 
                        ?>
                            <tr>
                                <td>
                                    Unpaid Leave Days Deduction
                                    <div style="font-size: 10.5px; color: var(--danger);">Approved leave penalty</div>
                                </td>
                                <td class="amount" style="color: var(--danger);"><?= format_currency($unpaidPortion) ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total Deductions</td>
                            <td class="amount" style="color: var(--danger);"><?= format_currency($payslip['Deductions']) ?></td>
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
                    Gross Earnings (<?= format_currency($payslip['GrossPay']) ?>) &minus; Deductions (<?= format_currency($payslip['Deductions']) ?>)
                </div>
            </div>
            <div class="net-value">
                <?= format_currency($payslip['NetPay']) ?>
            </div>
        </div>

        <!-- Footer Disclaimers -->
        <div class="payslip-footer-notes">
            This is a system-generated compensation statement calculated in compliance with Western University Advanced SQL Server enterprise business logic standards (T-SQL View: <code>vw_PayslipSummary</code>). No physical signature required.
        </div>
    </div>

</body>
</html>

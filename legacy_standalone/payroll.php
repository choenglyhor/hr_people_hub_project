<?php
/**
 * Payroll Engine & Generation
 * Project: HR & Payroll Management Portal (PeopleHub)
 * Stored Procedure Feature: sp_GenerateMonthlyPayroll calculates monthly payroll in an ACID transaction.
 */

require_once __DIR__ . '/includes/auth_check.php';
requireLogin();

$pdo = Database::getConnection();
$role = $_SESSION['role'];
$userId = $_SESSION['user_id'];
$empId = $_SESSION['emp_id'];
$isAdminOrHr = ($role === 'Admin' || $role === 'HR');

$pageTitle = $isAdminOrHr ? 'Payroll Engine & Compensation' : 'My Monthly Payslips';

// Selected Month and Year for filter / run
$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Handle POST Actions (Run Payroll, Lock Payroll)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdminOrHr) {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    // 1. RUN MONTHLY PAYROLL (Calls sp_GenerateMonthlyPayroll)
    if ($action === 'run_payroll') {
        $runMonth = (int)($_POST['pay_month'] ?? $selectedMonth);
        $runYear = (int)($_POST['pay_year'] ?? $selectedYear);

        try {
            // Service layer executes EXEC dbo.sp_GenerateMonthlyPayroll on MS SQL Server
            $summary = PayrollService::runMonthlyPayroll($pdo, $runMonth, $runYear, $userId, $_SESSION['username']);
            $count = $summary['TotalEmployeesProcessed'] ?? 0;
            $netTotal = format_currency($summary['TotalNetPay'] ?? 0);

            set_flash('success', "Payroll generated successfully for {$runMonth}/{$runYear}! Processed {$count} employees. Net Disbursed: {$netTotal} (Stored Procedure sp_GenerateMonthlyPayroll executed).");
            header("Location: payroll.php?month={$runMonth}&year={$runYear}");
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Payroll execution error: ' . $e->getMessage());
            header("Location: payroll.php?month={$runMonth}&year={$runYear}");
            exit;
        }
    }

    // 2. LOCK PAYROLL
    if ($action === 'lock_payroll') {
        $lockMonth = (int)($_POST['lock_month'] ?? $selectedMonth);
        $lockYear = (int)($_POST['lock_year'] ?? $selectedYear);

        try {
            $upd = $pdo->prepare("UPDATE Payroll SET IsLocked = 1 WHERE PayMonth = ? AND PayYear = ?");
            $upd->execute([$lockMonth, $lockYear]);

            // Insert audit log
            $audit = $pdo->prepare(
                Database::isSqlServer()
                    ? "INSERT INTO dbo.AuditLogs (TableName, RecordID, Action, OldValue, NewValue, ChangedBy, ChangedDate)
                       VALUES ('Payroll', ?, 'LOCK_PAYROLL', 'IsLocked: 0', 'IsLocked: 1', ?, GETDATE())"
                    : "INSERT INTO AuditLogs (TableName, RecordID, Action, OldValue, NewValue, ChangedBy, ChangedDate)
                       VALUES ('Payroll', ?, 'LOCK_PAYROLL', 'IsLocked: 0', 'IsLocked: 1', ?, datetime('now'))"
            );
            $recId = ($lockMonth * 10000) + $lockYear;
            $audit->execute([$recId, $_SESSION['username']]);

            set_flash('success', "Payroll for {$lockMonth}/{$lockYear} is now LOCKED and finalized.");
            header("Location: payroll.php?month={$lockMonth}&year={$lockYear}");
            exit;
        } catch (Exception $e) {
            set_flash('danger', 'Failed to lock payroll: ' . $e->getMessage());
            header("Location: payroll.php?month={$lockMonth}&year={$lockYear}");
            exit;
        }
    }
}

// Data Queries
$payrollList = [];
$summaryTotals = [
    'count' => 0,
    'base' => 0,
    'allowances' => 0,
    'overtime' => 0,
    'deductions' => 0,
    'net' => 0,
    'is_locked' => false
];

if ($isAdminOrHr) {
    // Fetch from pre-joined view vw_PayslipSummary
    $stmt = $pdo->prepare("
        SELECT * FROM vw_PayslipSummary 
        WHERE PayMonth = ? AND PayYear = ?
        ORDER BY EmployeeName ASC
    ");
    $stmt->execute([$selectedMonth, $selectedYear]);
    $payrollList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($payrollList as $p) {
        $summaryTotals['count']++;
        $summaryTotals['base'] += (float)$p['BaseSalary'];
        $summaryTotals['allowances'] += (float)$p['Allowances'];
        $summaryTotals['overtime'] += (float)$p['OvertimePay'];
        $summaryTotals['deductions'] += (float)$p['Deductions'];
        $summaryTotals['net'] += (float)$p['NetPay'];
        if ((int)$p['IsLocked'] === 1) {
            $summaryTotals['is_locked'] = true;
        }
    }
} else {
    // Current employee payslip history
    $stmt = $pdo->prepare("
        SELECT * FROM vw_PayslipSummary
        WHERE EmpID = ?
        ORDER BY PayYear DESC, PayMonth DESC
    ");
    $stmt->execute([$empId]);
    $payrollList = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include __DIR__ . '/includes/header.php';
?>

<!-- Action Bar Header -->
<div class="page-action-header">
    <div class="page-title">
        <h2><?= e($pageTitle) ?></h2>
        <p><?= $isAdminOrHr ? 'Execute monthly compensation runs via stored procedure, calculate statutory deductions & overtime, and finalize pay periods.' : 'View and print your official itemized monthly compensation statements.' ?></p>
    </div>
    <div>
        <?php if ($isAdminOrHr): ?>
            <?php if (!$summaryTotals['is_locked'] && $summaryTotals['count'] > 0): ?>
                <form method="POST" action="payroll.php" style="display: inline;" onsubmit="return confirmAction('Lock and finalize payroll for <?= $selectedMonth ?>/<?= $selectedYear ?>? This cannot be undone.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="lock_payroll">
                    <input type="hidden" name="lock_month" value="<?= $selectedMonth ?>">
                    <input type="hidden" name="lock_year" value="<?= $selectedYear ?>">
                    <button type="submit" class="btn btn-warning">
                        Lock Period
                    </button>
                </form>
            <?php endif; ?>

            <?php if (!$summaryTotals['is_locked']): ?>
                <button type="button" class="btn btn-primary" data-modal-target="runPayrollModal">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="5 3 19 12 5 21 5 3"></polygon>
                    </svg>
                    Run Monthly Payroll
                </button>
            <?php else: ?>
                <span class="badge badge-locked" style="padding: 8px 14px; font-size: 13px;">Period Finalized &amp; Locked</span>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php if ($isAdminOrHr): ?>
    <!-- Period Selector Filter Bar -->
    <div class="filter-bar">
        <form method="GET" action="payroll.php" style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; width: 100%;">
            <div class="filter-group">
                <label for="monthSelect">Pay Month:</label>
                <select name="month" id="monthSelect" class="form-control" style="width: 160px;" onchange="this.form.submit()">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= ($m === $selectedMonth) ? 'selected' : '' ?>>
                            <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="yearSelect">Pay Year:</label>
                <select name="year" id="yearSelect" class="form-control" style="width: 120px;" onchange="this.form.submit()">
                    <?php for ($y = date('Y'); $y >= 2024; $y--): ?>
                        <option value="<?= $y ?>" <?= ($y === $selectedYear) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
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
                <div class="metric-value"><?= format_currency($summaryTotals['net']) ?></div>
                <div class="metric-subtext"><?= $summaryTotals['count'] ?> Payslips Generated</div>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-info">
                <h3>Base Wages Total</h3>
                <div class="metric-value"><?= format_currency($summaryTotals['base']) ?></div>
                <div class="metric-subtext">Fixed monthly commitments</div>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-info">
                <h3>Overtime Compensation</h3>
                <div class="metric-value"><?= format_currency($summaryTotals['overtime']) ?></div>
                <div class="metric-subtext">Calculated at 1.5x hourly rate</div>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-info">
                <h3>Total Statutory Deductions</h3>
                <div class="metric-value"><?= format_currency($summaryTotals['deductions']) ?></div>
                <div class="metric-subtext">Tax, Social Security &amp; Unpaid Leaves</div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Payroll Table -->
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">
                <?= $isAdminOrHr 
                    ? 'Payroll Statement: ' . date('F Y', mktime(0, 0, 0, $selectedMonth, 1, $selectedYear)) 
                    : 'Personal Compensation History' ?>
            </div>
            <div class="card-subtitle">
                <?= $isAdminOrHr 
                    ? ($summaryTotals['is_locked'] ? 'Status: Locked (Read-Only)' : 'Status: Open / Generated via Stored Procedure') 
                    : 'Download or print itemized payslip statements' ?>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="payrollTable">
            <thead>
                <tr>
                    <?php if ($isAdminOrHr): ?>
                        <th>Employee</th>
                        <th>Department</th>
                    <?php else: ?>
                        <th>Period</th>
                    <?php endif; ?>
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
                <?php if (empty($payrollList)): ?>
                    <tr>
                        <td colspan="10" class="data-table-empty">
                            No payroll records found for this period.
                            <?php if ($isAdminOrHr): ?>
                                <br><br>
                                <button type="button" class="btn btn-sm btn-primary" data-modal-target="runPayrollModal">
                                    Click here to execute sp_GenerateMonthlyPayroll
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payrollList as $item): ?>
                        <tr>
                            <?php if ($isAdminOrHr): ?>
                                <td>
                                    <strong><?= e($item['EmployeeName']) ?></strong>
                                    <div style="font-size: 11px; color: var(--text-muted);"><?= e($item['JobTitle']) ?></div>
                                </td>
                                <td><?= e($item['DeptName']) ?></td>
                            <?php else: ?>
                                <td>
                                    <strong><?= e($item['MonthName']) ?> <?= e($item['PayYear']) ?></strong>
                                    <div style="font-size: 11px; color: var(--text-muted);"><?= format_date($item['GeneratedDate']) ?></div>
                                </td>
                            <?php endif; ?>
                            <td style="font-family: monospace;"><?= format_currency($item['BaseSalary']) ?></td>
                            <td style="font-family: monospace;"><?= format_currency($item['Allowances']) ?></td>
                            <td style="font-family: monospace; color: <?= ((float)$item['OvertimePay'] > 0) ? 'var(--warning)' : 'inherit' ?>;">
                                <?= format_currency($item['OvertimePay']) ?>
                            </td>
                            <td style="font-family: monospace; font-weight: 600;"><?= format_currency($item['GrossPay']) ?></td>
                            <td style="font-family: monospace; color: var(--danger);"><?= format_currency($item['Deductions']) ?></td>
                            <td style="font-family: monospace; font-weight: 800; color: var(--primary); font-size: 14px;">
                                <?= format_currency($item['NetPay']) ?>
                            </td>
                            <td>
                                <?php if ((int)$item['IsLocked'] === 1): ?>
                                    <span class="badge badge-locked">Locked</span>
                                <?php else: ?>
                                    <span class="badge badge-pending">Draft</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <a href="payslip.php?id=<?= $item['PayrollID'] ?>" class="btn btn-sm btn-secondary" target="_blank" title="View / Print Printable Payslip">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align: -2px;">
                                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                        <rect x="6" y="14" width="12" height="8"></rect>
                                    </svg>
                                    Print
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ======================================================================== -->
<!-- MODAL: RUN MONTHLY PAYROLL                                               -->
<!-- ======================================================================== -->
<?php if ($isAdminOrHr): ?>
<div class="modal-overlay" id="runPayrollModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Execute Monthly Payroll Engine</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="payroll.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="run_payroll">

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
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= ($m === $selectedMonth) ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="pay_year">Select Year *</label>
                        <select name="pay_year" id="pay_year" class="form-control" required>
                            <?php for ($y = date('Y'); $y >= 2024; $y--): ?>
                                <option value="<?= $y ?>" <?= ($y === $selectedYear) ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <div style="font-size: 11.5px; color: var(--text-muted);">
                    Running payroll on an unlocked existing month will recalculate amounts based on the latest attendance and salary numbers.
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary" onclick="return confirmAction('Run stored procedure sp_GenerateMonthlyPayroll now?');">
                    Execute sp_GenerateMonthlyPayroll
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

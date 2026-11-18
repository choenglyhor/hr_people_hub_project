<?php
/**
 * Dashboard (Role-Adaptive: Admin/HR vs Employee Self-Service)
 * Project: HR & Payroll Management Portal (PeopleHub)
 */

require_once __DIR__ . '/includes/auth_check.php';
requireLogin();

$pdo = Database::getConnection();
$role = $_SESSION['role'];
$userId = $_SESSION['user_id'];
$empId = $_SESSION['emp_id'];
$currentMonth = (int)date('n');
$currentYear = (int)date('Y');

$pageTitle = ($role === 'Employee') ? 'Employee Self-Service' : 'Executive HR Dashboard';

// Handle Clock In / Clock Out POST from Dashboard if submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['clock_in', 'clock_out'])) {
    verify_csrf();
    if ($empId) {
        $today = date('Y-m-d');
        $nowTime = date('H:i:s');

        try {
            if ($_POST['action'] === 'clock_in') {
                $chk = $pdo->prepare("SELECT AttID, CheckIn FROM Attendance WHERE EmpID = ? AND WorkDate = ?");
                $chk->execute([$empId, $today]);
                $att = $chk->fetch(PDO::FETCH_ASSOC);

                if ($att && !empty($att['CheckIn'])) {
                    set_flash('warning', 'You have already clocked in for today at ' . format_time($att['CheckIn']));
                } elseif ($att) {
                    $upd = $pdo->prepare("UPDATE Attendance SET CheckIn = ? WHERE AttID = ?");
                    $upd->execute([$nowTime, $att['AttID']]);
                    set_flash('success', 'Successfully clocked in at ' . format_time($nowTime));
                } else {
                    $ins = $pdo->prepare("INSERT INTO Attendance (EmpID, WorkDate, CheckIn, OvertimeHours) VALUES (?, ?, ?, 0.00)");
                    $ins->execute([$empId, $today, $nowTime]);
                    set_flash('success', 'Successfully clocked in at ' . format_time($nowTime));
                }
            } elseif ($_POST['action'] === 'clock_out') {
                $chk = $pdo->prepare("SELECT AttID, CheckIn, CheckOut FROM Attendance WHERE EmpID = ? AND WorkDate = ?");
                $chk->execute([$empId, $today]);
                $att = $chk->fetch(PDO::FETCH_ASSOC);

                if (!$att || empty($att['CheckIn'])) {
                    set_flash('danger', 'You must clock in before clocking out.');
                } elseif (!empty($att['CheckOut'])) {
                    set_flash('warning', 'You have already clocked out for today at ' . format_time($att['CheckOut']));
                } else {
                    // Calculate overtime if worked more than 8 hours
                    $inTs = strtotime($today . ' ' . $att['CheckIn']);
                    $outTs = strtotime($today . ' ' . $nowTime);
                    $diffHours = max(0, ($outTs - $inTs) / 3600);
                    $otHours = ($diffHours > 8.0) ? round($diffHours - 8.0, 2) : 0.00;

                    $upd = $pdo->prepare("UPDATE Attendance SET CheckOut = ?, OvertimeHours = ? WHERE AttID = ?");
                    $upd->execute([$nowTime, $otHours, $att['AttID']]);
                    set_flash('success', 'Successfully clocked out at ' . format_time($nowTime) . ($otHours > 0 ? " (Logged {$otHours}h overtime)" : ''));
                }
            }
        } catch (Exception $e) {
            set_flash('danger', 'Attendance update error: ' . $e->getMessage());
        }
        header("Location: dashboard.php");
        exit;
    }
}

// ---------------------------------------------------------------------------
// DATA QUERIES
// ---------------------------------------------------------------------------

if ($role === 'Admin' || $role === 'HR') {
    // 1. Metric: Total Employees & Active
    $empStats = $pdo->query("
        SELECT 
            COUNT(*) AS TotalEmployees,
            SUM(CASE WHEN Status = 'Active' THEN 1 ELSE 0 END) AS ActiveEmployees
        FROM Employees
    ")->fetch(PDO::FETCH_ASSOC);

    // 2. Metric: Pending Leave Requests
    $pendingLeavesCount = (int)$pdo->query("SELECT COUNT(*) FROM LeaveRequests WHERE Status = 'Pending'")->fetchColumn();

    // 3. Metric: Latest Month Payroll Total
    $payrollStats = $pdo->query("
        SELECT 
            COALESCE(SUM(NetPay), 0.0) AS TotalNetPay,
            COUNT(*) AS PayslipCount,
            PayMonth,
            PayYear
        FROM Payroll
        WHERE (PayYear = (SELECT MAX(PayYear) FROM Payroll) 
          AND PayMonth = (SELECT MAX(PayMonth) FROM Payroll WHERE PayYear = (SELECT MAX(PayYear) FROM Payroll)))
        GROUP BY PayMonth, PayYear
    ")->fetch(PDO::FETCH_ASSOC);

    // 4. Metric: Recent Audit Log Count (last 30 days or total)
    $auditCount = (int)$pdo->query("SELECT COUNT(*) FROM AuditLogs")->fetchColumn();

    // 5. Table: Recent Pending Leave Requests
    $recentLeavesStmt = $pdo->query("
        SELECT lr.LeaveID, lr.EmpID, e.FullName, d.DeptName, lr.LeaveType, lr.StartDate, lr.EndDate, lr.DaysCount, lr.Reason, lr.Status
        FROM LeaveRequests lr
        INNER JOIN Employees e ON lr.EmpID = e.EmpID
        INNER JOIN Departments d ON e.DeptID = d.DeptID
        ORDER BY CASE WHEN lr.Status = 'Pending' THEN 0 ELSE 1 END, lr.CreatedAt DESC
        LIMIT 5
    ");
    $recentLeaves = $recentLeavesStmt->fetchAll(PDO::FETCH_ASSOC);

    // 6. Table: Recent Audit Logs (Salary Modifications)
    $recentAuditsStmt = $pdo->query("
        SELECT al.LogID, al.TableName, al.RecordID, al.Action, al.OldValue, al.NewValue, al.ChangedBy, al.ChangedDate,
               e.FullName AS EmployeeName
        FROM AuditLogs al
        LEFT JOIN Employees e ON (al.TableName = 'Employees' AND al.RecordID = e.EmpID)
        ORDER BY al.ChangedDate DESC
        LIMIT 5
    ");
    $recentAudits = $recentAuditsStmt->fetchAll(PDO::FETCH_ASSOC);

} else {
    // Employee Specific Queries
    $myProfile = null;
    $todayAttendance = null;
    $myLeaveBalance = 0;
    $myPendingLeaves = 0;
    $myDaysWorkedThisMonth = 0;
    $myOvertimeThisMonth = 0.0;
    $myLatestPayroll = null;

    if ($empId) {
        // Profile & Leave Balance
        $pStmt = $pdo->prepare("SELECT e.*, d.DeptName FROM Employees e INNER JOIN Departments d ON e.DeptID = d.DeptID WHERE e.EmpID = ?");
        $pStmt->execute([$empId]);
        $myProfile = $pStmt->fetch(PDO::FETCH_ASSOC);
        $myLeaveBalance = (int)($myProfile['LeaveBalance'] ?? 0);

        // Pending Leaves
        $plStmt = $pdo->prepare("SELECT COUNT(*) FROM LeaveRequests WHERE EmpID = ? AND Status = 'Pending'");
        $plStmt->execute([$empId]);
        $myPendingLeaves = (int)$plStmt->fetchColumn();

        // Today's Attendance
        $today = date('Y-m-d');
        $attStmt = $pdo->prepare("SELECT * FROM Attendance WHERE EmpID = ? AND WorkDate = ?");
        $attStmt->execute([$empId, $today]);
        $todayAttendance = $attStmt->fetch(PDO::FETCH_ASSOC);

        // Attendance stats for current month
        $mStr = str_pad((string)$currentMonth, 2, '0', STR_PAD_LEFT);
        $yStr = (string)$currentYear;
        $monthAttStmt = $pdo->prepare("
            SELECT COUNT(*) AS DaysWorked, COALESCE(SUM(OvertimeHours), 0.0) AS TotalOT
            FROM Attendance
            WHERE EmpID = ? AND strftime('%m', WorkDate) = ? AND strftime('%Y', WorkDate) = ?
        ");
        $monthAttStmt->execute([$empId, $mStr, $yStr]);
        $attStats = $monthAttStmt->fetch(PDO::FETCH_ASSOC);
        $myDaysWorkedThisMonth = (int)($attStats['DaysWorked'] ?? 0);
        $myOvertimeThisMonth = (float)($attStats['TotalOT'] ?? 0.0);

        // Latest Payslip
        $payStmt = $pdo->prepare("
            SELECT * FROM vw_PayslipSummary 
            WHERE EmpID = ? 
            ORDER BY PayYear DESC, PayMonth DESC 
            LIMIT 1
        ");
        $payStmt->execute([$empId]);
        $myLatestPayroll = $payStmt->fetch(PDO::FETCH_ASSOC);

        // Recent personal leave requests
        $myLeavesStmt = $pdo->prepare("SELECT * FROM LeaveRequests WHERE EmpID = ? ORDER BY CreatedAt DESC LIMIT 5");
        $myLeavesStmt->execute([$empId]);
        $myRecentLeaves = $myLeavesStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

include __DIR__ . '/includes/header.php';
?>

<!-- Header Breadcrumb & Quick Action Title -->
<div class="page-action-header">
    <div class="page-title">
        <h2><?= ($role === 'Employee') ? 'Welcome Back, ' . e($fullName) : 'HR Operations Dashboard' ?></h2>
        <p>
            <?= ($role === 'Employee') 
                ? 'Manage your personal time tracking, leave balances, and view your monthly payslips.' 
                : 'Real-time overview of personnel headcount, attendance logs, leave approvals, and payroll engine.' ?>
        </p>
    </div>
    <div>
        <?php if ($role === 'Admin' || $role === 'HR'): ?>
            <a href="payroll.php" class="btn btn-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
                Run Monthly Payroll
            </a>
            <a href="employees.php" class="btn btn-secondary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Manage Staff
            </a>
        <?php else: ?>
            <a href="leaves.php" class="btn btn-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Apply for Leave
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($role === 'Admin' || $role === 'HR'): ?>
    <!-- ==================================================================== -->
    <!-- ADMIN / HR DASHBOARD METRICS                                         -->
    <!-- ==================================================================== -->
    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-info">
                <h3>Total Employees</h3>
                <div class="metric-value"><?= (int)($empStats['TotalEmployees'] ?? 0) ?></div>
                <div class="metric-subtext"><?= (int)($empStats['ActiveEmployees'] ?? 0) ?> Active Headcount</div>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-info">
                <h3>Pending Leaves</h3>
                <div class="metric-value"><?= $pendingLeavesCount ?></div>
                <div class="metric-subtext">Awaiting HR Decision</div>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-info">
                <h3>Latest Payroll</h3>
                <div class="metric-value"><?= format_currency($payrollStats['TotalNetPay'] ?? 0) ?></div>
                <div class="metric-subtext">
                    <?= ($payrollStats) ? date('F Y', mktime(0, 0, 0, $payrollStats['PayMonth'], 1, $payrollStats['PayYear'])) : 'No runs yet' ?>
                </div>
            </div>

        </div>

        <div class="metric-card">
            <div class="metric-info">
                <h3>Audit Trail Events</h3>
                <div class="metric-value"><?= $auditCount ?></div>
                <div class="metric-subtext">Trigger &amp; System Logs</div>
            </div>
        </div>
    </div>

    <!-- Tables Grid: Recent Leave Requests & Recent Audits -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
        <!-- Pending Leave Requests -->
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Recent Leave Requests</div>
                    <div class="card-subtitle">Pending employee requests requiring approval</div>
                </div>
                <a href="leaves.php" class="btn btn-sm btn-secondary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Type</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentLeaves)): ?>
                            <tr><td colspan="5" class="data-table-empty">No recent leave requests.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentLeaves as $lr): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($lr['FullName']) ?></strong>
                                        <div style="font-size: 11px; color: var(--text-muted);"><?= e($lr['DeptName']) ?></div>
                                    </td>
                                    <td><?= e($lr['LeaveType']) ?></td>
                                    <td>
                                        <?= (int)$lr['DaysCount'] ?>d
                                        <div style="font-size: 11px; color: var(--text-muted);"><?= format_date($lr['StartDate']) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= strtolower($lr['Status']) ?>"><?= e($lr['Status']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($lr['Status'] === 'Pending'): ?>
                                            <a href="leaves.php?action=quick_approve&id=<?= $lr['LeaveID'] ?>" 
                                               class="btn btn-sm btn-success" 
                                               onclick="return confirmAction('Approve this request? (Will trigger leave balance deduction)');">
                                                Approve
                                            </a>
                                        <?php else: ?>
                                            <span style="font-size: 11.5px; color: var(--text-muted);">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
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
                <a href="audit_logs.php" class="btn btn-sm btn-secondary">View Logs</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>Target</th>
                            <th>Change Details</th>
                            <th>By</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentAudits)): ?>
                            <tr><td colspan="5" class="data-table-empty">No audit events recorded.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentAudits as $al): ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-info"><?= e($al['Action']) ?></span>
                                    </td>
                                    <td>
                                        <?= e($al['EmployeeName'] ?? ($al['TableName'] . ' #' . $al['RecordID'])) ?>
                                    </td>
                                    <td style="font-size: 12px;">
                                        <?php if ($al['Action'] === 'UPDATE_SALARY'): ?>
                                            <span style="text-decoration: line-through; color: var(--text-muted);">$<?= e($al['OldValue']) ?></span>
                                            &rarr;
                                            <strong style="color: var(--success);">$<?= e($al['NewValue']) ?></strong>
                                        <?php else: ?>
                                            <?= e($al['NewValue']) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><small><?= e($al['ChangedBy']) ?></small></td>
                                    <td><small><?= format_date($al['ChangedDate']) ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- ==================================================================== -->
    <!-- EMPLOYEE SELF-SERVICE DASHBOARD                                      -->
    <!-- ==================================================================== -->
    <div class="metrics-grid">
        <!-- Leave Balance -->
        <div class="metric-card">
            <div class="metric-info">
                <h3>My Leave Balance</h3>
                <div class="metric-value"><?= $myLeaveBalance ?> Days</div>
                <div class="metric-subtext">Remaining paid annual days</div>
            </div>
        </div>

        <!-- Attendance this month -->
        <div class="metric-card">
            <div class="metric-info">
                <h3>Days Worked This Month</h3>
                <div class="metric-value"><?= $myDaysWorkedThisMonth ?></div>
                <div class="metric-subtext"><?= number_format($myOvertimeThisMonth, 2) ?> hrs logged overtime</div>
            </div>
        </div>

        <!-- Pending Leaves -->
        <div class="metric-card">
            <div class="metric-info">
                <h3>Pending Leave Requests</h3>
                <div class="metric-value"><?= $myPendingLeaves ?></div>
                <div class="metric-subtext">Submitted to HR for review</div>
            </div>

        </div>

        <!-- Latest Payslip -->
        <div class="metric-card">
            <div class="metric-info">
                <h3>Latest Net Salary</h3>
                <div class="metric-value">
                    <?= $myLatestPayroll ? format_currency($myLatestPayroll['NetPay']) : '$0.00' ?>
                </div>
                <div class="metric-subtext">
                    <?= $myLatestPayroll ? ($myLatestPayroll['MonthName'] . ' ' . $myLatestPayroll['PayYear']) : 'No payslips yet' ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Clock-in/Clock-out Interactive Card -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Today's Attendance Station</div>
                    <div class="card-subtitle"><?= date('l, F j, Y') ?></div>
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
                                <?= ($todayAttendance && !empty($todayAttendance['CheckIn'])) ? format_time($todayAttendance['CheckIn']) : 'Not Clocked In' ?>
                            </div>
                        </div>
                        <div style="border-right: 1px solid var(--border-color);"></div>
                        <div>
                            <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Check-Out Time</div>
                            <div style="font-size: 18px; font-weight: 700; color: var(--text-primary); margin-top: 4px;">
                                <?= ($todayAttendance && !empty($todayAttendance['CheckOut'])) ? format_time($todayAttendance['CheckOut']) : 'Not Clocked Out' ?>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" action="dashboard.php" style="display: flex; gap: 14px;">
                    <?= csrf_field() ?>

                    <?php if (!$todayAttendance || empty($todayAttendance['CheckIn'])): ?>
                        <button type="submit" name="action" value="clock_in" class="btn btn-primary btn-lg" style="flex: 1;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            Clock In Now
                        </button>
                    <?php elseif (empty($todayAttendance['CheckOut'])): ?>
                        <button type="submit" name="action" value="clock_out" class="btn btn-warning btn-lg" style="flex: 1;" onclick="return confirmAction('Clock out for today?');">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 8 14"></polyline>
                            </svg>
                            Clock Out Now
                        </button>
                    <?php else: ?>
                        <div style="flex: 1; text-align: center; padding: 12px; background: var(--success-bg); color: #065f46; border-radius: 6px; font-weight: 600;">
                            ✓ Attendance Completed for Today
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- My Recent Leave Requests -->
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">My Recent Leave Requests</div>
                    <div class="card-subtitle">Tracking personal leave submissions</div>
                </div>
                <a href="leaves.php" class="btn btn-sm btn-secondary">Apply / View All</a>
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
                        <?php if (empty($myRecentLeaves)): ?>
                            <tr><td colspan="4" class="data-table-empty">No leave requests submitted yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($myRecentLeaves as $ml): ?>
                                <tr>
                                    <td><strong><?= e($ml['LeaveType']) ?></strong></td>
                                    <td><?= format_date($ml['StartDate']) ?></td>
                                    <td><?= (int)$ml['DaysCount'] ?> days</td>
                                    <td>
                                        <span class="badge badge-<?= strtolower($ml['Status']) ?>"><?= e($ml['Status']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

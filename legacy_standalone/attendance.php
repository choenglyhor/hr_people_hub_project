<?php
/**
 * Attendance Tracking & Daily Logs
 * Project: HR & Payroll Management Portal (PeopleHub)
 */

require_once __DIR__ . '/includes/auth_check.php';
requireLogin();

$pdo = Database::getConnection();
$role = $_SESSION['role'];
$userId = $_SESSION['user_id'];
$empId = $_SESSION['emp_id'];
$isAdminOrHr = ($role === 'Admin' || $role === 'HR');

$pageTitle = $isAdminOrHr ? 'Attendance Tracking & Logs' : 'My Attendance & Timecard';

// Handle Attendance Actions (Clock In, Clock Out, Manual Entry by HR)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    // 1. Employee Clock In
    if ($action === 'clock_in' && $empId) {
        $today = date('Y-m-d');
        $nowTime = date('H:i:s');

        try {
            $chk = $pdo->prepare("SELECT AttID, CheckIn FROM Attendance WHERE EmpID = ? AND WorkDate = ?");
            $chk->execute([$empId, $today]);
            $att = $chk->fetch(PDO::FETCH_ASSOC);

            if ($att && !empty($att['CheckIn'])) {
                set_flash('warning', 'Already clocked in today at ' . format_time($att['CheckIn']));
            } elseif ($att) {
                $upd = $pdo->prepare("UPDATE Attendance SET CheckIn = ? WHERE AttID = ?");
                $upd->execute([$nowTime, $att['AttID']]);
                set_flash('success', 'Clocked in at ' . format_time($nowTime));
            } else {
                $ins = $pdo->prepare("INSERT INTO Attendance (EmpID, WorkDate, CheckIn, OvertimeHours) VALUES (?, ?, ?, 0.00)");
                $ins->execute([$empId, $today, $nowTime]);
                set_flash('success', 'Clocked in at ' . format_time($nowTime));
            }
        } catch (Exception $e) {
            set_flash('danger', 'Error recording check-in: ' . $e->getMessage());
        }
        header("Location: attendance.php");
        exit;
    }

    // 2. Employee Clock Out
    if ($action === 'clock_out' && $empId) {
        $today = date('Y-m-d');
        $nowTime = date('H:i:s');

        try {
            $chk = $pdo->prepare("SELECT AttID, CheckIn, CheckOut FROM Attendance WHERE EmpID = ? AND WorkDate = ?");
            $chk->execute([$empId, $today]);
            $att = $chk->fetch(PDO::FETCH_ASSOC);

            if (!$att || empty($att['CheckIn'])) {
                set_flash('danger', 'Cannot clock out: No check-in recorded for today.');
            } elseif (!empty($att['CheckOut'])) {
                set_flash('warning', 'Already clocked out today at ' . format_time($att['CheckOut']));
            } else {
                $inTs = strtotime($today . ' ' . $att['CheckIn']);
                $outTs = strtotime($today . ' ' . $nowTime);
                $diffHours = max(0, ($outTs - $inTs) / 3600);
                $otHours = ($diffHours > 8.0) ? round($diffHours - 8.0, 2) : 0.00;

                $upd = $pdo->prepare("UPDATE Attendance SET CheckOut = ?, OvertimeHours = ? WHERE AttID = ?");
                $upd->execute([$nowTime, $otHours, $att['AttID']]);
                set_flash('success', 'Clocked out at ' . format_time($nowTime) . ($otHours > 0 ? " ({$otHours}h OT)" : ''));
            }
        } catch (Exception $e) {
            set_flash('danger', 'Error recording check-out: ' . $e->getMessage());
        }
        header("Location: attendance.php");
        exit;
    }

    // 3. Admin / HR Manual Entry or Adjustment
    if ($action === 'manual_attendance' && $isAdminOrHr) {
        $targetEmpId = (int)($_POST['target_emp_id'] ?? 0);
        $workDate = $_POST['work_date'] ?? date('Y-m-d');
        $checkIn = !empty($_POST['check_in']) ? $_POST['check_in'] : null;
        $checkOut = !empty($_POST['check_out']) ? $_POST['check_out'] : null;
        $overtime = (float)($_POST['overtime_hours'] ?? 0.00);

        if ($targetEmpId <= 0 || empty($workDate)) {
            set_flash('danger', 'Please specify employee and valid date.');
        } else {
            try {
                // If overtime was left 0 but both checkIn and checkOut provided, auto-compute
                if ($overtime == 0 && $checkIn && $checkOut) {
                    $inTs = strtotime($workDate . ' ' . $checkIn);
                    $outTs = strtotime($workDate . ' ' . $checkOut);
                    $diffHours = max(0, ($outTs - $inTs) / 3600);
                    if ($diffHours > 8.0) {
                        $overtime = round($diffHours - 8.0, 2);
                    }
                }

                if (Database::isSqlServer()) {
                    $sql = "
                        MERGE dbo.Attendance AS target
                        USING (SELECT :empId AS EmpID, :wDate AS WorkDate) AS source
                        ON (target.EmpID = source.EmpID AND target.WorkDate = source.WorkDate)
                        WHEN MATCHED THEN
                            UPDATE SET target.CheckIn = :cIn, target.CheckOut = :cOut, target.OvertimeHours = :ot
                        WHEN NOT MATCHED THEN
                            INSERT (EmpID, WorkDate, CheckIn, CheckOut, OvertimeHours, CreatedAt)
                            VALUES (:empId, :wDate, :cIn, :cOut, :ot, GETDATE());
                    ";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':empId' => $targetEmpId,
                        ':wDate' => $workDate,
                        ':cIn' => $checkIn,
                        ':cOut' => $checkOut,
                        ':ot' => $overtime
                    ]);
                } else {
                    $sql = "
                        INSERT INTO Attendance (EmpID, WorkDate, CheckIn, CheckOut, OvertimeHours, CreatedAt)
                        VALUES (?, ?, ?, ?, ?, datetime('now'))
                        ON CONFLICT(EmpID, WorkDate) DO UPDATE SET
                            CheckIn = excluded.CheckIn,
                            CheckOut = excluded.CheckOut,
                            OvertimeHours = excluded.OvertimeHours;
                    ";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$targetEmpId, $workDate, $checkIn, $checkOut, $overtime]);
                }

                set_flash('success', "Attendance record saved for Employee #{$targetEmpId} on {$workDate}.");
            } catch (Exception $e) {
                set_flash('danger', 'Failed to save attendance entry: ' . $e->getMessage());
            }
        }
        header("Location: attendance.php");
        exit;
    }
}

// Fetch Today's Attendance status for the logged-in user
$today = date('Y-m-d');
$todayAtt = null;
if ($empId) {
    $stmt = $pdo->prepare("SELECT * FROM Attendance WHERE EmpID = ? AND WorkDate = ?");
    $stmt->execute([$empId, $today]);
    $todayAtt = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Attendance List Query
$employeesList = [];
$departmentsList = [];
if ($isAdminOrHr) {
    $employeesList = $pdo->query("SELECT EmpID, FullName, JobTitle FROM Employees WHERE Status = 'Active' ORDER BY FullName ASC")->fetchAll(PDO::FETCH_ASSOC);
    $departmentsList = $pdo->query("SELECT DeptID, DeptName FROM Departments ORDER BY DeptName ASC")->fetchAll(PDO::FETCH_ASSOC);

    $sql = "
        SELECT a.AttID, a.EmpID, e.FullName, e.JobTitle, d.DeptName, a.WorkDate, a.CheckIn, a.CheckOut, a.OvertimeHours
        FROM Attendance a
        INNER JOIN Employees e ON a.EmpID = e.EmpID
        INNER JOIN Departments d ON e.DeptID = d.DeptID
        ORDER BY a.WorkDate DESC, e.FullName ASC
        LIMIT 100
    ";
    $attendanceLogs = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Only current employee's records
    $sql = "
        SELECT a.AttID, a.EmpID, a.WorkDate, a.CheckIn, a.CheckOut, a.OvertimeHours
        FROM Attendance a
        WHERE a.EmpID = ?
        ORDER BY a.WorkDate DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$empId]);
    $attendanceLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include __DIR__ . '/includes/header.php';
?>

<!-- Action Bar Header -->
<div class="page-action-header">
    <div class="page-title">
        <h2><?= e($pageTitle) ?></h2>
        <p><?= $isAdminOrHr ? 'Monitor daily attendance punches, track employee overtime hours, and manually register time entries.' : 'Review your daily punch in/out records and overtime hours.' ?></p>
    </div>
    <div>
        <?php if ($isAdminOrHr): ?>
            <button type="button" class="btn btn-primary" data-modal-target="manualAttendanceModal">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                + Manual Time Entry
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Clock In/Out Quick Bar for the Current User -->
<?php if ($empId): ?>
    <div class="card" style="margin-bottom: 20px;">
        <div class="card-body" style="padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px;">
            <div style="display: flex; align-items: center; gap: 16px;">
                <div>
                    <div style="font-weight: 700; font-size: 14px; color: var(--text-primary);">
                        Today's Attendance (<?= date('M d, Y') ?>)
                    </div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">
                        Check-In: <strong><?= ($todayAtt && !empty($todayAtt['CheckIn'])) ? format_time($todayAtt['CheckIn']) : 'Not Yet' ?></strong>
                        &bull;
                        Check-Out: <strong><?= ($todayAtt && !empty($todayAtt['CheckOut'])) ? format_time($todayAtt['CheckOut']) : 'Not Yet' ?></strong>
                        <?php if ($todayAtt && $todayAtt['OvertimeHours'] > 0): ?>
                            &bull; Overtime: <strong style="color: var(--warning);"><?= number_format($todayAtt['OvertimeHours'], 2) ?> hrs</strong>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <form method="POST" action="attendance.php" style="display: flex; gap: 10px;">
                <?= csrf_field() ?>
                <?php if (!$todayAtt || empty($todayAtt['CheckIn'])): ?>
                    <button type="submit" name="action" value="clock_in" class="btn btn-primary">
                        Clock In Today
                    </button>
                <?php elseif (empty($todayAtt['CheckOut'])): ?>
                    <button type="submit" name="action" value="clock_out" class="btn btn-warning" onclick="return confirmAction('Clock out for today?');">
                        Clock Out Today
                    </button>
                <?php else: ?>
                    <span class="badge badge-approved" style="padding: 8px 14px; font-size: 12.5px;">✓ Attendance Completed</span>
                <?php endif; ?>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Search & Filtering Bar -->
<div class="filter-bar">
    <div class="filter-group" style="flex: 1; min-width: 220px;">
        <label for="attSearch">Search:</label>
        <input type="text" id="attSearch" class="form-control table-search-input" data-table="attendanceTable" placeholder="Type date, employee name, or job title...">
    </div>

    <?php if ($isAdminOrHr): ?>
        <div class="filter-group">
            <label for="attDeptFilter">Department:</label>
            <select id="attDeptFilter" class="form-control table-select-filter" data-table="attendanceTable" data-col-index="2" style="width: 200px;">
                <option value="">All Departments</option>
                <?php foreach ($departmentsList as $d): ?>
                    <option value="<?= e($d['DeptName']) ?>"><?= e($d['DeptName']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
</div>

<!-- Attendance Data Table -->
<div class="card">
    <div class="table-responsive">
        <table class="data-table" id="attendanceTable">
            <thead>
                <tr>
                    <th>Date</th>
                    <?php if ($isAdminOrHr): ?>
                        <th>Employee</th>
                        <th>Department</th>
                    <?php endif; ?>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Hours Worked</th>
                    <th>Overtime Hours</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($attendanceLogs)): ?>
                    <tr><td colspan="<?= $isAdminOrHr ? 7 : 5 ?>" class="data-table-empty">No attendance records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($attendanceLogs as $log): ?>
                        <?php
                        // Calculate total hours
                        $hoursStr = '-';
                        if (!empty($log['CheckIn']) && !empty($log['CheckOut'])) {
                            $in = strtotime($log['WorkDate'] . ' ' . $log['CheckIn']);
                            $out = strtotime($log['WorkDate'] . ' ' . $log['CheckOut']);
                            $diff = max(0, round(($out - $in) / 3600, 2));
                            $hoursStr = $diff . ' hrs';
                        }
                        $isOt = (float)$log['OvertimeHours'] > 0;
                        ?>
                        <tr>
                            <td>
                                <strong><?= format_date($log['WorkDate']) ?></strong>
                            </td>
                            <?php if ($isAdminOrHr): ?>
                                <td>
                                    <strong><?= e($log['FullName']) ?></strong>
                                    <div style="font-size: 11px; color: var(--text-muted);"><?= e($log['JobTitle']) ?></div>
                                </td>
                                <td><?= e($log['DeptName']) ?></td>
                            <?php endif; ?>
                            <td style="font-family: monospace;"><?= format_time($log['CheckIn']) ?></td>
                            <td style="font-family: monospace;"><?= format_time($log['CheckOut']) ?></td>
                            <td style="font-family: monospace; font-weight: 600;"><?= $hoursStr ?></td>
                            <td>
                                <?php if ($isOt): ?>
                                    <span class="badge badge-pending">+<?= number_format((float)$log['OvertimeHours'], 2) ?>h OT</span>
                                <?php else: ?>
                                    <span style="color: var(--text-muted);">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($log['CheckIn']) && !empty($log['CheckOut'])): ?>
                                    <span class="badge badge-approved">Completed</span>
                                <?php elseif (!empty($log['CheckIn'])): ?>
                                    <span class="badge badge-pending">In Progress</span>
                                <?php else: ?>
                                    <span class="badge badge-inactive">Absent</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ======================================================================== -->
<!-- MODAL: MANUAL TIME ENTRY (ADMIN / HR)                                    -->
<!-- ======================================================================== -->
<?php if ($isAdminOrHr): ?>
<div class="modal-overlay" id="manualAttendanceModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Manual Attendance Log Entry</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="attendance.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="manual_attendance">

            <div class="modal-body">
                <div class="form-group">
                    <label for="target_emp_id">Select Employee *</label>
                    <select name="target_emp_id" id="target_emp_id" class="form-control" required>
                        <option value="">Choose Employee...</option>
                        <?php foreach ($employeesList as $em): ?>
                            <option value="<?= $em['EmpID'] ?>"><?= e($em['FullName']) ?> (<?= e($em['JobTitle']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="work_date">Work Date *</label>
                    <input type="date" name="work_date" id="work_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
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
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

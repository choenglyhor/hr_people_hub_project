<?php
/**
 * Leave Management & Approvals
 * Project: HR & Payroll Management Portal (PeopleHub)
 * Database Trigger Feature: trg_DeductLeaveOnApproval automatically deducts leave days on approval.
 */

require_once __DIR__ . '/includes/auth_check.php';
requireLogin();

$pdo = Database::getConnection();
$role = $_SESSION['role'];
$userId = $_SESSION['user_id'];
$empId = $_SESSION['emp_id'];
$isAdminOrHr = ($role === 'Admin' || $role === 'HR');

$pageTitle = $isAdminOrHr ? 'Leave Management & Approvals' : 'My Leave Requests';

// Handle Quick URL Action (e.g. from dashboard Approve shortcut)
if (isset($_GET['action']) && $_GET['action'] === 'quick_approve' && $isAdminOrHr) {
    $leaveId = (int)($_GET['id'] ?? 0);
    if ($leaveId > 0) {
        try {
            PayrollService::approveLeave($pdo, $leaveId, $userId, $_SESSION['username']);
            set_flash('success', "Leave request #{$leaveId} approved successfully. (Trigger deducted employee leave balance)");
        } catch (Exception $e) {
            set_flash('danger', 'Failed to approve leave: ' . $e->getMessage());
        }
    }
    header("Location: leaves.php");
    exit;
}

// Handle Form POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    // 1. SUBMIT LEAVE REQUEST (Employee or HR)
    if ($action === 'submit_leave') {
        $targetEmpId = $isAdminOrHr ? (int)($_POST['target_emp_id'] ?? $empId) : $empId;
        $leaveType = $_POST['leave_type'] ?? 'Annual';
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';
        $reason = trim($_POST['reason'] ?? '');

        if (!$targetEmpId || empty($startDate) || empty($endDate)) {
            set_flash('danger', 'Please provide a valid employee and date range.');
        } elseif (strtotime($endDate) < strtotime($startDate)) {
            set_flash('danger', 'End date cannot be prior to start date.');
        } else {
            // Calculate days count inclusive
            $startTs = strtotime($startDate);
            $endTs = strtotime($endDate);
            $daysCount = (int)floor(($endTs - $startTs) / 86400) + 1;

            try {
                // Check current leave balance if paid leave
                if ($leaveType !== 'Unpaid') {
                    $bStmt = $pdo->prepare("SELECT LeaveBalance FROM Employees WHERE EmpID = ?");
                    $bStmt->execute([$targetEmpId]);
                    $currentBal = (int)$bStmt->fetchColumn();
                    if ($currentBal < $daysCount) {
                        set_flash('warning', "Warning: Employee only has {$currentBal} leave days remaining. Requesting {$daysCount} days.");
                    }
                }

                $sql = Database::isSqlServer()
                    ? "INSERT INTO dbo.LeaveRequests (EmpID, LeaveType, StartDate, EndDate, DaysCount, Reason, Status, CreatedAt)
                       VALUES (?, ?, ?, ?, ?, ?, 'Pending', GETDATE());"
                    : "INSERT INTO LeaveRequests (EmpID, LeaveType, StartDate, EndDate, DaysCount, Reason, Status, CreatedAt)
                       VALUES (?, ?, ?, ?, ?, ?, 'Pending', datetime('now'));";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([$targetEmpId, $leaveType, $startDate, $endDate, $daysCount, $reason]);

                set_flash('success', "Leave request for {$daysCount} day(s) submitted successfully.");
            } catch (Exception $e) {
                set_flash('danger', 'Failed to submit leave request: ' . $e->getMessage());
            }
        }
        header("Location: leaves.php");
        exit;
    }

    // 2. APPROVE LEAVE REQUEST (ADMIN / HR)
    if ($action === 'approve_leave' && $isAdminOrHr) {
        $leaveId = (int)($_POST['leave_id'] ?? 0);
        if ($leaveId > 0) {
            try {
                // PayrollService::approveLeave updates Status = 'Approved'
                // This fires trg_DeductLeaveOnApproval on MS SQL Server
                PayrollService::approveLeave($pdo, $leaveId, $userId, $_SESSION['username']);
                set_flash('success', "Leave request #{$leaveId} approved! Employee leave balance automatically deducted via database trigger.");
            } catch (Exception $e) {
                set_flash('danger', 'Approval error: ' . $e->getMessage());
            }
        }
        header("Location: leaves.php");
        exit;
    }

    // 3. REJECT LEAVE REQUEST (ADMIN / HR)
    if ($action === 'reject_leave' && $isAdminOrHr) {
        $leaveId = (int)($_POST['leave_id'] ?? 0);
        if ($leaveId > 0) {
            try {
                $sql = Database::isSqlServer()
                    ? "UPDATE dbo.LeaveRequests SET Status = 'Rejected', ReviewedBy = ?, ReviewedDate = GETDATE() WHERE LeaveID = ?"
                    : "UPDATE LeaveRequests SET Status = 'Rejected', ReviewedBy = ?, ReviewedDate = datetime('now') WHERE LeaveID = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$userId, $leaveId]);

                set_flash('warning', "Leave request #{$leaveId} has been rejected.");
            } catch (Exception $e) {
                set_flash('danger', 'Rejection error: ' . $e->getMessage());
            }
        }
        header("Location: leaves.php");
        exit;
    }
}

// Queries for View
$myLeaveBalance = 0;
if ($empId) {
    $balStmt = $pdo->prepare("SELECT LeaveBalance FROM Employees WHERE EmpID = ?");
    $balStmt->execute([$empId]);
    $myLeaveBalance = (int)$balStmt->fetchColumn();
}

$departmentsList = [];
$employeesList = [];
if ($isAdminOrHr) {
    $departmentsList = $pdo->query("SELECT DeptID, DeptName FROM Departments ORDER BY DeptName ASC")->fetchAll(PDO::FETCH_ASSOC);
    $employeesList = $pdo->query("SELECT EmpID, FullName, LeaveBalance FROM Employees WHERE Status = 'Active' ORDER BY FullName ASC")->fetchAll(PDO::FETCH_ASSOC);

    // All leave requests with joined employee and reviewer info
    $sql = "
        SELECT lr.*, e.FullName, e.JobTitle, e.LeaveBalance, d.DeptName, u.Username AS ReviewerUsername
        FROM LeaveRequests lr
        INNER JOIN Employees e ON lr.EmpID = e.EmpID
        INNER JOIN Departments d ON e.DeptID = d.DeptID
        LEFT JOIN Users u ON lr.ReviewedBy = u.UserID
        ORDER BY CASE WHEN lr.Status = 'Pending' THEN 0 ELSE 1 END, lr.CreatedAt DESC
    ";
    $leaveRequests = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Current employee's leave requests
    $sql = "
        SELECT lr.*, u.Username AS ReviewerUsername
        FROM LeaveRequests lr
        LEFT JOIN Users u ON lr.ReviewedBy = u.UserID
        WHERE lr.EmpID = ?
        ORDER BY lr.CreatedAt DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$empId]);
    $leaveRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include __DIR__ . '/includes/header.php';
?>

<!-- Action Bar Header -->
<div class="page-action-header">
    <div class="page-title">
        <h2><?= e($pageTitle) ?></h2>
        <p><?= $isAdminOrHr ? 'Review leave applications, enforce company policies, and approve requests with automated database trigger deduction.' : 'Submit leave requests and monitor review status.' ?></p>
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
<?php if ($empId): ?>
    <div class="card" style="margin-bottom: 20px; background: linear-gradient(to right, #ffffff, #eff6ff);">
        <div class="card-body" style="padding: 18px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px;">
            <div style="display: flex; align-items: center; gap: 16px;">
                <div>
                    <div style="font-size: 13px; color: var(--text-muted); font-weight: 600;">Available Paid Leave Balance</div>
                    <div style="font-size: 22px; font-weight: 800; color: #1e3a8a;">
                        <?= $myLeaveBalance ?> Working Days
                    </div>
                </div>
            </div>
            <div style="font-size: 12.5px; color: var(--text-muted); max-width: 420px;">
                Annual leave balance is automatically reduced whenever an HR officer approves your request via the SQL Server Trigger <code>trg_DeductLeaveOnApproval</code>.
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Search & Filtering Bar -->
<div class="filter-bar">
    <div class="filter-group" style="flex: 1; min-width: 220px;">
        <label for="leaveSearch">Search:</label>
        <input type="text" id="leaveSearch" class="form-control table-search-input" data-table="leavesTable" placeholder="Type reason, leave type, or name...">
    </div>

    <div class="filter-group">
        <label for="leaveStatusFilter">Status:</label>
        <select id="leaveStatusFilter" class="form-control table-select-filter" data-table="leavesTable" data-col-index="<?= $isAdminOrHr ? 5 : 4 ?>" style="width: 140px;">
            <option value="">All Statuses</option>
            <option value="Pending">Pending</option>
            <option value="Approved">Approved</option>
            <option value="Rejected">Rejected</option>
        </select>
    </div>

    <?php if ($isAdminOrHr): ?>
        <div class="filter-group">
            <label for="leaveDeptFilter">Department:</label>
            <select id="leaveDeptFilter" class="form-control table-select-filter" data-table="leavesTable" data-col-index="2" style="width: 200px;">
                <option value="">All Departments</option>
                <?php foreach ($departmentsList as $d): ?>
                    <option value="<?= e($d['DeptName']) ?>"><?= e($d['DeptName']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
</div>

<!-- Leave Requests Table -->
<div class="card">
    <div class="table-responsive">
        <table class="data-table" id="leavesTable">
            <thead>
                <tr>
                    <th>Ref #</th>
                    <?php if ($isAdminOrHr): ?>
                        <th>Employee</th>
                        <th>Department</th>
                    <?php endif; ?>
                    <th>Leave Type</th>
                    <th>Date Interval</th>
                    <th>Days</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th style="text-align: right;">Decision / Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($leaveRequests)): ?>
                    <tr><td colspan="<?= $isAdminOrHr ? 9 : 7 ?>" class="data-table-empty">No leave requests found.</td></tr>
                <?php else: ?>
                    <?php foreach ($leaveRequests as $lr): ?>
                        <tr>
                            <td><span style="font-family: monospace; font-weight: 700; color: #64748b;">#<?= $lr['LeaveID'] ?></span></td>
                            <?php if ($isAdminOrHr): ?>
                                <td>
                                    <strong><?= e($lr['FullName']) ?></strong>
                                    <div style="font-size: 11px; color: var(--text-muted);">
                                        Remaining Bal: <?= (int)$lr['LeaveBalance'] ?>d
                                    </div>
                                </td>
                                <td><?= e($lr['DeptName']) ?></td>
                            <?php endif; ?>
                            <td>
                                <strong><?= e($lr['LeaveType']) ?></strong>
                            </td>
                            <td>
                                <?= format_date($lr['StartDate']) ?> &rarr; <?= format_date($lr['EndDate']) ?>
                            </td>
                            <td>
                                <strong><?= (int)$lr['DaysCount'] ?></strong> d
                            </td>
                            <td>
                                <span class="badge badge-<?= strtolower($lr['Status']) ?>">
                                    <?= e($lr['Status']) ?>
                                </span>
                            </td>
                            <td style="max-width: 220px; font-size: 12px; color: var(--text-secondary);">
                                <?= e($lr['Reason'] ?: 'None specified') ?>
                                <?php if (!empty($lr['ReviewedBy'])): ?>
                                    <div style="font-size: 10.5px; color: var(--text-muted); margin-top: 2px;">
                                        Reviewed by: <strong><?= e($lr['ReviewerUsername']) ?></strong> on <?= format_date($lr['ReviewedDate']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <?php if ($isAdminOrHr && $lr['Status'] === 'Pending'): ?>
                                    <div class="action-btn-group" style="justify-content: flex-end;">
                                        <!-- Approve Action (Fires Trigger) -->
                                        <form method="POST" action="leaves.php" style="display: inline;" onsubmit="return confirmAction('Approve this request? This will automatically deduct <?= $lr['DaysCount'] ?> days from the employee balance via SQL Server trigger.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="approve_leave">
                                            <input type="hidden" name="leave_id" value="<?= $lr['LeaveID'] ?>">
                                            <button type="submit" class="btn btn-sm btn-success" title="Approve Request">Approve</button>
                                        </form>

                                        <!-- Reject Action -->
                                        <form method="POST" action="leaves.php" style="display: inline;" onsubmit="return confirmAction('Reject this leave request?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="reject_leave">
                                            <input type="hidden" name="leave_id" value="<?= $lr['LeaveID'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Reject Request">Reject</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span style="font-size: 12px; color: var(--text-muted);">
                                        <?= ($lr['Status'] === 'Approved') ? '✓ Approved' : (($lr['Status'] === 'Rejected') ? '✕ Rejected' : 'Awaiting Review') ?>
                                    </span>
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
<!-- MODAL: REQUEST LEAVE                                                     -->
<!-- ======================================================================== -->
<div class="modal-overlay" id="requestLeaveModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Submit Leave Request</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="leaves.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="submit_leave">

            <div class="modal-body">
                <?php if ($isAdminOrHr): ?>
                    <div class="form-group">
                        <label for="target_emp_id">Select Employee *</label>
                        <select name="target_emp_id" id="target_emp_id" class="form-control" required>
                            <?php foreach ($employeesList as $em): ?>
                                <option value="<?= $em['EmpID'] ?>" <?= ($em['EmpID'] == $empId) ? 'selected' : '' ?>>
                                    <?= e($em['FullName']) ?> (Bal: <?= (int)$em['LeaveBalance'] ?> days)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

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
                        <input type="date" name="start_date" id="start_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="end_date">End Date *</label>
                        <input type="date" name="end_date" id="end_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reason">Reason / Justification</label>
                    <textarea name="reason" id="reason" class="form-control" rows="3" placeholder="Briefly describe the reason for your leave request..."></textarea>
                </div>

                <div style="font-size: 11.5px; color: var(--text-muted); background: #f8fafc; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color);">
                    Once approved by HR, the exact number of days will be automatically subtracted from your balance by the SQL Server trigger <code>trg_DeductLeaveOnApproval</code>.
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Request</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

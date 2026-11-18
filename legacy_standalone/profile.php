<?php
/**
 * Employee Self-Service: My Profile
 * Project: HR & Payroll Management Portal (PeopleHub)
 */

require_once __DIR__ . '/includes/auth_check.php';
requireLogin();

$pdo = Database::getConnection();
$userId = $_SESSION['user_id'];
$empId = $_SESSION['emp_id'];

if (!$empId) {
    set_flash('info', 'Your user account is not linked to an employee profile.');
    header("Location: dashboard.php");
    exit;
}

$pageTitle = 'My Personnel Profile';

// Handle Profile Edit POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone = trim($_POST['phone'] ?? '');

    try {
        $upd = $pdo->prepare(
            Database::isSqlServer()
                ? "UPDATE dbo.Employees SET Phone = ?, UpdatedAt = GETDATE() WHERE EmpID = ?"
                : "UPDATE Employees SET Phone = ?, UpdatedAt = datetime('now') WHERE EmpID = ?"
        );
        $upd->execute([$phone, $empId]);

        set_flash('success', 'Contact information updated successfully.');
    } catch (Exception $e) {
        set_flash('danger', 'Failed to update profile: ' . $e->getMessage());
    }
    header("Location: profile.php");
    exit;
}

// Fetch Profile from View vw_EmployeeDirectory
$stmt = $pdo->prepare("SELECT * FROM vw_EmployeeDirectory WHERE EmpID = ?");
$stmt->execute([$empId]);
$emp = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$emp) {
    set_flash('danger', 'Employee record not found.');
    header("Location: dashboard.php");
    exit;
}

include __DIR__ . '/includes/header.php';
?>

<!-- Action Bar Header -->
<div class="page-action-header">
    <div class="page-title">
        <h2><?= e($pageTitle) ?></h2>
        <p>Review your personal job placement, department manager, compensation tier, and update your direct contact numbers.</p>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">
    <!-- Profile Card Summary -->
    <div class="card">
        <div class="card-body" style="text-align: center; padding: 30px 20px;">
            <div style="width: 80px; height: 80px; border-radius: 50%; background: #2563eb; color: white; display: inline-flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 700; margin-bottom: 14px;">
                <?= strtoupper(substr($emp['FullName'], 0, 1)) ?>
            </div>
            <h3 style="font-size: 18px; font-weight: 800; color: var(--text-primary);"><?= e($emp['FullName']) ?></h3>
            <div style="font-size: 13px; color: var(--primary); font-weight: 600; margin-top: 2px;"><?= e($emp['JobTitle']) ?></div>
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;"><?= e($emp['DeptName']) ?></div>

            <div style="margin-top: 16px;">
                <span class="badge badge-<?= strtolower($emp['Status']) ?>" style="padding: 6px 14px; font-size: 12px;">
                    <?= e($emp['Status']) ?> Employee
                </span>
            </div>

            <div style="border-top: 1px solid var(--border-color); margin-top: 24px; padding-top: 18px; text-align: left; font-size: 12.5px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="color: var(--text-muted);">Employee ID:</span>
                    <strong>#EMP-<?= str_pad((string)$emp['EmpID'], 4, '0', STR_PAD_LEFT) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="color: var(--text-muted);">Portal Username:</span>
                    <strong><?= e($emp['Username']) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="color: var(--text-muted);">Assigned Role:</span>
                    <strong><?= e($emp['Role']) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-muted);">Hire Date:</span>
                    <strong><?= format_date($emp['HireDate']) ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Details and Editable Contact Form -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">Employment &amp; Contact Details</div>
            <div class="card-subtitle">Read-only employment information &amp; editable contact number</div>
        </div>
        <div class="card-body">
            <form method="POST" action="profile.php">
                <?= csrf_field() ?>

                <div class="form-row">
                    <div class="form-group">
                        <label>Full Legal Name</label>
                        <input type="text" class="form-control" value="<?= e($emp['FullName']) ?>" readonly style="background-color: #f8fafc; cursor: not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Corporate Email</label>
                        <input type="text" class="form-control" value="<?= e($emp['Email']) ?>" readonly style="background-color: #f8fafc; cursor: not-allowed;">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Department</label>
                        <input type="text" class="form-control" value="<?= e($emp['DeptName']) ?>" readonly style="background-color: #f8fafc; cursor: not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Reporting Manager</label>
                        <input type="text" class="form-control" value="<?= e($emp['ManagerName'] ?: 'Executive Leadership') ?>" readonly style="background-color: #f8fafc; cursor: not-allowed;">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Base Monthly Compensation</label>
                        <input type="text" class="form-control" value="<?= format_currency($emp['BaseSalary']) ?>" readonly style="background-color: #f8fafc; cursor: not-allowed; font-weight: 700;">
                        <small style="color: var(--text-muted); font-size: 11px;">Salary adjustments are restricted to HR &amp; audited via SQL Trigger.</small>
                    </div>
                    <div class="form-group">
                        <label>Available Leave Balance</label>
                        <input type="text" class="form-control" value="<?= (int)$emp['LeaveBalance'] ?> Days" readonly style="background-color: #f8fafc; cursor: not-allowed; font-weight: 700;">
                        <small style="color: var(--text-muted); font-size: 11px;">Auto-deducted upon leave request approval.</small>
                    </div>
                </div>

                <div style="border-top: 1px dashed var(--border-color); margin: 20px 0 16px;"></div>

                <div class="form-group">
                    <label for="phone">Personal Phone / Mobile Contact (Editable)</label>
                    <input type="text" name="phone" id="phone" class="form-control" value="<?= e($emp['Phone']) ?>" placeholder="+1 (519) 555-0100">
                    <small style="color: var(--text-muted); font-size: 11px;">You may freely update your phone number for internal emergency communications.</small>
                </div>

                <div style="margin-top: 24px; text-align: right;">
                    <button type="submit" class="btn btn-primary">
                        Update Contact Information
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

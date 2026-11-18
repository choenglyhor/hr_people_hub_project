<?php
/**
 * Employee Management (Full CRUD)
 * Project: HR & Payroll Management Portal (PeopleHub)
 */

require_once __DIR__ . '/includes/auth_check.php';
requireRole(['Admin', 'HR']);

$pdo = Database::getConnection();
$pageTitle = 'Employee Directory & Management';
$departments = $pdo->query("SELECT DeptID, DeptName FROM Departments ORDER BY DeptName ASC")->fetchAll(PDO::FETCH_ASSOC);

// Handle POST Actions (Add, Edit, Toggle Status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    // 1. ADD NEW EMPLOYEE
    if ($action === 'create_employee') {
        $fullName = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $deptId = (int)($_POST['dept_id'] ?? 0);
        $jobTitle = trim($_POST['job_title'] ?? '');
        $hireDate = $_POST['hire_date'] ?? date('Y-m-d');
        $baseSalary = (float)($_POST['base_salary'] ?? 0);
        $leaveBalance = (int)($_POST['leave_balance'] ?? 18);
        $status = $_POST['status'] ?? 'Active';

        // Optional User Login Account Creation
        $createLogin = isset($_POST['create_login']);
        $username = trim($_POST['username'] ?? '');
        $userRole = $_POST['user_role'] ?? 'Employee';
        $userPassword = $_POST['user_password'] ?? '';

        if (empty($fullName) || empty($email) || empty($deptId) || empty($jobTitle) || $baseSalary < 0) {
            set_flash('danger', 'Please provide all required employee fields with valid values.');
        } else {
            try {
                // Check email uniqueness
                $chk = $pdo->prepare("SELECT COUNT(*) FROM Employees WHERE Email = ?");
                $chk->execute([$email]);
                if ($chk->fetchColumn() > 0) {
                    throw new Exception("An employee with email '{$email}' already exists.");
                }

                $pdo->beginTransaction();

                $sql = Database::isSqlServer()
                    ? "INSERT INTO dbo.Employees (FullName, Email, Phone, DeptID, JobTitle, HireDate, BaseSalary, LeaveBalance, Status, CreatedAt, UpdatedAt)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, GETDATE(), GETDATE());"
                    : "INSERT INTO Employees (FullName, Email, Phone, DeptID, JobTitle, HireDate, BaseSalary, LeaveBalance, Status, CreatedAt, UpdatedAt)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'));";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([$fullName, $email, $phone, $deptId, $jobTitle, $hireDate, $baseSalary, $leaveBalance, $status]);

                $newEmpId = Database::isSqlServer() 
                    ? (int)$pdo->query("SELECT SCOPE_IDENTITY()")->fetchColumn() 
                    : (int)$pdo->lastInsertId();

                // If user login creation requested
                if ($createLogin && !empty($username) && !empty($userPassword)) {
                    $uChk = $pdo->prepare("SELECT COUNT(*) FROM Users WHERE Username = ?");
                    $uChk->execute([$username]);
                    if ($uChk->fetchColumn() > 0) {
                        throw new Exception("The username '{$username}' is already taken.");
                    }

                    $pwHash = password_hash($userPassword, PASSWORD_BCRYPT);
                    $uSql = Database::isSqlServer()
                        ? "INSERT INTO dbo.Users (EmpID, Username, PasswordHash, Role, CreatedAt) VALUES (?, ?, ?, ?, GETDATE())"
                        : "INSERT INTO Users (EmpID, Username, PasswordHash, Role, CreatedAt) VALUES (?, ?, ?, ?, datetime('now'))";
                    $uStmt = $pdo->prepare($uSql);
                    $uStmt->execute([$newEmpId, $username, $pwHash, $userRole]);
                }

                $pdo->commit();
                set_flash('success', "Employee '{$fullName}' added successfully.");
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                set_flash('danger', 'Error adding employee: ' . $e->getMessage());
            }
        }
        header("Location: employees.php");
        exit;
    }

    // 2. EDIT EMPLOYEE
    if ($action === 'edit_employee') {
        $empId = (int)($_POST['emp_id'] ?? 0);
        $fullName = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $deptId = (int)($_POST['dept_id'] ?? 0);
        $jobTitle = trim($_POST['job_title'] ?? '');
        $baseSalary = (float)($_POST['base_salary'] ?? 0);
        $leaveBalance = (int)($_POST['leave_balance'] ?? 0);
        $status = $_POST['status'] ?? 'Active';

        if ($empId <= 0 || empty($fullName) || empty($email) || empty($deptId) || empty($jobTitle) || $baseSalary < 0) {
            set_flash('danger', 'Please provide valid values for all required employee fields.');
        } else {
            try {
                // Check email uniqueness excluding self
                $chk = $pdo->prepare("SELECT COUNT(*) FROM Employees WHERE Email = ? AND EmpID <> ?");
                $chk->execute([$email, $empId]);
                if ($chk->fetchColumn() > 0) {
                    throw new Exception("An employee with email '{$email}' already exists.");
                }

                $data = [
                    'FullName' => $fullName,
                    'Email' => $email,
                    'Phone' => $phone,
                    'DeptID' => $deptId,
                    'JobTitle' => $jobTitle,
                    'BaseSalary' => $baseSalary,
                    'LeaveBalance' => $leaveBalance,
                    'Status' => $status
                ];

                // PayrollService::updateEmployee handles MS SQL trigger session context and audit logs
                PayrollService::updateEmployee($pdo, $empId, $data, $_SESSION['username']);
                set_flash('success', "Employee record for '{$fullName}' updated successfully. (Salary audit checked)");
            } catch (Exception $e) {
                set_flash('danger', 'Error updating employee: ' . $e->getMessage());
            }
        }
        header("Location: employees.php");
        exit;
    }

    // 3. TOGGLE DEACTIVATE / SOFT DELETE
    if ($action === 'toggle_status') {
        $empId = (int)($_POST['emp_id'] ?? 0);
        $targetStatus = $_POST['target_status'] ?? 'Inactive';

        if ($empId > 0 && in_array($targetStatus, ['Active', 'Inactive', 'Terminated'])) {
            try {
                $upd = $pdo->prepare("UPDATE Employees SET Status = ? WHERE EmpID = ?");
                $upd->execute([$targetStatus, $empId]);
                set_flash('success', "Employee status updated to '{$targetStatus}'.");
            } catch (Exception $e) {
                set_flash('danger', 'Failed to update employee status: ' . $e->getMessage());
            }
        }
        header("Location: employees.php");
        exit;
    }
}

// Fetch all employees using the pre-joined view vw_EmployeeDirectory
$employees = $pdo->query("SELECT * FROM vw_EmployeeDirectory ORDER BY Status ASC, FullName ASC")->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>

<!-- Action Bar Header -->
<div class="page-action-header">
    <div class="page-title">
        <h2>Personnel Directory</h2>
        <p>Manage company employees, adjust compensations (audited via SQL Trigger), and administer staff status.</p>
    </div>
    <div>
        <button type="button" class="btn btn-primary" data-modal-target="addEmployeeModal">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            + Add New Employee
        </button>
    </div>
</div>

<!-- Search & Filtering Bar -->
<div class="filter-bar">
    <div class="filter-group" style="flex: 1; min-width: 240px;">
        <label for="empSearch">Search:</label>
        <input type="text" id="empSearch" class="form-control table-search-input" data-table="employeesTable" placeholder="Type name, email, or job title...">
    </div>

    <div class="filter-group">
        <label for="deptFilter">Department:</label>
        <select id="deptFilter" class="form-control table-select-filter" data-table="employeesTable" data-col-index="2" style="width: 200px;">
            <option value="">All Departments</option>
            <?php foreach ($departments as $dept): ?>
                <option value="<?= e($dept['DeptName']) ?>"><?= e($dept['DeptName']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filter-group">
        <label for="statusFilter">Status:</label>
        <select id="statusFilter" class="form-control table-select-filter" data-table="employeesTable" data-col-index="5" style="width: 140px;">
            <option value="">All Statuses</option>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
            <option value="Terminated">Terminated</option>
        </select>
    </div>
</div>

<!-- Employees Data Table -->
<div class="card">
    <div class="table-responsive">
        <table class="data-table" id="employeesTable">
            <thead>
                <tr>
                    <th>Emp ID</th>
                    <th>Employee Details</th>
                    <th>Department</th>
                    <th>Job Title</th>
                    <th>Base Salary</th>
                    <th>Status</th>
                    <th>Leave Balance</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($employees)): ?>
                    <tr><td colspan="8" class="data-table-empty">No employees found in directory.</td></tr>
                <?php else: ?>
                    <?php foreach ($employees as $emp): ?>
                        <tr>
                            <td><span style="font-family: monospace; font-weight: 700; color: #64748b;">#<?= str_pad((string)$emp['EmpID'], 4, '0', STR_PAD_LEFT) ?></span></td>
                            <td>
                                <strong style="font-size: 13.5px;"><?= e($emp['FullName']) ?></strong>
                                <div style="font-size: 11.5px; color: var(--text-muted);"><?= e($emp['Email']) ?></div>
                                <?php if (!empty($emp['Phone'])): ?>
                                    <div style="font-size: 11px; color: #94a3b8;"><?= e($emp['Phone']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= e($emp['DeptName']) ?>
                                <?php if (!empty($emp['ManagerName'])): ?>
                                    <div style="font-size: 11px; color: var(--text-muted);">Mgr: <?= e($emp['ManagerName']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= e($emp['JobTitle']) ?></td>
                            <td style="font-family: monospace; font-weight: 700; color: var(--text-primary);">
                                <?= format_currency($emp['BaseSalary']) ?>
                            </td>
                            <td>
                                <span class="badge badge-<?= strtolower($emp['Status']) ?>">
                                    <?= e($emp['Status']) ?>
                                </span>
                            </td>
                            <td>
                                <strong><?= (int)$emp['LeaveBalance'] ?></strong> days
                            </td>
                            <td style="text-align: right;">
                                <div class="action-btn-group" style="justify-content: flex-end;">
                                    <!-- Edit Button (Loads Modal) -->
                                    <button type="button" 
                                            class="btn btn-sm btn-secondary"
                                            onclick='populateEditEmployeeModal(<?= json_encode($emp, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                            title="Edit Employee">
                                        Edit
                                    </button>

                                    <!-- Status Toggle Button -->
                                    <form method="POST" action="employees.php" style="display: inline;" onsubmit="return confirmAction('Change status for <?= e($emp['FullName']) ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="emp_id" value="<?= $emp['EmpID'] ?>">
                                        <?php if ($emp['Status'] === 'Active'): ?>
                                            <input type="hidden" name="target_status" value="Inactive">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Deactivate Employee">Deactivate</button>
                                        <?php else: ?>
                                            <input type="hidden" name="target_status" value="Active">
                                            <button type="submit" class="btn btn-sm btn-success" title="Activate Employee">Activate</button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ======================================================================== -->
<!-- MODAL: ADD NEW EMPLOYEE                                                  -->
<!-- ======================================================================== -->
<div class="modal-overlay" id="addEmployeeModal">
    <div class="modal-content modal-content-lg">
        <div class="modal-header">
            <h3>Add New Employee</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="employees.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_employee">

            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_fullname">Full Name *</label>
                        <input type="text" name="fullname" id="add_fullname" class="form-control" placeholder="e.g. Alexander Hamilton" required>
                    </div>
                    <div class="form-group">
                        <label for="add_email">Company Email *</label>
                        <input type="email" name="email" id="add_email" class="form-control" placeholder="alex@peoplehub.internal" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_phone">Phone Number</label>
                        <input type="text" name="phone" id="add_phone" class="form-control" placeholder="+1 (519) 555-0199">
                    </div>
                    <div class="form-group">
                        <label for="add_dept_id">Department *</label>
                        <select name="dept_id" id="add_dept_id" class="form-control" required>
                            <option value="">Select Department...</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= $dept['DeptID'] ?>"><?= e($dept['DeptName']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_job_title">Job Title *</label>
                        <input type="text" name="job_title" id="add_job_title" class="form-control" placeholder="e.g. Senior Software Architect" required>
                    </div>
                    <div class="form-group">
                        <label for="add_hire_date">Hire Date *</label>
                        <input type="date" name="hire_date" id="add_hire_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_base_salary">Base Monthly Salary ($) *</label>
                        <input type="number" step="0.01" min="0" name="base_salary" id="add_base_salary" class="form-control" placeholder="7500.00" required>
                    </div>
                    <div class="form-group">
                        <label for="add_leave_balance">Initial Leave Balance (Days) *</label>
                        <input type="number" min="0" max="60" name="leave_balance" id="add_leave_balance" class="form-control" value="18" required>
                    </div>
                    <div class="form-group">
                        <label for="add_status">Status *</label>
                        <select name="status" id="add_status" class="form-control" required>
                            <option value="Active" selected>Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="On Leave">On Leave</option>
                        </select>
                    </div>
                </div>

                <!-- Optional Portal Login Credentials -->
                <div style="background: #f8fafc; border: 1px dashed var(--border-color); border-radius: 6px; padding: 14px; margin-top: 14px;">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                        <input type="checkbox" id="create_login" name="create_login" value="1" onchange="document.getElementById('loginCredentialsRow').style.display = this.checked ? 'grid' : 'none';">
                        <label for="create_login" style="margin: 0; font-weight: 700; cursor: pointer; color: var(--text-primary);">
                            Generate Portal Login Account for this Employee
                        </label>
                    </div>

                    <div id="loginCredentialsRow" class="form-row" style="display: none;">
                        <div class="form-group">
                            <label for="add_username">Username</label>
                            <input type="text" name="username" id="add_username" class="form-control" placeholder="e.g. alex_h">
                        </div>
                        <div class="form-group">
                            <label for="add_user_role">Portal Role</label>
                            <select name="user_role" id="add_user_role" class="form-control">
                                <option value="Employee" selected>Employee (Self-Service)</option>
                                <option value="HR">HR Specialist</option>
                                <option value="Admin">System Administrator</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="add_user_password">Temporary Password</label>
                            <input type="password" name="user_password" id="add_user_password" class="form-control" placeholder="Min 6 characters">
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Create Employee</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================================== -->
<!-- MODAL: EDIT EMPLOYEE (Triggers SQL Server Salary Audit if altered)       -->
<!-- ======================================================================== -->
<div class="modal-overlay" id="editEmployeeModal">
    <div class="modal-content modal-content-lg">
        <div class="modal-header">
            <h3>Edit Employee Record</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="employees.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit_employee">
            <input type="hidden" name="emp_id" id="edit_emp_id">

            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_fullname">Full Name *</label>
                        <input type="text" name="fullname" id="edit_fullname" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_email">Email Address *</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_phone">Phone Number</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_dept_id">Department *</label>
                        <select name="dept_id" id="edit_dept_id" class="form-control" required>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= $dept['DeptID'] ?>"><?= e($dept['DeptName']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_job_title">Job Title *</label>
                        <input type="text" name="job_title" id="edit_job_title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_status">Status *</label>
                        <select name="status" id="edit_status" class="form-control" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="On Leave">On Leave</option>
                            <option value="Terminated">Terminated</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_base_salary">Base Monthly Salary ($) *</label>
                        <input type="number" step="0.01" min="0" name="base_salary" id="edit_base_salary" class="form-control" required>
                        <small style="color: var(--primary); font-size: 11px;">
                            💡 Note: Modifying salary fires the SQL Server trigger <code>trg_AuditSalaryChange</code> automatically.
                        </small>
                    </div>
                    <div class="form-group">
                        <label for="edit_leave_balance">Leave Balance (Days) *</label>
                        <input type="number" min="0" max="60" name="leave_balance" id="edit_leave_balance" class="form-control" required>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

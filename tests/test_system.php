<?php
/**
 * Automated System & Database Verification Test Suite
 * Project: HR & Payroll Management Portal (PeopleHub)
 * Western University - Year 3 CS - Advanced SQL Server Assignment
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

echo "====================================================================\n";
echo "PEOPLEHUB HR & PAYROLL - AUTOMATED VERIFICATION SUITE\n";
echo "====================================================================\n\n";

$pdo = Database::getConnection();
echo "[PASS] Database Driver Active: " . Database::getActiveDriver() . "\n";
echo "[INFO] Connection message: " . Database::getConnectionMessage() . "\n\n";

$passCount = 0;
$failCount = 0;

function assertTest(string $description, bool $condition): void {
    global $passCount, $failCount;
    if ($condition) {
        echo "[PASS] " . $description . "\n";
        $passCount++;
    } else {
        echo "[FAIL] " . $description . "\n";
        $failCount++;
    }
}

// ---------------------------------------------------------------------------
// 1. Core Tables & Seed Count Assertions
// ---------------------------------------------------------------------------
echo "--- 1. Database Schema & Seed Verification ---\n";
$deptCount = (int)$pdo->query("SELECT COUNT(*) FROM Departments")->fetchColumn();
assertTest("Departments table populated (Count >= 6): found $deptCount", $deptCount >= 6);

$empCount = (int)$pdo->query("SELECT COUNT(*) FROM Employees")->fetchColumn();
assertTest("Employees table populated (Count >= 12): found $empCount", $empCount >= 12);

$userCount = (int)$pdo->query("SELECT COUNT(*) FROM Users")->fetchColumn();
assertTest("Users table populated (Count >= 8): found $userCount", $userCount >= 8);

$attCount = (int)$pdo->query("SELECT COUNT(*) FROM Attendance")->fetchColumn();
assertTest("Attendance records seeded (Count >= 20): found $attCount", $attCount >= 20);

$leaveCount = (int)$pdo->query("SELECT COUNT(*) FROM LeaveRequests")->fetchColumn();
assertTest("LeaveRequests seeded (Count >= 5): found $leaveCount", $leaveCount >= 5);

$payrollCount = (int)$pdo->query("SELECT COUNT(*) FROM Payroll")->fetchColumn();
assertTest("Payroll records seeded: found $payrollCount", $payrollCount >= 10);

$auditCount = (int)$pdo->query("SELECT COUNT(*) FROM AuditLogs")->fetchColumn();
assertTest("Initial AuditLogs seeded: found $auditCount", $auditCount >= 5);

// ---------------------------------------------------------------------------
// 2. User Authentication & Bcrypt Verification
// ---------------------------------------------------------------------------
echo "\n--- 2. Authentication & Bcrypt Verification ---\n";
$usersToTest = ['admin', 'hr_manager', 'john_dev', 'sarah_eng'];
foreach ($usersToTest as $u) {
    $stmt = $pdo->prepare("SELECT PasswordHash, Role FROM Users WHERE Username = ?");
    $stmt->execute([$u]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $verified = $row && password_verify('Password123!', $row['PasswordHash']);
    assertTest("User '$u' (Role: {$row['Role']}) password verification with 'Password123!'", $verified);
}

// ---------------------------------------------------------------------------
// 3. Database Views Verification (vw_EmployeeDirectory & vw_PayslipSummary)
// ---------------------------------------------------------------------------
echo "\n--- 3. Database Views Verification ---\n";
$viewEmp = $pdo->query("SELECT * FROM vw_EmployeeDirectory LIMIT 1")->fetch(PDO::FETCH_ASSOC);
assertTest("vw_EmployeeDirectory returns joined columns (DeptName, ManagerName, YearsOfService)", 
    isset($viewEmp['DeptName']) && array_key_exists('ManagerName', $viewEmp) && isset($viewEmp['YearsOfService']));

$viewPay = $pdo->query("SELECT * FROM vw_PayslipSummary LIMIT 1")->fetch(PDO::FETCH_ASSOC);
assertTest("vw_PayslipSummary returns calculated columns (GrossPay, MonthName, NetPay)", 
    isset($viewPay['GrossPay']) && isset($viewPay['MonthName']) && isset($viewPay['NetPay']));

// ---------------------------------------------------------------------------
// 4. Trigger 1 Verification: trg_AuditSalaryChange
// ---------------------------------------------------------------------------
echo "\n--- 4. Trigger Verification: trg_AuditSalaryChange ---\n";
// Update salary for employee 8 (Lucas Martinez)
$emp8 = $pdo->query("SELECT BaseSalary, FullName FROM Employees WHERE EmpID = 8")->fetch(PDO::FETCH_ASSOC);
$oldSal = (float)$emp8['BaseSalary'];
$newSal = $oldSal + 500.00;

$data = [
    'FullName' => $emp8['FullName'],
    'Email' => 'lucas.martinez@peoplehub.internal',
    'Phone' => '+1 (519) 555-0108',
    'DeptID' => 3,
    'JobTitle' => 'Full-Stack Developer',
    'BaseSalary' => $newSal,
    'LeaveBalance' => 17,
    'Status' => 'Active'
];

PayrollService::updateEmployee($pdo, 8, $data, 'test_auditor');

// Verify updated salary and audit log insertion
$updatedSal = (float)$pdo->query("SELECT BaseSalary FROM Employees WHERE EmpID = 8")->fetchColumn();
assertTest("Employee salary updated from $oldSal to $newSal", abs($updatedSal - $newSal) < 0.01);

$auditLog = $pdo->query("
    SELECT * FROM AuditLogs 
    WHERE TableName = 'Employees' AND RecordID = 8 AND Action = 'UPDATE_SALARY'
    ORDER BY LogID DESC LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

assertTest("AuditLogs contains entry for Employee #8 UPDATE_SALARY", $auditLog !== false);
assertTest("AuditLogs records correct previous value ($oldSal)", strpos($auditLog['OldValue'], number_format($oldSal, 2)) !== false);
assertTest("AuditLogs records correct new value ($newSal)", strpos($auditLog['NewValue'], number_format($newSal, 2)) !== false);

// ---------------------------------------------------------------------------
// 5. Trigger 2 Verification: trg_DeductLeaveOnApproval
// ---------------------------------------------------------------------------
echo "\n--- 5. Trigger Verification: trg_DeductLeaveOnApproval ---\n";
// Create a new pending leave request for employee 4 (Johnathan Doe)
$emp4BalBefore = (int)$pdo->query("SELECT LeaveBalance FROM Employees WHERE EmpID = 4")->fetchColumn();

$pdo->exec("
    INSERT INTO LeaveRequests (EmpID, LeaveType, StartDate, EndDate, DaysCount, Reason, Status, CreatedAt)
    VALUES (4, 'Annual', '2026-12-01', '2026-12-03', 3, 'Winter vacation test', 'Pending', datetime('now'))
");
$newLeaveId = (int)$pdo->lastInsertId();

// Approve the request
PayrollService::approveLeave($pdo, $newLeaveId, 2, 'hr_manager');

$emp4BalAfter = (int)$pdo->query("SELECT LeaveBalance FROM Employees WHERE EmpID = 4")->fetchColumn();
assertTest("Employee #4 leave balance deducted by 3 days (Before: $emp4BalBefore, After: $emp4BalAfter)", 
    $emp4BalAfter === ($emp4BalBefore - 3));

$leaveStatus = $pdo->query("SELECT Status FROM LeaveRequests WHERE LeaveID = $newLeaveId")->fetchColumn();
assertTest("LeaveRequest #$newLeaveId status updated to 'Approved'", $leaveStatus === 'Approved');

// ---------------------------------------------------------------------------
// 6. Stored Procedure Verification: sp_GenerateMonthlyPayroll
// ---------------------------------------------------------------------------
echo "\n--- 6. Stored Procedure Verification: sp_GenerateMonthlyPayroll ---\n";
// Run payroll for month 11, year 2026
$summary = PayrollService::runMonthlyPayroll($pdo, 11, 2026, 2, 'hr_manager');
assertTest("Payroll run for 11/2026 processed employees (Count >= 10): found " . $summary['TotalEmployeesProcessed'], 
    $summary['TotalEmployeesProcessed'] >= 10);
assertTest("Total Net Pay calculated > 0: " . format_currency($summary['TotalNetPay']), $summary['TotalNetPay'] > 0);

// Verify employee #4 payroll breakdown
$p4 = $pdo->query("SELECT * FROM Payroll WHERE EmpID = 4 AND PayMonth = 11 AND PayYear = 2026")->fetch(PDO::FETCH_ASSOC);
assertTest("Payroll record generated for Emp #4", $p4 !== false);
assertTest("Emp #4 OvertimePay > 0 due to attendance OT: " . format_currency($p4['OvertimePay']), (float)$p4['OvertimePay'] > 0);
assertTest("Emp #4 NetPay == Base + Allowances + OT - Deductions", 
    abs((float)$p4['NetPay'] - ((float)$p4['BaseSalary'] + (float)$p4['Allowances'] + (float)$p4['OvertimePay'] - (float)$p4['Deductions'])) < 0.02);

// Check AuditLog for Payroll Run
$payAudit = $pdo->query("SELECT * FROM AuditLogs WHERE TableName = 'Payroll' AND Action = 'RUN_PAYROLL' ORDER BY LogID DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
assertTest("AuditLogs contains RUN_PAYROLL entry for period 11/2026", $payAudit !== false);

// ---------------------------------------------------------------------------
// Summary
// ---------------------------------------------------------------------------
echo "\n====================================================================\n";
echo "TEST RESULTS: Total Passed: $passCount | Total Failed: $failCount\n";
echo "====================================================================\n";

if ($failCount === 0) {
    echo "🎉 ALL SYSTEM, DATABASE & BUSINESS LOGIC TESTS PASSED PERFECTLY!\n";
} else {
    echo "⚠️ SOME TESTS FAILED. PLEASE REVIEW LOGS ABOVE.\n";
}

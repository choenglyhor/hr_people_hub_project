/*
  PeopleHub SQL Server integration checks.
  Prerequisites: run schema.sql and seed.sql, then execute this script against HR_PeopleHub.
  It creates uniquely named test employees, runs an October 2026 draft, and soft-deletes
  its fixtures at the end. Audit rows from the checks are intentionally retained.
*/
USE HR_PeopleHub;
GO
SET NOCOUNT ON;

DECLARE @AdminUser int = (SELECT TOP (1) UserID FROM dbo.Users WHERE Role = N'Admin' AND IsActive = 1 AND DeletedAt IS NULL ORDER BY UserID);
IF @AdminUser IS NULL THROW 52000, 'Run seed.sql first; an active Admin account is required.', 1;

DECLARE @Suffix varchar(32) = REPLACE(CONVERT(varchar(36), NEWID()), '-', '');
DECLARE @Email1 nvarchar(254) = CONCAT(N'sqltest.', @Suffix, N'@peoplehub.test');
DECLARE @Email2 nvarchar(254) = CONCAT(N'lowpay.', @Suffix, N'@peoplehub.test');
DECLARE @DeptID int = (SELECT TOP (1) DeptID FROM dbo.Departments ORDER BY DeptID);
DECLARE @AnnualType int = (SELECT LeaveTypeID FROM dbo.LeaveTypes WHERE Code = N'ANNUAL');
DECLARE @UnpaidType int = (SELECT LeaveTypeID FROM dbo.LeaveTypes WHERE Code = N'UNPAID');
IF @DeptID IS NULL OR @AnnualType IS NULL OR @UnpaidType IS NULL THROW 52001, 'Departments and leave types must be seeded.', 1;

DECLARE @TestEmp int, @LowEmp int, @CrossMonthLeave bigint, @OverlapLeave bigint, @OverBalanceLeave bigint, @CancelLeave bigint, @RunID bigint;
INSERT dbo.Employees(FullName, Email, DeptID, JobTitle, HireDate, BaseSalary, LeaveBalance, Status)
VALUES (N'SQL test payroll employee', @Email1, @DeptID, N'Test Analyst', '2026-10-15', 3100, 1, N'Active');
SET @TestEmp = SCOPE_IDENTITY();
INSERT dbo.Employees(FullName, Email, DeptID, JobTitle, HireDate, BaseSalary, LeaveBalance, Status)
VALUES (N'SQL test low-pay employee', @Email2, @DeptID, N'Test Associate', '2026-10-01', 1, 18, N'Active');
SET @LowEmp = SCOPE_IDENTITY();
PRINT N'Fixture employees created.';

/* 1. Mid-month hire is prorated using working days, not calendar days. */
DECLARE @OctoberWorkingDays int = dbo.fn_WorkingDays('2026-10-01', '2026-10-31');
DECLARE @HireWorkingDays int = dbo.fn_WorkingDays('2026-10-15', '2026-10-31');
IF @OctoberWorkingDays <> 21 OR @HireWorkingDays <> 12
    THROW 52002, 'Unexpected October working-day fixture; check holidays and DATEFIRST independence.', 1;
PRINT N'PASS: October mid-month hire workday fixture = 12 of 21 working days.';

/* 2. Working days across months exclude weekends and the seeded Oct 12 holiday. */
DECLARE @CrossMonthDays int = dbo.fn_WorkingDays('2026-10-30', '2026-11-12');
IF @CrossMonthDays <> 9 THROW 52003, 'Cross-month working days did not exclude weekends and the holiday.', 1;
INSERT dbo.LeaveRequests(EmpID, LeaveTypeID, StartDate, EndDate, DaysCount, Reason, Status)
VALUES (@TestEmp, @AnnualType, '2026-10-30', '2026-11-12', @CrossMonthDays, N'SQL integration fixture', N'Pending');
SET @CrossMonthLeave = SCOPE_IDENTITY();
IF (SELECT DaysCount FROM dbo.LeaveRequests WHERE LeaveID = @CrossMonthLeave) <> 9
    THROW 52004, 'Cross-month leave stored an incorrect working-day count.', 1;
PRINT N'PASS: cross-month leave is stored as 9 working days.';

/* 3. Leave balance trigger rejects an approval above the available balance. */
INSERT dbo.LeaveRequests(EmpID, LeaveTypeID, StartDate, EndDate, DaysCount, Reason, Status)
VALUES (@TestEmp, @AnnualType, '2026-12-07', '2026-12-08', 2, N'Over-balance SQL test', N'Pending');
SET @OverBalanceLeave = SCOPE_IDENTITY();
BEGIN TRY
    BEGIN TRANSACTION;
    UPDATE dbo.LeaveRequests SET Status = N'Approved' WHERE LeaveID = @OverBalanceLeave;
    COMMIT TRANSACTION;
    THROW 52005, 'Over-balance leave approval was unexpectedly allowed.', 1;
END TRY
BEGIN CATCH
    IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;
    IF ERROR_NUMBER() = 51002
        PRINT N'PASS: approval exceeding leave balance is rejected.';
    ELSE
        THROW;
END CATCH;
IF (SELECT LeaveBalance FROM dbo.Employees WHERE EmpID = @TestEmp) <> 1
    THROW 52006, 'Failed leave approval changed the employee balance.', 1;

/* Cancellation after approval restores the exact amount previously deducted. */
INSERT dbo.LeaveRequests(EmpID, LeaveTypeID, StartDate, EndDate, DaysCount, Reason, Status)
VALUES (@TestEmp, @AnnualType, '2026-12-09', '2026-12-09', 1, N'Cancel-and-restore SQL test', N'Pending');
SET @CancelLeave = SCOPE_IDENTITY();
UPDATE dbo.LeaveRequests SET Status = N'Approved', ReviewedBy = @AdminUser, ReviewedAt = SYSUTCDATETIME() WHERE LeaveID = @CancelLeave;
IF (SELECT LeaveBalance FROM dbo.Employees WHERE EmpID = @TestEmp) <> 0
    THROW 52007, 'Approval did not deduct one leave day.', 1;
UPDATE dbo.LeaveRequests SET Status = N'Cancelled', UpdatedAt = SYSUTCDATETIME() WHERE LeaveID = @CancelLeave;
IF (SELECT LeaveBalance FROM dbo.Employees WHERE EmpID = @TestEmp) <> 1
    THROW 52008, 'Cancellation did not restore the leave balance.', 1;
PRINT N'PASS: cancelled approved leave restores the employee balance.';

/* 4. Overlapping pending/approved requests are rejected by the trigger. */
BEGIN TRY
    BEGIN TRANSACTION;
    INSERT dbo.LeaveRequests(EmpID, LeaveTypeID, StartDate, EndDate, DaysCount, Reason, Status)
    VALUES (@TestEmp, @AnnualType, '2026-11-02', '2026-11-03', 2, N'Overlap SQL test', N'Pending');
    COMMIT TRANSACTION;
    THROW 52009, 'Overlapping leave request was unexpectedly accepted.', 1;
END TRY
BEGIN CATCH
    IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;
    IF ERROR_NUMBER() = 51001
        PRINT N'PASS: overlapping leave request is rejected.';
    ELSE
        THROW;
END CATCH;

/* 5. Salary history and audit trigger preserve the rate applicable to an old month. */
EXEC sys.sp_set_session_context @key = N'SalaryEffectiveDate', @value = '2026-11-01';
UPDATE dbo.Employees SET BaseSalary = 3300, UpdatedAt = SYSUTCDATETIME() WHERE EmpID = @TestEmp;
EXEC sys.sp_set_session_context @key = N'SalaryEffectiveDate', @value = NULL;
IF dbo.fn_GetSalaryOn(@TestEmp, '2026-10-31') <> 3100 OR dbo.fn_GetSalaryOn(@TestEmp, '2026-11-01') <> 3300
    THROW 52010, 'Salary history returned an incorrect effective salary.', 1;
IF NOT EXISTS (SELECT 1 FROM dbo.AuditLogs WHERE TableName = N'Employees' AND RecordID = CONVERT(nvarchar(80), @TestEmp) AND Action = N'UPDATE_SALARY')
    THROW 52011, 'Salary update was not audited.', 1;
PRINT N'PASS: salary update is audited and historical salary dates are preserved.';

/* Seed one approved and one unapproved overtime entry. Only approved time is payable. */
INSERT dbo.Attendance(EmpID, WorkDate, CheckIn, CheckOut, OvertimeHours, OvertimeApproved)
VALUES (@TestEmp, '2026-10-16', '09:00', '19:00', 2, 1),
       (@TestEmp, '2026-10-19', '09:00', '20:00', 3, 0);

/* Low salary plus full-month unpaid leave and unexcused absence exercises the zero floor. */
INSERT dbo.LeaveRequests(EmpID, LeaveTypeID, StartDate, EndDate, DaysCount, Reason, Status)
VALUES (@LowEmp, @UnpaidType, '2026-10-01', '2026-10-31', @OctoberWorkingDays, N'Net floor SQL test', N'Pending');
DECLARE @LowLeave bigint = SCOPE_IDENTITY();
UPDATE dbo.LeaveRequests SET Status = N'Approved', ReviewedBy = @AdminUser, ReviewedAt = SYSUTCDATETIME() WHERE LeaveID = @LowLeave;
DECLARE @Date date = '2026-10-01';
WHILE @Date <= '2026-10-31'
BEGIN
    IF dbo.fn_WorkingDays(@Date, @Date) = 1
        INSERT dbo.Attendance(EmpID, WorkDate, IsUnexcusedAbsence) VALUES (@LowEmp, @Date, 1);
    SET @Date = DATEADD(day, 1, @Date);
END;

/* Create a run; this uses SalaryHistory, approved overtime, progressive tax, and both deductions. */
EXEC dbo.sp_GenerateMonthlyPayroll @PayMonth = 10, @PayYear = 2026, @GeneratedBy = @AdminUser;
SET @RunID = (SELECT RunID FROM dbo.PayrollRuns WHERE PayYear = 2026 AND PayMonth = 10);
IF @RunID IS NULL THROW 52012, 'Payroll procedure did not create an October run.', 1;

DECLARE @ExpectedBase decimal(12,2) = ROUND(3100.00 * @HireWorkingDays / @OctoberWorkingDays, 2);
DECLARE @ExpectedOT decimal(12,2) = ROUND(2 * (3100.00 / 160.00) * 1.5, 2);
DECLARE @ActualBase decimal(12,2), @ActualOT decimal(12,2), @LowNet decimal(12,2);
SELECT @ActualBase = BaseSalary, @ActualOT = OvertimePay FROM dbo.Payroll WHERE RunID = @RunID AND EmpID = @TestEmp;
SELECT @LowNet = NetPay FROM dbo.Payroll WHERE RunID = @RunID AND EmpID = @LowEmp;
IF @ActualBase <> @ExpectedBase THROW 52013, 'Mid-month hire was not prorated using the old salary.', 1;
IF @ActualOT <> @ExpectedOT THROW 52014, 'Unapproved overtime was included or approved overtime was miscalculated.', 1;
IF @LowNet <> 0 THROW 52015, 'Payroll net pay was not floored at zero.', 1;
IF EXISTS (SELECT 1 FROM dbo.Payroll WHERE RunID = @RunID AND NetPay < 0)
    THROW 52016, 'A payroll net pay value is negative.', 1;
PRINT N'PASS: mid-month proration, old salary rate, approved overtime, and non-negative net pay.';

DECLARE @SummaryNet decimal(18,2), @PayslipNet decimal(18,2);
SELECT @SummaryNet = TotalNetPay FROM dbo.vw_PayrollRunSummary WHERE RunID = @RunID;
SELECT @PayslipNet = SUM(NetPay) FROM dbo.Payroll WHERE RunID = @RunID AND DeletedAt IS NULL;
IF @SummaryNet <> @PayslipNet THROW 52017, 'Payroll run totals do not equal the sum of payslips.', 1;
PRINT N'PASS: run totals equal the sum of all payslips.';

/* 6. Locked payroll rejects row edits and a second generation attempt. */
EXEC dbo.sp_LockPayroll @PayMonth = 10, @PayYear = 2026, @LockedBy = @AdminUser, @Reason = N'SQL integration lock test';
BEGIN TRY
    BEGIN TRANSACTION;
    UPDATE dbo.Payroll SET NetPay = NetPay + 1 WHERE RunID = @RunID AND EmpID = @TestEmp;
    COMMIT TRANSACTION;
    THROW 52018, 'An edit to locked payroll was unexpectedly accepted.', 1;
END TRY
BEGIN CATCH
    IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;
    IF ERROR_NUMBER() = 51004
        PRINT N'PASS: locked payroll rows cannot be edited.';
    ELSE
        THROW;
END CATCH;

BEGIN TRY
    EXEC dbo.sp_GenerateMonthlyPayroll @PayMonth = 10, @PayYear = 2026, @GeneratedBy = @AdminUser;
    THROW 52019, 'Locked payroll was unexpectedly regenerated.', 1;
END TRY
BEGIN CATCH
    IF ERROR_NUMBER() = 51012
        PRINT N'PASS: locked payroll cannot be rerun.';
    ELSE
        THROW;
END CATCH;

/* Leave a clean database while retaining the audit evidence. */
EXEC dbo.sp_UnlockPayroll @PayMonth = 10, @PayYear = 2026, @UnlockedBy = @AdminUser, @Reason = N'SQL integration cleanup';
UPDATE dbo.Payroll SET DeletedAt = SYSUTCDATETIME() WHERE RunID = @RunID;
UPDATE dbo.PayrollRuns SET DeletedAt = SYSUTCDATETIME(), UpdatedAt = SYSUTCDATETIME() WHERE RunID = @RunID;
UPDATE dbo.Attendance SET DeletedAt = SYSUTCDATETIME(), UpdatedAt = SYSUTCDATETIME() WHERE EmpID IN (@TestEmp, @LowEmp);
UPDATE dbo.LeaveRequests SET DeletedAt = SYSUTCDATETIME(), UpdatedAt = SYSUTCDATETIME() WHERE EmpID IN (@TestEmp, @LowEmp);
UPDATE dbo.Employees SET DeletedAt = SYSUTCDATETIME(), Status = N'Inactive', UpdatedAt = SYSUTCDATETIME() WHERE EmpID IN (@TestEmp, @LowEmp);
PRINT N'All SQL business-logic checks passed; fixture records were soft-deleted.';
GO

/*
  API authorization checks are executable Laravel feature checks in
  backend/tests/Feature/ApiAuthorizationTest.php (run with php artisan test from backend/).
  The HTTP matrix below records the expected outcomes for manual review as well:

  1. Sign in as staff1/password, use the returned Bearer token, then request
     GET /api/employees/{staff2-EmpID}. Expected: 403; GET /api/employees/{staff1-EmpID}
     succeeds and returns only staff1's record/salary.
  2. Sign in as manager1/password and POST /api/leaves/{leave-for-staff4}/approve.
     Expected: 403 because staff4 reports to manager2. Approving a direct report's
     pending request is allowed; self-approval is always 403.
  3. Sign in as hr/password and POST /api/payroll/2026/10/lock.
     Expected: 403. HR can POST /api/payroll/generate; only Admin can lock/unlock.
  4. Repeat any protected request without a token: expected 401. Invalid payloads and
     SQL rule violations return 422. These checks are enforced by Laravel policies and
     role middleware; they are intentionally separate from SQL-only database tests.
*/

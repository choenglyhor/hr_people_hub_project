/*
  PeopleHub SQL Server schema and business logic.
  Run against an empty database with a SQL Server account allowed to create a database.
  Laravel does not own this schema; install it with sqlcmd or SQL Server Management Studio.
*/
SET ANSI_NULLS ON;
GO
SET QUOTED_IDENTIFIER ON;
GO

IF DB_ID(N'HR_PeopleHub') IS NULL
    CREATE DATABASE HR_PeopleHub;
GO
USE HR_PeopleHub;
GO

CREATE TABLE dbo.Departments (
    DeptID int IDENTITY(1,1) NOT NULL CONSTRAINT PK_Departments PRIMARY KEY,
    DeptName nvarchar(100) NOT NULL CONSTRAINT UQ_Departments_DeptName UNIQUE,
    Description nvarchar(300) NULL,
    CreatedAt datetime2(0) NOT NULL CONSTRAINT DF_Departments_CreatedAt DEFAULT SYSUTCDATETIME()
);
GO

CREATE TABLE dbo.Employees (
    EmpID int IDENTITY(1,1) NOT NULL CONSTRAINT PK_Employees PRIMARY KEY,
    FullName nvarchar(120) NOT NULL,
    Email nvarchar(254) NOT NULL CONSTRAINT UQ_Employees_Email UNIQUE,
    Phone nvarchar(30) NULL,
    DeptID int NOT NULL,
    ManagerEmpID int NULL,
    JobTitle nvarchar(100) NOT NULL,
    HireDate date NOT NULL,
    EndDate date NULL,
    BaseSalary decimal(12,2) NOT NULL,
    LeaveBalance decimal(6,2) NOT NULL CONSTRAINT DF_Employees_LeaveBalance DEFAULT 18,
    Status nvarchar(20) NOT NULL CONSTRAINT DF_Employees_Status DEFAULT N'Active',
    CreatedAt datetime2(0) NOT NULL CONSTRAINT DF_Employees_CreatedAt DEFAULT SYSUTCDATETIME(),
    UpdatedAt datetime2(0) NOT NULL CONSTRAINT DF_Employees_UpdatedAt DEFAULT SYSUTCDATETIME(),
    DeletedAt datetime2(0) NULL,
    CONSTRAINT FK_Employees_Department FOREIGN KEY (DeptID) REFERENCES dbo.Departments(DeptID),
    CONSTRAINT FK_Employees_Manager FOREIGN KEY (ManagerEmpID) REFERENCES dbo.Employees(EmpID),
    CONSTRAINT CK_Employees_Salary CHECK (BaseSalary >= 0),
    CONSTRAINT CK_Employees_LeaveBalance CHECK (LeaveBalance >= 0),
    CONSTRAINT CK_Employees_Status CHECK (Status IN (N'Active', N'Inactive', N'Terminated')),
    CONSTRAINT CK_Employees_EmploymentDates CHECK (EndDate IS NULL OR EndDate >= HireDate),
    CONSTRAINT CK_Employees_ManagerNotSelf CHECK (ManagerEmpID IS NULL OR ManagerEmpID <> EmpID)
);
GO

CREATE TABLE dbo.Users (
    UserID int IDENTITY(1,1) NOT NULL CONSTRAINT PK_Users PRIMARY KEY,
    EmpID int NULL,
    Username nvarchar(60) NOT NULL CONSTRAINT UQ_Users_Username UNIQUE,
    Email nvarchar(254) NOT NULL CONSTRAINT UQ_Users_Email UNIQUE,
    PasswordHash nvarchar(255) NOT NULL,
    Role nvarchar(20) NOT NULL,
    IsActive bit NOT NULL CONSTRAINT DF_Users_IsActive DEFAULT 1,
    MustChangePassword bit NOT NULL CONSTRAINT DF_Users_MustChangePassword DEFAULT 1,
    FailedLoginAttempts smallint NOT NULL CONSTRAINT DF_Users_FailedLoginAttempts DEFAULT 0,
    LockoutUntil datetime2(0) NULL,
    LastLogin datetime2(0) NULL,
    CreatedAt datetime2(0) NOT NULL CONSTRAINT DF_Users_CreatedAt DEFAULT SYSUTCDATETIME(),
    UpdatedAt datetime2(0) NOT NULL CONSTRAINT DF_Users_UpdatedAt DEFAULT SYSUTCDATETIME(),
    DeletedAt datetime2(0) NULL,
    CONSTRAINT FK_Users_Employee FOREIGN KEY (EmpID) REFERENCES dbo.Employees(EmpID),
    CONSTRAINT CK_Users_Role CHECK (Role IN (N'Admin', N'HR', N'Manager', N'Staff')),
    CONSTRAINT CK_Users_FailedAttempts CHECK (FailedLoginAttempts >= 0)
);
GO

CREATE TABLE dbo.SalaryHistory (
    SalaryHistoryID bigint IDENTITY(1,1) NOT NULL CONSTRAINT PK_SalaryHistory PRIMARY KEY,
    EmpID int NOT NULL,
    Salary decimal(12,2) NOT NULL,
    EffectiveFrom date NOT NULL,
    EffectiveTo date NULL,
    ChangedByUserID int NULL,
    ChangedAt datetime2(0) NOT NULL CONSTRAINT DF_SalaryHistory_ChangedAt DEFAULT SYSUTCDATETIME(),
    CONSTRAINT FK_SalaryHistory_Employee FOREIGN KEY (EmpID) REFERENCES dbo.Employees(EmpID),
    CONSTRAINT FK_SalaryHistory_User FOREIGN KEY (ChangedByUserID) REFERENCES dbo.Users(UserID),
    CONSTRAINT UQ_SalaryHistory_Employee_EffectiveFrom UNIQUE (EmpID, EffectiveFrom),
    CONSTRAINT CK_SalaryHistory_Salary CHECK (Salary >= 0),
    CONSTRAINT CK_SalaryHistory_Dates CHECK (EffectiveTo IS NULL OR EffectiveTo >= EffectiveFrom)
);
GO

CREATE TABLE dbo.Holidays (
    HolidayID int IDENTITY(1,1) NOT NULL CONSTRAINT PK_Holidays PRIMARY KEY,
    HolidayDate date NOT NULL CONSTRAINT UQ_Holidays_HolidayDate UNIQUE,
    HolidayName nvarchar(120) NOT NULL,
    IsActive bit NOT NULL CONSTRAINT DF_Holidays_IsActive DEFAULT 1
);
GO

CREATE TABLE dbo.LeaveTypes (
    LeaveTypeID int IDENTITY(1,1) NOT NULL CONSTRAINT PK_LeaveTypes PRIMARY KEY,
    Code nvarchar(30) NOT NULL CONSTRAINT UQ_LeaveTypes_Code UNIQUE,
    Name nvarchar(80) NOT NULL CONSTRAINT UQ_LeaveTypes_Name UNIQUE,
    IsPaid bit NOT NULL,
    DeductBalance bit NOT NULL,
    AnnualAllowance decimal(6,2) NULL,
    IsActive bit NOT NULL CONSTRAINT DF_LeaveTypes_IsActive DEFAULT 1,
    CONSTRAINT CK_LeaveTypes_Allowance CHECK (AnnualAllowance IS NULL OR AnnualAllowance >= 0)
);
GO

CREATE TABLE dbo.LeaveRequests (
    LeaveID bigint IDENTITY(1,1) NOT NULL CONSTRAINT PK_LeaveRequests PRIMARY KEY,
    EmpID int NOT NULL,
    LeaveTypeID int NOT NULL,
    StartDate date NOT NULL,
    EndDate date NOT NULL,
    DaysCount decimal(6,2) NOT NULL,
    Reason nvarchar(1000) NULL,
    Status nvarchar(20) NOT NULL CONSTRAINT DF_LeaveRequests_Status DEFAULT N'Pending',
    ReviewedBy int NULL,
    ReviewedAt datetime2(0) NULL,
    CreatedAt datetime2(0) NOT NULL CONSTRAINT DF_LeaveRequests_CreatedAt DEFAULT SYSUTCDATETIME(),
    UpdatedAt datetime2(0) NOT NULL CONSTRAINT DF_LeaveRequests_UpdatedAt DEFAULT SYSUTCDATETIME(),
    DeletedAt datetime2(0) NULL,
    CONSTRAINT FK_LeaveRequests_Employee FOREIGN KEY (EmpID) REFERENCES dbo.Employees(EmpID),
    CONSTRAINT FK_LeaveRequests_Type FOREIGN KEY (LeaveTypeID) REFERENCES dbo.LeaveTypes(LeaveTypeID),
    CONSTRAINT FK_LeaveRequests_Reviewer FOREIGN KEY (ReviewedBy) REFERENCES dbo.Users(UserID),
    CONSTRAINT CK_LeaveRequests_Status CHECK (Status IN (N'Pending', N'Approved', N'Rejected', N'Cancelled')),
    CONSTRAINT CK_LeaveRequests_Days CHECK (DaysCount > 0),
    CONSTRAINT CK_LeaveRequests_Dates CHECK (EndDate >= StartDate)
);
GO

CREATE TABLE dbo.Attendance (
    AttID bigint IDENTITY(1,1) NOT NULL CONSTRAINT PK_Attendance PRIMARY KEY,
    EmpID int NOT NULL,
    WorkDate date NOT NULL,
    CheckIn time(0) NULL,
    CheckOut time(0) NULL,
    OvertimeHours decimal(5,2) NOT NULL CONSTRAINT DF_Attendance_OvertimeHours DEFAULT 0,
    OvertimeApproved bit NOT NULL CONSTRAINT DF_Attendance_OvertimeApproved DEFAULT 0,
    IsUnexcusedAbsence bit NOT NULL CONSTRAINT DF_Attendance_Unexcused DEFAULT 0,
    Notes nvarchar(500) NULL,
    CreatedAt datetime2(0) NOT NULL CONSTRAINT DF_Attendance_CreatedAt DEFAULT SYSUTCDATETIME(),
    UpdatedAt datetime2(0) NOT NULL CONSTRAINT DF_Attendance_UpdatedAt DEFAULT SYSUTCDATETIME(),
    DeletedAt datetime2(0) NULL,
    CONSTRAINT FK_Attendance_Employee FOREIGN KEY (EmpID) REFERENCES dbo.Employees(EmpID),
    CONSTRAINT UQ_Attendance_Employee_WorkDate UNIQUE (EmpID, WorkDate),
    CONSTRAINT CK_Attendance_Overtime CHECK (OvertimeHours >= 0 AND OvertimeHours <= 24),
    CONSTRAINT CK_Attendance_OvertimeApproval CHECK (OvertimeApproved = 0 OR OvertimeHours > 0),
    CONSTRAINT CK_Attendance_ClockOrder CHECK (CheckIn IS NULL OR CheckOut IS NULL OR CheckOut >= CheckIn),
    CONSTRAINT CK_Attendance_AbsenceNoClock CHECK (IsUnexcusedAbsence = 0 OR (CheckIn IS NULL AND CheckOut IS NULL))
);
GO

CREATE TABLE dbo.PayrollSettings (
    SettingsID tinyint NOT NULL CONSTRAINT PK_PayrollSettings PRIMARY KEY,
    StandardHoursPerMonth decimal(7,2) NOT NULL CONSTRAINT DF_PayrollSettings_Hours DEFAULT 160,
    OvertimeMultiplier decimal(5,2) NOT NULL CONSTRAINT DF_PayrollSettings_OT DEFAULT 1.50,
    AllowanceRate decimal(6,5) NOT NULL CONSTRAINT DF_PayrollSettings_Allowance DEFAULT 0.05000,
    CurrencyCode char(3) NOT NULL CONSTRAINT DF_PayrollSettings_Currency DEFAULT 'CAD',
    UpdatedAt datetime2(0) NOT NULL CONSTRAINT DF_PayrollSettings_UpdatedAt DEFAULT SYSUTCDATETIME(),
    CONSTRAINT CK_PayrollSettings_Singleton CHECK (SettingsID = 1),
    CONSTRAINT CK_PayrollSettings_Hours CHECK (StandardHoursPerMonth > 0),
    CONSTRAINT CK_PayrollSettings_Multiplier CHECK (OvertimeMultiplier >= 1),
    CONSTRAINT CK_PayrollSettings_Allowance CHECK (AllowanceRate >= 0)
);
GO

CREATE TABLE dbo.TaxBrackets (
    TaxBracketID int IDENTITY(1,1) NOT NULL CONSTRAINT PK_TaxBrackets PRIMARY KEY,
    TaxYear smallint NOT NULL,
    LowerLimit decimal(14,2) NOT NULL,
    UpperLimit decimal(14,2) NULL,
    Rate decimal(7,6) NOT NULL,
    CONSTRAINT UQ_TaxBrackets_Year_Lower UNIQUE (TaxYear, LowerLimit),
    CONSTRAINT CK_TaxBrackets_Limits CHECK (LowerLimit >= 0 AND (UpperLimit IS NULL OR UpperLimit > LowerLimit)),
    CONSTRAINT CK_TaxBrackets_Rate CHECK (Rate >= 0 AND Rate <= 1)
);
GO

CREATE TABLE dbo.PayrollRuns (
    RunID bigint IDENTITY(1,1) NOT NULL CONSTRAINT PK_PayrollRuns PRIMARY KEY,
    PayMonth tinyint NOT NULL,
    PayYear smallint NOT NULL,
    Status nvarchar(10) NOT NULL CONSTRAINT DF_PayrollRuns_Status DEFAULT N'Draft',
    GeneratedBy int NULL,
    GeneratedAt datetime2(0) NOT NULL CONSTRAINT DF_PayrollRuns_GeneratedAt DEFAULT SYSUTCDATETIME(),
    LockedBy int NULL,
    LockedAt datetime2(0) NULL,
    LockReason nvarchar(500) NULL,
    UnlockedBy int NULL,
    UnlockedAt datetime2(0) NULL,
    UnlockReason nvarchar(500) NULL,
    CreatedAt datetime2(0) NOT NULL CONSTRAINT DF_PayrollRuns_CreatedAt DEFAULT SYSUTCDATETIME(),
    UpdatedAt datetime2(0) NOT NULL CONSTRAINT DF_PayrollRuns_UpdatedAt DEFAULT SYSUTCDATETIME(),
    DeletedAt datetime2(0) NULL,
    CONSTRAINT FK_PayrollRuns_GeneratedBy FOREIGN KEY (GeneratedBy) REFERENCES dbo.Users(UserID),
    CONSTRAINT FK_PayrollRuns_LockedBy FOREIGN KEY (LockedBy) REFERENCES dbo.Users(UserID),
    CONSTRAINT FK_PayrollRuns_UnlockedBy FOREIGN KEY (UnlockedBy) REFERENCES dbo.Users(UserID),
    CONSTRAINT CK_PayrollRuns_Period CHECK (PayMonth BETWEEN 1 AND 12 AND PayYear >= 2000),
    CONSTRAINT CK_PayrollRuns_Status CHECK (Status IN (N'Draft', N'Locked'))
);
GO

CREATE TABLE dbo.Payroll (
    PayrollID bigint IDENTITY(1,1) NOT NULL CONSTRAINT PK_Payroll PRIMARY KEY,
    RunID bigint NOT NULL,
    EmpID int NOT NULL,
    BaseSalary decimal(12,2) NOT NULL,
    Allowances decimal(12,2) NOT NULL CONSTRAINT DF_Payroll_Allowances DEFAULT 0,
    OvertimePay decimal(12,2) NOT NULL CONSTRAINT DF_Payroll_OvertimePay DEFAULT 0,
    TaxAmount decimal(12,2) NOT NULL CONSTRAINT DF_Payroll_Tax DEFAULT 0,
    UnpaidLeaveDeduction decimal(12,2) NOT NULL CONSTRAINT DF_Payroll_UnpaidLeave DEFAULT 0,
    AbsenceDeduction decimal(12,2) NOT NULL CONSTRAINT DF_Payroll_Absence DEFAULT 0,
    Deductions AS (TaxAmount + UnpaidLeaveDeduction + AbsenceDeduction) PERSISTED,
    NetPay decimal(12,2) NOT NULL,
    GeneratedAt datetime2(0) NOT NULL CONSTRAINT DF_Payroll_GeneratedAt DEFAULT SYSUTCDATETIME(),
    DeletedAt datetime2(0) NULL,
    CONSTRAINT FK_Payroll_Run FOREIGN KEY (RunID) REFERENCES dbo.PayrollRuns(RunID),
    CONSTRAINT FK_Payroll_Employee FOREIGN KEY (EmpID) REFERENCES dbo.Employees(EmpID),
    CONSTRAINT CK_Payroll_Amounts CHECK (BaseSalary >= 0 AND Allowances >= 0 AND OvertimePay >= 0 AND TaxAmount >= 0 AND UnpaidLeaveDeduction >= 0 AND AbsenceDeduction >= 0 AND NetPay >= 0)
);
GO

CREATE TABLE dbo.AuditLogs (
    AuditLogID bigint IDENTITY(1,1) NOT NULL CONSTRAINT PK_AuditLogs PRIMARY KEY,
    TableName nvarchar(80) NOT NULL,
    RecordID nvarchar(80) NOT NULL,
    Action nvarchar(60) NOT NULL,
    OldValue nvarchar(max) NULL,
    NewValue nvarchar(max) NULL,
    ChangedByUserID int NULL,
    ChangedBy nvarchar(120) NULL,
    ChangedAt datetime2(0) NOT NULL CONSTRAINT DF_AuditLogs_ChangedAt DEFAULT SYSUTCDATETIME(),
    CONSTRAINT FK_AuditLogs_User FOREIGN KEY (ChangedByUserID) REFERENCES dbo.Users(UserID)
);
GO

CREATE TABLE dbo.personal_access_tokens (
    id bigint IDENTITY(1,1) NOT NULL CONSTRAINT PK_personal_access_tokens PRIMARY KEY,
    tokenable_type nvarchar(255) NOT NULL,
    tokenable_id bigint NOT NULL,
    name nvarchar(255) NOT NULL,
    token char(64) NOT NULL CONSTRAINT UQ_personal_access_tokens_token UNIQUE,
    abilities nvarchar(max) NULL,
    last_used_at datetime2(0) NULL,
    expires_at datetime2(0) NULL,
    created_at datetime2(0) NULL,
    updated_at datetime2(0) NULL
);
GO

CREATE INDEX IX_Employees_Department_Status ON dbo.Employees(DeptID, Status) INCLUDE (ManagerEmpID, FullName, Email);
CREATE INDEX IX_Employees_Manager ON dbo.Employees(ManagerEmpID) WHERE ManagerEmpID IS NOT NULL;
CREATE UNIQUE INDEX UX_Users_Employee ON dbo.Users(EmpID) WHERE EmpID IS NOT NULL;
CREATE INDEX IX_personal_access_tokens_tokenable ON dbo.personal_access_tokens(tokenable_type, tokenable_id);
CREATE INDEX IX_personal_access_tokens_expires_at ON dbo.personal_access_tokens(expires_at);
CREATE INDEX IX_SalaryHistory_Employee_Dates ON dbo.SalaryHistory(EmpID, EffectiveFrom DESC) INCLUDE (EffectiveTo, Salary);
CREATE INDEX IX_Attendance_Date_Employee ON dbo.Attendance(WorkDate, EmpID) INCLUDE (OvertimeHours, OvertimeApproved, IsUnexcusedAbsence);
CREATE INDEX IX_LeaveRequests_Employee_Dates ON dbo.LeaveRequests(EmpID, StartDate, EndDate) INCLUDE (Status, LeaveTypeID, DaysCount);
CREATE INDEX IX_LeaveRequests_Status ON dbo.LeaveRequests(Status, StartDate);
CREATE INDEX IX_PayrollRuns_Period_Status ON dbo.PayrollRuns(PayYear, PayMonth, Status);
CREATE UNIQUE INDEX UX_PayrollRuns_Period_Active ON dbo.PayrollRuns(PayYear, PayMonth) WHERE DeletedAt IS NULL;
CREATE INDEX IX_Payroll_Employee_Run ON dbo.Payroll(EmpID, RunID);
CREATE UNIQUE INDEX UX_Payroll_Run_Employee_Active ON dbo.Payroll(RunID, EmpID) WHERE DeletedAt IS NULL;
CREATE INDEX IX_AuditLogs_Table_Record ON dbo.AuditLogs(TableName, RecordID, ChangedAt DESC);
GO

CREATE OR ALTER FUNCTION dbo.fn_WorkingDays(@StartDate date, @EndDate date)
RETURNS int
AS
BEGIN
    IF @StartDate IS NULL OR @EndDate IS NULL OR @EndDate < @StartDate RETURN 0;
    DECLARE @Days int = DATEDIFF(day, @StartDate, @EndDate) + 1;
    DECLARE @Result int = (@Days / 7) * 5;
    DECLARE @Remainder int = @Days % 7;
    DECLARE @StartDay int = DATEDIFF(day, CONVERT(date, '19000101', 112), @StartDate) % 7;
    SELECT @Result = @Result + COALESCE(SUM(CASE WHEN (@StartDay + n.N) % 7 < 5 THEN 1 ELSE 0 END), 0)
    FROM (VALUES (0),(1),(2),(3),(4),(5)) AS n(N)
    WHERE n.N < @Remainder;
    SELECT @Result = @Result - COUNT(*)
    FROM dbo.Holidays h
    WHERE h.IsActive = 1 AND h.HolidayDate BETWEEN @StartDate AND @EndDate
      AND DATEDIFF(day, CONVERT(date, '19000101', 112), h.HolidayDate) % 7 < 5;
    RETURN CASE WHEN @Result < 0 THEN 0 ELSE @Result END;
END;
GO

CREATE OR ALTER FUNCTION dbo.fn_GetSalaryOn(@EmpID int, @AsOfDate date)
RETURNS decimal(12,2)
AS
BEGIN
    DECLARE @Salary decimal(12,2);
    SELECT TOP (1) @Salary = sh.Salary
    FROM dbo.SalaryHistory sh
    WHERE sh.EmpID = @EmpID AND sh.EffectiveFrom <= @AsOfDate
      AND (sh.EffectiveTo IS NULL OR sh.EffectiveTo >= @AsOfDate)
    ORDER BY sh.EffectiveFrom DESC;
    IF @Salary IS NULL
        SELECT @Salary = e.BaseSalary FROM dbo.Employees e WHERE e.EmpID = @EmpID;
    RETURN COALESCE(@Salary, 0);
END;
GO

CREATE OR ALTER FUNCTION dbo.fn_CalcIncomeTax(@TaxYear smallint, @AnnualTaxableIncome decimal(14,2))
RETURNS decimal(14,2)
AS
BEGIN
    DECLARE @Tax decimal(14,2) = 0;
    IF @AnnualTaxableIncome <= 0 RETURN 0;
    SELECT @Tax = COALESCE(SUM(
        CASE WHEN @AnnualTaxableIncome > b.LowerLimit
             THEN (CASE WHEN b.UpperLimit IS NULL OR @AnnualTaxableIncome < b.UpperLimit THEN @AnnualTaxableIncome ELSE b.UpperLimit END - b.LowerLimit) * b.Rate
             ELSE 0 END), 0)
    FROM dbo.TaxBrackets b
    WHERE b.TaxYear = @TaxYear;
    RETURN ROUND(@Tax, 2);
END;
GO

CREATE OR ALTER VIEW dbo.vw_EmployeeDirectory
AS
SELECT e.EmpID, e.FullName, e.Email, e.Phone, e.DeptID, d.DeptName,
       e.ManagerEmpID, m.FullName AS ManagerName, e.JobTitle, e.HireDate, e.EndDate,
       DATEDIFF(year, e.HireDate, CONVERT(date, GETDATE())) AS YearsOfService, e.LeaveBalance, e.Status
FROM dbo.Employees e
JOIN dbo.Departments d ON d.DeptID = e.DeptID
LEFT JOIN dbo.Employees m ON m.EmpID = e.ManagerEmpID
WHERE e.DeletedAt IS NULL;
GO

CREATE OR ALTER VIEW dbo.vw_EmployeeFull
AS
SELECT d.*, dbo.fn_GetSalaryOn(d.EmpID, CONVERT(date, GETDATE())) AS CurrentSalary,
       u.UserID, u.Username, u.Role, u.IsActive AS AccountActive
FROM dbo.vw_EmployeeDirectory d
LEFT JOIN dbo.Users u ON u.EmpID = d.EmpID AND u.DeletedAt IS NULL;
GO

CREATE OR ALTER VIEW dbo.vw_PayslipSummary
AS
SELECT p.PayrollID, p.RunID, r.PayMonth, r.PayYear, r.Status AS RunStatus,
       p.EmpID, e.FullName AS EmployeeName, e.Email AS EmployeeEmail, e.JobTitle,
       d.DeptName, p.BaseSalary, p.Allowances, p.OvertimePay,
       p.BaseSalary + p.Allowances + p.OvertimePay AS GrossPay,
       p.TaxAmount, p.UnpaidLeaveDeduction, p.AbsenceDeduction, p.Deductions, p.NetPay,
       p.GeneratedAt
FROM dbo.Payroll p
JOIN dbo.PayrollRuns r ON r.RunID = p.RunID
JOIN dbo.Employees e ON e.EmpID = p.EmpID
JOIN dbo.Departments d ON d.DeptID = e.DeptID
WHERE p.DeletedAt IS NULL AND r.DeletedAt IS NULL;
GO

CREATE OR ALTER VIEW dbo.vw_PayrollRunSummary
AS
SELECT r.RunID, r.PayMonth, r.PayYear, r.Status, r.GeneratedBy, r.GeneratedAt,
       r.LockedBy, r.LockedAt, r.LockReason,
       COUNT(p.PayrollID) AS EmployeeCount,
       COALESCE(SUM(p.BaseSalary), 0) AS TotalBaseSalary,
       COALESCE(SUM(p.Allowances), 0) AS TotalAllowances,
       COALESCE(SUM(p.OvertimePay), 0) AS TotalOvertime,
       COALESCE(SUM(p.Deductions), 0) AS TotalDeductions,
       COALESCE(SUM(p.NetPay), 0) AS TotalNetPay
FROM dbo.PayrollRuns r
LEFT JOIN dbo.Payroll p ON p.RunID = r.RunID AND p.DeletedAt IS NULL
WHERE r.DeletedAt IS NULL
GROUP BY r.RunID, r.PayMonth, r.PayYear, r.Status, r.GeneratedBy, r.GeneratedAt,
         r.LockedBy, r.LockedAt, r.LockReason;
GO

CREATE OR ALTER VIEW dbo.vw_LeaveBalanceSummary
AS
SELECT e.EmpID, e.FullName, e.LeaveBalance,
       COALESCE(SUM(CASE WHEN lr.Status = N'Pending' AND lt.DeductBalance = 1 THEN lr.DaysCount ELSE 0 END), 0) AS PendingBalanceDays,
       COALESCE(SUM(CASE WHEN lr.Status = N'Approved' AND lt.DeductBalance = 1 THEN lr.DaysCount ELSE 0 END), 0) AS ApprovedBalanceDays
FROM dbo.Employees e
LEFT JOIN dbo.LeaveRequests lr ON lr.EmpID = e.EmpID AND lr.DeletedAt IS NULL
LEFT JOIN dbo.LeaveTypes lt ON lt.LeaveTypeID = lr.LeaveTypeID
WHERE e.DeletedAt IS NULL
GROUP BY e.EmpID, e.FullName, e.LeaveBalance;
GO

CREATE OR ALTER TRIGGER dbo.trg_AuditEmployeeChanges
ON dbo.Employees
AFTER INSERT, UPDATE
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @ChangedByUserID int = TRY_CONVERT(int, SESSION_CONTEXT(N'CurrentUserID'));
    DECLARE @ChangedBy nvarchar(120) = COALESCE(CONVERT(nvarchar(120), SESSION_CONTEXT(N'CurrentUserName')), ORIGINAL_LOGIN());
    DECLARE @EffectiveDate date = COALESCE(TRY_CONVERT(date, SESSION_CONTEXT(N'SalaryEffectiveDate')), CONVERT(date, GETDATE()));

    INSERT INTO dbo.SalaryHistory(EmpID, Salary, EffectiveFrom, ChangedByUserID)
    SELECT i.EmpID, i.BaseSalary, i.HireDate, @ChangedByUserID
    FROM inserted i
    LEFT JOIN deleted d ON d.EmpID = i.EmpID
    WHERE d.EmpID IS NULL
      AND NOT EXISTS (SELECT 1 FROM dbo.SalaryHistory sh WHERE sh.EmpID = i.EmpID);

    UPDATE sh SET EffectiveTo = DATEADD(day, -1, @EffectiveDate)
    FROM dbo.SalaryHistory sh
    JOIN inserted i ON i.EmpID = sh.EmpID
    JOIN deleted d ON d.EmpID = i.EmpID
    WHERE i.BaseSalary <> d.BaseSalary AND sh.EffectiveTo IS NULL AND sh.EffectiveFrom < @EffectiveDate;

    UPDATE sh SET Salary = i.BaseSalary, ChangedByUserID = @ChangedByUserID, ChangedAt = SYSUTCDATETIME()
    FROM dbo.SalaryHistory sh
    JOIN inserted i ON i.EmpID = sh.EmpID AND sh.EffectiveFrom = @EffectiveDate
    JOIN deleted d ON d.EmpID = i.EmpID
    WHERE i.BaseSalary <> d.BaseSalary;

    INSERT INTO dbo.SalaryHistory(EmpID, Salary, EffectiveFrom, ChangedByUserID)
    SELECT i.EmpID, i.BaseSalary, @EffectiveDate, @ChangedByUserID
    FROM inserted i
    JOIN deleted d ON d.EmpID = i.EmpID
    WHERE i.BaseSalary <> d.BaseSalary
      AND NOT EXISTS (SELECT 1 FROM dbo.SalaryHistory sh WHERE sh.EmpID = i.EmpID AND sh.EffectiveFrom = @EffectiveDate);

    INSERT INTO dbo.AuditLogs(TableName, RecordID, Action, OldValue, NewValue, ChangedByUserID, ChangedBy)
    SELECT N'Employees', CONVERT(nvarchar(80), i.EmpID), v.ActionName, v.OldValue, v.NewValue, @ChangedByUserID, @ChangedBy
    FROM inserted i
    JOIN deleted d ON d.EmpID = i.EmpID
    CROSS APPLY (VALUES
        (N'UPDATE_SALARY', N'Salary', CONVERT(nvarchar(100), d.BaseSalary), CONVERT(nvarchar(100), i.BaseSalary), IIF(i.BaseSalary <> d.BaseSalary, 1, 0)),
        (N'UPDATE_DEPARTMENT', N'Department', CONVERT(nvarchar(100), d.DeptID), CONVERT(nvarchar(100), i.DeptID), IIF(i.DeptID <> d.DeptID, 1, 0)),
        (N'UPDATE_TITLE', N'JobTitle', d.JobTitle, i.JobTitle, IIF(i.JobTitle <> d.JobTitle, 1, 0)),
        (N'UPDATE_STATUS', N'Status', d.Status, i.Status, IIF(i.Status <> d.Status, 1, 0))
    ) v(ActionName, FieldName, OldValue, NewValue, IsChanged)
    WHERE v.IsChanged = 1;
END;
GO

CREATE OR ALTER TRIGGER dbo.trg_LeaveRequestRules
ON dbo.LeaveRequests
AFTER INSERT, UPDATE
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (
        SELECT 1 FROM inserted i JOIN dbo.LeaveRequests other
          ON other.EmpID = i.EmpID AND other.LeaveID <> i.LeaveID
         AND other.Status IN (N'Pending', N'Approved') AND i.Status IN (N'Pending', N'Approved')
         AND i.StartDate <= other.EndDate AND i.EndDate >= other.StartDate
         AND other.DeletedAt IS NULL AND i.DeletedAt IS NULL
    ) THROW 51001, 'Leave request overlaps another pending or approved request.', 1;

    IF EXISTS (
        SELECT e.EmpID
        FROM inserted i
        JOIN deleted d ON d.LeaveID = i.LeaveID
        JOIN dbo.LeaveTypes lt ON lt.LeaveTypeID = i.LeaveTypeID AND lt.DeductBalance = 1
        JOIN dbo.Employees e ON e.EmpID = i.EmpID
        WHERE i.Status = N'Approved' AND d.Status <> N'Approved' AND i.DeletedAt IS NULL
        GROUP BY e.EmpID, e.LeaveBalance
        HAVING e.LeaveBalance < SUM(i.DaysCount)
    )
        THROW 51002, 'Insufficient leave balance for approval.', 1;

    ;WITH Approved AS (
        SELECT i.EmpID, SUM(i.DaysCount) AS DaysToDeduct
        FROM inserted i
        JOIN deleted d ON d.LeaveID = i.LeaveID
        JOIN dbo.LeaveTypes lt ON lt.LeaveTypeID = i.LeaveTypeID AND lt.DeductBalance = 1
        WHERE i.Status = N'Approved' AND d.Status <> N'Approved' AND i.DeletedAt IS NULL
        GROUP BY i.EmpID
    )
    UPDATE e SET LeaveBalance = e.LeaveBalance - a.DaysToDeduct, UpdatedAt = SYSUTCDATETIME()
    FROM dbo.Employees e JOIN Approved a ON a.EmpID = e.EmpID;

    ;WITH Restored AS (
        SELECT i.EmpID, SUM(i.DaysCount) AS DaysToRestore
        FROM inserted i
        JOIN deleted d ON d.LeaveID = i.LeaveID
        JOIN dbo.LeaveTypes lt ON lt.LeaveTypeID = i.LeaveTypeID AND lt.DeductBalance = 1
        WHERE d.Status = N'Approved' AND i.Status = N'Cancelled'
        GROUP BY i.EmpID
    )
    UPDATE e SET LeaveBalance = e.LeaveBalance + r.DaysToRestore, UpdatedAt = SYSUTCDATETIME()
    FROM dbo.Employees e JOIN Restored r ON r.EmpID = e.EmpID;

    DECLARE @ChangedByUserID int = TRY_CONVERT(int, SESSION_CONTEXT(N'CurrentUserID'));
    DECLARE @ChangedBy nvarchar(120) = COALESCE(CONVERT(nvarchar(120), SESSION_CONTEXT(N'CurrentUserName')), ORIGINAL_LOGIN());
    INSERT INTO dbo.AuditLogs(TableName, RecordID, Action, OldValue, NewValue, ChangedByUserID, ChangedBy)
    SELECT N'LeaveRequests', CONVERT(nvarchar(80), i.LeaveID),
           CASE WHEN i.Status = N'Approved' THEN N'APPROVE_LEAVE' WHEN i.Status = N'Cancelled' THEN N'CANCEL_LEAVE' ELSE N'UPDATE_LEAVE' END,
           CONCAT(N'Status: ', d.Status), CONCAT(N'Status: ', i.Status, N'; Days: ', i.DaysCount), @ChangedByUserID, @ChangedBy
    FROM inserted i JOIN deleted d ON d.LeaveID = i.LeaveID
    WHERE i.Status <> d.Status;
END;
GO

CREATE OR ALTER TRIGGER dbo.trg_ProtectLockedAttendance
ON dbo.Attendance
AFTER INSERT, UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (
        SELECT 1
        FROM (SELECT EmpID, WorkDate FROM inserted UNION SELECT EmpID, WorkDate FROM deleted) changed
        JOIN dbo.PayrollRuns r ON r.Status = N'Locked'
        WHERE r.PayYear = YEAR(changed.WorkDate) AND r.PayMonth = MONTH(changed.WorkDate)
    ) THROW 51003, 'Attendance for a locked payroll month cannot be changed.', 1;
END;
GO

CREATE OR ALTER TRIGGER dbo.trg_ProtectLockedPayroll
ON dbo.Payroll
AFTER INSERT, UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (
        SELECT 1 FROM (SELECT RunID FROM inserted UNION SELECT RunID FROM deleted) changed
        JOIN dbo.PayrollRuns r ON r.RunID = changed.RunID
        WHERE r.Status = N'Locked'
    ) THROW 51004, 'Payroll rows in a locked run cannot be changed.', 1;
END;
GO

CREATE OR ALTER TRIGGER dbo.trg_AuditRoleChanges
ON dbo.Users
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @ChangedByUserID int = TRY_CONVERT(int, SESSION_CONTEXT(N'CurrentUserID'));
    DECLARE @ChangedBy nvarchar(120) = COALESCE(CONVERT(nvarchar(120), SESSION_CONTEXT(N'CurrentUserName')), ORIGINAL_LOGIN());
    INSERT INTO dbo.AuditLogs(TableName, RecordID, Action, OldValue, NewValue, ChangedByUserID, ChangedBy)
    SELECT N'Users', CONVERT(nvarchar(80), i.UserID), N'UPDATE_ROLE', d.Role, i.Role, @ChangedByUserID, @ChangedBy
    FROM inserted i JOIN deleted d ON d.UserID = i.UserID
    WHERE i.Role <> d.Role;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_GenerateMonthlyPayroll
    @PayMonth int,
    @PayYear int,
    @GeneratedBy int
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;
    IF @PayMonth NOT BETWEEN 1 AND 12 OR @PayYear < 2000 THROW 51010, 'Invalid payroll period.', 1;

    DECLARE @FirstDay date = DATEFROMPARTS(@PayYear, @PayMonth, 1);
    DECLARE @LastDay date = EOMONTH(@FirstDay);
    DECLARE @RunID bigint, @LockResult int, @Resource nvarchar(255) = CONCAT(N'PeopleHubPayroll:', @PayYear, N'-', RIGHT(CONCAT(N'0', @PayMonth), 2));
    BEGIN TRY
        BEGIN TRANSACTION;
        EXEC @LockResult = sys.sp_getapplock @Resource = @Resource, @LockMode = N'Exclusive', @LockOwner = N'Transaction', @LockTimeout = 15000;
        IF @LockResult < 0 THROW 51011, 'Could not obtain payroll generation lock.', 1;

        SELECT @RunID = RunID FROM dbo.PayrollRuns WITH (UPDLOCK, HOLDLOCK) WHERE PayYear = @PayYear AND PayMonth = @PayMonth AND DeletedAt IS NULL;
        IF EXISTS (SELECT 1 FROM dbo.PayrollRuns WHERE RunID = @RunID AND Status = N'Locked')
            THROW 51012, 'Locked payroll cannot be regenerated.', 1;

        IF @RunID IS NULL
        BEGIN
            INSERT INTO dbo.PayrollRuns(PayMonth, PayYear, Status, GeneratedBy, GeneratedAt)
            VALUES (@PayMonth, @PayYear, N'Draft', @GeneratedBy, SYSUTCDATETIME());
            SET @RunID = SCOPE_IDENTITY();
        END
        ELSE
        BEGIN
            UPDATE dbo.Payroll SET DeletedAt = SYSUTCDATETIME()
            WHERE RunID = @RunID AND DeletedAt IS NULL;
            UPDATE dbo.PayrollRuns SET Status = N'Draft', GeneratedBy = @GeneratedBy, GeneratedAt = SYSUTCDATETIME(),
                LockedBy = NULL, LockedAt = NULL, LockReason = NULL, UnlockedBy = NULL, UnlockedAt = NULL, UnlockReason = NULL,
                UpdatedAt = SYSUTCDATETIME()
            WHERE RunID = @RunID;
        END;

        DECLARE @WorkingDays int = dbo.fn_WorkingDays(@FirstDay, @LastDay);
        DECLARE @StandardHours decimal(7,2), @OvertimeMultiplier decimal(5,2), @AllowanceRate decimal(6,5);
        SELECT @StandardHours = StandardHoursPerMonth, @OvertimeMultiplier = OvertimeMultiplier, @AllowanceRate = AllowanceRate
        FROM dbo.PayrollSettings WHERE SettingsID = 1;
        IF @StandardHours IS NULL SELECT @StandardHours = 160, @OvertimeMultiplier = 1.5, @AllowanceRate = 0.05;

        CREATE TABLE #Calendar (WorkDate date NOT NULL PRIMARY KEY, IsWorkingDay bit NOT NULL);
        DECLARE @Date date = @FirstDay;
        WHILE @Date <= @LastDay
        BEGIN
            INSERT INTO #Calendar(WorkDate, IsWorkingDay) VALUES (@Date, IIF(dbo.fn_WorkingDays(@Date, @Date) = 1, 1, 0));
            SET @Date = DATEADD(day, 1, @Date);
        END;

        CREATE TABLE #DailySalary (EmpID int NOT NULL, WorkDate date NOT NULL, MonthlySalary decimal(12,2) NOT NULL, PRIMARY KEY(EmpID, WorkDate));
        INSERT INTO #DailySalary(EmpID, WorkDate, MonthlySalary)
        SELECT e.EmpID, c.WorkDate,
               COALESCE((SELECT TOP (1) sh.Salary FROM dbo.SalaryHistory sh
                         WHERE sh.EmpID = e.EmpID AND sh.EffectiveFrom <= c.WorkDate
                           AND (sh.EffectiveTo IS NULL OR sh.EffectiveTo >= c.WorkDate)
                         ORDER BY sh.EffectiveFrom DESC), e.BaseSalary)
        FROM dbo.Employees e
        JOIN #Calendar c ON c.IsWorkingDay = 1
        WHERE e.DeletedAt IS NULL AND e.Status <> N'Inactive'
          AND e.HireDate <= c.WorkDate AND (e.EndDate IS NULL OR e.EndDate >= c.WorkDate);

        ;WITH Base AS (
            SELECT EmpID, ROUND(SUM(MonthlySalary / NULLIF(@WorkingDays, 0)), 2) AS BaseSalary
            FROM #DailySalary GROUP BY EmpID
        ), Eligible AS (
            SELECT e.EmpID, COALESCE(b.BaseSalary, 0) AS BaseSalary
            FROM dbo.Employees e LEFT JOIN Base b ON b.EmpID = e.EmpID
            WHERE e.DeletedAt IS NULL AND e.Status <> N'Inactive'
              AND e.HireDate <= @LastDay AND (e.EndDate IS NULL OR e.EndDate >= @FirstDay)
        ), Calc AS (
            SELECT el.EmpID, el.BaseSalary,
                ROUND(el.BaseSalary * @AllowanceRate, 2) AS Allowances,
                ROUND(COALESCE(ot.OvertimePay, 0), 2) AS OvertimePay,
                ROUND(COALESCE(tax.TaxAmount, 0), 2) AS TaxAmount,
                ROUND(COALESCE(unpaid.Amount, 0), 2) AS UnpaidLeaveDeduction,
                ROUND(COALESCE(absence.Amount, 0), 2) AS AbsenceDeduction
            FROM Eligible el
            OUTER APPLY (
                SELECT SUM(a.OvertimeHours * (ds.MonthlySalary / @StandardHours) * @OvertimeMultiplier) AS OvertimePay
                FROM dbo.Attendance a JOIN #DailySalary ds ON ds.EmpID = a.EmpID AND ds.WorkDate = a.WorkDate
                WHERE a.EmpID = el.EmpID AND a.OvertimeApproved = 1 AND a.DeletedAt IS NULL
            ) ot
            OUTER APPLY (
                SELECT SUM(ds.MonthlySalary / NULLIF(@WorkingDays, 0)) AS Amount
                FROM #DailySalary ds
                JOIN dbo.LeaveRequests lr ON lr.EmpID = ds.EmpID AND lr.Status = N'Approved' AND lr.DeletedAt IS NULL
                    AND ds.WorkDate BETWEEN lr.StartDate AND lr.EndDate
                JOIN dbo.LeaveTypes lt ON lt.LeaveTypeID = lr.LeaveTypeID AND lt.IsPaid = 0
                WHERE ds.EmpID = el.EmpID
            ) unpaid
            OUTER APPLY (
                SELECT SUM(ds.MonthlySalary / NULLIF(@WorkingDays, 0)) AS Amount
                FROM #DailySalary ds JOIN dbo.Attendance a ON a.EmpID = ds.EmpID AND a.WorkDate = ds.WorkDate
                WHERE ds.EmpID = el.EmpID AND a.IsUnexcusedAbsence = 1 AND a.DeletedAt IS NULL
            ) absence
            OUTER APPLY (
                SELECT dbo.fn_CalcIncomeTax(@PayYear,
                    ROUND((el.BaseSalary + el.BaseSalary * @AllowanceRate + COALESCE(ot.OvertimePay, 0)) * 12, 2)) / 12 AS TaxAmount
            ) tax
        )
        INSERT INTO dbo.Payroll(RunID, EmpID, BaseSalary, Allowances, OvertimePay, TaxAmount,
                                UnpaidLeaveDeduction, AbsenceDeduction, NetPay, GeneratedAt)
        SELECT @RunID, c.EmpID, c.BaseSalary, c.Allowances, c.OvertimePay, c.TaxAmount,
               c.UnpaidLeaveDeduction, c.AbsenceDeduction,
               CASE WHEN c.BaseSalary + c.Allowances + c.OvertimePay - c.TaxAmount - c.UnpaidLeaveDeduction - c.AbsenceDeduction < 0 THEN 0
                    ELSE ROUND(c.BaseSalary + c.Allowances + c.OvertimePay - c.TaxAmount - c.UnpaidLeaveDeduction - c.AbsenceDeduction, 2) END,
               SYSUTCDATETIME()
        FROM Calc c;

        DECLARE @ChangedBy nvarchar(120) = COALESCE(CONVERT(nvarchar(120), SESSION_CONTEXT(N'CurrentUserName')), ORIGINAL_LOGIN());
        INSERT INTO dbo.AuditLogs(TableName, RecordID, Action, NewValue, ChangedByUserID, ChangedBy)
        VALUES (N'PayrollRuns', CONVERT(nvarchar(80), @RunID), N'GENERATE_PAYROLL', CONCAT(@PayYear, N'-', RIGHT(CONCAT(N'0', @PayMonth), 2)), @GeneratedBy, @ChangedBy);
        COMMIT TRANSACTION;
        SELECT @RunID AS RunID;
    END TRY
    BEGIN CATCH
        IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;
        THROW;
    END CATCH;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_LockPayroll
    @PayMonth int,
    @PayYear int,
    @LockedBy int,
    @Reason nvarchar(500)
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;
    IF NULLIF(LTRIM(RTRIM(@Reason)), N'') IS NULL THROW 51019, 'A lock reason is required.', 1;
    DECLARE @RunID bigint, @LockResult int, @Resource nvarchar(255) = CONCAT(N'PeopleHubPayroll:', @PayYear, N'-', RIGHT(CONCAT(N'0', @PayMonth), 2));
    BEGIN TRY
        BEGIN TRANSACTION;
        EXEC @LockResult = sys.sp_getapplock @Resource = @Resource, @LockMode = N'Exclusive', @LockOwner = N'Transaction', @LockTimeout = 15000;
        IF @LockResult < 0 THROW 51013, 'Could not obtain payroll lock.', 1;
        SELECT @RunID = RunID FROM dbo.PayrollRuns WITH (UPDLOCK, HOLDLOCK)
        WHERE PayMonth = @PayMonth AND PayYear = @PayYear AND DeletedAt IS NULL;
        IF @RunID IS NULL THROW 51014, 'Payroll draft does not exist.', 1;
        IF EXISTS (SELECT 1 FROM dbo.PayrollRuns WHERE RunID = @RunID AND Status = N'Locked') THROW 51015, 'Payroll is already locked.', 1;
        UPDATE dbo.PayrollRuns SET Status = N'Locked', LockedBy = @LockedBy, LockedAt = SYSUTCDATETIME(), LockReason = NULLIF(LTRIM(RTRIM(@Reason)), N''), UpdatedAt = SYSUTCDATETIME()
        WHERE RunID = @RunID;
        INSERT INTO dbo.AuditLogs(TableName, RecordID, Action, OldValue, NewValue, ChangedByUserID, ChangedBy)
        VALUES (N'PayrollRuns', CONVERT(nvarchar(80), @RunID), N'LOCK_PAYROLL', N'Status: Draft', CONCAT(N'Status: Locked; Reason: ', COALESCE(@Reason, N'')), @LockedBy, CONVERT(nvarchar(120), SESSION_CONTEXT(N'CurrentUserName')));
        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;
        THROW;
    END CATCH;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_UnlockPayroll
    @PayMonth int,
    @PayYear int,
    @UnlockedBy int,
    @Reason nvarchar(500)
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;
    IF NULLIF(LTRIM(RTRIM(@Reason)), N'') IS NULL THROW 51016, 'An unlock reason is required.', 1;
    DECLARE @RunID bigint, @LockResult int, @Resource nvarchar(255) = CONCAT(N'PeopleHubPayroll:', @PayYear, N'-', RIGHT(CONCAT(N'0', @PayMonth), 2));
    BEGIN TRY
        BEGIN TRANSACTION;
        EXEC @LockResult = sys.sp_getapplock @Resource = @Resource, @LockMode = N'Exclusive', @LockOwner = N'Transaction', @LockTimeout = 15000;
        IF @LockResult < 0 THROW 51017, 'Could not obtain payroll lock.', 1;
        SELECT @RunID = RunID FROM dbo.PayrollRuns WITH (UPDLOCK, HOLDLOCK)
        WHERE PayMonth = @PayMonth AND PayYear = @PayYear AND DeletedAt IS NULL;
        IF @RunID IS NULL OR NOT EXISTS (SELECT 1 FROM dbo.PayrollRuns WHERE RunID = @RunID AND Status = N'Locked')
            THROW 51018, 'Locked payroll run does not exist.', 1;
        UPDATE dbo.PayrollRuns SET Status = N'Draft', UnlockedBy = @UnlockedBy, UnlockedAt = SYSUTCDATETIME(), UnlockReason = @Reason,
            LockedBy = NULL, LockedAt = NULL, LockReason = NULL, UpdatedAt = SYSUTCDATETIME()
        WHERE RunID = @RunID;
        INSERT INTO dbo.AuditLogs(TableName, RecordID, Action, OldValue, NewValue, ChangedByUserID, ChangedBy)
        VALUES (N'PayrollRuns', CONVERT(nvarchar(80), @RunID), N'UNLOCK_PAYROLL', N'Status: Locked', CONCAT(N'Status: Draft; Reason: ', @Reason), @UnlockedBy, CONVERT(nvarchar(120), SESSION_CONTEXT(N'CurrentUserName')));
        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;
        THROW;
    END CATCH;
END;
GO

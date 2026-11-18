-- ============================================================================
-- Project: HR & Payroll Management Portal (PeopleHub)
-- University: Western University - Year 3 CS - Advanced SQL Server Assignment
-- Database Engine: Microsoft SQL Server (T-SQL)
-- Normalization: Third Normal Form (3NF)
-- Script: schema.sql (DDL - Tables, Constraints, Triggers, Views, Procedures)
-- ============================================================================

-- Create Database if not exists
IF NOT EXISTS (SELECT name FROM sys.databases WHERE name = N'HR_PeopleHub')
BEGIN
    CREATE DATABASE HR_PeopleHub;
END;
GO

USE HR_PeopleHub;
GO

-- ----------------------------------------------------------------------------
-- Drop existing objects in reverse order of foreign key dependency
-- ----------------------------------------------------------------------------
IF OBJECT_ID(N'dbo.sp_GenerateMonthlyPayroll', N'P') IS NOT NULL DROP PROCEDURE dbo.sp_GenerateMonthlyPayroll;
IF OBJECT_ID(N'dbo.vw_PayslipSummary', N'V') IS NOT NULL DROP VIEW dbo.vw_PayslipSummary;
IF OBJECT_ID(N'dbo.vw_EmployeeDirectory', N'V') IS NOT NULL DROP VIEW dbo.vw_EmployeeDirectory;
IF OBJECT_ID(N'dbo.trg_DeductLeaveOnApproval', N'TR') IS NOT NULL DROP TRIGGER dbo.trg_DeductLeaveOnApproval;
IF OBJECT_ID(N'dbo.trg_AuditSalaryChange', N'TR') IS NOT NULL DROP TRIGGER dbo.trg_AuditSalaryChange;

IF OBJECT_ID(N'dbo.AuditLogs', N'U') IS NOT NULL DROP TABLE dbo.AuditLogs;
IF OBJECT_ID(N'dbo.Payroll', N'U') IS NOT NULL DROP TABLE dbo.Payroll;
IF OBJECT_ID(N'dbo.LeaveRequests', N'U') IS NOT NULL DROP TABLE dbo.LeaveRequests;
IF OBJECT_ID(N'dbo.Attendance', N'U') IS NOT NULL DROP TABLE dbo.Attendance;
IF OBJECT_ID(N'dbo.Users', N'U') IS NOT NULL DROP TABLE dbo.Users;

-- Break circular FK between Departments and Employees before dropping
IF OBJECT_ID(N'dbo.Departments', N'U') IS NOT NULL AND OBJECT_ID(N'dbo.Employees', N'U') IS NOT NULL
BEGIN
    IF EXISTS (SELECT * FROM sys.foreign_keys WHERE name = N'FK_Departments_Manager')
        ALTER TABLE dbo.Departments DROP CONSTRAINT FK_Departments_Manager;
END;

IF OBJECT_ID(N'dbo.Employees', N'U') IS NOT NULL DROP TABLE dbo.Employees;
IF OBJECT_ID(N'dbo.Departments', N'U') IS NOT NULL DROP TABLE dbo.Departments;
GO

-- ============================================================================
-- 1. CORE TABLES (3NF WITH CONSTRAINTS)
-- ============================================================================

-- 1.1 Departments Table
CREATE TABLE dbo.Departments (
    DeptID INT IDENTITY(1,1) NOT NULL,
    DeptName NVARCHAR(100) NOT NULL,
    ManagerID INT NULL,
    CreatedAt DATETIME2 NOT NULL CONSTRAINT DF_Departments_CreatedAt DEFAULT GETDATE(),

    CONSTRAINT PK_Departments PRIMARY KEY CLUSTERED (DeptID ASC),
    CONSTRAINT UQ_Departments_DeptName UNIQUE NONCLUSTERED (DeptName)
);
GO

-- 1.2 Employees Table
CREATE TABLE dbo.Employees (
    EmpID INT IDENTITY(1,1) NOT NULL,
    FullName NVARCHAR(100) NOT NULL,
    Email NVARCHAR(150) NOT NULL,
    Phone NVARCHAR(25) NULL,
    DeptID INT NOT NULL,
    JobTitle NVARCHAR(100) NOT NULL,
    HireDate DATE NOT NULL,
    BaseSalary DECIMAL(12,2) NOT NULL,
    LeaveBalance INT NOT NULL CONSTRAINT DF_Employees_LeaveBalance DEFAULT 18,
    Status NVARCHAR(20) NOT NULL CONSTRAINT DF_Employees_Status DEFAULT 'Active',
    CreatedAt DATETIME2 NOT NULL CONSTRAINT DF_Employees_CreatedAt DEFAULT GETDATE(),
    UpdatedAt DATETIME2 NOT NULL CONSTRAINT DF_Employees_UpdatedAt DEFAULT GETDATE(),

    CONSTRAINT PK_Employees PRIMARY KEY CLUSTERED (EmpID ASC),
    CONSTRAINT UQ_Employees_Email UNIQUE NONCLUSTERED (Email),
    CONSTRAINT FK_Employees_Department FOREIGN KEY (DeptID) 
        REFERENCES dbo.Departments(DeptID) 
        ON UPDATE CASCADE,
    CONSTRAINT CK_Employees_BaseSalary CHECK (BaseSalary >= 0),
    CONSTRAINT CK_Employees_LeaveBalance CHECK (LeaveBalance >= 0),
    CONSTRAINT CK_Employees_Status CHECK (Status IN ('Active', 'Inactive', 'Terminated', 'On Leave'))
);
GO

-- Add circular Foreign Key for Department Manager pointing to Employees(EmpID)
ALTER TABLE dbo.Departments
ADD CONSTRAINT FK_Departments_Manager FOREIGN KEY (ManagerID)
    REFERENCES dbo.Employees(EmpID)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION;
GO

-- 1.3 Users Table (System Credentials & Role-Based Access)
CREATE TABLE dbo.Users (
    UserID INT IDENTITY(1,1) NOT NULL,
    EmpID INT NULL,
    Username NVARCHAR(50) NOT NULL,
    PasswordHash NVARCHAR(255) NOT NULL,
    Role NVARCHAR(20) NOT NULL,
    CreatedAt DATETIME2 NOT NULL CONSTRAINT DF_Users_CreatedAt DEFAULT GETDATE(),
    LastLogin DATETIME2 NULL,

    CONSTRAINT PK_Users PRIMARY KEY CLUSTERED (UserID ASC),
    CONSTRAINT UQ_Users_Username UNIQUE NONCLUSTERED (Username),
    CONSTRAINT FK_Users_Employees FOREIGN KEY (EmpID) 
        REFERENCES dbo.Employees(EmpID) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE,
    CONSTRAINT CK_Users_Role CHECK (Role IN ('Admin', 'HR', 'Employee'))
);
GO

-- 1.4 Attendance Table
CREATE TABLE dbo.Attendance (
    AttID INT IDENTITY(1,1) NOT NULL,
    EmpID INT NOT NULL,
    WorkDate DATE NOT NULL,
    CheckIn TIME(0) NULL,
    CheckOut TIME(0) NULL,
    OvertimeHours DECIMAL(4,2) NOT NULL CONSTRAINT DF_Attendance_OvertimeHours DEFAULT 0.00,
    CreatedAt DATETIME2 NOT NULL CONSTRAINT DF_Attendance_CreatedAt DEFAULT GETDATE(),

    CONSTRAINT PK_Attendance PRIMARY KEY CLUSTERED (AttID ASC),
    CONSTRAINT FK_Attendance_Employees FOREIGN KEY (EmpID) 
        REFERENCES dbo.Employees(EmpID) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT UQ_Attendance_Emp_WorkDate UNIQUE NONCLUSTERED (EmpID, WorkDate),
    CONSTRAINT CK_Attendance_OvertimeHours CHECK (OvertimeHours >= 0.00 AND OvertimeHours <= 16.00)
);
GO

-- 1.5 LeaveRequests Table
CREATE TABLE dbo.LeaveRequests (
    LeaveID INT IDENTITY(1,1) NOT NULL,
    EmpID INT NOT NULL,
    LeaveType NVARCHAR(50) NOT NULL,
    StartDate DATE NOT NULL,
    EndDate DATE NOT NULL,
    DaysCount INT NOT NULL,
    Reason NVARCHAR(500) NULL,
    Status NVARCHAR(20) NOT NULL CONSTRAINT DF_LeaveRequests_Status DEFAULT 'Pending',
    ReviewedBy INT NULL,
    ReviewedDate DATETIME2 NULL,
    CreatedAt DATETIME2 NOT NULL CONSTRAINT DF_LeaveRequests_CreatedAt DEFAULT GETDATE(),

    CONSTRAINT PK_LeaveRequests PRIMARY KEY CLUSTERED (LeaveID ASC),
    CONSTRAINT FK_LeaveRequests_Employees FOREIGN KEY (EmpID) 
        REFERENCES dbo.Employees(EmpID) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT FK_LeaveRequests_Reviewer FOREIGN KEY (ReviewedBy) 
        REFERENCES dbo.Users(UserID) 
        ON DELETE NO ACTION,
    CONSTRAINT CK_LeaveRequests_LeaveType CHECK (LeaveType IN ('Annual', 'Sick', 'Maternity', 'Paternity', 'Unpaid', 'Casual')),
    CONSTRAINT CK_LeaveRequests_Status CHECK (Status IN ('Pending', 'Approved', 'Rejected')),
    CONSTRAINT CK_LeaveRequests_DaysCount CHECK (DaysCount > 0),
    CONSTRAINT CK_LeaveRequests_DateRange CHECK (EndDate >= StartDate)
);
GO

-- 1.6 Payroll Table
CREATE TABLE dbo.Payroll (
    PayrollID INT IDENTITY(1,1) NOT NULL,
    EmpID INT NOT NULL,
    PayMonth INT NOT NULL,
    PayYear INT NOT NULL,
    BaseSalary DECIMAL(12,2) NOT NULL,
    Allowances DECIMAL(12,2) NOT NULL CONSTRAINT DF_Payroll_Allowances DEFAULT 0.00,
    OvertimePay DECIMAL(12,2) NOT NULL CONSTRAINT DF_Payroll_OvertimePay DEFAULT 0.00,
    Deductions DECIMAL(12,2) NOT NULL CONSTRAINT DF_Payroll_Deductions DEFAULT 0.00,
    NetPay DECIMAL(12,2) NOT NULL,
    IsLocked BIT NOT NULL CONSTRAINT DF_Payroll_IsLocked DEFAULT 0,
    GeneratedDate DATETIME2 NOT NULL CONSTRAINT DF_Payroll_GeneratedDate DEFAULT GETDATE(),
    GeneratedBy INT NULL,

    CONSTRAINT PK_Payroll PRIMARY KEY CLUSTERED (PayrollID ASC),
    CONSTRAINT FK_Payroll_Employees FOREIGN KEY (EmpID) 
        REFERENCES dbo.Employees(EmpID) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT FK_Payroll_GeneratedBy FOREIGN KEY (GeneratedBy) 
        REFERENCES dbo.Users(UserID) 
        ON DELETE NO ACTION,
    CONSTRAINT UQ_Payroll_Emp_Period UNIQUE NONCLUSTERED (EmpID, PayMonth, PayYear),
    CONSTRAINT CK_Payroll_PayMonth CHECK (PayMonth BETWEEN 1 AND 12),
    CONSTRAINT CK_Payroll_PayYear CHECK (PayYear >= 2000),
    CONSTRAINT CK_Payroll_BaseSalary CHECK (BaseSalary >= 0),
    CONSTRAINT CK_Payroll_Allowances CHECK (Allowances >= 0),
    CONSTRAINT CK_Payroll_OvertimePay CHECK (OvertimePay >= 0),
    CONSTRAINT CK_Payroll_Deductions CHECK (Deductions >= 0)
);
GO

-- 1.7 AuditLogs Table (Trigger-Driven Salary & System Audit Trail)
CREATE TABLE dbo.AuditLogs (
    LogID INT IDENTITY(1,1) NOT NULL,
    TableName NVARCHAR(50) NOT NULL,
    RecordID INT NOT NULL,
    Action NVARCHAR(50) NOT NULL,
    OldValue NVARCHAR(MAX) NULL,
    NewValue NVARCHAR(MAX) NULL,
    ChangedBy NVARCHAR(100) NULL,
    ChangedDate DATETIME2 NOT NULL CONSTRAINT DF_AuditLogs_ChangedDate DEFAULT GETDATE(),

    CONSTRAINT PK_AuditLogs PRIMARY KEY CLUSTERED (LogID ASC)
);
GO

-- ============================================================================
-- 2. DATABASE INDEXES FOR QUERY OPTIMIZATION
-- ============================================================================
CREATE NONCLUSTERED INDEX IX_Employees_DeptID ON dbo.Employees (DeptID);
CREATE NONCLUSTERED INDEX IX_Employees_Status ON dbo.Employees (Status);
CREATE NONCLUSTERED INDEX IX_Attendance_WorkDate ON dbo.Attendance (WorkDate);
CREATE NONCLUSTERED INDEX IX_LeaveRequests_Status ON dbo.LeaveRequests (Status);
CREATE NONCLUSTERED INDEX IX_Payroll_Period ON dbo.Payroll (PayYear, PayMonth);
CREATE NONCLUSTERED INDEX IX_AuditLogs_Table_Record ON dbo.AuditLogs (TableName, RecordID);
GO

-- ============================================================================
-- 3. VIEWS (PRE-JOINED VIEWS FOR CLEAN PHP CONSUMPTION)
-- ============================================================================

-- 3.1 vw_EmployeeDirectory View
CREATE VIEW dbo.vw_EmployeeDirectory
AS
SELECT 
    e.EmpID,
    e.FullName,
    e.Email,
    e.Phone,
    e.DeptID,
    d.DeptName,
    d.ManagerID,
    m.FullName AS ManagerName,
    e.JobTitle,
    e.HireDate,
    DATEDIFF(YEAR, e.HireDate, CAST(GETDATE() AS DATE)) AS YearsOfService,
    e.BaseSalary,
    e.LeaveBalance,
    e.Status,
    u.UserID,
    u.Username,
    u.Role,
    u.LastLogin,
    e.CreatedAt,
    e.UpdatedAt
FROM dbo.Employees e
INNER JOIN dbo.Departments d ON e.DeptID = d.DeptID
LEFT JOIN dbo.Employees m ON d.ManagerID = m.EmpID
LEFT JOIN dbo.Users u ON e.EmpID = u.EmpID;
GO

-- 3.2 vw_PayslipSummary View
CREATE VIEW dbo.vw_PayslipSummary
AS
SELECT 
    p.PayrollID,
    p.EmpID,
    e.FullName AS EmployeeName,
    e.Email AS EmployeeEmail,
    e.Phone AS EmployeePhone,
    e.JobTitle,
    d.DeptName,
    p.PayMonth,
    p.PayYear,
    DATENAME(MONTH, DATEFROMPARTS(p.PayYear, p.PayMonth, 1)) AS MonthName,
    p.BaseSalary,
    p.Allowances,
    p.OvertimePay,
    (p.BaseSalary + p.Allowances + p.OvertimePay) AS GrossPay,
    p.Deductions,
    p.NetPay,
    p.IsLocked,
    p.GeneratedDate,
    p.GeneratedBy,
    u.Username AS GeneratedByUsername
FROM dbo.Payroll p
INNER JOIN dbo.Employees e ON p.EmpID = e.EmpID
INNER JOIN dbo.Departments d ON e.DeptID = d.DeptID
LEFT JOIN dbo.Users u ON p.GeneratedBy = u.UserID;
GO

-- ============================================================================
-- 4. DATABASE TRIGGERS
-- ============================================================================

-- 4.1 Trigger 1: trg_AuditSalaryChange
-- Automatically logs changes made to Employee BaseSalary into AuditLogs
CREATE TRIGGER dbo.trg_AuditSalaryChange
ON dbo.Employees
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    -- Only proceed if BaseSalary column was updated
    IF UPDATE(BaseSalary)
    BEGIN
        INSERT INTO dbo.AuditLogs (
            TableName,
            RecordID,
            Action,
            OldValue,
            NewValue,
            ChangedBy,
            ChangedDate
        )
        SELECT 
            'Employees' AS TableName,
            i.EmpID AS RecordID,
            'UPDATE_SALARY' AS Action,
            FORMAT(d.BaseSalary, 'N2') AS OldValue,
            FORMAT(i.BaseSalary, 'N2') AS NewValue,
            COALESCE(
                CAST(SESSION_CONTEXT(N'CurrentUserName') AS NVARCHAR(100)),
                SYSTEM_USER
            ) AS ChangedBy,
            GETDATE() AS ChangedDate
        FROM inserted i
        INNER JOIN deleted d ON i.EmpID = d.EmpID
        WHERE i.BaseSalary <> d.BaseSalary;
    END;
END;
GO

-- 4.2 Trigger 2: trg_DeductLeaveOnApproval
-- When a leave request transitions from 'Pending' to 'Approved',
-- automatically subtract DaysCount from the employee's LeaveBalance.
CREATE TRIGGER dbo.trg_DeductLeaveOnApproval
ON dbo.LeaveRequests
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    -- Check if Status column was updated
    IF UPDATE(Status)
    BEGIN
        -- Update LeaveBalance for active transitions from Pending to Approved
        -- (excluding unpaid leaves from balance deduction, or deduct for paid types)
        UPDATE e
        SET e.LeaveBalance = CASE 
                WHEN e.LeaveBalance >= i.DaysCount THEN e.LeaveBalance - i.DaysCount
                ELSE 0 -- Clamp to 0 to prevent negative balance violation
            END,
            e.UpdatedAt = GETDATE()
        FROM dbo.Employees e
        INNER JOIN inserted i ON e.EmpID = i.EmpID
        INNER JOIN deleted d ON i.LeaveID = d.LeaveID
        WHERE i.Status = 'Approved' 
          AND d.Status = 'Pending'
          AND i.LeaveType <> 'Unpaid';

        -- Write an audit log for the approval action
        INSERT INTO dbo.AuditLogs (
            TableName,
            RecordID,
            Action,
            OldValue,
            NewValue,
            ChangedBy,
            ChangedDate
        )
        SELECT 
            'LeaveRequests',
            i.LeaveID,
            'APPROVE_LEAVE',
            CONCAT('Status: Pending | Balance Ded: 0'),
            CONCAT('Status: Approved | Days Deducted: ', i.DaysCount, ' (Type: ', i.LeaveType, ')'),
            COALESCE(
                CAST(SESSION_CONTEXT(N'CurrentUserName') AS NVARCHAR(100)),
                SYSTEM_USER
            ),
            GETDATE()
        FROM inserted i
        INNER JOIN deleted d ON i.LeaveID = d.LeaveID
        WHERE i.Status = 'Approved' AND d.Status = 'Pending';
    END;
END;
GO

-- ============================================================================
-- 5. BUSINESS LOGIC STORED PROCEDURE (sp_GenerateMonthlyPayroll)
-- ============================================================================
-- Calculates gross pay, overtime pay, standard allowances, tax/pension deductions,
-- and unpaid leave deductions for all 'Active' employees in an ACID transaction.
CREATE PROCEDURE dbo.sp_GenerateMonthlyPayroll
    @PayMonth INT,
    @PayYear INT,
    @GeneratedBy INT = NULL
AS
BEGIN
    SET NOCOUNT ON;

    -- Input Parameter Validation
    IF @PayMonth < 1 OR @PayMonth > 12
    BEGIN
        RAISERROR(N'Invalid PayMonth: Must be between 1 and 12.', 16, 1);
        RETURN;
    END;

    IF @PayYear < 2000 OR @PayYear > 2100
    BEGIN
        RAISERROR(N'Invalid PayYear: Out of realistic operational range.', 16, 1);
        RETURN;
    END;

    -- Check if any locked payroll exists for this period
    IF EXISTS (
        SELECT 1 
        FROM dbo.Payroll 
        WHERE PayMonth = @PayMonth 
          AND PayYear = @PayYear 
          AND IsLocked = 1
    )
    BEGIN
        RAISERROR(N'Payroll for this period is LOCKED and cannot be regenerated.', 16, 1);
        RETURN;
    END;

    -- Begin ACID Transaction
    BEGIN TRANSACTION;

    BEGIN TRY
        -- Working table for calculated payroll values
        DECLARE @CalculatedPayroll TABLE (
            EmpID INT PRIMARY KEY,
            BaseSalary DECIMAL(12,2),
            Allowances DECIMAL(12,2),
            OvertimePay DECIMAL(12,2),
            Deductions DECIMAL(12,2),
            NetPay DECIMAL(12,2)
        );

        -- Standard monthly parameters:
        -- 160 standard working hours (20 work days * 8 hours)
        -- Overtime pay rate = 1.5x hourly rate
        -- Standard allowance = 8% of base salary (housing & transport stipends)
        -- Standard statutory deduction = 10% income tax + 5% social security = 15%
        -- Unpaid leave deduction = (BaseSalary / 22.0 working days) * UnpaidDaysCount
        INSERT INTO @CalculatedPayroll (
            EmpID,
            BaseSalary,
            Allowances,
            OvertimePay,
            Deductions,
            NetPay
        )
        SELECT 
            e.EmpID,
            e.BaseSalary,
            -- Standard 8% allowance
            ROUND(e.BaseSalary * 0.08, 2) AS Allowances,
            -- Overtime pay: sum of OT hours in the month * (HourlyRate * 1.5)
            ROUND(
                COALESCE(att.TotalOvertime, 0.00) * ((e.BaseSalary / 160.0) * 1.50), 
                2
            ) AS OvertimePay,
            -- Statutory deductions (15%) + Unpaid leave deductions
            ROUND(
                (e.BaseSalary * 0.15) + 
                (COALESCE(unpaid.TotalUnpaidDays, 0) * (e.BaseSalary / 22.0)), 
                2
            ) AS Deductions,
            -- Net Pay = BaseSalary + Allowances + OvertimePay - Deductions
            ROUND(
                e.BaseSalary + 
                ROUND(e.BaseSalary * 0.08, 2) + 
                ROUND(COALESCE(att.TotalOvertime, 0.00) * ((e.BaseSalary / 160.0) * 1.50), 2) - 
                ROUND((e.BaseSalary * 0.15) + (COALESCE(unpaid.TotalUnpaidDays, 0) * (e.BaseSalary / 22.0)), 2),
                2
            ) AS NetPay
        FROM dbo.Employees e
        -- Overtime aggregate for the specific month/year
        LEFT JOIN (
            SELECT 
                EmpID, 
                SUM(OvertimeHours) AS TotalOvertime
            FROM dbo.Attendance
            WHERE MONTH(WorkDate) = @PayMonth 
              AND YEAR(WorkDate) = @PayYear
            GROUP BY EmpID
        ) att ON e.EmpID = att.EmpID
        -- Approved unpaid leave deduction calculation for the period
        LEFT JOIN (
            SELECT 
                EmpID, 
                SUM(DaysCount) AS TotalUnpaidDays
            FROM dbo.LeaveRequests
            WHERE Status = 'Approved' 
              AND LeaveType = 'Unpaid'
              AND (
                  (MONTH(StartDate) = @PayMonth AND YEAR(StartDate) = @PayYear)
                  OR (MONTH(EndDate) = @PayMonth AND YEAR(EndDate) = @PayYear)
              )
            GROUP BY EmpID
        ) unpaid ON e.EmpID = unpaid.EmpID
        WHERE e.Status = 'Active';

        -- Merge into Payroll table (INSERT new, or UPDATE if already exists unlocked)
        MERGE dbo.Payroll AS target
        USING @CalculatedPayroll AS source
        ON (target.EmpID = source.EmpID 
            AND target.PayMonth = @PayMonth 
            AND target.PayYear = @PayYear)
        WHEN MATCHED AND target.IsLocked = 0 THEN
            UPDATE SET 
                target.BaseSalary = source.BaseSalary,
                target.Allowances = source.Allowances,
                target.OvertimePay = source.OvertimePay,
                target.Deductions = source.Deductions,
                target.NetPay = source.NetPay,
                target.GeneratedDate = GETDATE(),
                target.GeneratedBy = @GeneratedBy
        WHEN NOT MATCHED THEN
            INSERT (
                EmpID,
                PayMonth,
                PayYear,
                BaseSalary,
                Allowances,
                OvertimePay,
                Deductions,
                NetPay,
                IsLocked,
                GeneratedDate,
                GeneratedBy
            )
            VALUES (
                source.EmpID,
                @PayMonth,
                @PayYear,
                source.BaseSalary,
                source.Allowances,
                source.OvertimePay,
                source.Deductions,
                source.NetPay,
                0, -- IsLocked = false
                GETDATE(),
                @GeneratedBy
            );

        -- Audit log entry for payroll run
        INSERT INTO dbo.AuditLogs (
            TableName,
            RecordID,
            Action,
            OldValue,
            NewValue,
            ChangedBy,
            ChangedDate
        )
        VALUES (
            'Payroll',
            @PayMonth * 10000 + @PayYear,
            'RUN_PAYROLL',
            NULL,
            CONCAT('Processed payroll for Month: ', @PayMonth, '/', @PayYear, ' by UserID: ', COALESCE(@GeneratedBy, 0)),
            COALESCE(
                CAST(SESSION_CONTEXT(N'CurrentUserName') AS NVARCHAR(100)),
                SYSTEM_USER
            ),
            GETDATE()
        );

        COMMIT TRANSACTION;

        -- Return the summary result set for PHP consumption
        SELECT 
            COUNT(*) AS TotalEmployeesProcessed,
            SUM(BaseSalary) AS TotalBaseSalary,
            SUM(OvertimePay) AS TotalOvertimePay,
            SUM(Allowances) AS TotalAllowances,
            SUM(Deductions) AS TotalDeductions,
            SUM(NetPay) AS TotalNetPay
        FROM dbo.Payroll
        WHERE PayMonth = @PayMonth AND PayYear = @PayYear;

    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;

        -- Re-throw error to client
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        DECLARE @ErrorSeverity INT = ERROR_SEVERITY();
        DECLARE @ErrorState INT = ERROR_STATE();
        RAISERROR(@ErrorMessage, @ErrorSeverity, @ErrorState);
    END CATCH;
END;
GO

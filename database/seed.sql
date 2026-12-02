USE HR_PeopleHub;


GO
SET ANSI_NULLS ON;


GO
SET QUOTED_IDENTIFIER ON;


GO
SET NOCOUNT ON;

IF NOT EXISTS (SELECT 1
               FROM   dbo.Departments
               WHERE  DeptName = N'People Operations')
    INSERT  dbo.Departments (
        DeptName,
        Description
    )
    VALUES                  (N'People Operations', N'Human resources and employee services');

IF NOT EXISTS (SELECT 1
               FROM   dbo.Departments
               WHERE  DeptName = N'Engineering')
    INSERT  dbo.Departments (
        DeptName,
        Description
    )
    VALUES                  (N'Engineering', N'Product engineering and technology');

IF NOT EXISTS (SELECT 1
               FROM   dbo.Departments
               WHERE  DeptName = N'Finance')
    INSERT  dbo.Departments (
        DeptName,
        Description
    )
    VALUES                  (N'Finance', N'Finance and business operations');

IF NOT EXISTS (SELECT 1
               FROM   dbo.Employees
               WHERE  Email = N'hr@peoplehub.test')
    BEGIN
        INSERT  dbo.Employees (
            FullName,
            Email,
            Phone,
            DeptID,
            JobTitle,
            HireDate,
            BaseSalary,
            LeaveBalance,
            Status
        )
        VALUES 
        (N'Harper Reed', N'hr@peoplehub.test', N'416-555-0101',
        (SELECT DeptID
        FROM   dbo.Departments
        WHERE  DeptName = N'People Operations'), N'HR Partner', '2022-04-11', 74000, 18, N'Active');
    END

IF NOT EXISTS (SELECT 1
               FROM   dbo.Employees
               WHERE  Email = N'manager1@peoplehub.test')
    INSERT  dbo.Employees (
        FullName,
        Email,
        Phone,
        DeptID,
        JobTitle,
        HireDate,
        BaseSalary,
        LeaveBalance,
        Status
    )
    VALUES  
    (N'Jordan Lee', N'manager1@peoplehub.test', N'416-555-0102',
    (SELECT DeptID
    FROM   dbo.Departments
    WHERE  DeptName = N'Engineering'), N'Engineering Manager', '2020-06-01', 118000, 18, N'Active');

IF NOT EXISTS (SELECT 1
               FROM   dbo.Employees
               WHERE  Email = N'manager2@peoplehub.test')
    INSERT  dbo.Employees (
        FullName,
        Email,
        Phone,
        DeptID,
        JobTitle,
        HireDate,
        BaseSalary,
        LeaveBalance,
        Status
    )
    VALUES
    (N'Riley Morgan', N'manager2@peoplehub.test', N'416-555-0103',
    (SELECT DeptID
    FROM   dbo.Departments
    WHERE  DeptName = N'Finance'), N'Finance Manager', '2021-02-15', 112000, 18, N'Active');

DECLARE @People TABLE (
    FullName     NVARCHAR (120) ,
    Email        NVARCHAR (254) ,
    DeptName     NVARCHAR (100) ,
    JobTitle     NVARCHAR (100) ,
    HireDate     DATE           ,
    Salary       DECIMAL (12, 2),
    ManagerEmail NVARCHAR (254) );

INSERT  @People
VALUES (N'Avery Chen', N'staff1@peoplehub.test', N'Engineering', N'Software Developer', '2023-05-08', 82000, N'manager1@peoplehub.test'),
       (N'Noah Patel', N'staff2@peoplehub.test', N'Engineering', N'Data Analyst', '2024-01-15', 76000, N'manager1@peoplehub.test'),
       (N'Mia Wilson', N'staff3@peoplehub.test', N'Engineering', N'QA Analyst', '2024-09-09', 71000, N'manager1@peoplehub.test'),
       (N'Ethan Brown', N'staff4@peoplehub.test', N'Finance', N'Payroll Analyst', '2023-11-20', 78000, N'manager2@peoplehub.test'),
       (N'Sophia Davis', N'staff5@peoplehub.test', N'Finance', N'Financial Analyst', '2025-02-03', 73000, N'manager2@peoplehub.test'),
       (N'Liam Garcia', N'staff6@peoplehub.test', N'Finance', N'Operations Coordinator', '2025-07-14', 66000, N'manager2@peoplehub.test');

INSERT dbo.Employees (
    FullName,
    Email,
    DeptID,
    JobTitle,
    HireDate,
    BaseSalary,
    LeaveBalance,
    Status
)
SELECT p.FullName,
       p.Email,
       d.DeptID,
       p.JobTitle,
       p.HireDate,
       p.Salary,
       18,
       N'Active'
FROM   @People AS p
       INNER JOIN
       dbo.Departments AS d
       ON d.DeptName = p.DeptName
WHERE  NOT EXISTS (SELECT 1
                   FROM   dbo.Employees AS e
                   WHERE  e.Email = p.Email);

UPDATE e
SET    ManagerEmpID = m.EmpID,
       DeptID       = d.DeptID
FROM   dbo.Employees AS e
       INNER JOIN
       @People AS p
       ON p.Email = e.Email
       INNER JOIN
       dbo.Employees AS m
       ON m.Email = p.ManagerEmail
       INNER JOIN
       dbo.Departments AS d
       ON d.DeptName = p.DeptName
WHERE  e.ManagerEmpID IS NULL;

IF NOT EXISTS (SELECT 1
               FROM   dbo.Users
               WHERE  Username = N'admin')
    INSERT  dbo.Users (
        EmpID,
        Username,
        Email,
        PasswordHash,
        Role,
        MustChangePassword
    )
    VALUES
    (NULL, N'admin', N'admin@peoplehub.test', N'$2y$10$r0sGJsohN/vQd5dekqP9beRpL4Osf5F8Of22RS6x5qbuCFmRx7Q5q', N'Admin', 1);

DECLARE @Accounts TABLE (
    Username      NVARCHAR (60) ,
    Email         NVARCHAR (254),
    Role          NVARCHAR (20) ,
    EmployeeEmail NVARCHAR (254));

INSERT  @Accounts
VALUES (N'hr', N'hr@peoplehub.test', N'HR', N'hr@peoplehub.test'),
       (N'manager1', N'manager1@peoplehub.test', N'Manager', N'manager1@peoplehub.test'),
       (N'manager2', N'manager2@peoplehub.test', N'Manager', N'manager2@peoplehub.test'),
       (N'staff1', N'staff1@peoplehub.test', N'Staff', N'staff1@peoplehub.test'),
       (N'staff2', N'staff2@peoplehub.test', N'Staff', N'staff2@peoplehub.test'),
       (N'staff3', N'staff3@peoplehub.test', N'Staff', N'staff3@peoplehub.test'),
       (N'staff4', N'staff4@peoplehub.test', N'Staff', N'staff4@peoplehub.test'),
       (N'staff5', N'staff5@peoplehub.test', N'Staff', N'staff5@peoplehub.test'),
       (N'staff6', N'staff6@peoplehub.test', N'Staff', N'staff6@peoplehub.test');

INSERT dbo.Users (
    EmpID,
    Username,
    Email,
    PasswordHash,
    Role,
    MustChangePassword
)
SELECT e.EmpID,
       a.Username,
       a.Email,
       N'$2y$10$r0sGJsohN/vQd5dekqP9beRpL4Osf5F8Of22RS6x5qbuCFmRx7Q5q',
       a.Role,
       1
FROM   @Accounts AS a
       INNER JOIN
       dbo.Employees AS e
       ON e.Email = a.EmployeeEmail
WHERE  NOT EXISTS (SELECT 1
                   FROM   dbo.Users AS u
                   WHERE  u.Username = a.Username);

IF NOT EXISTS (SELECT 1
               FROM   dbo.PayrollSettings
               WHERE  SettingsID = 1)
    INSERT  dbo.PayrollSettings (
        SettingsID,
        StandardHoursPerMonth,
        OvertimeMultiplier,
        AllowanceRate,
        CurrencyCode
    )
    VALUES (1, 160, 1.50, 0.05, 'CAD');

IF NOT EXISTS (SELECT 1
               FROM   dbo.LeaveTypes
               WHERE  Code = N'ANNUAL')
    INSERT  dbo.LeaveTypes (
        Code,
        Name,
        IsPaid,
        DeductBalance,
        AnnualAllowance
    )
    VALUES (N'ANNUAL', N'Annual', 1, 1, 18);

IF NOT EXISTS (SELECT 1
               FROM   dbo.LeaveTypes
               WHERE  Code = N'SICK')
    INSERT  dbo.LeaveTypes (
        Code,
        Name,
        IsPaid,
        DeductBalance,
        AnnualAllowance
    )
    VALUES (N'SICK', N'Sick', 1, 0, 10);

IF NOT EXISTS (SELECT 1
               FROM   dbo.LeaveTypes
               WHERE  Code = N'PERSONAL')
    INSERT  dbo.LeaveTypes (
        Code,
        Name,
        IsPaid,
        DeductBalance,
        AnnualAllowance
    )
    VALUES (N'PERSONAL', N'Personal', 1, 1, 3);

IF NOT EXISTS (SELECT 1
               FROM   dbo.LeaveTypes
               WHERE  Code = N'UNPAID')
    INSERT  dbo.LeaveTypes (
        Code,
        Name,
        IsPaid,
        DeductBalance,
        AnnualAllowance
    )
    VALUES (N'UNPAID', N'Unpaid', 0, 0, NULL);

IF NOT EXISTS (SELECT 1
               FROM   dbo.LeaveTypes
               WHERE  Code = N'PARENTAL')
    INSERT  dbo.LeaveTypes (
        Code,
        Name,
        IsPaid,
        DeductBalance,
        AnnualAllowance
    )
    VALUES (N'PARENTAL', N'Parental', 1, 0, NULL);

IF NOT EXISTS (SELECT 1
               FROM   dbo.Holidays
               WHERE  HolidayDate = '2026-10-12')
    INSERT  dbo.Holidays (
        HolidayDate,
        HolidayName
    )
    VALUES ('2026-10-12', N'Thanksgiving');

IF NOT EXISTS (SELECT 1
               FROM   dbo.Holidays
               WHERE  HolidayDate = '2026-11-11')
    INSERT  dbo.Holidays (
        HolidayDate,
        HolidayName
    )
    VALUES ('2026-11-11', N'Remembrance Day');

IF NOT EXISTS (SELECT 1
               FROM   dbo.TaxBrackets
               WHERE  TaxYear = 2026
                      AND LowerLimit = 0)
    BEGIN
        INSERT  dbo.TaxBrackets (
            TaxYear,
            LowerLimit,
            UpperLimit,
            Rate
        )
        VALUES                  
        (2026, 0, 55867, 0.150000),
        (2026, 55867, 111733, 0.205000),
        (2026, 111733, 173205, 0.260000),
        (2026, 173205, 246752, 0.290000),
        (2026, 246752, NULL, 0.330000);
    END;

WITH Dates
AS   (SELECT CONVERT (DATE, '2026-10-01') AS WorkDate
      UNION ALL
      SELECT DATEADD(day, 1, WorkDate)
      FROM   Dates
      WHERE  WorkDate < '2026-11-30')
INSERT dbo.Attendance (
    EmpID,
    WorkDate,
    CheckIn,
    CheckOut,
    OvertimeHours,
    OvertimeApproved,
    IsUnexcusedAbsence,
    Notes
)
SELECT e.EmpID,
       d.WorkDate,
       CASE WHEN e.Email = N'staff6@peoplehub.test'
                AND d.WorkDate = '2026-10-22' THEN NULL ELSE '09:00' END,
       CASE WHEN e.Email = N'staff6@peoplehub.test'
                AND d.WorkDate = '2026-10-22' THEN NULL ELSE '17:00' END,
       CASE WHEN e.Email = N'staff1@peoplehub.test'
                AND d.WorkDate = '2026-10-05' THEN 2.00 WHEN e.Email = N'staff2@peoplehub.test'
                AND d.WorkDate = '2026-11-05' THEN 1.50 ELSE 0 END,
       CASE WHEN e.Email = N'staff1@peoplehub.test'
                 AND d.WorkDate = '2026-10-05' THEN 1 ELSE 0 END,
       CASE WHEN e.Email = N'staff6@peoplehub.test'
                 AND d.WorkDate = '2026-10-22' THEN 1 ELSE 0 END,
       CASE WHEN e.Email = N'staff2@peoplehub.test'
                 AND d.WorkDate = '2026-11-05' THEN N'Overtime awaiting approval' ELSE NULL END
FROM   Dates AS d
       CROSS JOIN dbo.Employees AS e
WHERE  e.Status = N'Active'
       AND e.DeletedAt IS NULL
       AND e.HireDate <= d.WorkDate
       AND dbo.fn_WorkingDays(d.WorkDate, d.WorkDate) = 1
       AND NOT EXISTS (SELECT 1
                       FROM   dbo.Holidays AS h
                       WHERE  h.HolidayDate = d.WorkDate
                              AND h.IsActive = 1)
       AND NOT EXISTS (SELECT 1
                       FROM   dbo.Attendance AS a
                       WHERE  a.EmpID = e.EmpID
                              AND a.WorkDate = d.WorkDate)
OPTION (MAXRECURSION 100);

DECLARE @HrID AS INT = (SELECT UserID
                        FROM   dbo.Users
                        WHERE  Username = N'hr');

DECLARE @Staff1 AS INT = (SELECT EmpID
                          FROM   dbo.Employees
                          WHERE  Email = N'staff1@peoplehub.test');

DECLARE @Staff2 AS INT = (SELECT EmpID
                          FROM   dbo.Employees
                          WHERE  Email = N'staff2@peoplehub.test');

DECLARE @Staff3 AS INT = (SELECT EmpID
                          FROM   dbo.Employees
                          WHERE  Email = N'staff3@peoplehub.test');

DECLARE @Staff4 AS INT = (SELECT EmpID
                          FROM   dbo.Employees
                          WHERE  Email = N'staff4@peoplehub.test');

DECLARE @Staff5 AS INT = (SELECT EmpID
                          FROM   dbo.Employees
                          WHERE  Email = N'staff5@peoplehub.test');

IF NOT EXISTS (SELECT 1
               FROM   dbo.LeaveRequests
               WHERE  EmpID = @Staff1
                      AND StartDate = '2026-11-30')
    INSERT dbo.LeaveRequests (
        EmpID,
        LeaveTypeID,
        StartDate,
        EndDate,
        DaysCount,
        Reason,
        Status
    )
    SELECT @Staff1,
           LeaveTypeID,
           '2026-11-30',
           '2026-12-02',
           dbo.fn_WorkingDays('2026-11-30', '2026-12-02'),
           N'Family appointment',
           N'Pending'
    FROM   dbo.LeaveTypes
    WHERE  Code = N'ANNUAL';

IF NOT EXISTS (SELECT 1
               FROM   dbo.LeaveRequests
               WHERE  EmpID = @Staff2
                      AND StartDate = '2026-10-26')
    BEGIN
        INSERT dbo.LeaveRequests (
            EmpID,
            LeaveTypeID,
            StartDate,
            EndDate,
            DaysCount,
            Reason,
            Status
        )
        SELECT @Staff2,
               LeaveTypeID,
               '2026-10-26',
               '2026-10-27',
               dbo.fn_WorkingDays('2026-10-26', '2026-10-27'),
               N'Fall break',
               N'Pending'
        FROM   dbo.LeaveTypes
        WHERE  Code = N'ANNUAL';
        UPDATE dbo.LeaveRequests
        SET    Status     = N'Approved',
               ReviewedBy = @HrID,
               ReviewedAt = SYSUTCDATETIME()
        WHERE  EmpID = @Staff2
               AND StartDate = '2026-10-26'
               AND Status = N'Pending';
    END

IF NOT EXISTS (SELECT 1
               FROM   dbo.LeaveRequests
               WHERE  EmpID = @Staff3
               AND StartDate = '2026-11-16')
    BEGIN
        INSERT dbo.LeaveRequests (
            EmpID,
            LeaveTypeID,
            StartDate,
            EndDate,
            DaysCount,
            Reason,
            Status
        )
        SELECT @Staff3,
               LeaveTypeID,
               '2026-11-16',
               '2026-11-17',
               dbo.fn_WorkingDays('2026-11-16', '2026-11-17'),
               N'Cancelled trip',
               N'Pending'
        FROM   dbo.LeaveTypes
        WHERE  Code = N'ANNUAL';
        UPDATE dbo.LeaveRequests
        SET    Status     = N'Approved',
               ReviewedBy = @HrID,
               ReviewedAt = SYSUTCDATETIME()
        WHERE  EmpID = @Staff3
               AND StartDate = '2026-11-16'
               AND Status = N'Pending';
        UPDATE dbo.LeaveRequests
        SET    Status    = N'Cancelled',
               UpdatedAt = SYSUTCDATETIME()
        WHERE  EmpID = @Staff3
               AND StartDate = '2026-11-16'
               AND Status = N'Approved';
    END

IF NOT EXISTS (SELECT 1
               FROM   dbo.LeaveRequests
               WHERE  EmpID = @Staff4
                      AND StartDate = '2026-11-02')
    BEGIN
        INSERT dbo.LeaveRequests (
            EmpID,
            LeaveTypeID,
            StartDate,
            EndDate,
            DaysCount,
            Reason,
            Status
        )
        SELECT @Staff4,
               LeaveTypeID,
               '2026-11-02',
               '2026-11-03',
               dbo.fn_WorkingDays('2026-11-02', '2026-11-03'),
               N'Personal request',
               N'Pending'
        FROM   dbo.LeaveTypes
        WHERE  Code = N'PERSONAL';
        UPDATE dbo.LeaveRequests
        SET    Status     = N'Rejected',
               ReviewedBy = @HrID,
               ReviewedAt = SYSUTCDATETIME()
        WHERE  EmpID = @Staff4
               AND StartDate = '2026-11-02'
               AND Status = N'Pending';
    END

IF NOT EXISTS (SELECT 1
               FROM   dbo.LeaveRequests
               WHERE  EmpID = @Staff5
                      AND StartDate = '2026-11-18')
    BEGIN
        INSERT dbo.LeaveRequests (
            EmpID,
            LeaveTypeID,
            StartDate,
            EndDate,
            DaysCount,
            Reason,
            Status
        )
        SELECT @Staff5,
               LeaveTypeID,
               '2026-11-18',
               '2026-11-19',
               dbo.fn_WorkingDays('2026-11-18', '2026-11-19'),
               N'Unpaid personal leave',
               N'Pending'
        FROM   dbo.LeaveTypes
        WHERE  Code = N'UNPAID';
        UPDATE dbo.LeaveRequests
        SET    Status     = N'Approved',
               ReviewedBy = @HrID,
               ReviewedAt = SYSUTCDATETIME()
        WHERE  EmpID = @Staff5
               AND StartDate = '2026-11-18'
               AND Status = N'Pending';
    END

GO
PRINT N'PeopleHub demo seed completed. Demo password for all accounts: password (change at first sign-in).';
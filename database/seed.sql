/*
  SQL Server master/reference data only.
  Does not create employee, user, attendance, leave, or payroll test records.
*/
USE HR_PeopleHub;
GO
SET ANSI_NULLS ON;
GO
SET QUOTED_IDENTIFIER ON;
GO
SET NOCOUNT ON;
GO

IF NOT EXISTS (SELECT 1 FROM dbo.Departments WHERE DeptName = N'People Operations')
    INSERT dbo.Departments (DeptName, Description)
    VALUES (N'People Operations', N'Human resources and employee services');

IF NOT EXISTS (SELECT 1 FROM dbo.Departments WHERE DeptName = N'Engineering')
    INSERT dbo.Departments (DeptName, Description)
    VALUES (N'Engineering', N'Product engineering and technology');

IF NOT EXISTS (SELECT 1 FROM dbo.Departments WHERE DeptName = N'Finance')
    INSERT dbo.Departments (DeptName, Description)
    VALUES (N'Finance', N'Finance and business operations');

IF NOT EXISTS (SELECT 1 FROM dbo.PayrollSettings WHERE SettingsID = 1)
    INSERT dbo.PayrollSettings (SettingsID, StandardHoursPerMonth, OvertimeMultiplier, AllowanceRate, CurrencyCode)
    VALUES (1, 160, 1.50, 0.05, 'CAD');

IF NOT EXISTS (SELECT 1 FROM dbo.LeaveTypes WHERE Code = N'ANNUAL')
    INSERT dbo.LeaveTypes (Code, Name, IsPaid, DeductBalance, AnnualAllowance)
    VALUES (N'ANNUAL', N'Annual', 1, 1, 18);

IF NOT EXISTS (SELECT 1 FROM dbo.LeaveTypes WHERE Code = N'SICK')
    INSERT dbo.LeaveTypes (Code, Name, IsPaid, DeductBalance, AnnualAllowance)
    VALUES (N'SICK', N'Sick', 1, 0, 10);

IF NOT EXISTS (SELECT 1 FROM dbo.LeaveTypes WHERE Code = N'PERSONAL')
    INSERT dbo.LeaveTypes (Code, Name, IsPaid, DeductBalance, AnnualAllowance)
    VALUES (N'PERSONAL', N'Personal', 1, 1, 3);

IF NOT EXISTS (SELECT 1 FROM dbo.LeaveTypes WHERE Code = N'UNPAID')
    INSERT dbo.LeaveTypes (Code, Name, IsPaid, DeductBalance, AnnualAllowance)
    VALUES (N'UNPAID', N'Unpaid', 0, 0, NULL);

IF NOT EXISTS (SELECT 1 FROM dbo.LeaveTypes WHERE Code = N'PARENTAL')
    INSERT dbo.LeaveTypes (Code, Name, IsPaid, DeductBalance, AnnualAllowance)
    VALUES (N'PARENTAL', N'Parental', 1, 0, NULL);

IF NOT EXISTS (SELECT 1 FROM dbo.Holidays WHERE HolidayDate = '2026-10-12')
    INSERT dbo.Holidays (HolidayDate, HolidayName)
    VALUES ('2026-10-12', N'Thanksgiving');

IF NOT EXISTS (SELECT 1 FROM dbo.Holidays WHERE HolidayDate = '2026-11-11')
    INSERT dbo.Holidays (HolidayDate, HolidayName)
    VALUES ('2026-11-11', N'Remembrance Day');

IF NOT EXISTS (SELECT 1 FROM dbo.TaxBrackets WHERE TaxYear = 2026 AND LowerLimit = 0)
BEGIN
    INSERT dbo.TaxBrackets (TaxYear, LowerLimit, UpperLimit, Rate)
    VALUES
        (2026, 0, 55867, 0.150000),
        (2026, 55867, 111733, 0.205000),
        (2026, 111733, 173205, 0.260000),
        (2026, 173205, 246752, 0.290000),
        (2026, 246752, NULL, 0.330000);
END;
GO

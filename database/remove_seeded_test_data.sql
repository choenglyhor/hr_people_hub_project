/*
  Permanently remove PeopleHub's former @peoplehub.test demo/test people and
  their related test transactions from an existing SQL Server database.
  Real employee and transaction rows with other email addresses are preserved.
*/
USE HR_PeopleHub;
GO
SET XACT_ABORT ON;
GO

BEGIN TRY
    BEGIN TRANSACTION;

    DECLARE @EmpIDs TABLE (EmpID int PRIMARY KEY);
    DECLARE @UserIDs TABLE (UserID int PRIMARY KEY);
    DECLARE @RunIDs TABLE (RunID bigint PRIMARY KEY);

    INSERT @EmpIDs(EmpID)
    SELECT EmpID
    FROM dbo.Employees
    WHERE Email LIKE N'%@peoplehub.test';

    INSERT @UserIDs(UserID)
    SELECT UserID
    FROM dbo.Users
    WHERE Email LIKE N'%@peoplehub.test'
       OR EmpID IN (SELECT EmpID FROM @EmpIDs);

    INSERT @RunIDs(RunID)
    SELECT DISTINCT p.RunID
    FROM dbo.Payroll AS p
    JOIN @EmpIDs AS testEmployee ON testEmployee.EmpID = p.EmpID
    WHERE NOT EXISTS (
        SELECT 1
        FROM dbo.Payroll AS otherPayroll
        WHERE otherPayroll.RunID = p.RunID
          AND NOT EXISTS (SELECT 1 FROM @EmpIDs AS otherTestEmployee WHERE otherTestEmployee.EmpID = otherPayroll.EmpID)
    );

    DELETE testToken
    FROM dbo.personal_access_tokens AS testToken
    WHERE EXISTS (
        SELECT 1
        FROM @UserIDs AS testUser
        WHERE testUser.UserID = testToken.tokenable_id
          AND testToken.tokenable_type = N'App\Models\User'
    );

    /* Disable former sample accounts without breaking reviewer/audit references. */
    UPDATE u
    SET EmpID = NULL,
        IsActive = 0,
        DeletedAt = COALESCE(DeletedAt, SYSUTCDATETIME()),
        UpdatedAt = SYSUTCDATETIME()
    FROM dbo.Users AS u
    JOIN @UserIDs AS testUser ON testUser.UserID = u.UserID;

    /* Keep non-test staff rows valid if they reported to a seeded manager. */
    UPDATE e
    SET ManagerEmpID = NULL
    FROM dbo.Employees AS e
    WHERE e.DeletedAt IS NULL
      AND NOT EXISTS (SELECT 1 FROM @EmpIDs AS testEmployee WHERE testEmployee.EmpID = e.EmpID)
      AND EXISTS (SELECT 1 FROM @EmpIDs AS testManager WHERE testManager.EmpID = e.ManagerEmpID);

    DELETE a
    FROM dbo.Attendance AS a
    JOIN @EmpIDs AS testEmployee ON testEmployee.EmpID = a.EmpID;

    DELETE lr
    FROM dbo.LeaveRequests AS lr
    JOIN @EmpIDs AS testEmployee ON testEmployee.EmpID = lr.EmpID;

    DELETE p
    FROM dbo.Payroll AS p
    JOIN @EmpIDs AS testEmployee ON testEmployee.EmpID = p.EmpID;

    DELETE r
    FROM dbo.PayrollRuns AS r
    JOIN @RunIDs AS testRun ON testRun.RunID = r.RunID;

    DELETE sh
    FROM dbo.SalaryHistory AS sh
    JOIN @EmpIDs AS testEmployee ON testEmployee.EmpID = sh.EmpID;

    DELETE e
    FROM dbo.Employees AS e
    JOIN @EmpIDs AS testEmployee ON testEmployee.EmpID = e.EmpID;

    COMMIT TRANSACTION;
    PRINT N'PeopleHub @peoplehub.test demo/test records were removed.';
END TRY
BEGIN CATCH
    IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;
    THROW;
END CATCH;
GO

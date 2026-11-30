/*
  Repair demo accounts created with the invalid temporary-password hash
  used by an earlier version of seed.sql. Changed passwords are preserved.
*/
SET ANSI_NULLS ON;
GO
SET QUOTED_IDENTIFIER ON;
GO

IF DB_ID(N'HR_PeopleHub') IS NULL
BEGIN
    THROW 50000, N'HR_PeopleHub does not exist. Run database/schema.sql first.', 1;
END
GO

USE HR_PeopleHub;
GO

UPDATE dbo.Users
SET PasswordHash = N'$2y$10$r0sGJsohN/vQd5dekqP9beRpL4Osf5F8Of22RS6x5qbuCFmRx7Q5q',
    MustChangePassword = 1,
    FailedLoginAttempts = 0,
    LockoutUntil = NULL
WHERE Username IN (
    N'admin', N'hr', N'manager1', N'manager2',
    N'staff1', N'staff2', N'staff3', N'staff4', N'staff5', N'staff6'
)
  AND MustChangePassword = 1
  AND PasswordHash = N'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
GO

PRINT N'Demo accounts using the old invalid hash were repaired; accounts with changed passwords were left untouched.';
GO

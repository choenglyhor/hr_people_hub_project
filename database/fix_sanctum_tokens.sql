/*
  Align an existing HR_PeopleHub database with Laravel Sanctum's default table name.
  Keeps existing tokens when renaming the older dbo.PersonalAccessTokens table.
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

IF OBJECT_ID(N'dbo.personal_access_tokens', N'U') IS NULL
BEGIN
    IF OBJECT_ID(N'dbo.PersonalAccessTokens', N'U') IS NOT NULL
        EXEC sys.sp_rename N'dbo.PersonalAccessTokens', N'personal_access_tokens', N'OBJECT';
    ELSE
    BEGIN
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
    END
END
GO

IF NOT EXISTS (
    SELECT 1 FROM sys.indexes
    WHERE object_id = OBJECT_ID(N'dbo.personal_access_tokens')
      AND name = N'IX_personal_access_tokens_tokenable'
)
    CREATE INDEX IX_personal_access_tokens_tokenable
        ON dbo.personal_access_tokens(tokenable_type, tokenable_id);
GO

IF NOT EXISTS (
    SELECT 1 FROM sys.indexes
    WHERE object_id = OBJECT_ID(N'dbo.personal_access_tokens')
      AND name = N'IX_personal_access_tokens_expires_at'
)
    CREATE INDEX IX_personal_access_tokens_expires_at
        ON dbo.personal_access_tokens(expires_at);
GO

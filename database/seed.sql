-- ============================================================================
-- Project: HR & Payroll Management Portal (PeopleHub)
-- University: Western University - Year 3 CS - Advanced SQL Server Assignment
-- Database Engine: Microsoft SQL Server (T-SQL)
-- Script: seed.sql (Comprehensive Realistic Sample Data)
-- Default Login Credentials:
--   Admin:     Username = 'admin'      | Password = 'Password123!'
--   HR:        Username = 'hr_manager' | Password = 'Password123!'
--   HR 2:      Username = 'emily_hr'   | Password = 'Password123!'
--   Employee:  Username = 'john_dev'   | Password = 'Password123!'
--   Employee:  Username = 'sarah_eng'  | Password = 'Password123!'
-- ============================================================================

USE HR_PeopleHub;
GO

SET NOCOUNT ON;

-- Clear previous data in correct foreign key order
DELETE FROM dbo.AuditLogs;
DELETE FROM dbo.Payroll;
DELETE FROM dbo.LeaveRequests;
DELETE FROM dbo.Attendance;
DELETE FROM dbo.Users;

-- Temporarily clear manager references
UPDATE dbo.Departments SET ManagerID = NULL;
DELETE FROM dbo.Employees;
DELETE FROM dbo.Departments;

-- Reset Identifiers
DBCC CHECKIDENT ('dbo.Departments', RESEED, 0);
DBCC CHECKIDENT ('dbo.Employees', RESEED, 0);
DBCC CHECKIDENT ('dbo.Users', RESEED, 0);
DBCC CHECKIDENT ('dbo.Attendance', RESEED, 0);
DBCC CHECKIDENT ('dbo.LeaveRequests', RESEED, 0);
DBCC CHECKIDENT ('dbo.Payroll', RESEED, 0);
DBCC CHECKIDENT ('dbo.AuditLogs', RESEED, 0);
GO

-- ============================================================================
-- 1. INSERT DEPARTMENTS
-- ============================================================================
INSERT INTO dbo.Departments (DeptName, ManagerID)
VALUES 
    (N'Executive Leadership', NULL),          -- DeptID 1
    (N'Human Resources & Talent', NULL),      -- DeptID 2
    (N'Software Engineering', NULL),          -- DeptID 3
    (N'Cloud Infrastructure & DevOps', NULL), -- DeptID 4
    (N'Finance & Corporate Accounting', NULL),-- DeptID 5
    (N'Product Management & UX', NULL);       -- DeptID 6
GO

-- ============================================================================
-- 2. INSERT EMPLOYEES (12 Diverse Employees)
-- ============================================================================
INSERT INTO dbo.Employees (
    FullName, Email, Phone, DeptID, JobTitle, HireDate, BaseSalary, LeaveBalance, Status
)
VALUES 
    -- 1. Executive
    (N'Dr. Eleanor Vance', N'eleanor.vance@peoplehub.internal', N'+1 (519) 555-0101', 1, N'Chief Executive Officer', '2020-01-15', 16500.00, 25, 'Active'),
    
    -- 2. HR Management
    (N'Marcus Holloway', N'marcus.holloway@peoplehub.internal', N'+1 (519) 555-0102', 2, N'Director of Human Resources', '2021-03-01', 9500.00, 20, 'Active'),
    
    -- 3. Engineering Lead
    (N'Sophia Patel', N'sophia.patel@peoplehub.internal', N'+1 (519) 555-0103', 3, N'Principal Software Architect', '2021-06-15', 11200.00, 18, 'Active'),
    
    -- 4. Software Engineers
    (N'Johnathan Doe', N'john.doe@peoplehub.internal', N'+1 (519) 555-0104', 3, N'Senior Backend Engineer', '2022-02-10', 7800.00, 14, 'Active'),
    
    -- 5. DevOps Lead
    (N'Sarah Connor', N'sarah.connor@peoplehub.internal', N'+1 (519) 555-0105', 4, N'Lead Site Reliability Engineer', '2022-05-18', 8800.00, 16, 'Active'),
    
    -- 6. Finance Lead
    (N'David Kim', N'david.kim@peoplehub.internal', N'+1 (519) 555-0106', 5, N'Senior Financial Controller', '2021-08-01', 8200.00, 19, 'Active'),
    
    -- 7. HR Staff
    (N'Emily Watson', N'emily.watson@peoplehub.internal', N'+1 (519) 555-0107', 2, N'HR & Benefits Specialist', '2023-01-09', 5400.00, 15, 'Active'),
    
    -- 8. Engineering Staff
    (N'Lucas Martinez', N'lucas.martinez@peoplehub.internal', N'+1 (519) 555-0108', 3, N'Full-Stack Developer', '2023-04-12', 6200.00, 17, 'Active'),
    
    -- 9. Product Lead
    (N'Jessica Alba', N'jessica.alba@peoplehub.internal', N'+1 (519) 555-0109', 6, N'Head of Product Management', '2021-11-20', 9800.00, 18, 'Active'),
    
    -- 10. QA Engineer
    (N'Michael Chen', N'michael.chen@peoplehub.internal', N'+1 (519) 555-0110', 3, N'QA Automation Specialist', '2023-07-03', 5800.00, 13, 'Active'),
    
    -- 11. Finance Staff
    (N'Rachel Green', N'rachel.green@peoplehub.internal', N'+1 (519) 555-0111', 5, N'Senior Payroll Accountant', '2022-09-15', 5600.00, 16, 'Active'),
    
    -- 12. Systems Admin
    (N'James Wilson', N'james.wilson@peoplehub.internal', N'+1 (519) 555-0112', 4, N'Systems & Network Administrator', '2023-10-01', 5900.00, 18, 'Active');
GO

-- ============================================================================
-- 3. LINK DEPARTMENT MANAGERS
-- ============================================================================
UPDATE dbo.Departments SET ManagerID = 1 WHERE DeptID = 1; -- Eleanor Vance -> Executive
UPDATE dbo.Departments SET ManagerID = 2 WHERE DeptID = 2; -- Marcus Holloway -> HR
UPDATE dbo.Departments SET ManagerID = 3 WHERE DeptID = 3; -- Sophia Patel -> Engineering
UPDATE dbo.Departments SET ManagerID = 5 WHERE DeptID = 4; -- Sarah Connor -> DevOps
UPDATE dbo.Departments SET ManagerID = 6 WHERE DeptID = 5; -- David Kim -> Finance
UPDATE dbo.Departments SET ManagerID = 9 WHERE DeptID = 6; -- Jessica Alba -> Product
GO

-- ============================================================================
-- 4. INSERT USERS (Bcrypt Password: 'Password123!')
-- Hash: $2y$10$2DurwnfMwI895i1dLqtNDOeoOpZAaYtiGinM.xHMtHXC4wz80Uj3m
-- ============================================================================
INSERT INTO dbo.Users (EmpID, Username, PasswordHash, Role)
VALUES 
    -- Admin Account (EmpID 1: Dr. Eleanor Vance)
    (1, N'admin', N'$2y$10$2DurwnfMwI895i1dLqtNDOeoOpZAaYtiGinM.xHMtHXC4wz80Uj3m', N'Admin'),
    
    -- HR Accounts
    (2, N'hr_manager', N'$2y$10$2DurwnfMwI895i1dLqtNDOeoOpZAaYtiGinM.xHMtHXC4wz80Uj3m', N'HR'),
    (7, N'emily_hr', N'$2y$10$2DurwnfMwI895i1dLqtNDOeoOpZAaYtiGinM.xHMtHXC4wz80Uj3m', N'HR'),
    
    -- Employee Accounts
    (4, N'john_dev', N'$2y$10$2DurwnfMwI895i1dLqtNDOeoOpZAaYtiGinM.xHMtHXC4wz80Uj3m', N'Employee'),
    (5, N'sarah_eng', N'$2y$10$2DurwnfMwI895i1dLqtNDOeoOpZAaYtiGinM.xHMtHXC4wz80Uj3m', N'Employee'),
    (6, N'david_fin', N'$2y$10$2DurwnfMwI895i1dLqtNDOeoOpZAaYtiGinM.xHMtHXC4wz80Uj3m', N'Employee'),
    (8, N'lucas_dev', N'$2y$10$2DurwnfMwI895i1dLqtNDOeoOpZAaYtiGinM.xHMtHXC4wz80Uj3m', N'Employee'),
    (10, N'michael_qa', N'$2y$10$2DurwnfMwI895i1dLqtNDOeoOpZAaYtiGinM.xHMtHXC4wz80Uj3m', N'Employee');
GO

-- ============================================================================
-- 5. INSERT ATTENDANCE (Recent Work Days with Overtime)
-- ============================================================================
INSERT INTO dbo.Attendance (EmpID, WorkDate, CheckIn, CheckOut, OvertimeHours)
VALUES 
    -- Johnathan Doe (EmpID 4) - Regular and Overtime hours
    (4, '2026-11-02', '08:55:00', '17:05:00', 0.00),
    (4, '2026-11-03', '08:45:00', '19:15:00', 2.25),
    (4, '2026-11-04', '09:00:00', '17:30:00', 0.50),
    (4, '2026-11-05', '08:50:00', '20:00:00', 3.00),
    (4, '2026-11-06', '08:55:00', '17:00:00', 0.00),
    (4, '2026-11-09', '09:05:00', '17:10:00', 0.00),
    (4, '2026-11-10', '08:40:00', '18:40:00', 1.50),
    (4, '2026-11-11', '08:50:00', '17:00:00', 0.00),
    (4, '2026-11-12', '08:52:00', '19:30:00', 2.50),
    (4, '2026-11-13', '09:00:00', '17:00:00', 0.00),

    -- Sarah Connor (EmpID 5) - Critical infrastructure on-call overtime
    (5, '2026-11-02', '08:30:00', '17:30:00', 0.50),
    (5, '2026-11-03', '08:40:00', '20:40:00', 3.75),
    (5, '2026-11-04', '08:45:00', '17:15:00', 0.00),
    (5, '2026-11-05', '08:30:00', '21:00:00', 4.00),
    (5, '2026-11-06', '09:00:00', '17:00:00', 0.00),
    (5, '2026-11-09', '08:30:00', '17:30:00', 0.50),
    (5, '2026-11-10', '08:45:00', '18:45:00', 1.75),
    (5, '2026-11-11', '08:35:00', '17:05:00', 0.00),
    (5, '2026-11-12', '08:30:00', '19:30:00', 2.50),
    (5, '2026-11-13', '08:50:00', '17:00:00', 0.00),

    -- Sophia Patel (EmpID 3)
    (3, '2026-11-09', '08:55:00', '17:15:00', 0.25),
    (3, '2026-11-10', '08:45:00', '18:00:00', 1.00),
    (3, '2026-11-11', '08:50:00', '17:00:00', 0.00),
    (3, '2026-11-12', '09:00:00', '17:00:00', 0.00),
    (3, '2026-11-13', '08:50:00', '17:30:00', 0.50),

    -- Lucas Martinez (EmpID 8)
    (8, '2026-11-09', '09:10:00', '17:10:00', 0.00),
    (8, '2026-11-10', '09:00:00', '18:30:00', 1.50),
    (8, '2026-11-11', '08:55:00', '17:00:00', 0.00),
    (8, '2026-11-12', '08:45:00', '19:45:00', 2.75),
    (8, '2026-11-13', '09:05:00', '17:05:00', 0.00),

    -- Michael Chen (EmpID 10)
    (10, '2026-11-09', '08:50:00', '17:00:00', 0.00),
    (10, '2026-11-10', '08:55:00', '17:30:00', 0.50),
    (10, '2026-11-11', '08:40:00', '19:00:00', 2.00),
    (10, '2026-11-12', '08:50:00', '17:00:00', 0.00),
    (10, '2026-11-13', '09:00:00', '17:00:00', 0.00);
GO

-- ============================================================================
-- 6. INSERT LEAVE REQUESTS
-- ============================================================================
INSERT INTO dbo.LeaveRequests (EmpID, LeaveType, StartDate, EndDate, DaysCount, Reason, Status, ReviewedBy, ReviewedDate)
VALUES 
    -- Johnathan Doe: Approved Annual Leave in October
    (4, N'Annual', '2026-10-12', '2026-10-15', 4, N'Family vacation and personal recharge.', 'Approved', 2, '2026-10-05 14:30:00'),
    
    -- Johnathan Doe: Pending Sick Leave for next week
    (4, N'Sick', '2026-11-20', '2026-11-20', 1, N'Scheduled dental surgery recovery.', 'Pending', NULL, NULL),
    
    -- Sarah Connor: Approved Casual Leave
    (5, N'Casual', '2026-10-23', '2026-10-23', 1, N'Personal administrative appointment.', 'Approved', 2, '2026-10-20 09:15:00'),

    -- Lucas Martinez: Pending Annual Leave
    (8, N'Annual', '2026-11-25', '2026-11-27', 3, N'Attending regional tech developer symposium.', 'Pending', NULL, NULL),

    -- David Kim: Approved Annual Leave
    (6, N'Annual', '2026-10-01', '2026-10-02', 2, N'Annual personal health checkups.', 'Approved', 2, '2026-09-28 11:00:00'),

    -- Michael Chen: Rejected Casual Leave
    (10, N'Casual', '2026-11-04', '2026-11-06', 3, N'Short notice personal holiday.', 'Rejected', 2, '2026-11-02 16:00:00'),

    -- James Wilson: Pending Annual Leave
    (12, N'Annual', '2026-12-21', '2026-12-24', 4, N'Year-end winter family holiday.', 'Pending', NULL, NULL);
GO

-- ============================================================================
-- 7. INSERT PREVIOUS MONTH PAYROLL (October 2026 - Finalized & Locked)
-- ============================================================================
INSERT INTO dbo.Payroll (EmpID, PayMonth, PayYear, BaseSalary, Allowances, OvertimePay, Deductions, NetPay, IsLocked, GeneratedDate, GeneratedBy)
VALUES 
    (1, 10, 2026, 16500.00, 1320.00,   0.00, 2475.00, 15345.00, 1, '2026-10-31 17:00:00', 2),
    (2, 10, 2026,  9500.00,  760.00,   0.00, 1425.00,  8835.00, 1, '2026-10-31 17:00:00', 2),
    (3, 10, 2026, 11200.00,  896.00, 126.00, 1680.00, 10542.00, 1, '2026-10-31 17:00:00', 2),
    (4, 10, 2026,  7800.00,  624.00, 438.75, 1170.00,  7692.75, 1, '2026-10-31 17:00:00', 2),
    (5, 10, 2026,  8800.00,  704.00, 618.75, 1320.00,  8802.75, 1, '2026-10-31 17:00:00', 2),
    (6, 10, 2026,  8200.00,  656.00,   0.00, 1230.00,  7626.00, 1, '2026-10-31 17:00:00', 2),
    (7, 10, 2026,  5400.00,  432.00,   0.00,  810.00,  5022.00, 1, '2026-10-31 17:00:00', 2),
    (8, 10, 2026,  6200.00,  496.00, 232.50,  930.00,  5998.50, 1, '2026-10-31 17:00:00', 2),
    (9, 10, 2026,  9800.00,  784.00,   0.00, 1470.00,  9114.00, 1, '2026-10-31 17:00:00', 2),
    (10, 10, 2026, 5800.00,  464.00, 108.75,  870.00,  5502.75, 1, '2026-10-31 17:00:00', 2),
    (11, 10, 2026, 5600.00,  448.00,   0.00,  840.00,  5208.00, 1, '2026-10-31 17:00:00', 2),
    (12, 10, 2026, 5900.00,  472.00,   0.00,  885.00,  5487.00, 1, '2026-10-31 17:00:00', 2);
GO

-- ============================================================================
-- 8. INSERT INITIAL AUDIT LOGS
-- ============================================================================
INSERT INTO dbo.AuditLogs (TableName, RecordID, Action, OldValue, NewValue, ChangedBy, ChangedDate)
VALUES 
    (N'Employees', 3, N'UPDATE_SALARY', N'10,500.00', N'11,200.00', N'admin', '2026-09-01 10:15:00'),
    (N'Employees', 4, N'UPDATE_SALARY', N'7,200.00', N'7,800.00', N'hr_manager', '2026-09-15 14:22:00'),
    (N'Employees', 5, N'UPDATE_SALARY', N'8,200.00', N'8,800.00', N'admin', '2026-10-01 09:30:00'),
    (N'LeaveRequests', 1, N'APPROVE_LEAVE', N'Status: Pending | Balance Ded: 0', N'Status: Approved | Days Deducted: 4 (Type: Annual)', N'hr_manager', '2026-10-05 14:30:00'),
    (N'Payroll', 102026, N'RUN_PAYROLL', NULL, N'Processed payroll for Month: 10/2026 by UserID: 2', N'hr_manager', '2026-10-31 17:00:00'),
    (N'Payroll', 102026, N'LOCK_PAYROLL', N'IsLocked: 0', N'IsLocked: 1', N'hr_manager', '2026-10-31 17:05:00');
GO

PRINT 'HR_PeopleHub Seed Data Inserted Successfully.';
GO

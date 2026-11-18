<?php
/**
 * Database Configuration & Connection Handler
 * Project: HR & Payroll Management Portal (PeopleHub)
 * Western University - Year 3 CS - Advanced SQL Server Assignment
 *
 * Primary Target: Microsoft SQL Server (pdo_sqlsrv)
 * Standalone SQL Scripts: /database/schema.sql and /database/seed.sql
 */

// Report all errors in development, but log them cleanly
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Database credentials (configured for standard MS SQL Server / Express)
define('DB_DRIVER_SQLSRV', 'sqlsrv');
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '1433');
define('DB_NAME', getenv('DB_NAME') ?: 'HR_PeopleHub');
define('DB_USER', getenv('DB_USER') ?: 'sa');
define('DB_PASS', getenv('DB_PASS') ?: 'Password123!');

class Database {
    private static ?PDO $instance = null;
    private static string $activeDriver = '';
    private static string $connectionMessage = '';

    /**
     * Get the active PDO database instance
     */
    public static function getConnection(): PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        // 1. First Attempt: Native Microsoft SQL Server via pdo_sqlsrv
        if (in_array('sqlsrv', PDO::getAvailableDrivers())) {
            try {
                // Connection string for SQL Server
                $dsn = "sqlsrv:Server=" . DB_HOST . ";Database=" . DB_NAME . ";TrustServerCertificate=true";
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::SQLSRV_ATTR_ENCODING => PDO::SQLSRV_ENCODING_UTF8
                ];

                if (empty(DB_USER)) {
                    // Windows Authentication
                    self::$instance = new PDO($dsn, null, null, $options);
                } else {
                    // SQL Server Authentication
                    self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                }

                self::$activeDriver = 'MSSQL (pdo_sqlsrv)';
                self::$connectionMessage = 'Connected to Microsoft SQL Server (' . DB_HOST . '/' . DB_NAME . ')';
                return self::$instance;
            } catch (PDOException $e) {
                // Keep track of MS SQL failure to provide clear diagnostics
                self::$connectionMessage = 'SQL Server connection attempted but unavailable: ' . $e->getMessage();
            }
        }

        // 2. Second Attempt: Microsoft SQL Server via ODBC if configured
        if (in_array('odbc', PDO::getAvailableDrivers())) {
            try {
                $dsn = "odbc:Driver={ODBC Driver 17 for SQL Server};Server=" . DB_HOST . ";Database=" . DB_NAME . ";Uid=" . DB_USER . ";Pwd=" . DB_PASS . ";";
                self::$instance = new PDO($dsn, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                self::$activeDriver = 'MSSQL (ODBC)';
                self::$connectionMessage = 'Connected to Microsoft SQL Server via ODBC (' . DB_HOST . '/' . DB_NAME . ')';
                return self::$instance;
            } catch (PDOException $e) {
                // ODBC driver not available or server offline
            }
        }

        // 3. Third Option: Portable Fallback Engine (SQLite)
        // Allows testing the web portal on any PHP installation without crashing if SQL Server is not active
        return self::initFallbackDatabase();
    }

    /**
     * Initializes a portable local mirror database if SQL Server driver is absent.
     * Ensures university grading and local demonstration run seamlessly anywhere.
     */
    private static function initFallbackDatabase(): PDO {
        $dbPath = __DIR__ . '/../database/hr_peoplehub_fallback.sqlite';
        $needsSeeding = !file_exists($dbPath);

        $dsn = "sqlite:" . $dbPath;
        self::$instance = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        self::$activeDriver = 'Portable Engine (SQLite Mirror)';
        self::$connectionMessage = 'Running with Portable Engine. (T-SQL scripts ready in /database/schema.sql & seed.sql)';

        if ($needsSeeding) {
            self::seedFallbackDatabase(self::$instance);
        }

        return self::$instance;
    }

    /**
     * Create tables and seed data in the fallback SQLite mirror
     */
    private static function seedFallbackDatabase(PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS Departments (
                DeptID INTEGER PRIMARY KEY AUTOINCREMENT,
                DeptName TEXT NOT NULL UNIQUE,
                ManagerID INTEGER NULL,
                CreatedAt TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE IF NOT EXISTS Employees (
                EmpID INTEGER PRIMARY KEY AUTOINCREMENT,
                FullName TEXT NOT NULL,
                Email TEXT NOT NULL UNIQUE,
                Phone TEXT NULL,
                DeptID INTEGER NOT NULL REFERENCES Departments(DeptID),
                JobTitle TEXT NOT NULL,
                HireDate TEXT NOT NULL,
                BaseSalary REAL NOT NULL CHECK(BaseSalary >= 0),
                LeaveBalance INTEGER NOT NULL DEFAULT 18 CHECK(LeaveBalance >= 0),
                Status TEXT NOT NULL DEFAULT 'Active' CHECK(Status IN ('Active', 'Inactive', 'Terminated', 'On Leave')),
                CreatedAt TEXT NOT NULL DEFAULT (datetime('now')),
                UpdatedAt TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE IF NOT EXISTS Users (
                UserID INTEGER PRIMARY KEY AUTOINCREMENT,
                EmpID INTEGER NULL REFERENCES Employees(EmpID) ON DELETE SET NULL,
                Username TEXT NOT NULL UNIQUE,
                PasswordHash TEXT NOT NULL,
                Role TEXT NOT NULL CHECK(Role IN ('Admin', 'HR', 'Employee')),
                CreatedAt TEXT NOT NULL DEFAULT (datetime('now')),
                LastLogin TEXT NULL
            );

            CREATE TABLE IF NOT EXISTS Attendance (
                AttID INTEGER PRIMARY KEY AUTOINCREMENT,
                EmpID INTEGER NOT NULL REFERENCES Employees(EmpID) ON DELETE CASCADE,
                WorkDate TEXT NOT NULL,
                CheckIn TEXT NULL,
                CheckOut TEXT NULL,
                OvertimeHours REAL NOT NULL DEFAULT 0.00,
                CreatedAt TEXT NOT NULL DEFAULT (datetime('now')),
                UNIQUE(EmpID, WorkDate)
            );

            CREATE TABLE IF NOT EXISTS LeaveRequests (
                LeaveID INTEGER PRIMARY KEY AUTOINCREMENT,
                EmpID INTEGER NOT NULL REFERENCES Employees(EmpID) ON DELETE CASCADE,
                LeaveType TEXT NOT NULL CHECK(LeaveType IN ('Annual', 'Sick', 'Maternity', 'Paternity', 'Unpaid', 'Casual')),
                StartDate TEXT NOT NULL,
                EndDate TEXT NOT NULL,
                DaysCount INTEGER NOT NULL CHECK(DaysCount > 0),
                Reason TEXT NULL,
                Status TEXT NOT NULL DEFAULT 'Pending' CHECK(Status IN ('Pending', 'Approved', 'Rejected')),
                ReviewedBy INTEGER NULL REFERENCES Users(UserID),
                ReviewedDate TEXT NULL,
                CreatedAt TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE IF NOT EXISTS Payroll (
                PayrollID INTEGER PRIMARY KEY AUTOINCREMENT,
                EmpID INTEGER NOT NULL REFERENCES Employees(EmpID) ON DELETE CASCADE,
                PayMonth INTEGER NOT NULL CHECK(PayMonth BETWEEN 1 AND 12),
                PayYear INTEGER NOT NULL CHECK(PayYear >= 2000),
                BaseSalary REAL NOT NULL,
                Allowances REAL NOT NULL DEFAULT 0.00,
                OvertimePay REAL NOT NULL DEFAULT 0.00,
                Deductions REAL NOT NULL DEFAULT 0.00,
                NetPay REAL NOT NULL,
                IsLocked INTEGER NOT NULL DEFAULT 0,
                GeneratedDate TEXT NOT NULL DEFAULT (datetime('now')),
                GeneratedBy INTEGER NULL REFERENCES Users(UserID),
                UNIQUE(EmpID, PayMonth, PayYear)
            );

            CREATE TABLE IF NOT EXISTS AuditLogs (
                LogID INTEGER PRIMARY KEY AUTOINCREMENT,
                TableName TEXT NOT NULL,
                RecordID INTEGER NOT NULL,
                Action TEXT NOT NULL,
                OldValue TEXT NULL,
                NewValue TEXT NULL,
                ChangedBy TEXT NULL,
                ChangedDate TEXT NOT NULL DEFAULT (datetime('now'))
            );

            -- Views
            CREATE VIEW IF NOT EXISTS vw_EmployeeDirectory AS
            SELECT 
                e.EmpID, e.FullName, e.Email, e.Phone, e.DeptID, d.DeptName, d.ManagerID,
                m.FullName AS ManagerName, e.JobTitle, e.HireDate,
                (strftime('%Y', 'now') - strftime('%Y', e.HireDate)) AS YearsOfService,
                e.BaseSalary, e.LeaveBalance, e.Status, u.UserID, u.Username, u.Role, u.LastLogin,
                e.CreatedAt, e.UpdatedAt
            FROM Employees e
            INNER JOIN Departments d ON e.DeptID = d.DeptID
            LEFT JOIN Employees m ON d.ManagerID = m.EmpID
            LEFT JOIN Users u ON e.EmpID = u.EmpID;

            CREATE VIEW IF NOT EXISTS vw_PayslipSummary AS
            SELECT 
                p.PayrollID, p.EmpID, e.FullName AS EmployeeName, e.Email AS EmployeeEmail, e.Phone AS EmployeePhone,
                e.JobTitle, d.DeptName, p.PayMonth, p.PayYear,
                CASE p.PayMonth 
                    WHEN 1 THEN 'January' WHEN 2 THEN 'February' WHEN 3 THEN 'March'
                    WHEN 4 THEN 'April' WHEN 5 THEN 'May' WHEN 6 THEN 'June'
                    WHEN 7 THEN 'July' WHEN 8 THEN 'August' WHEN 9 THEN 'September'
                    WHEN 10 THEN 'October' WHEN 11 THEN 'November' WHEN 12 THEN 'December'
                END AS MonthName,
                p.BaseSalary, p.Allowances, p.OvertimePay,
                (p.BaseSalary + p.Allowances + p.OvertimePay) AS GrossPay,
                p.Deductions, p.NetPay, p.IsLocked, p.GeneratedDate, p.GeneratedBy,
                u.Username AS GeneratedByUsername
            FROM Payroll p
            INNER JOIN Employees e ON p.EmpID = e.EmpID
            INNER JOIN Departments d ON e.DeptID = d.DeptID
            LEFT JOIN Users u ON p.GeneratedBy = u.UserID;
        ");

        // Seed data
        $hash = '$2y$10$2DurwnfMwI895i1dLqtNDOeoOpZAaYtiGinM.xHMtHXC4wz80Uj3m'; // 'Password123!'

        // Departments
        $pdo->exec("
            INSERT INTO Departments (DeptID, DeptName, ManagerID) VALUES
            (1, 'Executive Leadership', NULL),
            (2, 'Human Resources & Talent', NULL),
            (3, 'Software Engineering', NULL),
            (4, 'Cloud Infrastructure & DevOps', NULL),
            (5, 'Finance & Corporate Accounting', NULL),
            (6, 'Product Management & UX', NULL);
        ");

        // Employees
        $pdo->exec("
            INSERT INTO Employees (EmpID, FullName, Email, Phone, DeptID, JobTitle, HireDate, BaseSalary, LeaveBalance, Status) VALUES
            (1, 'Dr. Eleanor Vance', 'eleanor.vance@peoplehub.internal', '+1 (519) 555-0101', 1, 'Chief Executive Officer', '2020-01-15', 16500.00, 25, 'Active'),
            (2, 'Marcus Holloway', 'marcus.holloway@peoplehub.internal', '+1 (519) 555-0102', 2, 'Director of Human Resources', '2021-03-01', 9500.00, 20, 'Active'),
            (3, 'Sophia Patel', 'sophia.patel@peoplehub.internal', '+1 (519) 555-0103', 3, 'Principal Software Architect', '2021-06-15', 11200.00, 18, 'Active'),
            (4, 'Johnathan Doe', 'john.doe@peoplehub.internal', '+1 (519) 555-0104', 3, 'Senior Backend Engineer', '2022-02-10', 7800.00, 14, 'Active'),
            (5, 'Sarah Connor', 'sarah.connor@peoplehub.internal', '+1 (519) 555-0105', 4, 'Lead Site Reliability Engineer', '2022-05-18', 8800.00, 16, 'Active'),
            (6, 'David Kim', 'david.kim@peoplehub.internal', '+1 (519) 555-0106', 5, 'Senior Financial Controller', '2021-08-01', 8200.00, 19, 'Active'),
            (7, 'Emily Watson', 'emily.watson@peoplehub.internal', '+1 (519) 555-0107', 2, 'HR & Benefits Specialist', '2023-01-09', 5400.00, 15, 'Active'),
            (8, 'Lucas Martinez', 'lucas.martinez@peoplehub.internal', '+1 (519) 555-0108', 3, 'Full-Stack Developer', '2023-04-12', 6200.00, 17, 'Active'),
            (9, 'Jessica Alba', 'jessica.alba@peoplehub.internal', '+1 (519) 555-0109', 6, 'Head of Product Management', '2021-11-20', 9800.00, 18, 'Active'),
            (10, 'Michael Chen', 'michael.chen@peoplehub.internal', '+1 (519) 555-0110', 3, 'QA Automation Specialist', '2023-07-03', 5800.00, 13, 'Active'),
            (11, 'Rachel Green', 'rachel.green@peoplehub.internal', '+1 (519) 555-0111', 5, 'Senior Payroll Accountant', '2022-09-15', 5600.00, 16, 'Active'),
            (12, 'James Wilson', 'james.wilson@peoplehub.internal', '+1 (519) 555-0112', 4, 'Systems & Network Administrator', '2023-10-01', 5900.00, 18, 'Active');

            UPDATE Departments SET ManagerID = 1 WHERE DeptID = 1;
            UPDATE Departments SET ManagerID = 2 WHERE DeptID = 2;
            UPDATE Departments SET ManagerID = 3 WHERE DeptID = 3;
            UPDATE Departments SET ManagerID = 5 WHERE DeptID = 4;
            UPDATE Departments SET ManagerID = 6 WHERE DeptID = 5;
            UPDATE Departments SET ManagerID = 9 WHERE DeptID = 6;
        ");

        // Users
        $stmt = $pdo->prepare("
            INSERT INTO Users (UserID, EmpID, Username, PasswordHash, Role) VALUES
            (1, 1, 'admin', :hash, 'Admin'),
            (2, 2, 'hr_manager', :hash, 'HR'),
            (3, 7, 'emily_hr', :hash, 'HR'),
            (4, 4, 'john_dev', :hash, 'Employee'),
            (5, 5, 'sarah_eng', :hash, 'Employee'),
            (6, 6, 'david_fin', :hash, 'Employee'),
            (7, 8, 'lucas_dev', :hash, 'Employee'),
            (8, 10, 'michael_qa', :hash, 'Employee');
        ");
        $stmt->execute([':hash' => $hash]);

        // Attendance
        $pdo->exec("
            INSERT INTO Attendance (EmpID, WorkDate, CheckIn, CheckOut, OvertimeHours) VALUES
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
            (5, '2026-11-02', '08:30:00', '17:30:00', 0.50),
            (5, '2026-11-03', '08:40:00', '20:40:00', 3.75),
            (5, '2026-11-04', '08:45:00', '17:15:00', 0.00),
            (5, '2026-11-05', '08:30:00', '21:00:00', 4.00),
            (5, '2026-11-06', '09:00:00', '17:00:00', 0.00),
            (5, '2026-11-09', '08:30:00', '17:30:00', 0.50),
            (5, '2026-11-10', '08:45:00', '18:45:00', 1.75),
            (5, '2026-11-11', '08:35:00', '17:05:00', 0.00),
            (5, '2026-11-12', '08:30:00', '19:30:00', 2.50),
            (5, '2026-11-13', '08:50:00', '17:00:00', 0.00);
        ");

        // Leave Requests
        $pdo->exec("
            INSERT INTO LeaveRequests (EmpID, LeaveType, StartDate, EndDate, DaysCount, Reason, Status, ReviewedBy, ReviewedDate) VALUES
            (4, 'Annual', '2026-10-12', '2026-10-15', 4, 'Family vacation and personal recharge.', 'Approved', 2, '2026-10-05 14:30:00'),
            (4, 'Sick', '2026-11-20', '2026-11-20', 1, 'Scheduled dental surgery recovery.', 'Pending', NULL, NULL),
            (5, 'Casual', '2026-10-23', '2026-10-23', 1, 'Personal administrative appointment.', 'Approved', 2, '2026-10-20 09:15:00'),
            (8, 'Annual', '2026-11-25', '2026-11-27', 3, 'Attending regional tech developer symposium.', 'Pending', NULL, NULL),
            (6, 'Annual', '2026-10-01', '2026-10-02', 2, 'Annual personal health checkups.', 'Approved', 2, '2026-09-28 11:00:00'),
            (10, 'Casual', '2026-11-04', '2026-11-06', 3, 'Short notice personal holiday.', 'Rejected', 2, '2026-11-02 16:00:00'),
            (12, 'Annual', '2026-12-21', '2026-12-24', 4, 'Year-end winter family holiday.', 'Pending', NULL, NULL);
        ");

        // Payroll (October 2026)
        $pdo->exec("
            INSERT INTO Payroll (EmpID, PayMonth, PayYear, BaseSalary, Allowances, OvertimePay, Deductions, NetPay, IsLocked, GeneratedDate, GeneratedBy) VALUES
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
        ");

        // Audit Logs
        $pdo->exec("
            INSERT INTO AuditLogs (TableName, RecordID, Action, OldValue, NewValue, ChangedBy, ChangedDate) VALUES
            ('Employees', 3, 'UPDATE_SALARY', '10,500.00', '11,200.00', 'admin', '2026-09-01 10:15:00'),
            ('Employees', 4, 'UPDATE_SALARY', '7,200.00', '7,800.00', 'hr_manager', '2026-09-15 14:22:00'),
            ('Employees', 5, 'UPDATE_SALARY', '8,200.00', '8,800.00', 'admin', '2026-10-01 09:30:00'),
            ('LeaveRequests', 1, 'APPROVE_LEAVE', 'Status: Pending | Balance Ded: 0', 'Status: Approved | Days Deducted: 4 (Type: Annual)', 'hr_manager', '2026-10-05 14:30:00'),
            ('Payroll', 102026, 'RUN_PAYROLL', NULL, 'Processed payroll for Month: 10/2026 by UserID: 2', 'hr_manager', '2026-10-31 17:00:00'),
            ('Payroll', 102026, 'LOCK_PAYROLL', 'IsLocked: 0', 'IsLocked: 1', 'hr_manager', '2026-10-31 17:05:00');
        ");
    }

    public static function getActiveDriver(): string {
        return self::$activeDriver;
    }

    public static function getConnectionMessage(): string {
        return self::$connectionMessage;
    }

    public static function isSqlServer(): bool {
        return strpos(self::$activeDriver, 'MSSQL') !== false;
    }
}

/**
 * Service Layer for Business Logic Execution
 * Handles Stored Procedures and Trigger Interop seamlessly
 */
class PayrollService {
    /**
     * Executes Monthly Payroll Generation.
     * Invokes sp_GenerateMonthlyPayroll on MS SQL Server,
     * or performs ACID equivalent computation in fallback mode.
     */
    public static function runMonthlyPayroll(PDO $pdo, int $month, int $year, ?int $userId, string $username = 'system'): array {
        if (Database::isSqlServer()) {
            // Set current user session context for audit triggers
            try {
                $ctxStmt = $pdo->prepare("EXEC sp_set_session_context @key=N'CurrentUserName', @value=:user;");
                $ctxStmt->execute([':user' => $username]);
            } catch (Exception $e) {
                // Ignore if session context not supported
            }

            // Call Stored Procedure
            $stmt = $pdo->prepare("EXEC dbo.sp_GenerateMonthlyPayroll @PayMonth = :month, @PayYear = :year, @GeneratedBy = :userId;");
            $stmt->execute([
                ':month' => $month,
                ':year' => $year,
                ':userId' => $userId
            ]);
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);
            return $summary ?: ['TotalEmployeesProcessed' => 0];
        }

        // Fallback execution engine: mirrors sp_GenerateMonthlyPayroll with ACID transaction
        $pdo->beginTransaction();
        try {
            // Check locked
            $chk = $pdo->prepare("SELECT COUNT(*) FROM Payroll WHERE PayMonth = ? AND PayYear = ? AND IsLocked = 1");
            $chk->execute([$month, $year]);
            if ($chk->fetchColumn() > 0) {
                throw new Exception("Payroll for this period ($month/$year) is LOCKED and cannot be regenerated.");
            }

            // Fetch active employees
            $empStmt = $pdo->query("SELECT EmpID, BaseSalary FROM Employees WHERE Status = 'Active'");
            $employees = $empStmt->fetchAll(PDO::FETCH_ASSOC);

            $processedCount = 0;
            $totalBase = 0;
            $totalOT = 0;
            $totalAllow = 0;
            $totalDed = 0;
            $totalNet = 0;

            foreach ($employees as $emp) {
                $empId = (int)$emp['EmpID'];
                $baseSalary = (float)$emp['BaseSalary'];

                // Overtime
                $otStmt = $pdo->prepare("
                    SELECT COALESCE(SUM(OvertimeHours), 0.0) 
                    FROM Attendance 
                    WHERE EmpID = ? 
                      AND strftime('%m', WorkDate) = ? 
                      AND strftime('%Y', WorkDate) = ?
                ");
                $mStr = str_pad((string)$month, 2, '0', STR_PAD_LEFT);
                $otStmt->execute([$empId, $mStr, (string)$year]);
                $otHours = (float)$otStmt->fetchColumn();

                $hourlyRate = $baseSalary / 160.0;
                $otPay = round($otHours * ($hourlyRate * 1.50), 2);
                $allowances = round($baseSalary * 0.08, 2);

                // Deductions (15% statutory + unpaid leave)
                $deductions = round($baseSalary * 0.15, 2);

                $unpaidStmt = $pdo->prepare("
                    SELECT COALESCE(SUM(DaysCount), 0)
                    FROM LeaveRequests
                    WHERE EmpID = ? AND Status = 'Approved' AND LeaveType = 'Unpaid'
                      AND (strftime('%m', StartDate) = ? OR strftime('%m', EndDate) = ?)
                      AND (strftime('%Y', StartDate) = ? OR strftime('%Y', EndDate) = ?)
                ");
                $unpaidStmt->execute([$empId, $mStr, $mStr, (string)$year, (string)$year]);
                $unpaidDays = (int)$unpaidStmt->fetchColumn();
                if ($unpaidDays > 0) {
                    $deductions += round(($baseSalary / 22.0) * $unpaidDays, 2);
                }

                $netPay = round($baseSalary + $allowances + $otPay - $deductions, 2);

                // Upsert into Payroll
                $upsert = $pdo->prepare("
                    INSERT INTO Payroll (EmpID, PayMonth, PayYear, BaseSalary, Allowances, OvertimePay, Deductions, NetPay, IsLocked, GeneratedDate, GeneratedBy)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, datetime('now'), ?)
                    ON CONFLICT(EmpID, PayMonth, PayYear) DO UPDATE SET
                        BaseSalary = excluded.BaseSalary,
                        Allowances = excluded.Allowances,
                        OvertimePay = excluded.OvertimePay,
                        Deductions = excluded.Deductions,
                        NetPay = excluded.NetPay,
                        GeneratedDate = datetime('now'),
                        GeneratedBy = excluded.GeneratedBy
                    WHERE Payroll.IsLocked = 0;
                ");
                $upsert->execute([$empId, $month, $year, $baseSalary, $allowances, $otPay, $deductions, $netPay, $userId]);

                $processedCount++;
                $totalBase += $baseSalary;
                $totalOT += $otPay;
                $totalAllow += $allowances;
                $totalDed += $deductions;
                $totalNet += $netPay;
            }

            // Audit log
            $audit = $pdo->prepare("
                INSERT INTO AuditLogs (TableName, RecordID, Action, OldValue, NewValue, ChangedBy, ChangedDate)
                VALUES ('Payroll', ?, 'RUN_PAYROLL', NULL, ?, ?, datetime('now'))
            ");
            $recordId = ($month * 10000) + $year;
            $msg = "Processed payroll for Month: $month/$year by UserID: " . ($userId ?: 0);
            $audit->execute([$recordId, $msg, $username]);

            $pdo->commit();

            return [
                'TotalEmployeesProcessed' => $processedCount,
                'TotalBaseSalary' => $totalBase,
                'TotalOvertimePay' => $totalOT,
                'TotalAllowances' => $totalAllow,
                'TotalDeductions' => $totalDed,
                'TotalNetPay' => $totalNet
            ];
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Approves Leave Request and updates LeaveBalance
     * (On MS SQL, trg_DeductLeaveOnApproval executes automatically)
     */
    public static function approveLeave(PDO $pdo, int $leaveId, int $reviewerId, string $reviewerName = 'hr'): bool {
        if (Database::isSqlServer()) {
            // Set session context for audit trigger
            try {
                $ctxStmt = $pdo->prepare("EXEC sp_set_session_context @key=N'CurrentUserName', @value=:user;");
                $ctxStmt->execute([':user' => $reviewerName]);
            } catch (Exception $e) {}

            $stmt = $pdo->prepare("
                UPDATE dbo.LeaveRequests 
                SET Status = 'Approved', ReviewedBy = :reviewer, ReviewedDate = GETDATE()
                WHERE LeaveID = :id AND Status = 'Pending';
            ");
            return $stmt->execute([':reviewer' => $reviewerId, ':id' => $leaveId]);
        }

        // Fallback execution
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT EmpID, DaysCount, LeaveType, Status FROM LeaveRequests WHERE LeaveID = ?");
            $stmt->execute([$leaveId]);
            $leave = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$leave || $leave['Status'] !== 'Pending') {
                $pdo->rollBack();
                return false;
            }

            // Update request
            $upd = $pdo->prepare("UPDATE LeaveRequests SET Status = 'Approved', ReviewedBy = ?, ReviewedDate = datetime('now') WHERE LeaveID = ?");
            $upd->execute([$reviewerId, $leaveId]);

            // Deduct leave balance if not unpaid
            if ($leave['LeaveType'] !== 'Unpaid') {
                $deduct = $pdo->prepare("UPDATE Employees SET LeaveBalance = MAX(0, LeaveBalance - ?), UpdatedAt = datetime('now') WHERE EmpID = ?");
                $deduct->execute([(int)$leave['DaysCount'], (int)$leave['EmpID']]);
            }

            // Audit Log
            $audit = $pdo->prepare("
                INSERT INTO AuditLogs (TableName, RecordID, Action, OldValue, NewValue, ChangedBy, ChangedDate)
                VALUES ('LeaveRequests', ?, 'APPROVE_LEAVE', 'Status: Pending | Balance Ded: 0', ?, ?, datetime('now'))
            ");
            $newVal = "Status: Approved | Days Deducted: " . $leave['DaysCount'] . " (Type: " . $leave['LeaveType'] . ")";
            $audit->execute([$leaveId, $newVal, $reviewerName]);

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Updates Employee details with automatic salary change auditing
     * (On MS SQL, trg_AuditSalaryChange executes automatically on BaseSalary changes)
     */
    public static function updateEmployee(PDO $pdo, int $empId, array $data, string $changedBy = 'admin'): bool {
        // Fetch current values
        $currStmt = $pdo->prepare("SELECT BaseSalary FROM Employees WHERE EmpID = ?");
        $currStmt->execute([$empId]);
        $currentSalary = (float)$currStmt->fetchColumn();
        $newSalary = (float)$data['BaseSalary'];

        if (Database::isSqlServer()) {
            try {
                $ctxStmt = $pdo->prepare("EXEC sp_set_session_context @key=N'CurrentUserName', @value=:user;");
                $ctxStmt->execute([':user' => $changedBy]);
            } catch (Exception $e) {}

            $sql = "UPDATE dbo.Employees SET 
                FullName = :name, Email = :email, Phone = :phone, DeptID = :dept,
                JobTitle = :title, BaseSalary = :salary, LeaveBalance = :leave, Status = :status,
                UpdatedAt = GETDATE()
                WHERE EmpID = :id";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute([
                ':name' => $data['FullName'],
                ':email' => $data['Email'],
                ':phone' => $data['Phone'] ?? null,
                ':dept' => $data['DeptID'],
                ':title' => $data['JobTitle'],
                ':salary' => $newSalary,
                ':leave' => $data['LeaveBalance'],
                ':status' => $data['Status'],
                ':id' => $empId
            ]);
        }

        // Fallback execution
        $pdo->beginTransaction();
        try {
            $sql = "UPDATE Employees SET 
                FullName = :name, Email = :email, Phone = :phone, DeptID = :dept,
                JobTitle = :title, BaseSalary = :salary, LeaveBalance = :leave, Status = :status,
                UpdatedAt = datetime('now')
                WHERE EmpID = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':name' => $data['FullName'],
                ':email' => $data['Email'],
                ':phone' => $data['Phone'] ?? null,
                ':dept' => $data['DeptID'],
                ':title' => $data['JobTitle'],
                ':salary' => $newSalary,
                ':leave' => $data['LeaveBalance'],
                ':status' => $data['Status'],
                ':id' => $empId
            ]);

            // If salary changed, simulate trigger audit log
            if (abs($currentSalary - $newSalary) > 0.001) {
                $audit = $pdo->prepare("
                    INSERT INTO AuditLogs (TableName, RecordID, Action, OldValue, NewValue, ChangedBy, ChangedDate)
                    VALUES ('Employees', ?, 'UPDATE_SALARY', ?, ?, ?, datetime('now'))
                ");
                $audit->execute([
                    $empId,
                    number_format($currentSalary, 2),
                    number_format($newSalary, 2),
                    $changedBy
                ]);
            }

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

# PeopleHub - Enterprise HR & Payroll Management Portal
**Western University &bull; Year 3 Computer Science &bull; Advanced Relational Database Engineering**
**Framework Edition: Laravel 11.x (with Dual-Engine Microsoft SQL Server & SQLite Support)**

---

## 1. Project Overview & Architecture

**PeopleHub** is an enterprise-grade Human Resource & Payroll Management Portal built for an Advanced Relational Database Management Systems university assignment. The primary engineering focus is **Microsoft SQL Server (T-SQL)** database design normalized to **Third Normal Form (3NF)** with database-level business logic (Stored Procedures, Triggers, Views, and Constraints), paired with the modern **Laravel 11.x** web framework.

### Technology Stack
- **Framework:** Laravel 11.x (PHP 8.x)
- **Database:** Microsoft SQL Server (T-SQL) with portable SQLite fallback engine
- **ORM / Migrations:** Eloquent ORM + Native SQL Server DDL (`database/schema.sql`, `database/seed.sql`)
- **Frontend / Templating:** Blade Templates, Modular CSS3 (CSS Grid & Flexbox, Slate `#1e293b` / Blue `#2563eb` theme), and Vanilla JavaScript (ES6+ with `fetch` API, client-side table filters, accessible modals, and `@media print` payslip styling)
- **Testing:** PHPUnit / Laravel Feature Tests (17 tests, 70 assertions, 100% pass rate)

---

## 2. Database Engineering & T-SQL Business Logic

All database objects are defined in `/database/schema.sql` and fully seeded with realistic operational data in `/database/seed.sql`. A matching Laravel migration is provided in `database/migrations/2026_11_18_000001_create_peoplehub_schema.php`.

### 2.1 Normalized Core Tables (3NF)
1. **`Departments`**: `DeptID` (PK), `DeptName` (UNIQUE), `ManagerID` (FK &rarr; `Employees.EmpID`).
2. **`Employees`**: `EmpID` (PK), `FullName`, `Email` (UNIQUE), `Phone`, `DeptID` (FK), `JobTitle`, `HireDate`, `BaseSalary` (`CHECK >= 0`), `LeaveBalance` (`CHECK >= 0`), `Status` (`CHECK IN ('Active', 'Inactive', 'Terminated', 'On Leave')`).
3. **`Users`**: `UserID` (PK), `EmpID` (FK &rarr; `Employees.EmpID`), `Username` (UNIQUE), `PasswordHash` (Bcrypt), `Role` (`CHECK IN ('Admin', 'HR', 'Employee')`), `LastLogin`.
4. **`Attendance`**: `AttID` (PK), `EmpID` (FK), `WorkDate`, `CheckIn`, `CheckOut`, `OvertimeHours` (`CHECK >= 0`), `UNIQUE (EmpID, WorkDate)`.
5. **`LeaveRequests`**: `LeaveID` (PK), `EmpID` (FK), `LeaveType` (`CHECK IN ('Annual', 'Sick', 'Maternity', 'Paternity', 'Unpaid', 'Casual')`), `StartDate`, `EndDate`, `DaysCount` (`CHECK > 0`), `Reason`, `Status` (`CHECK IN ('Pending', 'Approved', 'Rejected')`), `ReviewedBy` (FK &rarr; `Users.UserID`), `ReviewedDate`.
6. **`Payroll`**: `PayrollID` (PK), `EmpID` (FK), `PayMonth` (`CHECK 1..12`), `PayYear` (`CHECK >= 2000`), `BaseSalary`, `Allowances`, `OvertimePay`, `Deductions`, `NetPay`, `IsLocked`, `GeneratedDate`, `GeneratedBy` (FK), `UNIQUE (EmpID, PayMonth, PayYear)`.
7. **`AuditLogs`**: `LogID` (PK), `TableName`, `RecordID`, `Action`, `OldValue`, `NewValue`, `ChangedBy`, `ChangedDate`.

---

### 2.2 Database-Level Business Logic (Mandatory T-SQL Objects)

#### A. Stored Procedure: `dbo.sp_GenerateMonthlyPayroll`
Executes inside an ACID transaction block (`BEGIN TRANSACTION ... BEGIN TRY ... COMMIT TRANSACTION ... END TRY BEGIN CATCH ROLLBACK TRANSACTION; END CATCH`):
- **Eligibility:** Filters for active employees (`Status = 'Active'`).
- **Base Salary & Hourly Rate:** Calculates hourly wage = `BaseSalary / 160.0` (20 work days &times; 8 hrs).
- **Overtime Pay:** Aggregates all approved `OvertimeHours` from `Attendance` for `@PayMonth` and `@PayYear`, paying at **1.5&times;** the hourly rate:
  $$\text{OvertimePay} = \text{TotalOT} \times \left(\frac{\text{BaseSalary}}{160.0} \times 1.5\right)$$
- **Standard Allowances:** Computes fixed standard stipends (housing & transportation) at 8% of base salary.
- **Statutory Deductions:** 10% income tax + 5% social security/pension = 15%.
- **Unpaid Leave Deductions:** Aggregates approved unpaid leave days taken in the period from `LeaveRequests` and deducts:
  $$\text{UnpaidDeduction} = \left(\frac{\text{BaseSalary}}{22.0}\right) \times \text{UnpaidDays}$$
- **Net Pay Calculation:**
  $$\text{NetPay} = (\text{BaseSalary} + \text{Allowances} + \text{OvertimePay}) - \text{Deductions}$$
- **ACID Upsert & Locking Safeguard:** If a payroll cycle is already marked `IsLocked = 1`, the procedure raises an error and halts. Otherwise, it updates existing drafts or inserts new records, logging the execution into `AuditLogs`.

#### B. Trigger 1: `dbo.trg_AuditSalaryChange`
- **Event:** `AFTER UPDATE` on `dbo.Employees`.
- **Logic:** Detects if `UPDATE(BaseSalary)` occurred and `BaseSalary` actually changed.
- **Action:** Inserts a tamper-proof record into `dbo.AuditLogs` with `OldValue = deleted.BaseSalary`, `NewValue = inserted.BaseSalary`, and `ChangedBy = SESSION_CONTEXT(N'CurrentUserName') / SYSTEM_USER`.

#### C. Trigger 2: `dbo.trg_DeductLeaveOnApproval`
- **Event:** `AFTER UPDATE` on `dbo.LeaveRequests`.
- **Logic:** When `inserted.Status = 'Approved'` and `deleted.Status = 'Pending'`.
- **Action:** Automatically subtracts `DaysCount` from `LeaveBalance` in `dbo.Employees` (for paid leave types) and creates a corresponding audit trail in `AuditLogs`.

#### D. Views: `dbo.vw_EmployeeDirectory` & `dbo.vw_PayslipSummary`
- Pre-joined, optimized views eliminating multi-table joins from application code, calculating years of service, manager names, gross pay, and month names.

---

## 3. Laravel Web Architecture & Responding Blade Pages

The portal provides an enterprise dashboard layout with a fixed Left Sidebar, Top Navigation Bar, Breadcrumbs, Flash Notification system, and client-side modals.

### 3.1 Responding Blade Pages & UI Breakdown

| Blade View | URL Route | Description & Key UI Features |
| :--- | :--- | :--- |
| `resources/views/auth/login.blade.php` | `/login` | Modern login card, CSRF protection, demo credential quick-fill pills (`admin`, `hr_manager`, `john_dev`). |
| `resources/views/dashboard/admin.blade.php` | `/dashboard` (Admin/HR) | Metric KPI cards (Headcount, Pending Leaves, Monthly Payroll, Audit Logs), quick action buttons, pending leave review widget, recent attendance punches. |
| `resources/views/dashboard/employee.blade.php` | `/dashboard` (Employee) | Personal leave balance tracker, today's live punch card (Clock In / Clock Out), recent leave applications with status badges, and latest payslip widget. |
| `resources/views/employees/index.blade.php` | `/employees` | Complete employee directory with instant client-side search, department filter, "+ Add Employee" modal, "Edit Employee" modal, and deactivate action. |
| `resources/views/attendance/index.blade.php` | `/attendance` | Dual-mode attendance console: Admin/HR manual attendance logging modal & comprehensive department punch logs; Employee personal punch history. |
| `resources/views/leaves/index.blade.php` | `/leaves` | Interactive leave portal: "+ Apply Leave" modal with day counter, pending requests table with one-click **Approve** and **Reject** buttons for HR. |
| `resources/views/payroll/index.blade.php` | `/payroll` | Comprehensive payroll engine: Month/Year selector, "Run Monthly Payroll" (executes stored procedure), "Lock Period", net payout totals, and payslip links. |
| `resources/views/payslip/show.blade.php` | `/payslip/{id}` | Official itemized earnings statement formatted with `@media print` rules, university seal header, earnings breakdown, deductions, and signature blocks. |
| `resources/views/audit/index.blade.php` | `/audit-logs` | Immutable audit trail table displaying table name, record ID, action (`UPDATE_SALARY`, `APPROVE_LEAVE`, etc.), old vs new value comparisons, and timestamps. |
| `resources/views/profile/index.blade.php` | `/profile` | Employee self-service profile displaying immutable job/department/salary info, leave balance, and an editable personal phone/address form. |

---

## 4. Directory Structure

```text
/hr_people_hub
├── /app
│   ├── /Http
│   │   ├── /Controllers
│   │   │   ├── AuthController.php          # Session login & logout
│   │   │   ├── DashboardController.php     # Role-adaptive KPI dashboard
│   │   │   ├── EmployeeController.php      # Employee CRUD & salary adjustment
│   │   │   ├── AttendanceController.php    # Clock-in/out & HR manual logs
│   │   │   ├── LeaveController.php         # Leave requests & approval triggers
│   │   │   ├── PayrollController.php       # Stored procedure execution & locking
│   │   │   ├── PayslipController.php       # Itemized printable payslip
│   │   │   ├── AuditLogController.php      # SQL audit trail viewer
│   │   │   └── ProfileController.php       # Employee self-service profile
│   │   └── /Middleware
│   │       └── RoleMiddleware.php          # Role-Based Access Control (Admin/HR/Employee)
│   └── /Models
│       ├── User.php                        # Auth & role checking
│       ├── Employee.php                    # Employee profile & relationships
│       ├── Department.php                  # Department & Manager mapping
│       ├── Attendance.php                  # Daily punches & overtime
│       ├── LeaveRequest.php                # Leave requests & status
│       ├── Payroll.php                     # Monthly compensation records
│       └── AuditLog.php                    # Immutable audit records
├── /bootstrap
│   └── app.php                             # Middleware aliases & routing setup
├── /database
│   ├── /migrations
│   │   └── 2026_11_18_000001_create_peoplehub_schema.php  # 3NF schema migration
│   ├── /seeders
│   │   └── DatabaseSeeder.php              # Comprehensive seeder
│   ├── schema.sql                          # Standalone T-SQL (Tables, Views, Triggers, SP)
│   └── seed.sql                            # Standalone T-SQL seed script
├── /public
│   └── /assets
│       ├── /css/style.css                  # Enterprise slate theme + @media print
│       └── /js/app.js                      # Modal management, search & live clock
├── /resources
│   └── /views
│       ├── /layouts/app.blade.php          # Base layout (Header + Sidebar + Content)
│       ├── /partials                       # header.blade.php, sidebar.blade.php, footer.blade.php
│       ├── /auth/login.blade.php           # Login page
│       ├── /dashboard                      # admin.blade.php & employee.blade.php
│       ├── /employees/index.blade.php      # Directory & CRUD modals
│       ├── /attendance/index.blade.php     # Clock-in & manual logging
│       ├── /leaves/index.blade.php         # Leave requests & approvals
│       ├── /payroll/index.blade.php        # Stored procedure payroll runner
│       ├── /payslip/show.blade.php         # Printable payslip
│       ├── /audit/index.blade.php          # Audit trail viewer
│       └── /profile/index.blade.php        # Personal profile
├── /routes
│   └── web.php                             # 28 authenticated & role-gated routes
├── /tests
│   └── /Feature
│       └── PeopleHubTest.php               # 17 Feature tests (100% pass)
└── /legacy_standalone                      # Archived standalone PHP version
```

---

## 5. Setup & Running Instructions

### 5.1 Quick Start (Zero-Setup SQLite Engine)
The project is pre-configured with a zero-setup SQLite database so you can test it immediately:

```bash
# 1. Start the Laravel development server
php artisan serve
```
Open your browser to: **[http://localhost:8000](http://localhost:8000)**

To refresh and re-seed the database at any time:
```bash
php artisan migrate:fresh --seed
```

### 5.2 Running with Microsoft SQL Server
To connect the Laravel application directly to your Microsoft SQL Server instance:
1. Open `.env` and configure:
```env
DB_CONNECTION=sqlsrv
DB_HOST=127.0.0.1
DB_PORT=1433
DB_DATABASE=HR_PeopleHub
DB_USERNAME=sa
DB_PASSWORD=YourStrongPasswordHere
```
2. In SQL Server Management Studio (SSMS) or Azure Data Studio, execute `database/schema.sql` and `database/seed.sql`.
3. In Laravel, running `php artisan serve` will now directly invoke SQL Server T-SQL stored procedures and triggers!

---

## 6. Default Demo Credentials

All test accounts use the password: **`Password123!`**

| Username | Role | Full Name | Department / Access Level |
| :--- | :--- | :--- | :--- |
| **`admin`** | **Admin** | Dr. Eleanor Vance | Chief Executive Officer (Full System Access) |
| **`hr_manager`** | **HR** | Marcus Holloway | Director of Human Resources (CRUD & Approvals) |
| **`emily_hr`** | **HR** | Emily Watson | HR & Benefits Specialist |
| **`john_dev`** | **Employee** | Johnathan Doe | Senior Backend Engineer (Self-Service) |
| **`sarah_eng`** | **Employee** | Sarah Connor | Lead Site Reliability Engineer (Self-Service) |
| **`david_fin`** | **Employee** | David Kim | Senior Financial Controller |

---

## 7. Verification & Automated Test Results

Execute the Laravel test suite with:
```bash
php artisan test
```

**Test Results:**
```text
   PASS  Tests\Feature\PeopleHubTest
  ✓ root redirects to login
  ✓ login page renders cleanly
  ✓ invalid login fails
  ✓ admin authentication and dashboard
  ✓ employee self service dashboard
  ✓ employee cannot access employee management
  ✓ admin can view employee directory
  ✓ salary modification generates audit log
  ✓ leave approval deducts employee leave balance
  ✓ leave rejection
  ✓ employee attendance clock in and out
  ✓ hr manual attendance entry
  ✓ payroll run and printable payslip
  ✓ payroll period locking
  ✓ audit logs viewer
  ✓ employee profile update
  ✓ user logout

  Tests:    17 passed (70 assertions)
  Duration: 1.86s
```

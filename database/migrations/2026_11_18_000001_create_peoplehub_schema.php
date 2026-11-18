<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Departments Table
        Schema::create('Departments', function (Blueprint $table) {
            $table->increments('DeptID');
            $table->string('DeptName', 100)->unique();
            $table->unsignedInteger('ManagerID')->nullable();
            $table->timestamp('CreatedAt')->useCurrent();
        });

        // 2. Employees Table
        Schema::create('Employees', function (Blueprint $table) {
            $table->increments('EmpID');
            $table->string('FullName', 100);
            $table->string('Email', 150)->unique();
            $table->string('Phone', 25)->nullable();
            $table->unsignedInteger('DeptID');
            $table->string('JobTitle', 100);
            $table->date('HireDate');
            $table->decimal('BaseSalary', 12, 2);
            $table->integer('LeaveBalance')->default(18);
            $table->string('Status', 20)->default('Active');
            $table->timestamp('CreatedAt')->useCurrent();
            $table->timestamp('UpdatedAt')->useCurrent();

            $table->foreign('DeptID')->references('DeptID')->on('Departments')->onUpdate('cascade');
        });

        // Add circular FK for Department Manager
        Schema::table('Departments', function (Blueprint $table) {
            $table->foreign('ManagerID')->references('EmpID')->on('Employees')->nullOnDelete();
        });

        // 3. Users Table (Authentication & RBAC)
        Schema::create('Users', function (Blueprint $table) {
            $table->increments('UserID');
            $table->unsignedInteger('EmpID')->nullable();
            $table->string('Username', 50)->unique();
            $table->string('PasswordHash', 255);
            $table->string('Role', 20); // Admin, HR, Employee
            $table->rememberToken();
            $table->timestamp('CreatedAt')->useCurrent();
            $table->timestamp('UpdatedAt')->nullable();
            $table->timestamp('LastLogin')->nullable();

            $table->foreign('EmpID')->references('EmpID')->on('Employees')->nullOnDelete();
        });

        // 4. Attendance Table
        Schema::create('Attendance', function (Blueprint $table) {
            $table->increments('AttID');
            $table->unsignedInteger('EmpID');
            $table->date('WorkDate');
            $table->time('CheckIn')->nullable();
            $table->time('CheckOut')->nullable();
            $table->decimal('OvertimeHours', 4, 2)->default(0.00);
            $table->timestamp('CreatedAt')->useCurrent();

            $table->foreign('EmpID')->references('EmpID')->on('Employees')->cascadeOnDelete();
            $table->unique(['EmpID', 'WorkDate']);
        });

        // 5. LeaveRequests Table
        Schema::create('LeaveRequests', function (Blueprint $table) {
            $table->increments('LeaveID');
            $table->unsignedInteger('EmpID');
            $table->string('LeaveType', 50); // Annual, Sick, Maternity, Paternity, Unpaid, Casual
            $table->date('StartDate');
            $table->date('EndDate');
            $table->integer('DaysCount');
            $table->string('Reason', 500)->nullable();
            $table->string('Status', 20)->default('Pending'); // Pending, Approved, Rejected
            $table->unsignedInteger('ReviewedBy')->nullable();
            $table->timestamp('ReviewedDate')->nullable();
            $table->timestamp('CreatedAt')->useCurrent();
            $table->timestamp('UpdatedAt')->nullable();

            $table->foreign('EmpID')->references('EmpID')->on('Employees')->cascadeOnDelete();
            $table->foreign('ReviewedBy')->references('UserID')->on('Users')->nullOnDelete();
        });

        // 6. Payroll Table
        Schema::create('Payroll', function (Blueprint $table) {
            $table->increments('PayrollID');
            $table->unsignedInteger('EmpID');
            $table->integer('PayMonth');
            $table->integer('PayYear');
            $table->decimal('BaseSalary', 12, 2);
            $table->decimal('Allowances', 12, 2)->default(0.00);
            $table->decimal('OvertimePay', 12, 2)->default(0.00);
            $table->decimal('Deductions', 12, 2)->default(0.00);
            $table->decimal('NetPay', 12, 2);
            $table->boolean('IsLocked')->default(false);
            $table->timestamp('GeneratedDate')->useCurrent();
            $table->unsignedInteger('GeneratedBy')->nullable();

            $table->foreign('EmpID')->references('EmpID')->on('Employees')->cascadeOnDelete();
            $table->foreign('GeneratedBy')->references('UserID')->on('Users')->nullOnDelete();
            $table->unique(['EmpID', 'PayMonth', 'PayYear']);
        });

        // 7. AuditLogs Table (Tamper-Proof Trigger & System Logging)
        Schema::create('AuditLogs', function (Blueprint $table) {
            $table->increments('LogID');
            $table->string('TableName', 50);
            $table->integer('RecordID');
            $table->string('Action', 50);
            $table->text('OldValue')->nullable();
            $table->text('NewValue')->nullable();
            $table->string('ChangedBy', 100)->nullable();
            $table->timestamp('ChangedDate')->useCurrent();
        });

        // Optional sessions table for Laravel session database driver
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        // Views: vw_EmployeeDirectory & vw_PayslipSummary
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement("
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
            ");

            DB::statement("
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
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS vw_PayslipSummary");
        DB::statement("DROP VIEW IF EXISTS vw_EmployeeDirectory");

        Schema::dropIfExists('sessions');
        Schema::dropIfExists('AuditLogs');
        Schema::dropIfExists('Payroll');
        Schema::dropIfExists('LeaveRequests');
        Schema::dropIfExists('Attendance');
        Schema::dropIfExists('Users');

        // Break circular FK before dropping Departments
        Schema::table('Departments', function (Blueprint $table) {
            $table->dropForeign(['ManagerID']);
        });

        Schema::dropIfExists('Employees');
        Schema::dropIfExists('Departments');
    }
};

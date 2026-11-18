<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with comprehensive sample data.
     */
    public function run(): void
    {
        // Disable foreign key checks for clean truncation
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
        }

        DB::table('AuditLogs')->truncate();
        DB::table('Payroll')->truncate();
        DB::table('LeaveRequests')->truncate();
        DB::table('Attendance')->truncate();
        DB::table('Users')->truncate();
        DB::table('Employees')->truncate();
        DB::table('Departments')->truncate();

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON;');
        }

        // 1. Departments
        DB::table('Departments')->insert([
            ['DeptID' => 1, 'DeptName' => 'Executive Leadership', 'ManagerID' => null, 'CreatedAt' => now()],
            ['DeptID' => 2, 'DeptName' => 'Human Resources & Talent', 'ManagerID' => null, 'CreatedAt' => now()],
            ['DeptID' => 3, 'DeptName' => 'Software Engineering', 'ManagerID' => null, 'CreatedAt' => now()],
            ['DeptID' => 4, 'DeptName' => 'Cloud Infrastructure & DevOps', 'ManagerID' => null, 'CreatedAt' => now()],
            ['DeptID' => 5, 'DeptName' => 'Finance & Corporate Accounting', 'ManagerID' => null, 'CreatedAt' => now()],
            ['DeptID' => 6, 'DeptName' => 'Product Management & UX', 'ManagerID' => null, 'CreatedAt' => now()],
        ]);

        // 2. Employees (12 diverse records)
        DB::table('Employees')->insert([
            ['EmpID' => 1, 'FullName' => 'Dr. Eleanor Vance', 'Email' => 'eleanor.vance@peoplehub.internal', 'Phone' => '+1 (519) 555-0101', 'DeptID' => 1, 'JobTitle' => 'Chief Executive Officer', 'HireDate' => '2020-01-15', 'BaseSalary' => 16500.00, 'LeaveBalance' => 25, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 2, 'FullName' => 'Marcus Holloway', 'Email' => 'marcus.holloway@peoplehub.internal', 'Phone' => '+1 (519) 555-0102', 'DeptID' => 2, 'JobTitle' => 'Director of Human Resources', 'HireDate' => '2021-03-01', 'BaseSalary' => 9500.00, 'LeaveBalance' => 20, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 3, 'FullName' => 'Sophia Patel', 'Email' => 'sophia.patel@peoplehub.internal', 'Phone' => '+1 (519) 555-0103', 'DeptID' => 3, 'JobTitle' => 'Principal Software Architect', 'HireDate' => '2021-06-15', 'BaseSalary' => 11200.00, 'LeaveBalance' => 18, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 4, 'FullName' => 'Johnathan Doe', 'Email' => 'john.doe@peoplehub.internal', 'Phone' => '+1 (519) 555-0104', 'DeptID' => 3, 'JobTitle' => 'Senior Backend Engineer', 'HireDate' => '2022-02-10', 'BaseSalary' => 7800.00, 'LeaveBalance' => 14, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 5, 'FullName' => 'Sarah Connor', 'Email' => 'sarah.connor@peoplehub.internal', 'Phone' => '+1 (519) 555-0105', 'DeptID' => 4, 'JobTitle' => 'Lead Site Reliability Engineer', 'HireDate' => '2022-05-18', 'BaseSalary' => 8800.00, 'LeaveBalance' => 16, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 6, 'FullName' => 'David Kim', 'Email' => 'david.kim@peoplehub.internal', 'Phone' => '+1 (519) 555-0106', 'DeptID' => 5, 'JobTitle' => 'Senior Financial Controller', 'HireDate' => '2021-08-01', 'BaseSalary' => 8200.00, 'LeaveBalance' => 19, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 7, 'FullName' => 'Emily Watson', 'Email' => 'emily.watson@peoplehub.internal', 'Phone' => '+1 (519) 555-0107', 'DeptID' => 2, 'JobTitle' => 'HR & Benefits Specialist', 'HireDate' => '2023-01-09', 'BaseSalary' => 5400.00, 'LeaveBalance' => 15, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 8, 'FullName' => 'Lucas Martinez', 'Email' => 'lucas.martinez@peoplehub.internal', 'Phone' => '+1 (519) 555-0108', 'DeptID' => 3, 'JobTitle' => 'Full-Stack Developer', 'HireDate' => '2023-04-12', 'BaseSalary' => 6200.00, 'LeaveBalance' => 17, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 9, 'FullName' => 'Jessica Alba', 'Email' => 'jessica.alba@peoplehub.internal', 'Phone' => '+1 (519) 555-0109', 'DeptID' => 6, 'JobTitle' => 'Head of Product Management', 'HireDate' => '2021-11-20', 'BaseSalary' => 9800.00, 'LeaveBalance' => 18, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 10, 'FullName' => 'Michael Chen', 'Email' => 'michael.chen@peoplehub.internal', 'Phone' => '+1 (519) 555-0110', 'DeptID' => 3, 'JobTitle' => 'QA Automation Specialist', 'HireDate' => '2023-07-03', 'BaseSalary' => 5800.00, 'LeaveBalance' => 13, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 11, 'FullName' => 'Rachel Green', 'Email' => 'rachel.green@peoplehub.internal', 'Phone' => '+1 (519) 555-0111', 'DeptID' => 5, 'JobTitle' => 'Senior Payroll Accountant', 'HireDate' => '2022-09-15', 'BaseSalary' => 5600.00, 'LeaveBalance' => 16, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 12, 'FullName' => 'James Wilson', 'Email' => 'james.wilson@peoplehub.internal', 'Phone' => '+1 (519) 555-0112', 'DeptID' => 4, 'JobTitle' => 'Systems & Network Administrator', 'HireDate' => '2023-10-01', 'BaseSalary' => 5900.00, 'LeaveBalance' => 18, 'Status' => 'Active', 'CreatedAt' => now(), 'UpdatedAt' => now()],
        ]);

        // Link Department Managers
        DB::table('Departments')->where('DeptID', 1)->update(['ManagerID' => 1]);
        DB::table('Departments')->where('DeptID', 2)->update(['ManagerID' => 2]);
        DB::table('Departments')->where('DeptID', 3)->update(['ManagerID' => 3]);
        DB::table('Departments')->where('DeptID', 4)->update(['ManagerID' => 5]);
        DB::table('Departments')->where('DeptID', 5)->update(['ManagerID' => 6]);
        DB::table('Departments')->where('DeptID', 6)->update(['ManagerID' => 9]);

        // 3. Users Table (Bcrypt password for all: Password123!)
        $pwHash = Hash::make('Password123!');
        DB::table('Users')->insert([
            ['UserID' => 1, 'EmpID' => 1, 'Username' => 'admin', 'PasswordHash' => $pwHash, 'Role' => 'Admin', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['UserID' => 2, 'EmpID' => 2, 'Username' => 'hr_manager', 'PasswordHash' => $pwHash, 'Role' => 'HR', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['UserID' => 3, 'EmpID' => 7, 'Username' => 'emily_hr', 'PasswordHash' => $pwHash, 'Role' => 'HR', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['UserID' => 4, 'EmpID' => 4, 'Username' => 'john_dev', 'PasswordHash' => $pwHash, 'Role' => 'Employee', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['UserID' => 5, 'EmpID' => 5, 'Username' => 'sarah_eng', 'PasswordHash' => $pwHash, 'Role' => 'Employee', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['UserID' => 6, 'EmpID' => 6, 'Username' => 'david_fin', 'PasswordHash' => $pwHash, 'Role' => 'Employee', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['UserID' => 7, 'EmpID' => 8, 'Username' => 'lucas_dev', 'PasswordHash' => $pwHash, 'Role' => 'Employee', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['UserID' => 8, 'EmpID' => 10, 'Username' => 'michael_qa', 'PasswordHash' => $pwHash, 'Role' => 'Employee', 'CreatedAt' => now(), 'UpdatedAt' => now()],
        ]);

        // 4. Attendance Records
        DB::table('Attendance')->insert([
            ['EmpID' => 4, 'WorkDate' => '2026-11-02', 'CheckIn' => '08:55:00', 'CheckOut' => '17:05:00', 'OvertimeHours' => 0.00, 'CreatedAt' => now()],
            ['EmpID' => 4, 'WorkDate' => '2026-11-03', 'CheckIn' => '08:45:00', 'CheckOut' => '19:15:00', 'OvertimeHours' => 2.25, 'CreatedAt' => now()],
            ['EmpID' => 4, 'WorkDate' => '2026-11-04', 'CheckIn' => '09:00:00', 'CheckOut' => '17:30:00', 'OvertimeHours' => 0.50, 'CreatedAt' => now()],
            ['EmpID' => 4, 'WorkDate' => '2026-11-05', 'CheckIn' => '08:50:00', 'CheckOut' => '20:00:00', 'OvertimeHours' => 3.00, 'CreatedAt' => now()],
            ['EmpID' => 4, 'WorkDate' => '2026-11-06', 'CheckIn' => '08:55:00', 'CheckOut' => '17:00:00', 'OvertimeHours' => 0.00, 'CreatedAt' => now()],
            ['EmpID' => 4, 'WorkDate' => '2026-11-09', 'CheckIn' => '09:05:00', 'CheckOut' => '17:10:00', 'OvertimeHours' => 0.00, 'CreatedAt' => now()],
            ['EmpID' => 4, 'WorkDate' => '2026-11-10', 'CheckIn' => '08:40:00', 'CheckOut' => '18:40:00', 'OvertimeHours' => 1.50, 'CreatedAt' => now()],
            ['EmpID' => 4, 'WorkDate' => '2026-11-11', 'CheckIn' => '08:50:00', 'CheckOut' => '17:00:00', 'OvertimeHours' => 0.00, 'CreatedAt' => now()],
            ['EmpID' => 4, 'WorkDate' => '2026-11-12', 'CheckIn' => '08:52:00', 'CheckOut' => '19:30:00', 'OvertimeHours' => 2.50, 'CreatedAt' => now()],
            ['EmpID' => 4, 'WorkDate' => '2026-11-13', 'CheckIn' => '09:00:00', 'CheckOut' => '17:00:00', 'OvertimeHours' => 0.00, 'CreatedAt' => now()],

            ['EmpID' => 5, 'WorkDate' => '2026-11-02', 'CheckIn' => '08:30:00', 'CheckOut' => '17:30:00', 'OvertimeHours' => 0.50, 'CreatedAt' => now()],
            ['EmpID' => 5, 'WorkDate' => '2026-11-03', 'CheckIn' => '08:40:00', 'CheckOut' => '20:40:00', 'OvertimeHours' => 3.75, 'CreatedAt' => now()],
            ['EmpID' => 5, 'WorkDate' => '2026-11-04', 'CheckIn' => '08:45:00', 'CheckOut' => '17:15:00', 'OvertimeHours' => 0.00, 'CreatedAt' => now()],
            ['EmpID' => 5, 'WorkDate' => '2026-11-05', 'CheckIn' => '08:30:00', 'CheckOut' => '21:00:00', 'OvertimeHours' => 4.00, 'CreatedAt' => now()],
            ['EmpID' => 5, 'WorkDate' => '2026-11-06', 'CheckIn' => '09:00:00', 'CheckOut' => '17:00:00', 'OvertimeHours' => 0.00, 'CreatedAt' => now()],
            ['EmpID' => 5, 'WorkDate' => '2026-11-09', 'CheckIn' => '08:30:00', 'CheckOut' => '17:30:00', 'OvertimeHours' => 0.50, 'CreatedAt' => now()],
            ['EmpID' => 5, 'WorkDate' => '2026-11-10', 'CheckIn' => '08:45:00', 'CheckOut' => '18:45:00', 'OvertimeHours' => 1.75, 'CreatedAt' => now()],
            ['EmpID' => 5, 'WorkDate' => '2026-11-11', 'CheckIn' => '08:35:00', 'CheckOut' => '17:05:00', 'OvertimeHours' => 0.00, 'CreatedAt' => now()],
            ['EmpID' => 5, 'WorkDate' => '2026-11-12', 'CheckIn' => '08:30:00', 'CheckOut' => '19:30:00', 'OvertimeHours' => 2.50, 'CreatedAt' => now()],
            ['EmpID' => 5, 'WorkDate' => '2026-11-13', 'CheckIn' => '08:50:00', 'CheckOut' => '17:00:00', 'OvertimeHours' => 0.00, 'CreatedAt' => now()],
        ]);

        // 5. Leave Requests
        DB::table('LeaveRequests')->insert([
            ['EmpID' => 4, 'LeaveType' => 'Annual', 'StartDate' => '2026-10-12', 'EndDate' => '2026-10-15', 'DaysCount' => 4, 'Reason' => 'Family vacation and personal recharge.', 'Status' => 'Approved', 'ReviewedBy' => 2, 'ReviewedDate' => '2026-10-05 14:30:00', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 4, 'LeaveType' => 'Sick', 'StartDate' => '2026-11-20', 'EndDate' => '2026-11-20', 'DaysCount' => 1, 'Reason' => 'Scheduled dental surgery recovery.', 'Status' => 'Pending', 'ReviewedBy' => null, 'ReviewedDate' => null, 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 5, 'LeaveType' => 'Casual', 'StartDate' => '2026-10-23', 'EndDate' => '2026-10-23', 'DaysCount' => 1, 'Reason' => 'Personal administrative appointment.', 'Status' => 'Approved', 'ReviewedBy' => 2, 'ReviewedDate' => '2026-10-20 09:15:00', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 8, 'LeaveType' => 'Annual', 'StartDate' => '2026-11-25', 'EndDate' => '2026-11-27', 'DaysCount' => 3, 'Reason' => 'Attending regional tech developer symposium.', 'Status' => 'Pending', 'ReviewedBy' => null, 'ReviewedDate' => null, 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 6, 'LeaveType' => 'Annual', 'StartDate' => '2026-10-01', 'EndDate' => '2026-10-02', 'DaysCount' => 2, 'Reason' => 'Annual personal health checkups.', 'Status' => 'Approved', 'ReviewedBy' => 2, 'ReviewedDate' => '2026-09-28 11:00:00', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 10, 'LeaveType' => 'Casual', 'StartDate' => '2026-11-04', 'EndDate' => '2026-11-06', 'DaysCount' => 3, 'Reason' => 'Short notice personal holiday.', 'Status' => 'Rejected', 'ReviewedBy' => 2, 'ReviewedDate' => '2026-11-02 16:00:00', 'CreatedAt' => now(), 'UpdatedAt' => now()],
            ['EmpID' => 12, 'LeaveType' => 'Annual', 'StartDate' => '2026-12-21', 'EndDate' => '2026-12-24', 'DaysCount' => 4, 'Reason' => 'Year-end winter family holiday.', 'Status' => 'Pending', 'ReviewedBy' => null, 'ReviewedDate' => null, 'CreatedAt' => now(), 'UpdatedAt' => now()],
        ]);

        // 6. Pre-Generated Payroll (October 2026 - Finalized & Locked)
        DB::table('Payroll')->insert([
            ['EmpID' => 1, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 16500.00, 'Allowances' => 1320.00, 'OvertimePay' => 0.00, 'Deductions' => 2475.00, 'NetPay' => 15345.00, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
            ['EmpID' => 2, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 9500.00, 'Allowances' => 760.00, 'OvertimePay' => 0.00, 'Deductions' => 1425.00, 'NetPay' => 8835.00, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
            ['EmpID' => 3, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 11200.00, 'Allowances' => 896.00, 'OvertimePay' => 126.00, 'Deductions' => 1680.00, 'NetPay' => 10542.00, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
            ['EmpID' => 4, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 7800.00, 'Allowances' => 624.00, 'OvertimePay' => 438.75, 'Deductions' => 1170.00, 'NetPay' => 7692.75, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
            ['EmpID' => 5, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 8800.00, 'Allowances' => 704.00, 'OvertimePay' => 618.75, 'Deductions' => 1320.00, 'NetPay' => 8802.75, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
            ['EmpID' => 6, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 8200.00, 'Allowances' => 656.00, 'OvertimePay' => 0.00, 'Deductions' => 1230.00, 'NetPay' => 7626.00, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
            ['EmpID' => 7, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 5400.00, 'Allowances' => 432.00, 'OvertimePay' => 0.00, 'Deductions' => 810.00, 'NetPay' => 5022.00, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
            ['EmpID' => 8, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 6200.00, 'Allowances' => 496.00, 'OvertimePay' => 232.50, 'Deductions' => 930.00, 'NetPay' => 5998.50, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
            ['EmpID' => 9, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 9800.00, 'Allowances' => 784.00, 'OvertimePay' => 0.00, 'Deductions' => 1470.00, 'NetPay' => 9114.00, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
            ['EmpID' => 10, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 5800.00, 'Allowances' => 464.00, 'OvertimePay' => 108.75, 'Deductions' => 870.00, 'NetPay' => 5502.75, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
            ['EmpID' => 11, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 5600.00, 'Allowances' => 448.00, 'OvertimePay' => 0.00, 'Deductions' => 840.00, 'NetPay' => 5208.00, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
            ['EmpID' => 12, 'PayMonth' => 10, 'PayYear' => 2026, 'BaseSalary' => 5900.00, 'Allowances' => 472.00, 'OvertimePay' => 0.00, 'Deductions' => 885.00, 'NetPay' => 5487.00, 'IsLocked' => 1, 'GeneratedDate' => '2026-10-31 17:00:00', 'GeneratedBy' => 2],
        ]);

        // 7. Initial Audit Logs
        DB::table('AuditLogs')->insert([
            ['TableName' => 'Employees', 'RecordID' => 3, 'Action' => 'UPDATE_SALARY', 'OldValue' => '10,500.00', 'NewValue' => '11,200.00', 'ChangedBy' => 'admin', 'ChangedDate' => '2026-09-01 10:15:00'],
            ['TableName' => 'Employees', 'RecordID' => 4, 'Action' => 'UPDATE_SALARY', 'OldValue' => '7,200.00', 'NewValue' => '7,800.00', 'ChangedBy' => 'hr_manager', 'ChangedDate' => '2026-09-15 14:22:00'],
            ['TableName' => 'Employees', 'RecordID' => 5, 'Action' => 'UPDATE_SALARY', 'OldValue' => '8,200.00', 'NewValue' => '8,800.00', 'ChangedBy' => 'admin', 'ChangedDate' => '2026-10-01 09:30:00'],
            ['TableName' => 'LeaveRequests', 'RecordID' => 1, 'Action' => 'APPROVE_LEAVE', 'OldValue' => 'Status: Pending | Balance Ded: 0', 'NewValue' => 'Status: Approved | Days Deducted: 4 (Type: Annual)', 'ChangedBy' => 'hr_manager', 'ChangedDate' => '2026-10-05 14:30:00'],
            ['TableName' => 'Payroll', 'RecordID' => 102026, 'Action' => 'RUN_PAYROLL', 'OldValue' => null, 'NewValue' => 'Processed payroll for Month: 10/2026 by UserID: 2', 'ChangedBy' => 'hr_manager', 'ChangedDate' => '2026-10-31 17:00:00'],
            ['TableName' => 'Payroll', 'RecordID' => 102026, 'Action' => 'LOCK_PAYROLL', 'OldValue' => 'IsLocked: 0', 'NewValue' => 'IsLocked: 1', 'ChangedBy' => 'hr_manager', 'ChangedDate' => '2026-10-31 17:05:00'],
        ]);
    }
}

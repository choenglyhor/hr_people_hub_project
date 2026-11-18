<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Attendance;
use App\Models\Payroll;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class PeopleHubTest extends TestCase
{
    /** 1. Root redirect */
    public function test_root_redirects_to_login(): void
    {
        $response = $this->get('/');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    /** 2. Login page renders */
    public function test_login_page_renders_cleanly(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('PeopleHub Portal');
        $response->assertSee('Quick Demo Logins');
    }

    /** 3. Invalid login attempt fails */
    public function test_invalid_login_fails(): void
    {
        $response = $this->post('/login', [
            'username' => 'nonexistent_user',
            'password' => 'WrongPassword!',
        ]);

        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    /** 4. Authentication with Admin */
    public function test_admin_authentication_and_dashboard(): void
    {
        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $dashResponse = $this->get('/dashboard');
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Executive HR Dashboard');
        $dashResponse->assertSee('Total Employees');
    }

    /** 5. Employee authentication and self-service */
    public function test_employee_self_service_dashboard(): void
    {
        $user = User::where('Username', 'john_dev')->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Employee Self-Service');
        $response->assertSee('My Leave Balance');
        $response->assertSee('Attendance Station');
    }

    /** 6. Role protection: Employee cannot access Employees CRUD */
    public function test_employee_cannot_access_employee_management(): void
    {
        $employeeUser = User::where('Role', 'Employee')->first();
        $response = $this->actingAs($employeeUser)->get('/employees');
        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
    }

    /** 7. Admin can view employee directory */
    public function test_admin_can_view_employee_directory(): void
    {
        $admin = User::where('Username', 'admin')->first();
        $response = $this->actingAs($admin)->get('/employees');
        $response->assertStatus(200);
        $response->assertSee('Personnel Directory');
        $response->assertSee('Dr. Eleanor Vance');
    }

    /** 8. Salary change triggers audit log */
    public function test_salary_modification_generates_audit_log(): void
    {
        $admin = User::where('Username', 'admin')->first();
        $emp = Employee::where('FullName', 'Lucas Martinez')->first();
        $this->assertNotNull($emp);

        $oldSalary = $emp->BaseSalary;
        $newSalary = $oldSalary + 250.00;

        $response = $this->actingAs($admin)->post("/employees/{$emp->EmpID}", [
            'FullName' => $emp->FullName,
            'Email' => $emp->Email,
            'Phone' => $emp->Phone,
            'DeptID' => $emp->DeptID,
            'JobTitle' => $emp->JobTitle,
            'BaseSalary' => $newSalary,
            'LeaveBalance' => $emp->LeaveBalance,
            'Status' => $emp->Status,
        ]);

        $response->assertRedirect('/employees');

        $emp->refresh();
        $this->assertEquals($newSalary, $emp->BaseSalary);

        $audit = AuditLog::where('TableName', 'Employees')
            ->where('RecordID', $emp->EmpID)
            ->where('Action', 'UPDATE_SALARY')
            ->latest('LogID')
            ->first();

        $this->assertNotNull($audit);
        $this->assertStringContainsString(number_format($oldSalary, 2), $audit->OldValue);
        $this->assertStringContainsString(number_format($newSalary, 2), $audit->NewValue);
    }

    /** 9. Leave approval triggers leave balance deduction */
    public function test_leave_approval_deducts_employee_leave_balance(): void
    {
        $admin = User::where('Username', 'admin')->first();
        $emp = Employee::where('FullName', 'Johnathan Doe')->first();
        $initialBalance = $emp->LeaveBalance;

        // Create new leave request
        $leave = LeaveRequest::create([
            'EmpID' => $emp->EmpID,
            'LeaveType' => 'Annual',
            'StartDate' => now()->addDays(5)->format('Y-m-d'),
            'EndDate' => now()->addDays(6)->format('Y-m-d'),
            'DaysCount' => 2,
            'Reason' => 'Test Vacation',
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($admin)->post("/leaves/{$leave->LeaveID}/approve");
        $response->assertRedirect('/leaves');

        $emp->refresh();
        $this->assertEquals($initialBalance - 2, $emp->LeaveBalance);

        $leave->refresh();
        $this->assertEquals('Approved', $leave->Status);

        $audit = AuditLog::where('TableName', 'LeaveRequests')
            ->where('RecordID', $leave->LeaveID)
            ->where('Action', 'APPROVE_LEAVE')
            ->first();
        $this->assertNotNull($audit);
    }

    /** 10. Leave rejection */
    public function test_leave_rejection(): void
    {
        $admin = User::where('Username', 'admin')->first();
        $emp = Employee::where('FullName', 'Johnathan Doe')->first();

        $leave = LeaveRequest::create([
            'EmpID' => $emp->EmpID,
            'LeaveType' => 'Casual',
            'StartDate' => now()->addDays(10)->format('Y-m-d'),
            'EndDate' => now()->addDays(10)->format('Y-m-d'),
            'DaysCount' => 1,
            'Reason' => 'Personal test',
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($admin)->post("/leaves/{$leave->LeaveID}/reject");
        $response->assertRedirect('/leaves');

        $leave->refresh();
        $this->assertEquals('Rejected', $leave->Status);
    }

    /** 11. Attendance clock-in and clock-out */
    public function test_employee_attendance_clock_in_and_out(): void
    {
        $user = User::where('Username', 'john_dev')->first();
        $empId = $user->employee->EmpID;
        $today = now()->format('Y-m-d');

        // Clean any existing attendance for today
        Attendance::where('EmpID', $empId)
            ->where(function ($q) use ($today) {
                $q->where('WorkDate', $today)->orWhere('WorkDate', $today . ' 00:00:00');
            })
            ->delete();

        // Clock In
        $inResponse = $this->actingAs($user)->from('/attendance')->post('/attendance/clock-in');
        $inResponse->assertRedirect();

        $att = Attendance::where('EmpID', $empId)
            ->where(function ($q) use ($today) {
                $q->where('WorkDate', $today)->orWhere('WorkDate', $today . ' 00:00:00');
            })
            ->first();
        $this->assertNotNull($att);
        $this->assertNotNull($att->CheckIn);

        // Clock Out
        $outResponse = $this->actingAs($user)->from('/attendance')->post('/attendance/clock-out');
        $outResponse->assertRedirect();

        $att->refresh();
        $this->assertNotNull($att->CheckOut);
    }

    /** 12. HR manual attendance logging */
    public function test_hr_manual_attendance_entry(): void
    {
        $hr = User::where('Username', 'hr_manager')->first();
        $emp = Employee::where('FullName', 'Sarah Connor')->first();
        $testDate = '2026-11-18';

        $response = $this->actingAs($hr)->from('/attendance')->post('/attendance/manual', [
            'target_emp_id' => $emp->EmpID,
            'work_date' => $testDate,
            'check_in' => '08:30',
            'check_out' => '18:30',
            'overtime_hours' => 2.00,
        ]);

        $response->assertRedirect();

        $att = Attendance::where('EmpID', $emp->EmpID)
            ->where(function ($q) use ($testDate) {
                $q->where('WorkDate', $testDate)->orWhere('WorkDate', $testDate . ' 00:00:00');
            })
            ->first();
        $this->assertNotNull($att);
        $this->assertEquals(2.00, $att->OvertimeHours);
    }

    /** 13. Payroll generation and payslip viewer */
    public function test_payroll_run_and_printable_payslip(): void
    {
        $admin = User::where('Username', 'admin')->first();

        // Ensure period 11/2026 is unlocked and fresh for this test
        Payroll::where('PayMonth', 11)->where('PayYear', 2026)->delete();

        $response = $this->actingAs($admin)->from('/payroll')->post('/payroll/run', [
            'pay_month' => 11,
            'pay_year' => 2026,
        ]);

        $response->assertRedirect('/payroll?month=11&year=2026');

        $payrollRecord = Payroll::where('PayMonth', 11)->where('PayYear', 2026)->first();
        $this->assertNotNull($payrollRecord);
        $this->assertGreaterThan(0, $payrollRecord->NetPay);

        // View printable payslip
        $slipResponse = $this->actingAs($admin)->get("/payslip/{$payrollRecord->PayrollID}");
        $slipResponse->assertStatus(200);
        $slipResponse->assertSee('EARNINGS STATEMENT');
        $slipResponse->assertSee('NET TAKE-HOME SALARY');
    }

    /** 14. Payroll period locking */
    public function test_payroll_period_locking(): void
    {
        $admin = User::where('Username', 'admin')->first();

        $response = $this->actingAs($admin)->post('/payroll/lock', [
            'lock_month' => 11,
            'lock_year' => 2026,
        ]);

        $response->assertRedirect('/payroll?month=11&year=2026');

        $locked = Payroll::where('PayMonth', 11)->where('PayYear', 2026)->first()->IsLocked;
        $this->assertTrue($locked);

        // Subsequent run on locked period should be blocked
        $runAgainResponse = $this->actingAs($admin)->post('/payroll/run', [
            'pay_month' => 11,
            'pay_year' => 2026,
        ]);

        $runAgainResponse->assertSessionHas('error');
    }

    /** 15. Audit trail viewer accessible to Admin */
    public function test_audit_logs_viewer(): void
    {
        $admin = User::where('Username', 'admin')->first();
        $response = $this->actingAs($admin)->get('/audit-logs');
        $response->assertStatus(200);
        $response->assertSee('Salary & System Audit Trail');
        $response->assertSee('Database-Level Audit Engineering');
    }

    /** 16. Employee profile view and update */
    public function test_employee_profile_update(): void
    {
        $user = User::where('Username', 'john_dev')->first();
        $emp = $user->employee;

        $response = $this->actingAs($user)->get('/profile');
        $response->assertStatus(200);
        $response->assertSee($emp->FullName);

        $newPhone = '+1 (519) 555-9988';
        $updResponse = $this->actingAs($user)->post('/profile', [
            'Phone' => $newPhone,
        ]);

        $updResponse->assertRedirect('/profile');
        $emp->refresh();
        $this->assertEquals($newPhone, $emp->Phone);
    }

    /** 17. User logout */
    public function test_user_logout(): void
    {
        $user = User::where('Username', 'admin')->first();
        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}

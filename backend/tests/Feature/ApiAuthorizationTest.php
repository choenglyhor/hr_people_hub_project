<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAuthorizationTest extends TestCase
{
    public function test_staff_can_read_only_their_own_salary_record(): void
    {
        $staff = $this->asReadyUser('staff1');
        $other = User::where('Username', 'staff2')->firstOrFail();

        $this->getJson('/api/employees/' . $staff->EmpID)->assertOk();
        $this->getJson('/api/employees/' . $other->EmpID)->assertForbidden();
    }

    public function test_manager_cannot_review_a_non_report_leave_request(): void
    {
        $this->asReadyUser('manager1');
        $leave = LeaveRequest::whereHas('employee', fn ($query) => $query->where('Email', 'staff4@peoplehub.test'))->firstOrFail();

        $this->postJson('/api/leaves/' . $leave->LeaveID . '/approve')->assertForbidden();
    }

    public function test_hr_cannot_lock_payroll(): void
    {
        $this->asReadyUser('hr');

        $this->postJson('/api/payroll/2026/10/lock', ['reason' => 'Authorization check'])->assertForbidden();
    }

    public function test_protected_api_requires_authentication(): void
    {
        $this->getJson('/api/employees')->assertUnauthorized();
    }

    private function asReadyUser(string $username): User
    {
        $user = User::where('Username', $username)->firstOrFail();
        $user->MustChangePassword = false;
        Sanctum::actingAs($user);
        return $user;
    }
}

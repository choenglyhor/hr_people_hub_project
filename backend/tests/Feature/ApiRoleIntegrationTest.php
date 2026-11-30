<?php

namespace Tests\Feature;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApiRoleIntegrationTest extends TestCase
{
    #[DataProvider('rolePages')]
    public function test_each_role_can_load_its_core_pages(string $username, array $endpoints): void
    {
        $user = User::where('Username', $username)->firstOrFail();
        $user->MustChangePassword = false;
        Sanctum::actingAs($user);

        foreach ($endpoints as $endpoint) {
            $this->getJson($endpoint)->assertOk();
        }
    }

    public function test_employee_endpoint_returns_nonempty_rows_with_frontend_columns(): void
    {
        foreach (['admin', 'hr', 'staff1'] as $username) {
            $user = User::where('Username', $username)->firstOrFail();
            $user->MustChangePassword = false;
            Sanctum::actingAs($user);

            $response = $this->getJson('/api/employees')->assertOk();
            $response->assertJsonStructure([
                'data' => [[
                    'EmpID', 'FullName', 'JobTitle', 'DeptName', 'Email', 'CurrentSalary', 'Status',
                ]],
                'total', 'current_page', 'last_page',
            ]);

            $rows = $response->json('data');
            $this->assertNotEmpty($rows, "The Employees page returned no rows for {$username}.");
            if ($username === 'staff1') $this->assertCount(1, $rows);
        }
    }

    public static function rolePages(): array
    {
        return [
            'admin' => ['admin', [
                '/api/me', '/api/dashboard', '/api/profile', '/api/employees',
                '/api/attendance', '/api/leaves', '/api/payroll/runs', '/api/audit-logs', '/api/users',
            ]],
            'hr' => ['hr', [
                '/api/me', '/api/dashboard', '/api/profile', '/api/employees',
                '/api/attendance', '/api/leaves', '/api/payroll/runs', '/api/audit-logs',
            ]],
            'manager' => ['manager1', [
                '/api/me', '/api/dashboard', '/api/profile', '/api/team',
                '/api/attendance', '/api/leaves', '/api/payroll/runs',
            ]],
            'staff' => ['staff1', [
                '/api/me', '/api/dashboard', '/api/profile', '/api/employees',
                '/api/attendance', '/api/leaves', '/api/payroll/runs',
            ]],
        ];
    }
}

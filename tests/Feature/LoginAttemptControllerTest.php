<?php

namespace Tests\Feature;

use App\Enums\RoleCode;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LoginAttempt;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LoginAttemptControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function userWithRole(RoleCode $roleCode, ?string $fullName = null, ?string $nik = null): User
    {
        $department = Department::factory()->create();
        $employee = Employee::factory()->create([
            'department_id' => $department->id,
            ...($fullName ? ['full_name' => $fullName] : []),
            ...($nik ? ['employee_number' => $nik] : []),
        ]);
        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'must_change_password' => false,
        ]);
        $role = Role::query()->where('code', $roleCode->value)->firstOrFail();
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_non_admin_cannot_access_login_attempts(): void
    {
        Sanctum::actingAs($this->userWithRole(RoleCode::EMPLOYEE));
        $this->getJson('/api/system/login-attempts')->assertForbidden();
        $this->get('/api/system/login-attempts/export')->assertForbidden();

        Sanctum::actingAs($this->userWithRole(RoleCode::HR));
        $this->getJson('/api/system/login-attempts')->assertForbidden();
        $this->get('/api/system/login-attempts/export')->assertForbidden();
    }

    public function test_admin_can_filter_sort_and_export_login_attempts(): void
    {
        $admin = $this->userWithRole(RoleCode::ADMIN, 'Admin Utama', '100001');
        $employee = $this->userWithRole(RoleCode::EMPLOYEE, 'Rina Sari', '200002');

        LoginAttempt::factory()->create([
            'user_id' => $admin->id,
            'identifier' => '100001',
            'ip_address' => '10.0.0.1',
            'is_success' => true,
            'failure_reason' => null,
            'attempted_at' => '2027-01-10 08:00:00',
        ]);

        LoginAttempt::factory()->create([
            'user_id' => $employee->id,
            'identifier' => '200002',
            'ip_address' => '192.168.1.50',
            'is_success' => false,
            'failure_reason' => 'invalid_credentials',
            'attempted_at' => '2027-01-11 09:00:00',
        ]);

        LoginAttempt::factory()->create([
            'user_id' => null,
            'identifier' => '999999',
            'ip_address' => '203.0.113.5',
            'is_success' => false,
            'failure_reason' => 'user_not_found',
            'attempted_at' => '2027-01-12 10:00:00',
        ]);

        Sanctum::actingAs($admin);

        // Full list & summary
        $this->getJson('/api/system/login-attempts?from=2027-01-10&to=2027-01-12')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('summary.total', 3)
            ->assertJsonPath('summary.success', 1)
            ->assertJsonPath('summary.failed', 2)
            ->assertJsonPath('summary.unique_users', 2)
            ->assertJsonPath('data.1.user_name', 'Rina Sari')
            ->assertJsonPath('data.0.user_name', null);

        // Search by IP address
        $this->getJson('/api/system/login-attempts?q=192.168.1.50')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.identifier', '200002');

        // Filter by failure_reason
        $this->getJson('/api/system/login-attempts?failure_reason=user_not_found')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.identifier', '999999')
            ->assertJsonPath('summary.failed', 1)
            ->assertJsonPath('summary.success', 0);

        // Export CSV with UTF-8 BOM and active filter
        $csv = $this->get('/api/system/login-attempts/export?status=failed&from=2027-01-10&to=2027-01-12')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Rina Sari', $csv);
        $this->assertStringContainsString('203.0.113.5', $csv);
        $this->assertStringNotContainsString('Admin Utama', $csv);
    }
}

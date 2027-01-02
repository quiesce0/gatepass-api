<?php

namespace Tests\Feature;

use App\Enums\ApprovalStage;
use App\Enums\ApprovalStatus;
use App\Enums\OwnershipStatus;
use App\Enums\PermitStatus;
use App\Enums\RoleCode;
use App\Models\ApprovalStep;
use App\Models\Department;
use App\Models\Employee;
use App\Models\GateLog;
use App\Models\GoodsCategory;
use App\Models\GoodsItem;
use App\Models\GoodsPermit;
use App\Models\Permit;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function userWithRole(RoleCode $roleCode): User
    {
        $department = Department::factory()->create();
        $employee = Employee::factory()->create(['department_id' => $department->id]);
        $user = User::factory()->create([
            'employee_id' => $employee->id,
            'must_change_password' => false,
        ]);
        $role = Role::query()->where('code', $roleCode->value)->firstOrFail();
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_employee_without_report_view_permission_is_forbidden(): void
    {
        Sanctum::actingAs($this->userWithRole(RoleCode::EMPLOYEE));

        $this->getJson('/api/reports/summary')->assertForbidden();
        $this->getJson('/api/reports/by-employee')->assertForbidden();
        $this->getJson('/api/reports/by-category')->assertForbidden();
        $this->getJson('/api/reports/by-department')->assertForbidden();
        $this->getJson('/api/reports/by-ownership')->assertForbidden();
        $this->getJson('/api/reports/by-vehicle')->assertForbidden();
        $this->getJson('/api/reports/trend')->assertForbidden();
        $this->getJson('/api/reports/outstanding')->assertForbidden();
        $this->getJson('/api/reports/approval-performance')->assertForbidden();
        $this->getJson('/api/reports/permits')->assertForbidden();
        $this->get('/api/reports/permits/export')->assertForbidden();
        $this->get('/api/reports/by-employee/export')->assertForbidden();
        $this->get('/api/reports/outstanding/export')->assertForbidden();
    }

    public function test_hr_can_access_all_goods_report_endpoints(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 15)->setTime(10, 0, 0));

        $hr = $this->userWithRole(RoleCode::HR);
        $security = $this->userWithRole(RoleCode::SECURITY);

        $dept = Department::factory()->create(['name' => 'Produksi']);
        $empA = Employee::factory()->create(['department_id' => $dept->id, 'full_name' => 'Budi Santoso']);
        $empB = Employee::factory()->create(['department_id' => $dept->id, 'full_name' => 'Siti Aminah']);

        $catVehicle = GoodsCategory::factory()->requiresVehicle()->create(['name' => 'Kendaraan']);
        $catTool = GoodsCategory::factory()->create(['name' => 'Alat Kerja']);

        // Overdue borrowed goods permit (OUT, not IN, planned_return_at in the past)
        $permit1 = Permit::factory()->approved()->create([
            'requester_id' => $empA->id,
            'department_id' => $dept->id,
            'created_at' => now()->subHours(5),
            'planned_out_at' => now()->subDays(2),
            'planned_return_at' => now()->subDay(),
        ]);
        GoodsPermit::factory()->create([
            'permit_id' => $permit1->id,
            'category_id' => $catVehicle->id,
            'ownership_status' => OwnershipStatus::Borrowed,
            'borrow_note' => 'Pinjam proyek',
            'vehicle_plate_no' => 'B 1234 XY',
            'vehicle_driver' => 'Joko',
        ]);
        GoodsItem::factory()->count(2)->create(['permit_id' => $permit1->id]);
        GateLog::factory()->create([
            'permit_id' => $permit1->id,
            'direction' => 'OUT',
            'officer_id' => $security->id,
            'logged_at' => now()->subDays(2)->addMinutes(15),
        ]);
        ApprovalStep::factory()->approved()->create([
            'permit_id' => $permit1->id,
            'step_no' => 1,
            'stage' => ApprovalStage::Department,
            'decided_by' => $hr->id,
            'decided_at' => now()->subHours(4),
            'is_override' => true,
            'note' => 'Override oleh admin',
        ]);
        ApprovalStep::factory()->approved()->create([
            'permit_id' => $permit1->id,
            'step_no' => 2,
            'stage' => ApprovalStage::Hr,
            'decided_by' => $hr->id,
            'decided_at' => now()->subHours(3),
        ]);

        // Rejected goods permit
        $permit2 = Permit::factory()->create([
            'requester_id' => $empB->id,
            'department_id' => $dept->id,
            'status' => PermitStatus::Rejected,
            'planned_out_at' => now()->subDay(),
        ]);
        GoodsPermit::factory()->create([
            'permit_id' => $permit2->id,
            'category_id' => $catTool->id,
            'ownership_status' => OwnershipStatus::Personal,
        ]);
        GoodsItem::factory()->create(['permit_id' => $permit2->id]);

        // Employee permit must be ignored
        Permit::factory()->employee()->create([
            'requester_id' => $empA->id,
            'department_id' => $dept->id,
            'planned_out_at' => now(),
        ]);

        Sanctum::actingAs($hr);

        $params = '?from=2027-01-01&to=2027-01-31';

        $this->getJson('/api/reports/summary'.$params)
            ->assertOk()
            ->assertJsonPath('data.range.date_field', 'planned_out_at')
            ->assertJsonPath('data.total_permits', 2)
            ->assertJsonPath('data.approved', 1)
            ->assertJsonPath('data.rejected', 1)
            ->assertJsonPath('data.total_items', 3)
            ->assertJsonPath('data.out_count', 1)
            ->assertJsonPath('data.outstanding_count', 1)
            ->assertJsonPath('data.overdue_count', 1);

        $this->getJson('/api/reports/by-employee'.$params)
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/reports/by-category'.$params)
            ->assertOk()
            ->assertJsonPath('data.total_permits', 2)
            ->assertJsonCount(2, 'data.items');

        $this->getJson('/api/reports/by-department'.$params)
            ->assertOk()
            ->assertJsonPath('data.items.0.name', 'Produksi')
            ->assertJsonPath('data.items.0.total_permits', 2);

        $this->getJson('/api/reports/by-ownership'.$params)
            ->assertOk()
            ->assertJsonPath('data.total_permits', 2);

        $this->getJson('/api/reports/by-vehicle'.$params)
            ->assertOk()
            ->assertJsonPath('data.0.vehicle_plate_no', 'B 1234 XY')
            ->assertJsonPath('data.0.total_permits', 1);

        $this->getJson('/api/reports/trend?from=2027-01-01&to=2027-03-31&group_by=month')
            ->assertOk()
            ->assertJsonCount(3, 'data.items')
            ->assertJsonPath('data.items.0.period', '2027-01')
            ->assertJsonPath('data.items.0.total', 2)
            ->assertJsonPath('data.items.1.period', '2027-02')
            ->assertJsonPath('data.items.1.total', 0);

        $this->getJson('/api/reports/outstanding'.$params.'&overdue_only=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $permit1->id)
            ->assertJsonPath('data.0.is_overdue', true);

        $this->getJson('/api/reports/approval-performance'.$params)
            ->assertOk()
            ->assertJsonPath('data.stages.0.stage', ApprovalStage::Department->value)
            ->assertJsonPath('data.stages.0.override_count', 1)
            ->assertJsonPath('data.stages.0.avg_decision_minutes', 60);

        $this->getJson('/api/reports/permits'.$params)
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_excludes_employee_and_soft_deleted_permits_and_respects_from_to_boundaries(): void
    {
        $this->travelTo(now()->setDate(2027, 2, 15)->setTime(12, 0, 0));

        $hr = $this->userWithRole(RoleCode::HR);
        $dept = Department::factory()->create();
        $emp = Employee::factory()->create(['department_id' => $dept->id]);
        $cat = GoodsCategory::factory()->create();

        // Exact start boundary (included)
        $startPermit = Permit::factory()->approved()->create([
            'requester_id' => $emp->id,
            'department_id' => $dept->id,
            'planned_out_at' => '2027-02-01 00:00:00',
        ]);
        GoodsPermit::factory()->create(['permit_id' => $startPermit->id, 'category_id' => $cat->id]);

        // Exact end boundary (included)
        $endPermit = Permit::factory()->approved()->create([
            'requester_id' => $emp->id,
            'department_id' => $dept->id,
            'planned_out_at' => '2027-02-28 23:59:59',
        ]);
        GoodsPermit::factory()->create(['permit_id' => $endPermit->id, 'category_id' => $cat->id]);

        // Outside start/end boundaries (excluded)
        $beforePermit = Permit::factory()->approved()->create([
            'requester_id' => $emp->id,
            'department_id' => $dept->id,
            'planned_out_at' => '2027-01-31 23:59:59',
        ]);
        GoodsPermit::factory()->create(['permit_id' => $beforePermit->id, 'category_id' => $cat->id]);

        $afterPermit = Permit::factory()->approved()->create([
            'requester_id' => $emp->id,
            'department_id' => $dept->id,
            'planned_out_at' => '2027-03-01 00:00:00',
        ]);
        GoodsPermit::factory()->create(['permit_id' => $afterPermit->id, 'category_id' => $cat->id]);

        // Soft-deleted goods permit inside range (excluded)
        $deletedPermit = Permit::factory()->approved()->create([
            'requester_id' => $emp->id,
            'department_id' => $dept->id,
            'planned_out_at' => '2027-02-10 09:00:00',
        ]);
        GoodsPermit::factory()->create(['permit_id' => $deletedPermit->id, 'category_id' => $cat->id]);
        $deletedPermit->delete();

        // Employee permit inside range (excluded)
        Permit::factory()->employee()->approved()->create([
            'requester_id' => $emp->id,
            'department_id' => $dept->id,
            'planned_out_at' => '2027-02-10 10:00:00',
        ]);

        Sanctum::actingAs($hr);

        $params = '?from=2027-02-01&to=2027-02-28';

        $this->getJson('/api/reports/summary'.$params)
            ->assertOk()
            ->assertJsonPath('data.total_permits', 2)
            ->assertJsonPath('data.approved', 2);

        $this->getJson('/api/reports/by-category'.$params)
            ->assertOk()
            ->assertJsonPath('data.total_permits', 2);

        $this->getJson('/api/reports/permits'.$params)
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_counts_multi_items_gate_logs_and_overdue_correctly(): void
    {
        $this->travelTo(now()->setDate(2027, 3, 10)->setTime(12, 0, 0));

        $hr = $this->userWithRole(RoleCode::HR);
        $security = $this->userWithRole(RoleCode::SECURITY);
        $dept = Department::factory()->create();
        $emp = Employee::factory()->create(['department_id' => $dept->id]);
        $cat = GoodsCategory::factory()->create();

        // Returned permit (OUT + IN) with 3 items
        $returned = Permit::factory()->approved()->create([
            'requester_id' => $emp->id,
            'department_id' => $dept->id,
            'planned_out_at' => '2027-03-05 08:00:00',
            'planned_return_at' => '2027-03-06 17:00:00',
        ]);
        GoodsPermit::factory()->create(['permit_id' => $returned->id, 'category_id' => $cat->id]);
        GoodsItem::factory()->count(3)->create(['permit_id' => $returned->id]);
        GateLog::factory()->create(['permit_id' => $returned->id, 'direction' => 'OUT', 'officer_id' => $security->id]);
        GateLog::factory()->create(['permit_id' => $returned->id, 'direction' => 'IN', 'officer_id' => $security->id]);

        // Borrowed without planned_return_at (OUT only): outstanding, NOT overdue
        $borrowedNoDue = Permit::factory()->approved()->create([
            'requester_id' => $emp->id,
            'department_id' => $dept->id,
            'planned_out_at' => '2027-03-07 08:00:00',
            'planned_return_at' => null,
        ]);
        GoodsPermit::factory()->borrowed()->create(['permit_id' => $borrowedNoDue->id, 'category_id' => $cat->id]);
        GoodsItem::factory()->count(2)->create(['permit_id' => $borrowedNoDue->id]);
        GateLog::factory()->create(['permit_id' => $borrowedNoDue->id, 'direction' => 'OUT', 'officer_id' => $security->id]);

        // Overdue permit (OUT only, past planned_return_at) with 1 item
        $overdue = Permit::factory()->approved()->create([
            'requester_id' => $emp->id,
            'department_id' => $dept->id,
            'planned_out_at' => '2027-03-08 08:00:00',
            'planned_return_at' => '2027-03-09 12:00:00',
        ]);
        GoodsPermit::factory()->create(['permit_id' => $overdue->id, 'category_id' => $cat->id]);
        GoodsItem::factory()->create(['permit_id' => $overdue->id]);
        GateLog::factory()->create(['permit_id' => $overdue->id, 'direction' => 'OUT', 'officer_id' => $security->id]);

        Sanctum::actingAs($hr);

        $params = '?from=2027-03-01&to=2027-03-31';

        $this->getJson('/api/reports/summary'.$params)
            ->assertOk()
            ->assertJsonPath('data.total_permits', 3)
            ->assertJsonPath('data.total_items', 6)
            ->assertJsonPath('data.out_count', 3)
            ->assertJsonPath('data.returned_count', 1)
            ->assertJsonPath('data.outstanding_count', 2)
            ->assertJsonPath('data.overdue_count', 1);

        $this->getJson('/api/reports/outstanding'.$params)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $overdue->id)
            ->assertJsonPath('data.0.is_overdue', true)
            ->assertJsonPath('data.0.overdue_hours', 24)
            ->assertJsonPath('data.1.id', $borrowedNoDue->id)
            ->assertJsonPath('data.1.is_overdue', false);

        $this->getJson('/api/reports/outstanding'.$params.'&overdue_only=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $overdue->id);
    }

    public function test_exports_csv_reports_with_utf8_bom_and_active_filters(): void
    {
        $this->travelTo(now()->setDate(2027, 4, 10)->setTime(12, 0, 0));

        $hr = $this->userWithRole(RoleCode::HR);
        $security = $this->userWithRole(RoleCode::SECURITY);
        $dept = Department::factory()->create(['name' => 'Gudang']);
        $emp = Employee::factory()->create(['department_id' => $dept->id, 'full_name' => 'Agus Wijaya']);
        $cat = GoodsCategory::factory()->create(['name' => 'Peralatan']);

        $permit = Permit::factory()->approved()->create([
            'permit_no' => 'GP-EXP-001',
            'requester_id' => $emp->id,
            'department_id' => $dept->id,
            'planned_out_at' => '2027-04-08 08:00:00',
            'planned_return_at' => '2027-04-09 12:00:00',
        ]);
        GoodsPermit::factory()->borrowed()->create([
            'permit_id' => $permit->id,
            'category_id' => $cat->id,
        ]);
        GoodsItem::factory()->create([
            'permit_id' => $permit->id,
            'item_name' => 'Bor Listrik',
            'qty' => '2 unit',
        ]);
        GateLog::factory()->create([
            'permit_id' => $permit->id,
            'direction' => 'OUT',
            'officer_id' => $security->id,
        ]);

        // Soft-deleted permit should not appear in exports.
        $deleted = Permit::factory()->approved()->create([
            'permit_no' => 'GP-DEL-999',
            'requester_id' => $emp->id,
            'department_id' => $dept->id,
            'planned_out_at' => '2027-04-08 09:00:00',
        ]);
        GoodsPermit::factory()->create(['permit_id' => $deleted->id, 'category_id' => $cat->id]);
        $deleted->delete();

        Sanctum::actingAs($hr);

        $params = '?from=2027-04-01&to=2027-04-30';

        $permitsCsv = $this->get('/api/reports/permits/export'.$params)
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $permitsCsv);
        $this->assertStringContainsString('GP-EXP-001', $permitsCsv);
        $this->assertStringContainsString('Bor Listrik (2 unit)', $permitsCsv);
        $this->assertStringNotContainsString('GP-DEL-999', $permitsCsv);

        $employeeCsv = $this->get('/api/reports/by-employee/export'.$params)
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $employeeCsv);
        $this->assertStringContainsString('Agus Wijaya', $employeeCsv);

        $outstandingCsv = $this->get('/api/reports/outstanding/export'.$params.'&overdue_only=1')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $outstandingCsv);
        $this->assertStringContainsString('GP-EXP-001', $outstandingCsv);
        $this->assertStringContainsString('Terlambat', $outstandingCsv);
    }
}

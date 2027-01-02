<?php

namespace Tests\Feature;

use App\Enums\BackupOperation;
use App\Enums\BackupScope;
use App\Enums\BackupStatus;
use App\Enums\RoleCode;
use App\Jobs\RunDatabaseBackupJob;
use App\Models\BackupRun;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\DatabaseBackupService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BackupControllerTest extends TestCase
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

    public function test_non_admin_cannot_access_backup_endpoints(): void
    {
        $backup = BackupRun::create([
            'status' => BackupStatus::SUCCESS,
            'file_name' => 'db-test.sql.gz',
            'started_at' => now(),
        ]);

        foreach ([RoleCode::EMPLOYEE, RoleCode::HR] as $role) {
            Sanctum::actingAs($this->userWithRole($role));
            $this->getJson('/api/system/backups')->assertForbidden();
            $this->postJson('/api/system/backups')->assertForbidden();
            $this->get('/api/system/backups/'.$backup->id.'/download')->assertForbidden();
        }
    }

    public function test_admin_can_start_backup_and_conflict_when_already_running(): void
    {
        Queue::fake();

        $admin = $this->userWithRole(RoleCode::ADMIN);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/system/backups')
            ->assertStatus(202)
            ->assertJsonPath('data.operation', BackupOperation::BACKUP->value)
            ->assertJsonPath('data.scope', BackupScope::DATABASE->value)
            ->assertJsonPath('data.status', BackupStatus::RUNNING->value)
            ->assertJsonPath('data.triggered_by', $admin->id);

        $runId = $response->json('data.id');
        Queue::assertPushed(RunDatabaseBackupJob::class, fn (RunDatabaseBackupJob $job) => $job->runId === $runId);

        $this->postJson('/api/system/backups')->assertStatus(409);
    }

    public function test_stale_running_backup_is_marked_failed_when_starting_new_backup(): void
    {
        Queue::fake();

        $stale = BackupRun::create([
            'status' => BackupStatus::RUNNING,
            'started_at' => now()->subHours(2),
        ]);

        Sanctum::actingAs($this->userWithRole(RoleCode::ADMIN));

        $this->postJson('/api/system/backups')->assertStatus(202);

        $stale->refresh();
        $this->assertSame(BackupStatus::FAILED, $stale->status);
        $this->assertNotNull($stale->finished_at);
        $this->assertNotNull($stale->error_message);
    }

    public function test_service_runs_compresses_and_prunes_backups(): void
    {
        Storage::fake('local');

        $oldRun = BackupRun::create([
            'status' => BackupStatus::SUCCESS,
            'file_name' => 'db-old.sql.gz',
            'started_at' => now()->subDays(15),
        ]);
        Storage::disk('local')->put('backups/db-old.sql.gz', 'old-data');

        $run = BackupRun::create([
            'status' => BackupStatus::RUNNING,
            'started_at' => now(),
        ]);

        Process::fake(function ($process) {
            foreach ($process->command as $arg) {
                if (is_string($arg) && str_starts_with($arg, '--result-file=')) {
                    file_put_contents(substr($arg, strlen('--result-file=')), '-- dump content');
                }
            }

            return Process::result();
        });

        $service = app(DatabaseBackupService::class);
        $service->run($run);
        $service->prune();

        $run->refresh();
        $this->assertSame(BackupStatus::SUCCESS, $run->status);
        $this->assertNotNull($run->file_name);
        $this->assertGreaterThan(0, $run->file_size_bytes);
        $this->assertSame(64, strlen((string) $run->checksum_sha256));
        Storage::disk('local')->assertExists('backups/'.$run->file_name);

        $oldRun->refresh();
        $this->assertNull($oldRun->file_name);
        Storage::disk('local')->assertMissing('backups/db-old.sql.gz');
    }

    public function test_admin_can_download_completed_backup_and_audit_log_is_recorded(): void
    {
        Storage::fake('local');

        $admin = $this->userWithRole(RoleCode::ADMIN);
        $backup = BackupRun::create([
            'status' => BackupStatus::SUCCESS,
            'file_name' => 'db-20270102-010000-abc123.sql.gz',
            'started_at' => now(),
        ]);
        Storage::disk('local')->put('backups/'.$backup->file_name, 'gzip-bytes');

        Sanctum::actingAs($admin);

        $this->get('/api/system/backups/'.$backup->id.'/download')
            ->assertOk()
            ->assertDownload($backup->file_name);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'backup.download',
            'entity_type' => 'backup_run',
            'entity_id' => $backup->id,
        ]);
    }
}

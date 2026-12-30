<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\PermitStatus;
use App\Jobs\ExpirePendingApprovalsJob;
use App\Models\ApprovalStep;
use App\Models\ApprovalToken;
use App\Models\Permit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpirePendingApprovalsJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_cancels_pending_permits_and_steps_and_deletes_expired_tokens(): void
    {
        $this->travelTo(now()->setTime(23, 59, 0));

        $pendingPermit = Permit::factory()->create([
            'status' => PermitStatus::Pending,
            'created_at' => now()->subHours(2),
        ]);
        $pendingStep = ApprovalStep::factory()->pending()->create([
            'permit_id' => $pendingPermit->id,
            'step_no' => 1,
        ]);
        $waitingStep = ApprovalStep::factory()->create([
            'permit_id' => $pendingPermit->id,
            'step_no' => 2,
            'status' => ApprovalStatus::Waiting,
        ]);

        $approvedPermit = Permit::factory()->create([
            'status' => PermitStatus::Approved,
            'created_at' => now()->subHours(2),
        ]);
        $approvedStep = ApprovalStep::factory()->approved()->create([
            'permit_id' => $approvedPermit->id,
            'step_no' => 1,
        ]);

        $expiredToken = ApprovalToken::factory()->create([
            'step_id' => $pendingStep->id,
            'expires_at' => now()->setTime(23, 59, 0),
            'used_at' => null,
        ]);
        $usedExpiredToken = ApprovalToken::factory()->create([
            'step_id' => $approvedStep->id,
            'expires_at' => now()->subMinute(),
            'used_at' => now()->subMinutes(10),
        ]);

        (new ExpirePendingApprovalsJob())->handle();

        $this->assertDatabaseHas('permits', [
            'id' => $pendingPermit->id,
            'status' => PermitStatus::Cancelled->value,
        ]);
        $this->assertDatabaseHas('approval_steps', [
            'id' => $pendingStep->id,
            'status' => ApprovalStatus::Cancelled->value,
        ]);
        $this->assertDatabaseHas('approval_steps', [
            'id' => $waitingStep->id,
            'status' => ApprovalStatus::Cancelled->value,
        ]);

        $this->assertDatabaseHas('permits', [
            'id' => $approvedPermit->id,
            'status' => PermitStatus::Approved->value,
        ]);
        $this->assertDatabaseHas('approval_steps', [
            'id' => $approvedStep->id,
            'status' => ApprovalStatus::Approved->value,
        ]);

        $this->assertDatabaseMissing('approval_tokens', [
            'token_hash' => $expiredToken->token_hash,
        ]);
        $this->assertDatabaseHas('approval_tokens', [
            'token_hash' => $usedExpiredToken->token_hash,
        ]);
    }
}

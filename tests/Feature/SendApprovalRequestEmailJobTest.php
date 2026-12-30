<?php

namespace Tests\Feature;

use App\Enums\ApprovalStage;
use App\Enums\ApprovalStatus;
use App\Enums\PermitStatus;
use App\Jobs\SendApprovalRequestEmailJob;
use App\Mail\ApprovalRequestMail;
use App\Models\ApprovalStep;
use App\Models\Employee;
use App\Models\Permit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendApprovalRequestEmailJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_approval_request_email_to_department_approvers(): void
    {
        Mail::fake();

        $approverEmployee = Employee::factory()->create();
        $approverUser = User::factory()->create([
            'employee_id' => $approverEmployee->id,
            'email' => 'approver@example.com',
        ]);

        $permit = Permit::factory()->create([
            'status' => PermitStatus::Pending,
        ]);

        $step = ApprovalStep::factory()->pending()->create([
            'permit_id' => $permit->id,
            'stage' => ApprovalStage::Department,
            'step_no' => 1,
        ]);
        $step->approvers()->attach($approverEmployee->id);

        (new SendApprovalRequestEmailJob($step->id))->handle();

        Mail::assertSent(ApprovalRequestMail::class, function (ApprovalRequestMail $mail) use ($approverUser, $permit): bool {
            return $mail->hasTo($approverUser->email)
                && $mail->permit->is($permit);
        });
    }

    public function test_it_skips_sending_when_step_is_no_longer_pending(): void
    {
        Mail::fake();

        $permit = Permit::factory()->create([
            'status' => PermitStatus::Approved,
        ]);

        $step = ApprovalStep::factory()->approved()->create([
            'permit_id' => $permit->id,
            'status' => ApprovalStatus::Approved,
        ]);

        (new SendApprovalRequestEmailJob($step->id))->handle();

        Mail::assertNothingSent();
    }
}

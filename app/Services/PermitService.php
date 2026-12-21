<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\PermitStatus;
use App\Models\Permit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PermitService
{
    public function __construct(private readonly PermitAccess $access) {}

    public function cancel(Permit $permit, User $actor): Permit
    {
        return DB::transaction(function () use ($permit, $actor): Permit {
            $locked = Permit::query()->lockForUpdate()->findOrFail($permit->id);

            if (! $this->access->canCancel($actor, $locked)) {
                throw ValidationException::withMessages([
                    'permit' => [$locked->status === PermitStatus::Pending
                        ? 'Anda tidak berwenang membatalkan izin ini.'
                        : 'Hanya izin yang masih menunggu persetujuan yang dapat dibatalkan.'],
                ]);
            }

            $locked->update(['status' => PermitStatus::Cancelled]);

            $locked->approvalSteps()
                ->whereIn('status', [ApprovalStatus::Waiting->value, ApprovalStatus::Pending->value])
                ->update(['status' => ApprovalStatus::Cancelled->value]);

            return $locked;
        });
    }
}

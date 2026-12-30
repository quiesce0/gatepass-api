<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\OwnershipStatus;
use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Jobs\SendApprovalRequestEmailJob;
use App\Models\ApprovalStep;
use App\Models\Employee;
use App\Models\GoodsCategory;
use App\Models\GoodsPermit;
use App\Models\Permit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class GoodsPermitService
{
    public const DISK = 'local';

    public function __construct(
        private readonly PermitAccess $access,
        private readonly ApprovalPlanner $planner,
        private readonly PermitNumberGenerator $numbers,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $photos
     */
    public function submit(User $creator, array $data, array $photos = []): Permit
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($creator, $data, $photos, &$storedPaths): Permit {
                $requester = Employee::query()->lockForUpdate()->find($data['requester_id']);

                if ($requester === null || ! $requester->is_active) {
                    $this->fail('requester_id', 'Pemohon tidak ditemukan atau tidak aktif.');
                }

                $this->access->assertCanSubmitFor($creator, $requester);

                $category = GoodsCategory::query()->sharedLock()->find($data['category_id']);

                if ($category === null || ! $category->is_active) {
                    $this->fail('category_id', 'Kategori tidak ditemukan atau tidak aktif.');
                }

                $ownership = OwnershipStatus::from($data['ownership_status']);
                $items = $this->items($data['items'] ?? []);
                [$plate, $driver] = $this->vehicle($category, $data);

                if ($ownership === OwnershipStatus::Borrowed && blank($data['borrow_note'] ?? null)) {
                    $this->fail('borrow_note', 'Catatan peminjaman wajib diisi bila barang dipinjam.');
                }

                if (! $category->requires_vehicle && $items === []) {
                    $this->fail('items', 'Minimal 1 barang harus diisi.');
                }

                $plan = $this->planner->plan($requester, $creator);
                $now = now();

                $permit = Permit::create([
                    'permit_no' => $this->numbers->next(PermitType::Goods, $now),
                    'permit_type' => PermitType::Goods,
                    'requester_id' => $requester->id,
                    'department_id' => $requester->department_id,
                    'created_by' => $creator->id,
                    'purpose' => trim($data['purpose']),
                    'planned_out_at' => Carbon::createFromFormat('Y-m-d H:i', $data['planned_out_at']),
                    'planned_return_at' => filled($data['planned_return_at'] ?? null)
                        ? Carbon::createFromFormat('Y-m-d H:i', $data['planned_return_at'])
                        : null,
                    'status' => PermitStatus::Pending,
                    'verify_token' => $this->verifyToken(),
                ]);

                GoodsPermit::create([
                    'permit_id' => $permit->id,
                    'permit_type' => PermitType::Goods,
                    'category_id' => $category->id,
                    'ownership_status' => $ownership,
                    'borrow_note' => $ownership === OwnershipStatus::Borrowed ? trim($data['borrow_note']) : null,
                    'vehicle_plate_no' => $plate,
                    'vehicle_driver' => $driver,
                ]);

                foreach ($items as $index => $item) {
                    $permit->items()->create([...$item, 'sort_order' => $index]);
                }

                foreach ($plan as $definition) {
                    $step = ApprovalStep::create([
                        'permit_id' => $permit->id,
                        'step_no' => $definition['step_no'],
                        'stage' => $definition['stage'],
                        'status' => $definition['status'],
                        'decided_by' => $definition['decided_by'],
                        'decided_at' => $definition['decided_by'] !== null ? $now : null,
                        'note' => $definition['note'],
                        'is_override' => false,
                    ]);

                    $step->approvers()->attach($definition['approvers']->pluck('id')->all());

                    if ($step->status === ApprovalStatus::Pending) {
                        SendApprovalRequestEmailJob::dispatch($step->id)->afterCommit();
                    }
                }

                foreach ($photos as $photo) {
                    $path = $photo->storeAs(
                        "permits/{$permit->id}",
                        Str::uuid()->toString().'.'.$photo->extension(),
                        self::DISK,
                    );

                    if ($path === false) {
                        throw new RuntimeException('Foto gagal disimpan.');
                    }

                    $storedPaths[] = $path;

                    $permit->attachments()->create([
                        'path' => $path,
                        'original_name' => Str::limit($photo->getClientOriginalName(), 150, ''),
                        'mime' => (string) $photo->getMimeType(),
                        'size_bytes' => $photo->getSize(),
                    ]);
                }

                return $permit;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($storedPaths);

            throw $exception;
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{item_name: string, qty: string}>
     */
    private function items(array $rows): array
    {
        return array_values(array_map(
            fn (array $row): array => [
                'item_name' => trim($row['item_name']),
                'qty' => trim($row['qty']),
            ],
            $rows,
        ));
    }

    /**
     * Plate and driver are both filled (vehicle category) or both null, matching the database CHECK constraint.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: ?string, 1: ?string}
     */
    private function vehicle(GoodsCategory $category, array $data): array
    {
        if (! $category->requires_vehicle) {
            return [null, null];
        }

        $plate = trim((string) ($data['vehicle_plate_no'] ?? ''));
        $driver = trim((string) ($data['vehicle_driver'] ?? ''));

        if ($plate === '') {
            $this->fail('vehicle_plate_no', 'No. Pol wajib diisi.');
        }

        if ($driver === '') {
            $this->fail('vehicle_driver', 'Nama driver wajib diisi.');
        }

        return [Str::upper($plate), $driver];
    }

    /** 32 byte acak, base64url tanpa padding: tepat 43 karakter. */
    private function verifyToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}

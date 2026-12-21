<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoginAttemptSeeder extends Seeder
{
    private const TOTAL = 200;

    private const FAILURE_REASONS = [
        'invalid_credentials',
        'invalid_credentials',
        'invalid_credentials',
        'inactive_account',
        'user_not_found',
    ];

    public function run(): void
    {
        $users = User::with('employee:id,employee_number')->get(['id', 'employee_id']);

        if ($users->isEmpty()) {
            return;
        }

        $rows = [];

        for ($i = 0; $i < self::TOTAL; $i++) {
            $isSuccess = fake()->boolean(70);
            $reason = $isSuccess ? null : fake()->randomElement(self::FAILURE_REASONS);
            $user = $reason === 'user_not_found' ? null : $users->random();

            $rows[] = [
                'id' => Str::uuid7()->toString(),
                'user_id' => $user?->id,
                'identifier' => $user?->employee->employee_number ?? fake()->numerify('9#####'),
                'ip_address' => fake()->ipv4(),
                'user_agent' => fake()->userAgent(),
                'is_success' => $isSuccess,
                'failure_reason' => $reason,
                'attempted_at' => fake()->dateTimeBetween('-30 days'),
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('login_attempts')->insert($chunk);
        }
    }
}

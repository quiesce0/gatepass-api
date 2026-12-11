<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoginAttemptSeeder extends Seeder
{
    public function run(): void
    {
        $this->attempts();
    }

    private function attempts(): void
    {
        $users = DB::table("users")
            ->join("employees", "employees.id", "=", "users.employee_id")
            ->get(["users.id", "employees.nik"]);

        if ($users->isEmpty()) {
            return;
        }

        $userAgents = [
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36",
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36 OPR/137.0.0.0",
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36 Edg/152.0.0.0",
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:140.0) Gecko/20100101 Firefox/140.0",
            "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Safari/605.1.15",
            "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36",
            "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36",
            "Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0",
            "Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1",
            "Mozilla/5.0 (iPad; CPU OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1",
            "Mozilla/5.0 (Linux; Android 15; SM-S928B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Mobile Safari/537.36",
            "Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Mobile Safari/537.36",
        ];

        $failureReasons = [
            "invalid_credentials",
            "invalid_credentials",
            "invalid_credentials",
            "inactive_account",
            "user_not_found",
        ];

        $rows = [];

        for ($i = 0; $i < 200; $i++) {
            $isSuccess = fake()->boolean(70);
            $reason = $isSuccess ? null : fake()->randomElement($failureReasons);
            $isUnknownUser = $reason === "user_not_found";
            $user = $users->random();

            $rows[] = [
                "id" => Str::uuid7()->toString(),
                "user_id" => $isUnknownUser ? null : $user->id,
                "identifier" => $isUnknownUser ? fake()->numerify("9#####") : $user->nik,
                "ip_address" => fake()->ipv4(),
                "user_agent" => fake()->randomElement($userAgents),
                "is_success" => $isSuccess,
                "failure_reason" => $reason,
                "attempted_at" => fake()->dateTimeBetween("-30 days", "now"),
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table("login_attempts")->insert($chunk);
        }
    }
}

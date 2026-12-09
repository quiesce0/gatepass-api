<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class HealthCheckController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $details = [];
        $isHealthy = true;

        if (!$this->checkDatabase($details)) {
            $isHealthy = false;
        }

        $statusCode = $isHealthy ? 200 : 500;

        if (!$isHealthy) {
            Log::emergency("System health check degraded: " . json_encode($details));
        }

        return response()->json(
            [
                "status" => $isHealthy ? "success" : "error",
                "system" => $details,
                "timestamp" => now()->toIso8601String(),
            ],
            $statusCode,
        );
    }

    private function checkDatabase(array &$details): bool
    {
        try {
            DB::connection()->getPdo();
            $details["database"] = "OK";
            return true;
        } catch (Exception $e) {
            $details["database"] = "FAIL: " . $e->getMessage();
            return false;
        }
    }
}

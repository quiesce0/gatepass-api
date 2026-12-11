<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Enums\RoleCode;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\System\LoginAttemptController;
use App\Http\Controllers\Api\Master\DepartmentController;
use App\Http\Controllers\Api\Master\UserController;
use App\Http\Controllers\HealthCheckController;

Route::get("/health", HealthCheckController::class);

Route::post("/login", [AuthController::class, "login"])->middleware("throttle:5,1");

Route::middleware("auth:sanctum")->group(function (): void {
    Route::get("/me", [AuthController::class, "me"]);
    Route::post("/logout", [AuthController::class, "logout"]);

    Route::prefix("system")
        ->middleware("role:" . RoleCode::ADMIN->value)
        ->group(function () {
            Route::get("/login-attempts", [LoginAttemptController::class, "index"]);
        });

    Route::prefix("master")
        ->middleware("role:" . RoleCode::ADMIN->value)
        ->group(function (): void {
            Route::get("/users/options", [UserController::class, "options"]);
            Route::apiResource("departments", DepartmentController::class);
            Route::apiResource("users", UserController::class);
        });
});

Route::get("/user", function (Request $request) {
    return $request->user();
})->middleware("auth:sanctum");

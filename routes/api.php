<?php

use App\Enums\RoleCode;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\Gate\GateController;
use App\Http\Controllers\Api\Master\DepartmentController;
use App\Http\Controllers\Api\Master\EmployeeController;
use App\Http\Controllers\Api\Master\EmployeeImportController;
use App\Http\Controllers\Api\Master\GoodsCategoryController;
use App\Http\Controllers\Api\Master\UserController;
use App\Http\Controllers\Api\Permit\ApprovalController;
use App\Http\Controllers\Api\Permit\EmailApprovalController;
use App\Http\Controllers\Api\Permit\GoodsPermitController;
use App\Http\Controllers\Api\Permit\PermitController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\System\BackupController;
use App\Http\Controllers\Api\System\LoginAttemptController;
use App\Http\Controllers\Api\VerifyController;
use App\Http\Controllers\HealthCheckController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthCheckController::class);

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('throttle:60,1')->group(function (): void {
    Route::get('/verify/{token}', VerifyController::class);
    Route::get('/verify/{token}/attachments/{attachment}', [VerifyController::class, 'attachment'])
        ->whereUuid('attachment')
        ->name('verify.attachment');
});

Route::middleware('throttle:30,1')->group(function (): void {
    Route::get('/decide/{token}', [EmailApprovalController::class, 'show']);
    Route::post('/decide/{token}', [EmailApprovalController::class, 'decide']);
    Route::get('/decide/{token}/attachments/{attachment}', [EmailApprovalController::class, 'attachment'])
        ->whereUuid('attachment')
        ->name('decide.attachment');
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/me/password', [AuthController::class, 'changePassword'])->middleware('throttle:5,1');

    Route::middleware('password.changed')->group(function (): void {
        Route::get('/dashboard', DashboardController::class);

        Route::prefix('reports')->group(function (): void {
            Route::get('/summary', [ReportController::class, 'summary']);
            Route::get('/by-employee', [ReportController::class, 'byEmployee']);
            Route::get('/by-employee/export', [ReportController::class, 'exportByEmployee']);
            Route::get('/by-category', [ReportController::class, 'byCategory']);
            Route::get('/by-department', [ReportController::class, 'byDepartment']);
            Route::get('/by-ownership', [ReportController::class, 'byOwnership']);
            Route::get('/by-vehicle', [ReportController::class, 'byVehicle']);
            Route::get('/trend', [ReportController::class, 'trend']);
            Route::get('/outstanding', [ReportController::class, 'outstanding']);
            Route::get('/outstanding/export', [ReportController::class, 'exportOutstanding']);
            Route::get('/approval-performance', [ReportController::class, 'approvalPerformance']);
            Route::get('/permits', [ReportController::class, 'permits']);
            Route::get('/permits/export', [ReportController::class, 'exportPermits']);
        });

        Route::get('/approvals', [ApprovalController::class, 'index']);
        Route::post('/permits/{permit}/approve', [ApprovalController::class, 'approve']);
        Route::post('/permits/{permit}/reject', [ApprovalController::class, 'reject']);

        Route::get('/gate/permits', [GateController::class, 'index']);
        Route::get('/gate/lookup', [GateController::class, 'lookup']);
        Route::post('/gate/permits/{permit}/out', [GateController::class, 'out']);
        Route::post('/gate/permits/{permit}/in', [GateController::class, 'in']);
        Route::get('/gate/permits/{permit}/attachments/{attachment}', [GateController::class, 'attachment'])->name('gate.attachment');

        Route::prefix('system')
            ->middleware('role:' . RoleCode::ADMIN->value)
            ->group(function (): void {
                Route::get('/login-attempts', [LoginAttemptController::class, 'index']);
                Route::get('/login-attempts/export', [LoginAttemptController::class, 'export']);

                Route::get('/backups', [BackupController::class, 'index']);
                Route::post('/backups', [BackupController::class, 'store'])->middleware('throttle:3,1');
                Route::get('/backups/{backup}/download', [BackupController::class, 'download'])->whereUuid('backup');
            });

        Route::prefix('master')->group(function (): void {
            Route::middleware('role:' . RoleCode::ADMIN->value)->group(function (): void {
                Route::get('/users/options', [UserController::class, 'options']);
                Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword']);
                Route::apiResource('users', UserController::class);
            });

            Route::middleware('role:' . RoleCode::ADMIN->value . ',' . RoleCode::HR->value)->group(function (): void {
                Route::apiResource('departments', DepartmentController::class);

                Route::get('/employees/options', [EmployeeController::class, 'options']);
                Route::post('/employees/import', EmployeeImportController::class)->middleware('throttle:10,1');
                Route::apiResource('employees', EmployeeController::class);

                Route::apiResource('goods-categories', GoodsCategoryController::class)
                    ->parameters(['goods-categories' => 'goods_category']);
            });
        });

        Route::prefix('permits')->group(function (): void {
            Route::get('/goods/options', [GoodsPermitController::class, 'options']);
            Route::get('/goods/approval-flow', [GoodsPermitController::class, 'approvalFlow']);
            Route::post('/goods', [GoodsPermitController::class, 'store'])->middleware('throttle:20,1');

            Route::get('/', [PermitController::class, 'index']);
            Route::get('/{permit}', [PermitController::class, 'show'])->whereUuid('permit');
            Route::get('/{permit}/print', [PermitController::class, 'print'])->whereUuid('permit');
            Route::post('/{permit}/cancel', [PermitController::class, 'cancel'])->whereUuid('permit');
            Route::post('/{permit}/resend-email', [ApprovalController::class, 'resendEmail'])->whereUuid('permit');
            Route::get('/{permit}/attachments/{attachment}', [PermitController::class, 'attachment'])
                ->whereUuid(['permit', 'attachment'])
                ->name('permits.attachment');
        });
    });
});

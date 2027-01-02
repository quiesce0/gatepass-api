<?php

use App\Jobs\ExpirePendingApprovalsJob;
use App\Services\DatabaseBackupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new ExpirePendingApprovalsJob())->dailyAt('23:59');

Schedule::call(fn () => app(DatabaseBackupService::class)->start(null))
    ->name('database-backup')
    ->dailyAt('01:00');

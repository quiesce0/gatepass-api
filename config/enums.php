<?php

use App\Enums\AppSettingValueType;
use App\Enums\BackupOperation;
use App\Enums\BackupScope;
use App\Enums\BackupStatus;
use App\Enums\RoleCode;

return [
    "roles" => RoleCode::class,
    "app_setting_value_types" => AppSettingValueType::class,
    "backup_operations" => BackupOperation::class,
    "backup_scopes" => BackupScope::class,
    "backup_statuses" => BackupStatus::class,
];

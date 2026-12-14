<?php

use App\Enums\ApprovalStage;
use App\Enums\ApprovalStatus;
use App\Enums\AppSettingValueType;
use App\Enums\BackupOperation;
use App\Enums\BackupScope;
use App\Enums\BackupStatus;
use App\Enums\ExitCategory;
use App\Enums\ExitType;
use App\Enums\GateDirection;
use App\Enums\OwnershipStatus;
use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Enums\RoleCode;

return [
    'roles' => RoleCode::class,
    'app_setting_value_types' => AppSettingValueType::class,
    'backup_operations' => BackupOperation::class,
    'backup_scopes' => BackupScope::class,
    'backup_statuses' => BackupStatus::class,
    'approval_stages' => ApprovalStage::class,
    'approval_statuses' => ApprovalStatus::class,
    'exit_categories' => ExitCategory::class,
    'exit_types' => ExitType::class,
    'gate_directions' => GateDirection::class,
    'ownership_statuses' => OwnershipStatus::class,
    'permit_statuses' => PermitStatus::class,
    'permit_types' => PermitType::class,
];

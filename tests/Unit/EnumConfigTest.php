<?php

namespace Tests\Unit;

use App\Enums\AppSettingValueType;
use App\Enums\BackupOperation;
use App\Enums\BackupScope;
use App\Enums\BackupStatus;
use App\Enums\RoleCode;
use Tests\TestCase;

class EnumConfigTest extends TestCase
{
    public function test_enum_config_registers_all_expected_enums(): void
    {
        $enums = config("enums");

        $this->assertSame(RoleCode::class, $enums["roles"]);
        $this->assertSame(AppSettingValueType::class, $enums["app_setting_value_types"]);
        $this->assertSame(BackupOperation::class, $enums["backup_operations"]);
        $this->assertSame(BackupScope::class, $enums["backup_scopes"]);
        $this->assertSame(BackupStatus::class, $enums["backup_statuses"]);
    }

    public function test_enums_return_expected_values(): void
    {
        $this->assertSame(["admin", "security", "hr", "supervisor", "employee"], RoleCode::values());
        $this->assertSame(["STRING", "INTEGER", "BOOLEAN", "JSON"], AppSettingValueType::values());
        $this->assertSame(["BACKUP", "RESTORE"], BackupOperation::values());
        $this->assertSame(["DATABASE", "ATTACHMENTS", "FULL"], BackupScope::values());
        $this->assertSame(["RUNNING", "SUCCESS", "FAILED"], BackupStatus::values());
    }

    public function test_role_code_labels_are_defined(): void
    {
        $this->assertSame("Administrator", RoleCode::ADMIN->label());
        $this->assertSame("Karyawan", RoleCode::EMPLOYEE->label());
    }
}

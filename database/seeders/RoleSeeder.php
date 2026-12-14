<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    private const OWN = ['permit.create_own', 'permit.view_own', 'permit.cancel_own'];

    private const HR = [
        'permit.approve_final',
        'permit.view_all',
        'report.view',
        'employee.manage',
        'department.manage',
        'goods_category.manage',
    ];

    private const SECURITY = ['gate.verify', 'gate.view_log'];

    private const ADMIN_ONLY = [
        'permit.create_subordinate',
        'permit.view_department',
        'permit.approve_department',
        'permit.override',
        'user.manage',
        'role.manage',
        'setting.manage',
        'audit.view',
        'backup.manage',
    ];

    public function run(): void
    {
        $permissionIds = [];

        foreach ([...self::OWN, ...self::HR, ...self::SECURITY, ...self::ADMIN_ONLY] as $code) {
            $permissionIds[$code] = Permission::firstOrCreate(['code' => $code])->id;
        }

        foreach (RoleCode::cases() as $roleCode) {
            $role = Role::firstOrCreate(['code' => $roleCode->value], ['name' => $roleCode->label()]);

            $codes = match ($roleCode) {
                RoleCode::ADMIN => array_keys($permissionIds),
                RoleCode::HR => [...self::OWN, ...self::HR],
                RoleCode::SECURITY => [...self::OWN, ...self::SECURITY],
                RoleCode::EMPLOYEE => self::OWN,
            };

            $role->permissions()->syncWithoutDetaching(
                array_map(fn (string $code): string => $permissionIds[$code], $codes),
            );
        }
    }
}

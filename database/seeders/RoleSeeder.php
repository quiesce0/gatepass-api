<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = ["admin" => "Admin", "hr" => "HR / Personalia", "security" => "Security", "employee" => "Karyawan"];
        foreach ($roles as $code => $name) {
            DB::table("roles")->insertOrIgnore(["id" => (string) str()->uuid7(), "code" => $code, "name" => $name]);
        }

        $own = ["permit.create_own", "permit.view_own", "permit.cancel_own"];
        $grants = [
            "employee" => $own,
            "hr" => [...$own, "permit.approve_final", "permit.view_all", "report.view",
                "employee.manage", "department.manage", "goods_category.manage"],
            "security" => [...$own, "gate.verify", "gate.view_log"],
        ];
        // Hak atasan diturunkan dari department_approvers; admin mendapat semua
        $all = array_unique([...array_merge(...array_values($grants)),
            "permit.create_subordinate", "permit.view_department", "permit.approve_department",
            "permit.override", "user.manage", "role.manage", "setting.manage", "audit.view", "backup.manage"]);
        $grants["admin"] = $all;

        foreach ($all as $code) {
            DB::table("permissions")->insertOrIgnore(["id" => (string) str()->uuid7(), "code" => $code]);
        }
        foreach ($grants as $role => $codes) {
            $roleId = DB::table("roles")->where("code", $role)->value("id");
            foreach (DB::table("permissions")->whereIn("code", $codes)->pluck("id") as $permissionId) {
                DB::table("role_permissions")->insertOrIgnore(["role_id" => $roleId, "permission_id" => $permissionId]);
            }
        }
    }
}

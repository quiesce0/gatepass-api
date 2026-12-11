<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table("users", function (Blueprint $table): void {
            $table->foreign("employee_id")->references("id")->on("employees");
        });
        Schema::table("role_permissions", function (Blueprint $table): void {
            $table->foreign("role_id")->references("id")->on("roles")->cascadeOnDelete();
            $table->foreign("permission_id")->references("id")->on("permissions")->cascadeOnDelete();
        });
        Schema::table("app_settings", function (Blueprint $table): void {
            $table->foreign("updated_by")->references("id")->on("users")->nullOnDelete();
        });
        Schema::table("login_attempts", function (Blueprint $table): void {
            $table->foreign("user_id")->references("id")->on("users")->nullOnDelete();
        });
        Schema::table("audit_logs", function (Blueprint $table): void {
            $table->foreign("actor_id")->references("id")->on("users");
        });
        Schema::table("backup_runs", function (Blueprint $table): void {
            $table->foreign("triggered_by")->references("id")->on("users")->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table("users", function (Blueprint $table): void {
            $table->dropForeign(["employee_id"]);
        });
        Schema::table("role_permissions", function (Blueprint $table): void {
            $table->dropForeign(["role_id"]);
            $table->dropForeign(["permission_id"]);
        });
        Schema::table("app_settings", function (Blueprint $table): void {
            $table->dropForeign(["updated_by"]);
        });
        Schema::table("login_attempts", function (Blueprint $table): void {
            $table->dropForeign(["user_id"]);
        });
        Schema::table("audit_logs", function (Blueprint $table): void {
            $table->dropForeign(["actor_id"]);
        });
        Schema::table("backup_runs", function (Blueprint $table): void {
            $table->dropForeign(["triggered_by"]);
        });
    }
};

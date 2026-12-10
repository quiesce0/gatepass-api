<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create("users", function (Blueprint $table): void {
            $table->uuid("id")->nullable(false);
            $table->string("full_name", 100)->nullable(false);
            $table->string("email", 100)->nullable()->default(null);
            $table->string("password", 255)->nullable(false);
            $table->uuid("role_id")->nullable(false);
            $table->uuid("department_id")->nullable()->default(null);
            $table->boolean("is_active")->nullable(false)->default("1");
            $table->boolean("must_change_password")->nullable(false)->default(false);
            $table->string("remember_token", 100)->nullable()->default(null);
            $table->dateTime("password_changed_at")->nullable()->default(null);
            $table->dateTime("last_login_at")->nullable()->default(null);
            $table->dateTime("created_at")->nullable(false)->default(DB::raw("CURRENT_TIMESTAMP"));
            $table
                ->dateTime("updated_at")
                ->nullable(false)
                ->default(DB::raw("CURRENT_TIMESTAMP"))
                ->useCurrentOnUpdate();
            $table->primary("id");
            $table->unique("email", "uq_users_email");
            $table->index("role_id", "idx_users_role");
            $table->index("department_id", "idx_users_department");
        });

        Schema::create("sessions", function (Blueprint $table) {
            $table->string("id")->primary();
            $table->uuid("user_id")->nullable()->index();
            $table->string("ip_address", 45)->nullable();
            $table->text("user_agent")->nullable();
            $table->longText("payload");
            $table->integer("last_activity")->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("users");
        Schema::dropIfExists("sessions");
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create("login_attempts", function (Blueprint $table): void {
            $table->uuid("id")->nullable(false);
            $table->uuid("user_id")->nullable()->default(null);
            $table->string("email", 255)->nullable(false);
            $table->string("ip_address", 45)->nullable(false);
            $table->string("user_agent", 255)->nullable()->default(null);
            $table->boolean("is_success")->nullable(false)->default("0");
            $table->string("failure_reason", 30)->nullable()->default(null);
            $table
                ->dateTime("attempted_at")
                ->nullable(false)
                ->default(DB::raw("CURRENT_TIMESTAMP"));
            $table->primary("id");
            $table->index(
                ["email", "ip_address", "attempted_at"],
                "idx_login_attempts_email_ip_time",
            );
            $table->index(["ip_address", "attempted_at"], "idx_login_attempts_ip_time");
            $table->index("user_id", "idx_login_attempts_user");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("login_attempts");
    }
};

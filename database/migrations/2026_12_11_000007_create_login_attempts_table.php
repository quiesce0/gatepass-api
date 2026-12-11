<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create("login_attempts", function (Blueprint $table): void {
            $table->uuid("id")->primary();
            $table->uuid("user_id")->nullable();
            $table->string("identifier", 255);
            $table->string("ip_address", 45);
            $table->string("user_agent", 255)->nullable();
            $table->boolean("is_success")->default(false);
            $table->string("failure_reason", 30)->nullable();
            $table->dateTime("attempted_at")->useCurrent();
            $table->index(["identifier", "ip_address", "attempted_at"], "idx_login_attempts_identifier_ip_time");
            $table->index(["ip_address", "attempted_at"], "idx_login_attempts_ip_time");
            $table->index("user_id", "idx_login_attempts_user");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("login_attempts");
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create("audit_logs", function (Blueprint $table): void {
            $table->uuid("id")->nullable(false);
            $table->uuid("actor_id")->nullable()->default(null);
            $table->string("action", 60)->nullable(false);
            $table->string("entity_type", 60)->nullable(false);
            $table->uuid("entity_id")->nullable()->default(null);
            $table->json("old_values")->nullable()->default(null);
            $table->json("new_values")->nullable()->default(null);
            $table->string("ip_address", 45)->nullable()->default(null);
            $table->dateTime("created_at")->nullable(false)->default(DB::raw("CURRENT_TIMESTAMP"));
            $table->primary("id");
            $table->index(["entity_type", "entity_id"], "idx_audit_logs_entity");
            $table->index(["actor_id", "created_at"], "idx_audit_logs_actor_time");
            $table->index("created_at", "idx_audit_logs_created_at");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("audit_logs");
    }
};

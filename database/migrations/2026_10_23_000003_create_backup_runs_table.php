<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create("backup_runs", function (Blueprint $table): void {
            $table->uuid("id")->nullable(false);
            $table
                ->enum("operation", ["BACKUP", "RESTORE"])
                ->nullable(false)
                ->default("BACKUP");
            $table
                ->enum("scope", ["DATABASE", "ATTACHMENTS", "FULL"])
                ->nullable(false)
                ->default("DATABASE");
            $table
                ->enum("status", ["RUNNING", "SUCCESS", "FAILED"])
                ->nullable(false)
                ->default("RUNNING");
            $table->string("file_name", 255)->nullable()->default(null);
            $table->unsignedBigInteger("file_size_bytes")->nullable()->default(null);
            $table->char("checksum_sha256", 64)->nullable()->default(null);
            $table->string("error_message", 500)->nullable()->default(null);
            $table->uuid("triggered_by")->nullable()->default(null);
            $table->dateTime("started_at")->nullable(false)->default(DB::raw("CURRENT_TIMESTAMP"));
            $table->dateTime("finished_at")->nullable()->default(null);
            $table->primary("id");
            $table->index("started_at", "idx_backup_runs_started_at");
            $table->index("triggered_by", "idx_backup_runs_triggered_by");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("backup_runs");
    }
};
